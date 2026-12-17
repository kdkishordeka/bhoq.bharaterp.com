<?php

class user extends Controller {

    private $database = null;

    public function index() {
        
    }

    public function update() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $columns = filter_input_array(INPUT_POST);
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $db = new DbCompanySave($this->database);

            $uuid = $columns["UUID"];
            unset($columns["UUID"]);
            $save = $db->set_table(tableName::T_USERS)->set_columns($columns)->update(["UUID" => $uuid]);
            if ($save > 0) {
                $db_loader = new DbCompanyLoader($this->database);
                $rs = $db_loader->select([" * "], tableName::T_USERS)
                        ->where(["UUID" => $uuid])
                        ->fetchRow();
                $response["RS"] = $rs;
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

    public function signin_api() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $this->database = Config::getServerDb();
        $arr = filter_input_array(INPUT_POST);


        $db = new DbCompanyLoader($this->database);
        $row = $db->select([" * "], tableName::SV_T_CONTACTS)
                ->filter("( PHONE_NO = ? OR EMAIL = ? ) AND ( PASSWORD = ? AND IS_ACTIVE = ? )", [$arr["EMAIL"], $arr["EMAIL"], $arr["PASSWORD"], "Y"])
                ->fetchRow();
        if ($row) {
            $response["SUCCESS"] = $row["ID"];
            $response["RS"] = $row;
            $response["MASSAGE"] = "TXN_SUCCESS";
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "TXN_INVALID_CREDENTIALS";
        }
        echo json_encode($response);
    }

    public function signin() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $this->database = Config::getServerDb();
        $arr = filter_input_array(INPUT_POST);

