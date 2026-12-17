<?php

class upi_payment extends Controller {

    private $database = null;
    private $db_loader = null;
    private $db_save = null;
    private $userId = 0;

    public function index() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        if ($isAuth) {
            $this->database = $auth->getDatabase();
            $this->db_loader = new DbCompanyLoader($this->database);
            $rows = $this->db_loader->select([" * "], tableName::UPI_PAYMENT)->where(["IS_ACTIVE" => 1])->order("ID", "DESC")->fetchAll();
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

    public function get_pending_data() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        if ($isAuth) {
            $this->database = $auth->getDatabase();
            $this->db_loader = new DbCompanyLoader($this->database);
            $rows = $this->db_loader->select([" * "], tableName::UPI_PAYMENT)->where(["IS_ACTIVE" => 1, "RECONCILE_STATUS" => "PENDING"])->order("TXN_TIME", "DESC")->fetchAll();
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

    public function get_matched_data($invoice_id = 0) {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        if ($isAuth) {
            $invoice_id = intval($invoice_id);
            if ($invoice_id <= 0) {
                $get = filter_input_array(INPUT_GET);
                $post = filter_input_array(INPUT_POST);
                if (isset($get["invoice_id"])) {
                    $invoice_id = intval($get["invoice_id"]);
                } elseif (isset($get["INVOICE_ID"])) {
                    $invoice_id = intval($get["INVOICE_ID"]);
                } elseif (isset($post["invoice_id"])) {
                    $invoice_id = intval($post["invoice_id"]);
                } elseif (isset($post["INVOICE_ID"])) {
                    $invoice_id = intval($post["INVOICE_ID"]);
                }
            }

            if ($invoice_id > 0) {
                $this->database = $auth->getDatabase();
                $this->db_loader = new DbCompanyLoader($this->database);
                $rows = $this->db_loader->select([" * "], tableName::UPI_PAYMENT)
                        ->where(["IS_ACTIVE" => 1, "INVOICE_ID" => $invoice_id])
                        ->order("ID", "DESC")
                        ->fetchAll();
                if (is_array($rows) && count($rows) > 0) {
                    $response["SUCCESS"] = count($rows);
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $rows;
                } else {
                    $response["MASSAGE"] = "NO_MATCHED_DATA";
                }
            } else {
                $response["MASSAGE"] = "INVOICE_ID_REQUIRED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function submit_data() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        if ($isAuth) {
            $this->userId = $auth->getUid();
            $this->database = $auth->getDatabase();
            $this->db_save = new DbCompanySave($this->database);
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);

            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;
                $up = $this->db_save->set_table(tableName::UPI_PAYMENT)->set_columns($arr)->update(["ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $sv = $this->db_save->set_table(tableName::UPI_PAYMENT)->set_columns($arr)->insert();
                if ($sv > 0) {
                    $response["SUCCESS"] = $sv;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function remove_data($id) {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        if ($isAuth) {
            $this->userId = $auth->getUid();
            $this->database = $auth->getDatabase();
            $this->db_save = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr = array();
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $arr["IS_ACTIVE"] = 0;
                $up = $this->db_save->set_table(tableName::UPI_PAYMENT)->set_columns($arr)->update(["ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_REMOVED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
