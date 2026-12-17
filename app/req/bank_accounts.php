<?php

class bank_accounts extends Controller {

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
            $rows = $db->select([" * "], "BANK_DETAILS")->fetchAll();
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

    public function save() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanySave($this->database);
            $id = $arr["ID"];
            unset($arr["ID"]);
            if ($id > 0) {
                $arr["UPDATE_ON"] = time();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table("BANK_DETAILS")->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = time();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table("BANK_DETAILS")->set_columns($arr)->insert();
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

    public function default_account() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanySave($this->database);
            $id = $arr["ID"];
            unset($arr["ID"]);


            $db = new DbCompanyLoader($this->database);
            $bankdata = $db->select([" * "], "BANK_DETAILS")->where(["ID" => $id])->fetchRow();

            $db1 = new DbCompanySave($this->database);
            $db1->set_table("BANK_DETAILS")->set_columns(["IS_DEFAULT" => 0])->update_all();

            if ($bankdata["BANK_NAME"]) {
                $db = new DbCompanySave($this->database);
                $result = $db->set_table("INVOICE_SETTINGS")->set_columns(["SETTING_VALUE" => $bankdata["BANK_NAME"]])->update(["SETTING_KEY" => "BANK_NAME"]);
            }
            if ($bankdata["ACCOUNT_HOLDER_NAME"]) {
                $db = new DbCompanySave($this->database);
                $result = $db->set_table("INVOICE_SETTINGS")->set_columns(["SETTING_VALUE" => $bankdata["ACCOUNT_HOLDER_NAME"]])->update(["SETTING_KEY" => "ACCOUNT_HOLDER_NAME"]);
            }
            if ($bankdata["ACCOUNT_NUMBER"]) {
                $db = new DbCompanySave($this->database);
                $result = $db->set_table("INVOICE_SETTINGS")->set_columns(["SETTING_VALUE" => $bankdata["ACCOUNT_NUMBER"]])->update(["SETTING_KEY" => "ACCOUNT_NUMBER"]);
            }
            if ($bankdata["IFSC_CODE"]) {
                $db = new DbCompanySave($this->database);
                $result = $db->set_table("INVOICE_SETTINGS")->set_columns(["SETTING_VALUE" => $bankdata["IFSC_CODE"]])->update(["SETTING_KEY" => "IFSC_CODE"]);
            }
            if ($bankdata["SWIFT_CODE"]) {
                $db = new DbCompanySave($this->database);
                $result = $db->set_table("INVOICE_SETTINGS")->set_columns(["SETTING_VALUE" => $bankdata["SWIFT_CODE"]])->update(["SETTING_KEY" => "SWIFT_CODE"]);
            }
            if ($bankdata["BRANCH_NAME"]) {
                $db = new DbCompanySave($this->database);
                $result = $db->set_table("INVOICE_SETTINGS")->set_columns(["SETTING_VALUE" => $bankdata["BRANCH_NAME"]])->update(["SETTING_KEY" => "BRANCH_NAME"]);
            }
            if ($bankdata["ACCOUNT_TYPE"]) {
                $db = new DbCompanySave($this->database);
                $result = $db->set_table("INVOICE_SETTINGS")->set_columns(["SETTING_VALUE" => $bankdata["ACCOUNT_TYPE"]])->update(["SETTING_KEY" => "ACCOUNT_TYPE"]);
            }
            $db = new DbCompanySave($this->database);
            $result = $db->set_table("INVOICE_SETTINGS")->set_columns(["SETTING_VALUE" => $bankdata["UPI_ID"]])->update(["SETTING_KEY" => "UPI_ID"]);


            if ($id > 0) {
                $arr["UPDATE_ON"] = time();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table("BANK_DETAILS")->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {



                    $db = new DbCompanyLoader($this->database);
                    $rows = $db->select([" * "], "INVOICE_SETTINGS")->fetchAll();
                    Session::setSession(Session::INVOICE_SETTINGS, $rows);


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
