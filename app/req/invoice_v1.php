<?php

class invoice_v1 extends Controller {

    private $database = NULL;
    private $userId = 1;
    
    public function index() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $auth = new OpenAuth();
        $isAuth = $auth->apiAuthenticate();
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "INVOICES")->limit(200)->fetchAll();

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
        $isAuth = $auth->apiAuthenticate();
        $this->database = $auth->getDatabase();
        $this->uuid = $auth->getUUID();

        $response = [
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "SUB_MESSAGE" => "",
            "RS" => []
        ];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            $response["SUB_MESSAGE"] = "Authentication failed. Unauthorized access.";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        
        if (empty($arr["UUID"])) {
            $response["SUB_MESSAGE"] = "UUID is required.";
            $arr["UUID"] = "";
        }

        $uuid = $arr["UUID"];
        unset($arr["ID"]); // Ensure we don't accidentally insert an auto-increment ID

        $db_loader = new DbCompanyLoader($this->database);
        $existingCompany = $db_loader->select(["*"], "INVOICES")
                ->where(["UUID" => $uuid])
                ->fetchRow();

        $db_save = new DbCompanySave($this->database);

        if (!empty($existingCompany) && isset($existingCompany["ID"]) && $existingCompany["ID"] > 0) {
            $updateResult = $db_save->set_table("INVOICES")->set_columns($arr)->update(["UUID" => $uuid]);

            if ($updateResult > 0) {
                $updatedRow = $db_loader->select(["*"], "INVOICES")
                        ->where(["UUID" => $uuid])
                        ->fetchRow();

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "TXN_UPDATED";
                $response["SUB_MESSAGE"] = "Company record updated successfully.";
                $response["RS"] = $updatedRow;
            } else {
                $response["SUB_MESSAGE"] = "No changes made to the existing Ticket record.";
            }
        } else {
            $insertResult = $db_save->set_table("INVOICES")->set_columns($arr)->insert();

            if ($insertResult > 0) {
                $newRow = $db_loader->select(["*"], "INVOICES")
                        ->where(["ID" => $insertResult])
                        ->fetchRow();

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "TXN_INSERTED";
                $response["SUB_MESSAGE"] = "New Ticket record inserted successfully.";
                $response["RS"] = $newRow;
            } else {
                $response["SUB_MESSAGE"] = "Failed to insert new Ticket record.";
            }
        }

        echo json_encode($response);
    }

}
