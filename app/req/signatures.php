<?php

class signatures extends Controller {

    private $database = null;
    private $userId = 1;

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
            $rows = $db->select([" * "], "COMPANY_STAMP")->fetchAll();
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

    public function form_submit() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $arr = filter_input_array(INPUT_POST);

        if ($isAuth) {
            $db = new DbCompanySave($this->database);
            $id = $arr["ID"];
            unset($arr["ID"]);
            if ($id > 0) {
                $arr["UPDATE_ON"] = time();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table("COMPANY_STAMP")->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = time();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table("COMPANY_STAMP")->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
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
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $array = array();
            $array["ID"] = $_POST["ID"];
            $array["COM_ID"] = $auth->getId();
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = "COMPANY_STAMP";
            $array["IMAGE"] = $_POST['image'];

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

    public function deactivate($id) {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table("COMPANY_STAMP")->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function activate($id) {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table("COMPANY_STAMP")->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function defaultx() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $arr = filter_input_array(INPUT_POST);

        if ($isAuth) {
            $db = new DbCompanySave($this->database);
            $id = $arr["ID"];
            unset($arr["ID"]);


            $db = new DbCompanyLoader($this->database);
            $bankdata = $db->select([" * "], "COMPANY_STAMP")->where(["ID" => $id])->fetchRow();

            $db1 = new DbCompanySave($this->database);
            $update1 = $db1->set_table("COMPANY_STAMP")->set_columns(["IS_DEFAULT" => 0])->update_all();

            if ($bankdata["NAME"]) {
                $db = new DbCompanySave($this->database);
                $result = $db->set_table("SYSTEM_SETTINGS")->set_columns(["SETTING_VALUE" => $bankdata["NAME"]])->update(["SETTING_KEY" => "COMPANY_STAMP"]);
            }


            if ($id > 0) {
                $arr["UPDATE_ON"] = time();
                $arr["UPDATE_BY"] = $this->userId;
                $arr["IS_DEFAULT"] = 1;
                $update = $db->set_table("COMPANY_STAMP")->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $db = new DbCompanyLoader($this->database);
                    $rows = $db->select([" * "], "SYSTEM_SETTINGS")->fetchAll();
                    Session::setSession(Session::SYSTEM_SETTINGS, $rows);

                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
