<?php

class customers extends Controller {

    private $database = null;
    private $userId = 1;

    /**
     * Initializes the controller and authenticates the request.
     */
    private function initialize() {
        Session::apiHeader();
        $auth = new OpenAuth();

        if ($auth->authCompany()) {
            $this->database = $auth->getDatabase();
            $this->userId = $auth->getUid();
            return true;
        }

        echo json_encode(array(
            "SUCCESS" => -1,
            "MESSAGE" => "UNAUTHORIZED",
            "SUB_MESSAGE" => "Authentication failed."
        ));
        return false;
    }

    /**
     * Handles server-side processing requests from DataTables.
     * POST /api/customers/index
     */
    public function index() {

        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $this->isAdmin = Session::isAdmin(); // true if admin


        $response = [
            "draw" => 1,
            "recordsTotal" => 0,
            "recordsFiltered" => 0,
            "data" => []
        ];

        if ($isAuth) {
            $jsonData = file_get_contents("php://input");
            $arr = json_decode($jsonData, true);

            $limit = isset($arr["length"]) ? max(1, (int) $arr["length"]) : 25;
            $offset = isset($arr["start"]) ? max(0, (int) $arr["start"]) : 0;
            $searchValue = isset($arr["search"]["value"]) ? trim($arr["search"]["value"]) : "";

            // Build base filters
            $filters = [];
            $params = [];

            $userSession = new Session();
            $userAuth = $userSession->setUserDetals($this->database, $this->userId);


            if (!empty($searchValue)) {
                $filters[] = "(FULL_NAME LIKE ? OR MOBILE_NUMBER  LIKE ?)";
                $params[] = "$searchValue%";
                $params[] = "$searchValue%";
            }

            $whereClause = implode(" AND ", $filters);

            // COUNT
            $db1 = new DbCompanyLoader($this->database);
            $query = $db1->select(["COUNT(ID) AS TOTAL"], "CUSTOMERS");
            if (!empty($whereClause)) {
                $query->filter($whereClause, $params);
            }
            $count = $query->fetchRow();

            // DATA
            $db2 = new DbCompanyLoader($this->database);
            $queryData = $db2->select(["*"], "CUSTOMERS");
            if (!empty($whereClause)) {
                $queryData->filter($whereClause, $params);
            }
            $rows = $queryData->order("ID", "DESC")
                    ->limit($limit)
                    ->offset($offset)
                    ->fetchAll();

            $response = [
                "draw" => isset($arr["draw"]) ? (int) $arr["draw"] : 1,
                "recordsTotal" => $count["TOTAL"],
                "recordsFiltered" => $count["TOTAL"],
                "data" => $rows
            ];
        }

        echo json_encode($response);
    }

    /**
     * GET /api/customers/getById/{id}
     */
    public function get_by_phone($id) {
        if (!$this->initialize())
            return;

        $response = array("SUCCESS" => 0, "RS" => null);

        if ($id > 0) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select(array("*"), "CUSTOMERS")
                    ->where(array("MOBILE_NUMBER" => $id))
                    ->fetchRow();

            if ($row) {
                $response["SUCCESS"] = 1;
                $response["RS"] = $row;
            }
        }

        echo json_encode($response);
    }

    /**
     * GET /api/customers/getById/{id}
     */
    public function getById($id = 0) {
        if (!$this->initialize())
            return;

        $id = intval($id);
        $response = array("SUCCESS" => 0, "RS" => null);

        if ($id > 0) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select(array("*"), "CUSTOMERS")
                    ->where(array("ID" => $id))
                    ->fetchRow();

            if ($row) {
                $response["SUCCESS"] = 1;
                $response["RS"] = $row;
            }
        }

        echo json_encode($response);
    }

    /**
     * POST /api/customers/save
     */
    public function save() {
        if (!$this->initialize())
            return;

        $response = array(
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "SUB_MESSAGE" => "An unknown error occurred."
        );

        // Accept JSON or form-data
        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr) || empty($arr)) {
            $arr = json_decode(file_get_contents("php://input"), true);
            if (!is_array($arr))
                $arr = array();
        }

        $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;

        $arr['VIP'] = isset($arr['VIP']) ? 1 : 0;
        $arr['BLACKLISTED'] = isset($arr['BLACKLISTED']) ? 1 : 0;

        $mobile = isset($arr["MOBILE_NUMBER"]) ? trim($arr["MOBILE_NUMBER"]) : "";
        $email = isset($arr["EMAIL"]) ? trim($arr["EMAIL"]) : "";

        $dbLoader = new DbCompanyLoader($this->database);

        // Check duplicate mobile
        if ($mobile !== "") {
            $queryMobile = $dbLoader->select(array("ID"), "CUSTOMERS")
                    ->where(array("MOBILE_NUMBER" => $mobile));
            if ($id > 0)
                $queryMobile->filter("ID != ?", array($id));

            if ($queryMobile->fetchRow()) {
                $response["SUB_MESSAGE"] = "This mobile number is already registered.";
                echo json_encode($response);
                return;
            }
        }

        // Check duplicate email
        if ($email !== "") {
            $queryEmail = $dbLoader->select(array("ID"), "CUSTOMERS")
                    ->where(array("EMAIL" => $email));
            if ($id > 0)
                $queryEmail->filter("ID != ?", array($id));

            if ($queryEmail->fetchRow()) {
                $response["SUB_MESSAGE"] = "This email address is already registered.";
                echo json_encode($response);
                return;
            }
        }

        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("CUSTOMERS")->set_columns($arr);

        if ($id > 0) {
            // Update
            if ($dbSave->update(array("ID" => $id))) {
                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Updated";
                $response["SUB_MESSAGE"] = "Customer details updated successfully.";
            }
        } else {
            // Insert
            unset($arr["ID"]);
            $dbSave->set_columns($arr);
            $newId = $dbSave->insert();

            if ($newId) {
                $response["SUCCESS"] = $newId;
                $response["MESSAGE"] = "Created";
                $response["SUB_MESSAGE"] = "New customer added successfully.";
            }
        }

        echo json_encode($response);
    }

    /**
     * POST /api/customers/delete/{id}
     */
    public function delete($id = 0) {
        if (!$this->initialize())
            return;

        $id = intval($id);
        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED");

        if ($id > 0) {
            $db = new DbCompanySave($this->database);
            $deleted = $db->set_table("CUSTOMERS")->delete(array("ID" => $id));

            if ($deleted) {
                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Customer Deleted";
            }
        } else {
            $response["MESSAGE"] = "Invalid ID provided.";
        }

        echo json_encode($response);
    }

    public function get_id($id) {

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select(["*"], "CUSTOMERS")
                    ->where(["ID" => $id])
                    ->fetchRow();

            if (!$row) {
                $response["RS"] = "CUSTOMERS ID $id not found.";
            } else {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        }

        echo json_encode($response);
    }

    public function load_customers() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if (!$isAuth) {
            $response["MASSAGE"] = "USER_NOT_LOGGED_IN";
            echo json_encode($response);
            return;
        }
        $db = new DbCompanyLoader($this->database);


        $rows = $db->select(["*"], "CUSTOMERS")
                ->where(["IS_ACTIVE" => 1])
                ->fetchAll();

        if (count($rows) > 0) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        }
        echo json_encode($response);
    }

}
