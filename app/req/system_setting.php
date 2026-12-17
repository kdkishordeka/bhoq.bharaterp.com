<?php

class system_setting extends Controller {

    private $database = null;
    private $user_id = 0;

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
            $rows = $db->select([" * "], "SYSTEM_SETTINGS")->fetchAll();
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

    public function submit_system_setting_form() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->user_id = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["SYSTEM_SETTINGS_ID"];
            unset($arr["SYSTEM_SETTINGS_ID"]);
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_BY"] = $this->user_id;
                $arr["UPDATE_ON"] = time();
                $up = $db->set_table(tableName::T_SYSTEM_SETTINGS)->set_columns($arr)->update(["SYSTEM_SETTINGS_ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $sv = $db->set_table(tableName::T_SYSTEM_SETTINGS)->set_columns($arr)->insert();
                if ($sv > 0) {
                    $response["SUCCESS"] = $sv;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_config() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $result = 0;
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $this->database = Config::getDatabase();
            $arr = filter_input_array(INPUT_POST);
            $key = $arr["SETTING_KEY"];
            $value = $arr["SETTING_VALUE"];
            unset($arr["SETTING_KEY"]);

            $db = new DbCompanySave($this->database);

            if (strlen($key) > 0) {
                $result = $db->set_table("SYSTEM_SETTINGS")->set_columns($arr)->update(["SETTING_KEY" => $key]);
            }

            if ($result > 0) {
                $this->update_system_setting();

                $response["SUCCESS"] = $result;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function company_logo() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $array = array();
            $array["ID"] = time();
            $array["COM_ID"] = $auth->getId();
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = "COMPANY_LOGO";
            $array["IMAGE"] = filter_input(INPUT_POST, "IMAGE");


            $iu = new Image_Upload($array);
            $result = $iu->upload();
            if (intval($result["STATUS"]) > 0) {
                $db = new DbCompanySave($this->database);
                $ok = $db->set_table("SYSTEM_SETTINGS")->set_columns(["SETTING_VALUE" => $result["DATA"]])->update(["SETTING_KEY" => "COMPANY_LOGO"]);
                if ($ok > 0) {
                    $this->update_system_setting();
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

    public function company_watermark() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $array = array();
            $array["ID"] = time();
            $array["COM_ID"] = $auth->getId();
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = "COMPANY_WATERMARK";
            $array["IMAGE"] = filter_input(INPUT_POST, "IMAGE");


            $iu = new Image_Upload($array);
            $result = $iu->upload();
            if (intval($result["STATUS"]) > 0) {
                $db = new DbCompanySave($this->database);
                $ok = $db->set_table("SYSTEM_SETTINGS")->set_columns(["SETTING_VALUE" => $result["DATA"]])->update(["SETTING_KEY" => "COMPANY_WATERMARK"]);
                if ($ok > 0) {
                    $this->update_system_setting();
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

    private function update_system_setting() {
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select([" * "], "SYSTEM_SETTINGS")->fetchAll();
        if (count($rows) > 0) {
            Session::init();
            Session::setSession(Session::SYSTEM_SETTINGS, $rows);
        }
    }

}