        $db = new DbCompanyLoader($this->database);
        $row = $db->select(["ID"], tableName::SV_T_CONTACTS)
                ->filter("( PHONE_NO = ? OR EMAIL = ? ) AND ( PASSWORD = ? AND IS_ACTIVE = ? )", [$arr["EMAIL"], $arr["EMAIL"], $arr["PASSWORD"], "Y"])
                ->fetchRow();
        if ($row) {
            $this->userLogIn($row["ID"]);
            $this->userSession($row["ID"]);
            $response["SUCCESS"] = $row["ID"];
            $response["MASSAGE"] = "TXN_SUCCESS";
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "TXN_INVALID_CREDENTIALS";
        }
        echo json_encode($response);
    }

    public function signin_send_otp() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $country_code = filter_input(INPUT_POST, "COUNTRY_CODE");
        $phone = filter_input(INPUT_POST, "PHONE_NO");
        $database = Config::getServerDb();

        $db = new DbCompanyLoader($database);
        $row = $db->select(["ID", "UUID", "NAME", "PHONE_NO", "EMAIL"], tableName::SV_T_CONTACTS)->filter("PHONE_NO = ? AND IS_ACTIVE = ?", [$phone, "Y"])->fetchRow();

        if ($row) {
            $otp = $this->generateRandomOTP();
            $wp = new WhatsAppApi($country_code);
            $resp = $wp->send_otp($phone, $otp)->execute();

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "OTP has been sent successfully";
            $arr = array(
                "ID" => $row["ID"],
                "PHONE" => $phone,
                "OTP" => $otp
            );
            Session::setSession(Session::SIGNIN_OTP_STATUS, $arr);
            //  }
        } else {
            $response["SUCCESS"] = -1;
        }
        echo json_encode($response);
    }

    public function signin_verify_otp() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $arr = filter_input_array(INPUT_POST);
        $status = Session::getArr(Session::SIGNIN_OTP_STATUS);
        $this->database = Config::getServerDb();

        if (intval($arr["phone"]) === intval($status["PHONE"])) {
            if (intval($arr["otp"]) === intval($status["OTP"])) {
                $this->userLogIn($status["ID"]);
                $this->userSession($status["ID"]);
                $response["SUCCESS"] = $status["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                Session::remove("SIGNIN_OTP_STATUS");
            }
        }
        echo json_encode($response);
    }

    public function signin_firebase_otp() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $idToken = filter_input(INPUT_POST, "ID_TOKEN");
        $phone = filter_input(INPUT_POST, "PHONE_NO");
        $countryCode = filter_input(INPUT_POST, "COUNTRY_CODE");

        if (empty($idToken) || empty($phone) || empty($countryCode)) {
            $response["SUCCESS"] = -2;
            $response["MASSAGE"] = "TOKEN_AND_PHONE_REQUIRED";
            echo json_encode($response);
            return;
        }

        $firebasePayload = $this->verifyFirebaseIdToken($idToken);
        if (!$firebasePayload) {
            $response["SUCCESS"] = -3;
            $response["MASSAGE"] = "INVALID_FIREBASE_TOKEN";
            echo json_encode($response);
            return;
        }

        $firebasePhone = isset($firebasePayload["phone_number"]) ? $firebasePayload["phone_number"] : "";
        $expectedPhone = $countryCode . $phone;
        if ($this->normalizePhoneNumber($firebasePhone) !== $this->normalizePhoneNumber($expectedPhone)) {
            $response["SUCCESS"] = -4;
            $response["MASSAGE"] = "PHONE_NUMBER_MISMATCH";
            echo json_encode($response);
            return;
        }

        $this->database = Config::getServerDb();
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("ID", "UUID", "NAME", "PHONE_NO", "EMAIL"), tableName::SV_T_CONTACTS)
                ->filter("PHONE_NO = ? AND IS_ACTIVE = ?", array($phone, "Y"))
                ->fetchRow();

        if ($row) {
            $this->userLogIn($row["ID"]);
            $this->userSession($row["ID"]);
            $response["SUCCESS"] = $row["ID"];
            $response["MASSAGE"] = "TXN_SUCCESS";
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "User not found";
        }

        echo json_encode($response);
    }

    public function signin_google() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $idToken = filter_input(INPUT_POST, "ID_TOKEN");

        if (empty($idToken)) {
            $response["SUCCESS"] = -2;
            $response["MASSAGE"] = "TOKEN_REQUIRED";
            echo json_encode($response);
            return;
        }

        $firebasePayload = $this->verifyFirebaseIdToken($idToken);
        if (!$firebasePayload) {
            $response["SUCCESS"] = -3;
            $response["MASSAGE"] = "INVALID_FIREBASE_TOKEN";
            echo json_encode($response);
            return;
        }

        $email = isset($firebasePayload["email"]) ? $firebasePayload["email"] : "";
        if (empty($email)) {
            $response["SUCCESS"] = -4;
            $response["MASSAGE"] = "EMAIL_NOT_FOUND_IN_TOKEN";
            echo json_encode($response);
            return;
        }

        $this->database = Config::getServerDb();
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("ID", "UUID", "NAME", "PHONE_NO", "EMAIL"), tableName::SV_T_CONTACTS)
                ->filter("EMAIL = ? AND IS_ACTIVE = ?", array($email, "Y"))
                ->fetchRow();

        if ($row) {
            $this->userLogIn($row["ID"]);
            $this->userSession($row["ID"]);
            $response["SUCCESS"] = $row["ID"];
            $response["MASSAGE"] = "TXN_SUCCESS";
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "User not found. Please sign up first.";
        }

        echo json_encode($response);
    }

    public function forgot_password_firebase_otp() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $idToken = filter_input(INPUT_POST, "ID_TOKEN");
        $phone = filter_input(INPUT_POST, "PHONE_NO");
        $countryCode = filter_input(INPUT_POST, "COUNTRY_CODE");

        if (empty($idToken) || empty($phone) || empty($countryCode)) {
            $response["SUCCESS"] = -2;
            $response["MASSAGE"] = "TOKEN_AND_PHONE_REQUIRED";
            echo json_encode($response);
            return;
        }

        $firebasePayload = $this->verifyFirebaseIdToken($idToken);
        if (!$firebasePayload) {
            $response["SUCCESS"] = -3;
            $response["MASSAGE"] = "INVALID_FIREBASE_TOKEN";
            echo json_encode($response);
            return;
        }

        $firebasePhone = isset($firebasePayload["phone_number"]) ? $firebasePayload["phone_number"] : "";
        $expectedPhone = $countryCode . $phone;
        if ($this->normalizePhoneNumber($firebasePhone) !== $this->normalizePhoneNumber($expectedPhone)) {
            $response["SUCCESS"] = -4;
            $response["MASSAGE"] = "PHONE_NUMBER_MISMATCH";
            echo json_encode($response);
            return;
        }

        $this->database = Config::getServerDb();
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("ID", "UUID", "NAME", "PHONE_NO", "EMAIL"), tableName::SV_T_CONTACTS)
                ->filter("PHONE_NO = ? AND IS_ACTIVE = ?", array($phone, "Y"))
                ->fetchRow();

        if ($row) {
            $arr = array(
                "ID" => $row["ID"],
                "PHONE" => $phone,
                "COUNTRY_CODE" => $countryCode,
                "OTP" => "FIREBASE_VERIFIED",
                "VERIFIED" => true
            );
            Session::setSession("FORGOT_PASSWORD_OTP_STATUS", $arr);
            $response["SUCCESS"] = $row["ID"];
            $response["MASSAGE"] = "TXN_SUCCESS";
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "Phone number not registered";
        }

        echo json_encode($response);
    }

    public function forgot_password_send_otp() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $country_code = filter_input(INPUT_POST, "COUNTRY_CODE");
        $phone = filter_input(INPUT_POST, "PHONE_NO");
        $database = Config::getServerDb();

        $db = new DbCompanyLoader($database);
        $row = $db->select(["ID", "UUID", "NAME", "PHONE_NO", "EMAIL"], tableName::SV_T_CONTACTS)->filter("PHONE_NO = ? AND IS_ACTIVE = ?", [$phone, "Y"])->fetchRow();

        if ($row) {
            $otp = $this->generateRandomOTP();
            $wp = new WhatsAppApi($country_code);
            $resp = $wp->send_otp($phone, $otp)->execute();

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "OTP has been sent successfully";
            $arr = array(
                "ID" => $row["ID"],
                "PHONE" => $phone,
                "COUNTRY_CODE" => $country_code,
                "OTP" => $otp,
                "VERIFIED" => false
            );
            Session::setSession("FORGOT_PASSWORD_OTP_STATUS", $arr);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "Phone number not registered";
        }
        echo json_encode($response);
    }

    public function forgot_password_send_email() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $email = filter_input(INPUT_POST, "EMAIL");
        $database = Config::getServerDb();

        $db = new DbCompanyLoader($database);
        $row = $db->select(["ID", "UUID", "NAME", "PHONE_NO", "EMAIL"], tableName::SV_T_CONTACTS)->filter("EMAIL = ? AND IS_ACTIVE = ?", [$email, "Y"])->fetchRow();

        if ($row) {
            $otp = $this->generateRandomOTP();

            $to = $email;
            $subject = 'Password Reset OTP';
            $message = 'Your OTP for password reset is: <b>' . $otp . '</b>';

            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= 'From: Dulon ERP <support@dulonerp.com>' . "\r\n";

            if (@mail($to, $subject, $message, $headers)) {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "OTP has been sent successfully to your email";

                $arr = array(
                    "ID" => $row["ID"],
                    "PHONE" => $row["PHONE_NO"], // Passing phone so verify_otp works without changes
                    "COUNTRY_CODE" => "",
                    "EMAIL" => $email,
                    "OTP" => $otp,
                    "VERIFIED" => false
                );
                Session::setSession("FORGOT_PASSWORD_OTP_STATUS", $arr);
            } else {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "Message could not be sent. Please try again later.";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "Email address not registered";
        }
        echo json_encode($response);
    }

    public function forgot_password_verify_otp() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $arr = filter_input_array(INPUT_POST);
        $status = Session::getArr("FORGOT_PASSWORD_OTP_STATUS");

        if ($status && intval($arr["phone"]) === intval($status["PHONE"])) {
            if (intval($arr["otp"]) === intval($status["OTP"])) {
                $status["VERIFIED"] = true;
                Session::setSession("FORGOT_PASSWORD_OTP_STATUS", $status);

                $response["SUCCESS"] = $status["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
            } else {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "Invalid OTP";
            }
        }
        echo json_encode($response);
    }

    public function update_password() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $phone = filter_input(INPUT_POST, "PHONE_NO");
        $password = filter_input(INPUT_POST, "PASSWORD");
        $status = Session::getArr("FORGOT_PASSWORD_OTP_STATUS");

        if ($status && $status["VERIFIED"] === true && intval($phone) === intval($status["PHONE"])) {
            $this->database = Config::getServerDb();
            $db = new DbCompanySave($this->database);

            $save = $db->set_table(tableName::SV_T_CONTACTS)
                    ->set_columns(["PASSWORD" => $password])
                    ->update(["ID" => $status["ID"]]);

            if ($save > 0) {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                Session::remove("FORGOT_PASSWORD_OTP_STATUS");
            } else {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "Password updated or unchanged";
                Session::remove("FORGOT_PASSWORD_OTP_STATUS");
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function generateRandomOTP() {
        $otp = rand(100000, 999999);
        return $otp;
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
        $row = $db->select([" ID, UUID, PARENT_TYPE, PARENT_ID, NAME, DESIGNATION, PHONE_NO, EMAIL, APP_KEY, AUTH_KEY, IS_SELECTED, ON_SELECTED "], tableName::SV_T_CONTACTS)->where(["ID" => $id])->fetchRow();
        Session::setSession(Session::USER_DETAIL, $row);
    }

    public function check_phone_exists() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $phone = filter_input(INPUT_POST, "PHONE_NO");

        $this->database = Config::getServerDb();
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(["ID"], tableName::SV_T_CONTACTS)->filter("PHONE_NO = ? AND IS_ACTIVE = ?", [$phone, 'Y'])->fetchRow();
        if ($row) {
            $response["SUCCESS"] = $row["ID"];
            $response["MASSAGE"] = "TXN_SUCCESS";
        }
        echo json_encode($response);
    }

    public function check_email_exists() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $email = filter_input(INPUT_POST, "EMAIL");

        $this->database = Config::getServerDb();
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(["ID"], tableName::SV_T_CONTACTS)->filter("EMAIL = ? AND IS_ACTIVE = ?", [$email, 'Y'])->fetchRow();
        if ($row) {
            $response["SUCCESS"] = $row["ID"];
            $response["MASSAGE"] = "TXN_SUCCESS";
        }
        echo json_encode($response);
    }

    public function signup_check_and_send_otp() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $email = filter_input(INPUT_POST, "EMAIL");
        $phone = filter_input(INPUT_POST, "PHONE_NO");
        $country_code = filter_input(INPUT_POST, "COUNTRY_CODE");

        $this->database = Config::getServerDb();
        $db = new DbCompanyLoader($this->database);

        // Check if email already exists
        $check_email = $db->select(["ID"], tableName::SV_T_CONTACTS)
                ->filter("EMAIL = ?", [$email])
                ->fetchRow();

        if ($check_email) {
            $response["SUCCESS"] = -3;
            $response["MASSAGE"] = "Email already exists";
        } else {
            // Check if phone already exists
            $check_phone = $db->select(["ID"], tableName::SV_T_CONTACTS)
                    ->filter("PHONE_NO = ?", [$phone])
                    ->fetchRow();

            if ($check_phone) {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "Phone Number already exists";
            } else {
                $otp = $this->generateRandomOTP();
                $wp = new WhatsAppApi($country_code);
                $resp = $wp->send_otp($phone, $otp)->execute();
//                if ($resp["statusCode"] === 200) {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "OTP has been sent successfully";
                $response["RS"] = array(
                    "PHONE" => $phone,
                    "OTP" => $otp
                );
//                }
            }
        }
        echo json_encode($response);
    }

    public function signup_send_otp() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $phone = filter_input(INPUT_POST, "PHONE_NO");

        $otp = $this->generateRandomOTP();
        $wp = new WhatsAppApi();
        $resp = $wp->send_otp($phone, $otp)->execute();
