<?php

class invoice_config extends Controller {

    private $database = NULL;

    public function index() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if (Session::is_login()) {
            $this->database = Config::getDatabase();

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "INVOICE_CONFIG")->where(["IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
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
                $result = $db->set_table("INVOICE_CONFIG")->set_columns($arr)->update(["ID" => $id]);
            } else {
                $result = $db->set_table("INVOICE_CONFIG")->set_columns($arr)->insert();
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
            $row = $db->select([" * "], "INVOICE_CONFIG")->where(["ID" => $arr["ID"]])->fetchRow();
            
            $array = array();
            $array["ID"] = $row["UUID"];
            $array["COM_ID"] = 1;
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = "INVOICE_CONFIG";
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

}
