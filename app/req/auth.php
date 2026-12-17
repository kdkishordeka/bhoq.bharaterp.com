<?php

class auth extends Controller {

    private $database = null;
    private $user_id = 0;
    private $auth_key = 0;

    public function index() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = Config::getServerDb();
        $company_id = $auth->getId();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::SV_T_AUTH_LIST)->where(["COMPANY_ID" => $company_id])->fetchAll();
            if (count($rows) > 0) {
                $response = array();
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

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = Config::getServerDb();
        $company_id = $auth->getId();
        $this->user_id = $auth->getUid();
        $this->auth_key = $auth->getApiKey();
        $columns = filter_input_array(INPUT_POST);
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $db = new DbCompanySave($this->database);
            $columns["CREATE_ON"] = time();
            $columns["CREATE_BY"] = $this->user_id;
            $columns["COMPANY_ID"] = $company_id;
            $save = $db->set_table(tableName::SV_T_AUTH_LIST)->set_columns($columns)->insert();
            if ($save > 0) {
                $db_loader = new DbCompanyLoader($this->database);
                $rs = $db_loader->select([" * "], tableName::SV_T_AUTH_LIST)
                        ->where(["ID" => $save])
                        ->fetchRow();
                $this->UpdateAuth($save);

                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rs;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function UpdateAuth($id) {
        $db = new DbCompanyLoader($this->database);
        $row = $db->select([" UUID, APP_KEY, AUTH_KEY "], tableName::SV_T_AUTH_LIST)->where(["ID" => $id])->fetchRow();
        if ($row) {
            if ($row["APP_KEY"] == "" && $row["AUTH_KEY"] == "") {
                $auth = OpenAuth::generateSecretKey(12);
                $jwt = new JWT($auth);
                $headers = array('typ' => 'JWT', 'alg' => 'HS256');
                $payload = array(
                    "mid" => $row["UUID"],
                    "iss" => site_link,
                    "iat" => time(),
                    'data' => $row
                );
                $gnrt = $jwt->generateJWT($headers, $payload);
                $db1 = new DbCompanySave($this->database);
                $db1->set_table(tableName::SV_T_AUTH_LIST)->set_columns(["APP_KEY" => $gnrt, "AUTH_KEY" => $auth])->update(["ID" => $id]);
            }
        }
    }

}
