<?php

class user extends Controller {

    public function index() {
        if (Session::is_login()) {
            $this->load("user/userlist");
        } else {
            $this->load("user/signin");
        }
    }

    public function signin() {
        if (!Session::is_login()) {
            $this->load("/user/signin");
        } else {
            header("Location: /");
            exit();
        }
    }

    public function signinxxx() {
        if (!Session::is_login()) {
            $this->load("/user/signin");
        } else {
            header("Location: /");
            exit();
        }
    }

    public function signup() {
        if (!Session::is_login()) {
            $this->load("/company/registration/signup");
        } else {
            header("Location: /");
            exit();
        }
    }

    public function otp_verification() {
        $data = Session::getArr(Session::SIGNIN_OTP_STATUS);
        if ($data) {
            $this->load_data("user/otp_verification", ["ID" => $data["ID"], "PHONE_NO" => $data["PHONE"]]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function signout() {
        Session::init();
        Session::remove(Session::USER_DETAIL);
        Session::remove(Session::COMPANY_DETAIL);
        session_destroy(); // Destroy the session
        header("Location: /user/signin"); // Redirect to sign-in page
        exit(); // Ensure no further code is executed
    }

    public function permission($uuid) {
        Session::apiHeader();
        if (Session::is_login()) {
            if (Session::isAdmin()) {
                $db = new DbCompanyLoader(Config::getDatabase());
                $user = $db->select(['ID', 'CONTACT_ID', 'NAME', 'DESIGNATION', 'PHONE', 'EMAIL'], tableName::T_USERS)->where(["UUID" => $uuid])->fetchRow();
                $this->load_data("user/permission", ["ROW" => $user]);
            } else {
                header("Location: /");
                exit();
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function forgot_password() {
        if (!Session::is_login()) {
            $this->load("/user/forgot_password");
        } else {
            header("Location: /");
            exit();
        }
    }

    public function forgot_password_verify() {
        $data = Session::getArr("FORGOT_PASSWORD_OTP_STATUS");
        if ($data) {
            $this->load_data("/user/forgot_password_verify", ["ID" => $data["ID"], "PHONE_NO" => $data["PHONE"], "COUNTRY_CODE" => $data["COUNTRY_CODE"] ? $data["COUNTRY_CODE"] : ""]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function reset_password() {
        $data = Session::getArr("FORGOT_PASSWORD_OTP_STATUS");
        if ($data && isset($data["VERIFIED"]) && $data["VERIFIED"] === true) {
            $this->load_data("/user/reset_password", ["ID" => $data["ID"], "PHONE_NO" => $data["PHONE"]]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function printer() {
        if (Session::is_login()) {
            $this->load("settings/user/printer");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
