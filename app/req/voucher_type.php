<?php

class voucher_type extends Controller {

    private $database = NULL;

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
            $rows = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)->fetchAll();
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

    public function get_new_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $default_list = tableName::DEFAULT_INV_VOUCHER_TYPES;
            foreach ($default_list as $default) {
                $db = new DbCompanyLoader($this->database);
                $row = $db->select([" ID "], tableName::T_INV_VOUCHER_TYPES)->filter("ID = ? AND IS_ACTIVE = ?", [$default["ID"], 1])->fetchRow();
                if ($row) {
                    $response["SUCCESS"] += 1;
                } else {
                    $db1 = new DbCompanySave($this->database);
                    $save = $db1->set_table(tableName::T_INV_VOUCHER_TYPES)->set_columns($default)->insert();
                    if ($save > 0) {
                        $response["SUCCESS"] += 1;
                    }
                }
            }
            $response["MASSAGE"] = "TXN_SUCCESS";
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function set_default_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $id = filter_input(INPUT_POST, "ID");
            $voucher = voucherGroup::getDataById($id);
            if ($voucher) {
                unset($voucher["ID"]);
                $db = new DbCompanySave($this->database);
                $update = $db->set_table(tableName::T_INV_VOUCHER_TYPES)->set_columns($voucher)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $update;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INV_VOUCHER_TYPES)->set_columns($arr)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $up;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

}
