<?php

class barcode extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        
    }

    public function get_item_list() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_BARCODE_PRINT)->where(["IS_ACTIVE" => 1])->order("ID", "DESC")->fetchAll();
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

    public function item_save_as() {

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
            $barcode_image = $arr["BARCODE_IMAGE"];
            unset($arr["BARCODE_IMAGE"]);

            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table(tableName::T_BARCODE_PRINT)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table(tableName::T_BARCODE_PRINT)->set_columns($arr)->insert();
                if ($save > 0) {
                    $array = array();
                    $array["ID"] = $save;
                    $array["COM_ID"] = $auth->getId();
                    $array["COL_NAME"] = "IMAGE";
                    $array["TABLE_NAME"] = tableName::T_BARCODE_PRINT;
                    $array["IMAGE"] = $barcode_image;

                    $iu = new Image_Upload($array);
                    $result = $iu->upload();

                    if (intval($result["STATUS"]) > 0) {
                        $db1 = new DbCompanySave($this->database);
                        $db1->set_table($array["TABLE_NAME"])->set_columns([$array["COL_NAME"] => $result["DATA"]])->update(["ID" => $array["ID"]]);
                    }

                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSETED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function remove_item($id) {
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
            $update = $db->set_table(tableName::T_BARCODE_PRINT)->set_columns($columns)->update(["ID" => $id]);
            if ($update > 0) {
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