//        if ($resp["statusCode"] === 200) {
        $response["SUCCESS"] = 200;
        $response["MASSAGE"] = "OTP has been sent successfully";
        $arr = array(
            "PHONE" => $phone,
            "OTP" => $otp
        );
        Session::setSession(Session::SIGNIN_OTP_STATUS, $arr);
//        }
        echo json_encode($response);
    }

    public function signup_form_submit() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $arr = filter_input_array(INPUT_POST);
        $arr['OTP'] = (int) implode('', $arr['OTP']);

        $this->database = Config::getServerDb();

        $sess = Session::getArr(Session::SIGNIN_OTP_STATUS);
        if ($sess) {
            if ($sess["OTP"] === $arr['OTP'] && intval($sess["PHONE"]) === intval($arr["PHONE_NO"])) {
                unset($arr["OTP"]);

                $db = new DbCompanySave($this->database);
                $save = $db->set_table(tableName::SV_T_CONTACTS)->set_columns($arr)->insert();
                if ($save > 0) {
                    $this->userLogIn($save);
                    $this->userSession($save);
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    Session::remove(Session::SIGNIN_OTP_STATUS);
                }
            } else {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "TXN_INVALID_OTP";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "TXN_SESSION_EXP";
        }
        echo json_encode($response);
    }

    public function get_country_codes() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $json_file = "assets/country_codes.json";
        if (file_exists($json_file)) {
            $json_data = file_get_contents($json_file);
            $response["SUCCESS"] = 200;
            $response["RS"] = json_decode($json_data, true);
            $response["MASSAGE"] = "TXN_SUCCESS";
        } else {
            $response["MASSAGE"] = "FILE_NOT_FOUND";
        }
        echo json_encode($response);
    }

    public function signin_send_otp_api() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $phone = filter_input(INPUT_POST, "PHONE_NO");
        $country_code = filter_input(INPUT_POST, "COUNTRY_CODE");
        $this->database = Config::getServerDb();

        $db = new DbCompanyLoader($this->database);
        $row = $db->select([" * "], tableName::SV_T_CONTACTS)
                ->filter("PHONE_NO = ? AND IS_ACTIVE = ?", [$phone, "Y"])
                ->fetchRow();

        if ($row) {
            unset($row["PASSWORD"]);
            $otp = $this->generateRandomOTP();
            $wp = new WhatsAppApi($country_code);
            $resp = $wp->send_otp($phone, $otp)->execute();
//            if ($resp["statusCode"] === 200) {
            $response["SUCCESS"] = 200;
            $response["MASSAGE"] = "OTP has been sent successfully";
            $row["OTP"] = $otp;
            $response["RS"] = $row;
//            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "User not found";
        }
        echo json_encode($response);
    }

    public function forgot_password_send_otp_api() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $phone = filter_input(INPUT_POST, "PHONE_NO");
        $country_code = filter_input(INPUT_POST, "COUNTRY_CODE");
        $this->database = Config::getServerDb();

        $db = new DbCompanyLoader($this->database);
        $row = $db->select([" * "], tableName::SV_T_CONTACTS)
                ->filter("PHONE_NO = ? AND IS_ACTIVE = ?", [$phone, "Y"])
                ->fetchRow();

        if ($row) {
            unset($row["PASSWORD"]);
            $otp = $this->generateRandomOTP();
            $wp = new WhatsAppApi($country_code);
            $resp = $wp->send_otp($phone, $otp)->execute();

            $response["SUCCESS"] = 200;
            $response["MASSAGE"] = "OTP has been sent successfully";
            $row["OTP"] = $otp;
            $response["RS"] = $row;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "Phone number not registered";
        }
        echo json_encode($response);
    }

    public function forgot_password_send_email_api() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $email = filter_input(INPUT_POST, "EMAIL");
        $this->database = Config::getServerDb();

        $db = new DbCompanyLoader($this->database);
        $row = $db->select([" * "], tableName::SV_T_CONTACTS)
                ->filter("EMAIL = ? AND IS_ACTIVE = ?", [$email, "Y"])
                ->fetchRow();

        if ($row) {
            unset($row["PASSWORD"]);
            $otp = $this->generateRandomOTP();

            $to = $email;
            $subject = 'Password Reset OTP';
            $message = 'Your OTP for password reset is: <b>' . $otp . '</b>';

            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= 'From: Dulon ERP <support@dulonerp.com>' . "\r\n";

            if (@mail($to, $subject, $message, $headers)) {
                $response["SUCCESS"] = 200;
                $response["MASSAGE"] = "OTP has been sent successfully to your email";
                $row["OTP"] = $otp;
                $response["RS"] = $row;
            } else {
                $response["SUCCESS"] = -2;
                $response["MASSAGE"] = "Message could not be sent. Please try again later.";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "Email address not registered";
        }
        echo json_encode($response);
    }

    public function update_password_api() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $phone = filter_input(INPUT_POST, "PHONE_NO");
        $email = filter_input(INPUT_POST, "EMAIL");
        $password = filter_input(INPUT_POST, "PASSWORD");

        if (empty($password) || (empty($phone) && empty($email))) {
            $response["SUCCESS"] = -2;
            $response["MASSAGE"] = "Phone/Email and Password are required";
            echo json_encode($response);
            return;
        }

        $this->database = Config::getServerDb();
        $dbLoader = new DbCompanyLoader($this->database);

        if (!empty($phone)) {
            $row = $dbLoader->select(["ID"], tableName::SV_T_CONTACTS)->filter("PHONE_NO = ?", [$phone])->fetchRow();
        } else {
            $row = $dbLoader->select(["ID"], tableName::SV_T_CONTACTS)->filter("EMAIL = ?", [$email])->fetchRow();
        }

        if ($row) {
            $db = new DbCompanySave($this->database);
            $save = $db->set_table(tableName::SV_T_CONTACTS)
                    ->set_columns(["PASSWORD" => $password])
                    ->update(["ID" => $row["ID"]]);

            if ($save > 0) {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
            } else {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "Password updated or unchanged";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "User not found";
        }
        echo json_encode($response);
    }

    public function signup_form_submit_api() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $arr = filter_input_array(INPUT_POST);

        if (empty($arr["NAME"]) || empty($arr["PHONE_NO"]) || empty($arr["EMAIL"]) || empty($arr["PASSWORD"])) {
            $response["SUCCESS"] = -4;
            $response["MASSAGE"] = "NAME, PHONE_NO, EMAIL, and PASSWORD are required";
            echo json_encode($response);
            return;
        }

        $this->database = Config::getServerDb();
        $db = new DbCompanySave($this->database);

        $save = $db->set_table(tableName::SV_T_CONTACTS)->set_columns($arr)->insert();
        if ($save > 0) {
            $this->userLogIn($save);

            $db_loader = new DbCompanyLoader($this->database);
            $row = $db_loader->select([" * "], tableName::SV_T_CONTACTS)
                    ->where(["ID" => $save])
                    ->fetchRow();

            if ($row) {
                unset($row["PASSWORD"]);
                $response["SUCCESS"] = $save;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        }
        echo json_encode($response);
    }

    private function verifyFirebaseIdToken($idToken) {
        $projectId = "openlogic-bac23";
        $parts = explode(".", $idToken);
        if (count($parts) !== 3) {
            return false;
        }

        $headerJson = $this->base64UrlDecode($parts[0]);
        $payloadJson = $this->base64UrlDecode($parts[1]);
        $signature = $this->base64UrlDecode($parts[2]);

        if ($headerJson === false || $payloadJson === false || $signature === false) {
            return false;
        }

        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);
        if (!is_array($header) || !is_array($payload)) {
            return false;
        }

        if (!isset($header["alg"]) || $header["alg"] !== "RS256" || empty($header["kid"])) {
            return false;
        }

        $now = time();
        if (!isset($payload["aud"]) || $payload["aud"] !== $projectId) {
            return false;
        }
        if (!isset($payload["iss"]) || $payload["iss"] !== "https://securetoken.google.com/" . $projectId) {
            return false;
        }
        if (!isset($payload["exp"]) || intval($payload["exp"]) < $now) {
            return false;
        }
        if (!isset($payload["iat"]) || intval($payload["iat"]) > ($now + 300)) {
            return false;
        }

        $certs = $this->getFirebasePublicCerts();
        if (!isset($certs[$header["kid"]])) {
            return false;
        }

        $signedData = $parts[0] . "." . $parts[1];
        $verified = openssl_verify($signedData, $signature, $certs[$header["kid"]], OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            return false;
        }

        return $payload;
    }

    private function getFirebasePublicCerts() {
        Session::init();
        $cache = Session::getArr("FIREBASE_PUBLIC_CERTS_CACHE");
        if (is_array($cache) && isset($cache["EXPIRES_AT"]) && isset($cache["CERTS"]) && intval($cache["EXPIRES_AT"]) > time()) {
            return $cache["CERTS"];
        }

        $url = "https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com";
        $json = @file_get_contents($url);
        if ($json === false && function_exists("curl_init")) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            $json = curl_exec($ch);
            curl_close($ch);
        }

        $certs = json_decode($json, true);
        if (!is_array($certs)) {
            return array();
        }

        Session::setSession("FIREBASE_PUBLIC_CERTS_CACHE", array(
            "EXPIRES_AT" => time() + 3600,
            "CERTS" => $certs
        ));

        return $certs;
    }

    private function base64UrlDecode($value) {
        $value = strtr($value, "-_", "+/");
        $padding = strlen($value) % 4;
        if ($padding > 0) {
            $value .= str_repeat("=", 4 - $padding);
        }
        return base64_decode($value, true);
    }

    private function normalizePhoneNumber($phone) {
        return preg_replace("/[^0-9]/", "", $phone);
    }

}
