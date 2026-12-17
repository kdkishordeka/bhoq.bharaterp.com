<?php

class ledger_v1 extends Controller {

    private $database = null;
    private $userId = 1;

    public function getLedgerById($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->apiAuthenticate();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        
      //  $arr = filter_input_array(INPUT_POST);

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], "LEDGER_MASTER")
                    ->where(["ID" => $id])
                    ->fetchRow();

            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
