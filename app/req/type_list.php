<?php

class type_list extends Controller {

    private $database = NULL;
    private $userId = 1;

    public function index() {
        
    }

    public function load_type_master($type_group) {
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
            $rows = $db->select([" * "], "TYPE_LIST")
                    ->where(["TYPE_GROUP" => $type_group, "IS_ACTIVE" => 1])
                    ->order("ID", "DESC")
                    ->fetchAll();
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

    public function submit_form() {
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
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table("TYPE_LIST")->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table("TYPE_LIST")->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
            Session::init();
            $db1 = new DbCompanyLoader($this->database);
            $rows = $db1->select([" * "], "TYPE_LIST")->where(["IS_ACTIVE" => 1])->fetchAll();
            Session::setSession(Session::TYPE_LIST, $rows);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
