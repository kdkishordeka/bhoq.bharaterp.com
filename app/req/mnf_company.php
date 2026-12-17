<?php

class mnf_company extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        
    }

    public function get_item_list() {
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
            $rows = $db->select([" * "], tableName::T_INVENTORY_MNF_COMPANY)->order("ID", "DESC")->fetchAll();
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

    public function submit_mnf_form() {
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
                $update = $db->set_table(tableName::T_INVENTORY_MNF_COMPANY)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table(tableName::T_INVENTORY_MNF_COMPANY)->set_columns($arr)->insert();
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

    public function deactivate($id) {
        Session::apiHeader();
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
            $up = $db->set_table(tableName::T_INVENTORY_MNF_COMPANY)->set_columns($columns)->update(["ID" => $id]);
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
        Session::apiHeader();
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
            $up = $db->set_table(tableName::T_INVENTORY_MNF_COMPANY)->set_columns($columns)->update(["ID" => $id]);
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

}
