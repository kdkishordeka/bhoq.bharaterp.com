<?php

class client extends Controller {

    private $database = NULL;
    private $userId = 1;

    public function index() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid(); // Get current user ID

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

            // Count Query
            $db1 = new DbCompanyLoader($this->database);
            $query = $db1->select(["COUNT(ID) AS TOTAL"], "VIEW_COMPANY");



            $userSession = new Session();
            $userAuth = $userSession->setUserDetals($this->database, $this->userId);
            $access = $userAuth->getAccess();


            if (!$access == "ADMIN") {
                $query->filter("(SOLD_BY = ? OR CONSULTANT_ID = ?)", [$this->userId, $this->userId]);
            }

            if (!empty($searchValue)) {
                $query->filter("COMPANY_NAME LIKE ? OR PHONE_NO LIKE ?", ["$searchValue%", "$searchValue%"]);
            }

            $count = $query->fetchRow();

            // Data Query
            $db = new DbCompanyLoader($this->database);
            $queryData = $db->select([" * "], "VIEW_COMPANY");

            if (!$access == "ADMIN") {
                $queryData->filter("(SOLD_BY = ? OR CONSULTANT_ID = ?)", [$this->userId, $this->userId]);
            }

            if (!empty($searchValue)) {
                $queryData->filter("COMPANY_NAME LIKE ? OR PHONE_NO LIKE ?", ["$searchValue%", "$searchValue%"]);
            }

            $rows = $queryData->order("ID", "DESC")
                            ->limit($limit)
                            ->offset($offset)->fetchAll();

