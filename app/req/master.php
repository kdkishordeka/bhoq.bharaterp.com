<?php

class master extends Controller {

    private $database = NULL;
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
            $rows = $db->select([" * "], "TYPE_LIST")->where(["IS_ACTIVE" => 1])->fetchAll();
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

    public function index_by_id($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            
            $dbU = new DbCompanyLoader($this->database);
            $master = $dbU->select([" * "], "TYPE_LIST")->where(["UUID" => $id])->fetchRow();
            
            
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "TYPE_LIST")->where(["TYPE_GROUP" => $master["TYPE_NAME"]])->fetchAll();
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

    public function create() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $arr["IS_ACTIVE"] = 1;
            $id = $arr["ID"];
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $update = $db->set_table("TYPE_LIST")->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $save = $db->set_table("TYPE_LIST")->set_columns($arr)->insert();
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

}
