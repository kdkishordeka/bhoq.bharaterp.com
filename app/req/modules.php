<?php

class modules extends Controller {

    private $database = NULL;
    private $userId = 1;

    public function index() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if (Session::is_login()) {
            $this->database = Config::getDatabase();

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "MODULES")->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        }
        echo json_encode($response);
    }

    public function lists() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "MODULES")->where(["IS_ACTIVE" => 1])->fetchAll();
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
            $this->database = Config::getDatabase();
            $arr = filter_input_array(INPUT_POST);
            $id = intval($arr["ID"]);
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);

            if ($id > 0) {
                $result = $db->set_table("MODULES")->set_columns($arr)->update(["ID" => $id]);
            } else {
                $result = $db->set_table("MODULES")->set_columns($arr)->insert();
            }

            if ($result > 0) {
                $response["SUCCESS"] = $result;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function image() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = Config::getGlobalDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], "MODULES")->where(["ID" => $arr["ID"]])->fetchRow();

            $array = array();
            $array["ID"] = $row["UUID"];
            $array["COM_ID"] = 1;
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = "MODULES";
            $array["IMAGE"] = $arr['image'];
            $iu = new Image_Upload($array);
            $result = $iu->upload_global();
            if (intval($result["STATUS"]) > 0) {
                $db = new DbCompanySave($this->database);
                $ok = $db->set_table($array["TABLE_NAME"])->set_columns([$array["COL_NAME"] => $result["DATA"]])->update(["ID" => $arr["ID"]]);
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

    public function update_status() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $arr["UPDATE_ON"] = Dates::get_current_millis();
            $arr["UPDATE_BY"] = $this->userId;
            $db = new DbCompanySave($this->database);
            $update = $db->set_table("MODULES")->set_columns($arr)->update(["ID" => $id]);
            if ($update > 0) {
                Session::init();
                $db = new DbCompanyLoader($this->database);
                $rows = $db->select([" * "], "MODULES")->where(["IS_ACTIVE" => 1])->fetchAll();
                Session::setSession(Session::APP_MODULES, $rows);
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