            $response = [
                "draw" => isset($arr["draw"]) ? (int) $arr["draw"] : 1,
                "recordsTotal" => $count["TOTAL"],
                "recordsFiltered" => $count["TOTAL"],
                "data" => $rows
            ];
        }

        echo json_encode($response);
    }

    public function all() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            $rows = [];
            $db = new DbCompanyLoader($this->database);
            if (Session::agent_access()) {
                $rows = $db->select([" * "], "COMPANY")
                        ->filter("(SOLD_BY = ? OR CONSULTANT_ID = ?)", [$this->userId, $this->userId])
                        ->fetchAll();
            } else {
                $rows = $db->select([" * "], "COMPANY")->fetchAll();
            }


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

    public function getById() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $arr = filter_input_array(INPUT_POST);

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], "COMPANY")
                    ->where(["UUID" => $arr["UUID"]])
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

    public function create() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);

            $arr["REGISTER_ON"] = Dates::get_current_millis() * 1000;
            $arr["PARTNER_ID"] = $this->userId;
            $arr["SOLD_BY"] = $this->userId;
            $arr["CONSULTANT_ID"] = $this->userId;

            $db = new DbCompanySave($this->database);
            $up = $db->set_table("COMPANY")->set_columns($arr)->insert();

            if ($up > 0) {



                $db111 = new DbCompanyLoader($this->database);
                $row = $db111->select([" * "], "COMPANY")
                        ->where(["ID" => $up])
                        ->fetchRow();

                $response["SUCCESS"] = $up;
                $response["RS"] = $row;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function create_ticket() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);

            $id = isset($arr["ID"]) ? $arr["ID"] : 0;
            unset($arr["ID"]);

            $db = new DbCompanySave($this->database);

            if ($id > 0) {
                $arr["UPDATE_BY"] = $this->userId;
                $arr["UPDATE_ON"] = time();
                $up = $db->set_table(tableName::T_LEAD_ACTIVITY)->set_columns($arr)->update(["ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {


                $arr["CREATE_BY"] = $this->userId;
                $arr["CREATE_ON"] = time();
                $sv = $db->set_table(tableName::T_LEAD_ACTIVITY)->set_columns($arr)->insert();
                if ($sv > 0) {
                    $response["SUCCESS"] = $sv;
                    $response["MASSAGE"] = "TXN_CREATED";
                }
            }
            echo json_encode($response);
        }
    }

    public function load_ticket_by_company($company_id) {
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
            $rows = $db->select([" * "], tableName::SV_VIEW_TICKETS)->where(["COMPANY_ID" => $company_id])->order("ID", "DESC")->fetchAll();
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

    public function load_close_ticket($company_id) {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $db = new Db_Loader();
        $rows = $db->select(["*"], tableName::T_LEAD_ACTIVITY)->filter("( COMPANY_ID =? AND DONE_ON != ? AND IS_ACTIVE = ?  ", [$company_id, 0, 0]);
        if (count($rows) > 0) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        } else {
            $response["SUCCESS"] = 0;
            $response["MASSAGE"] = "No records found";
        }

        echo json_encode($response);
    }

    public function close_ticket() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $arr = filter_input_array(INPUT_POST);
        if ($isAuth) {



            $id = $arr["ID"];
            unset($arr["ID"]);



            $dbx = new DbCompanyLoader($this->database);
            $xdata = $dbx->select(["*"], "TICKETS_AND_ACTIVITY")
                    ->filter("ID = ? ", [$id])
                    ->fetchRow();

            $arr["STATUS"] = 1;
            $arr["IS_DONE"] = "Y";
            $arr["UPDATE_ON"] = time();
            $arr["UPDATE_BY"] = $this->userId;
            $arr["ACTIVITY_DURATION"] = round(($xdata["DUE_DATE"] - $xdata["END_TIME"]) / 60);
            $arr["COMPLETED_ON"] = $arr["END_TIME"];

            $db = new DbCompanySave($this->database);
            $update = $db->set_table("TICKETS_AND_ACTIVITY")->set_columns($arr)->update(["ID" => $id]);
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

    public function create_invoices() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $arr["INV_DATE"] = strtotime($arr["INV_DATE"]);
            $arr["DATE_FROM"] = strtotime($arr["DATE_FROM"]);
            $arr["DATE_TO"] = strtotime($arr["DATE_TO"]);
            $db = new DbCompanySave($this->database);

            if ($id > 0) {
                $up = $db->set_table("INVOICES")->set_columns($arr)->update(["ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $sv = $db->set_table("INVOICES")->set_columns($arr)->insert();
                if ($sv > 0) {
                    $response["SUCCESS"] = $sv;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            }
            echo json_encode($response);
        }
    }

    public function load_invoice_by_company1($company_id) {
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
            $rows = $db->select([" * "], "VIEW_INVOICES")->filter("COMPANY_ID = ? ", [$company_id])->order("ID", "DESC")->limit(10)->fetchAll();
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

    public function load_invoice_by_company($company_id) {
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
            $rows = $db->select([" * "], "INV_VOUCHER_MASTER")->filter("CLIENT_ID = ? ", [$company_id])->order("ID", "DESC")->limit(10)->fetchAll();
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

    public function update_company() {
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
            if ($id > 0) {
                $db = new DbCompanySave($this->database);
                $up = $db->set_table("COMPANY")->set_columns($arr)->update(["ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update_valid_till() {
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

            $update = $db->set_table(tableName::T_COMPANY)->set_columns($arr)->update(["ID" => $id]);
            if ($update > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    function yearly_forecasting($y) {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = [
            "SUCCESS" => 0,
            "RS" => [],
            "MESSAGE" => "TXN_FAILED"
        ];
        $db = new DbCompanyLoader($this->database);
        $currentYear = (int) $y;
        $currentYear = 2025; // Hard-coded for testing
        $list = [];
        $results = [];

        if ($isAuth) {
            for ($i = 0; $i < 12; $i++) {
                $month = (($i + 4 - 1) % 12) + 1;
                $year = ($month < 4) ? $currentYear + 1 : $currentYear;

                $lastDay = date("t", mktime(0, 0, 0, $month, 1, $year));
                $monthName = date("F", mktime(0, 0, 0, $month, 1, $year));

                $firstSecondTimestamp = mktime(0, 0, 0, $month, 1, $year) * 1000;
                $lastSecondTimestamp = mktime(23, 59, 59, $month, $lastDay, $year) * 1000;

                // The database query is commented out. When ready, uncomment:
                // $list = $db->select(["COUNT(ID) AS TOTAL, SUM(RENEWAL) AS RENEWAL"], tableName::T_COMPANY)
                //     ->filter("(VALID_TILL >= ? AND VALID_TILL <= ?)", [$firstSecondTimestamp, $lastSecondTimestamp])
                //     ->fetchRow();

                $list["I"] = $i;
                $list["MAX"] = $lastSecondTimestamp;
                $list["MIN"] = $firstSecondTimestamp;
                $list["MONTH"] = $monthName;

                $results[] = $list;
            }

            $response["SUCCESS"] = 1;
            $response["RS"] = $results;
            $response["MESSAGE"] = "TXN_SUCCESS";
        } else {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
        }

        return $response;
    }

}
