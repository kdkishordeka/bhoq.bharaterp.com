<?php

class invoice_setting extends Controller {

    private $database = null;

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
            $rows = $db->select([" * "], "INVOICE_SETTINGS")->fetchAll();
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
                $result = $db->set_table("INVOICE_SETTINGS")->set_columns($arr)->update(["SETTING_KEY" => $key]);
            }

            if ($result > 0) {
                
                $db = new DbCompanyLoader($this->database);
                $rows = $db->select([" * "], "INVOICE_SETTINGS")->fetchAll();
                Session::setSession(Session::INVOICE_SETTINGS, $rows);
                
                $response["SUCCESS"] = $result;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }
    
    

}
