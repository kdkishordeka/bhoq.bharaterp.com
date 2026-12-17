<?php

class customer extends Controller {

    private $database = NULL;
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


        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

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
            $filters = array("IS_ACTIVE != ?");
            $params = array(-1);

            if (!empty($searchValue)) {
                $filters[] = "(FULL_NAME LIKE ? OR MOBILE_NUMBER LIKE ?)";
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

    public function getById($id) {
        $this->get_id($id);
    }

    /**
     * GET /api/customers/getById/{id}
     */
    public function get_by_phone($phone) {
        if (!$this->initialize())
            return;

        $response = array("SUCCESS" => 0, "RS" => null);

        if (!empty($phone)) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select(array("*"), "CUSTOMERS")
                    ->filter("MOBILE_NUMBER = ? AND IS_ACTIVE != ?", array($phone, -1))
                    ->order("ID", "ASC")
                    ->fetchRow();

            if ($row) {
                // Fetch extra stats
                $stats = $db->select([
                            "COUNT(ID) as STAY_COUNT",
                            "SUM(TOTAL_AMOUNT) as LIFETIME_STAY_SPENT"
                                ], "HOTEL_BOOKINGS")
                        ->where(["CUSTOMER_ID" => $row['ID']])
                        ->fetchRow();

                $row['STAY_COUNT'] = isset($stats['STAY_COUNT']) ? $stats['STAY_COUNT'] : 0;
                $row['LIFETIME_SPENT'] = isset($stats['LIFETIME_STAY_SPENT']) ? $stats['LIFETIME_STAY_SPENT'] : 0;

                $response["SUCCESS"] = 1;
                $response["RS"] = $row;
            }
        }

        echo json_encode($response);
    }

    /**
     * GET /api/customers/getById/{id}
     */

    /**
     * POST /api/customers/save
     */
    public function save() {



        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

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
                // Auto-create Sundry Debtor Ledger
                $ledgerArr = array(
                    "LEDGER_NAME" => isset($arr["FULL_NAME"]) ? $arr["FULL_NAME"] : ("Guest " . $newId),
                    "PHONE_NO" => isset($arr["MOBILE_NUMBER"]) ? $arr["MOBILE_NUMBER"] : "",
                    "EMAIL" => isset($arr["EMAIL"]) ? $arr["EMAIL"] : "",
                    "CHILD_GROUP_ID" => 25, // 25 is typical Sundry Debtors
                    "CREATE_ON" => Dates::get_current_millis(),
                    "CREATE_BY" => $this->userId,
                    "IS_ACTIVE" => 1
                );
                $dbLedger = new DbCompanySave($this->database);
                $ledgerId = $dbLedger->set_table("LEDGER_MASTER")->set_columns($ledgerArr)->insert();
                if ($ledgerId) {
                    $dbUpdate = new DbCompanySave($this->database);
                    $dbUpdate->set_table("CUSTOMERS")->set_columns(["LEDGER_ID" => $ledgerId])->update(["ID" => $newId]);
                }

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

    public function Delete_customer($id = 0) {
        $this->delete($id);
    }

    public function get_id($id) {

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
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
                $response["MESSAGE"] = "TXN_SUCCESS";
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
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if (!$isAuth) {
            $response["MESSAGE"] = "USER_NOT_LOGGED_IN";
            echo json_encode($response);
            return;
        }
        $db = new DbCompanyLoader($this->database);


        $rows = $db->select(["*"], "CUSTOMERS")
                ->filter("IS_ACTIVE != ?", array(-1))
                ->fetchAll();

        if (count($rows) > 0) {
            $response["SUCCESS"] = count($rows);
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        }
        echo json_encode($response);
    }

    public function duplicate_groups() {
        if (!$this->initialize())
            return;

        $db = new DbCompanyLoader($this->database);
        $sql = "SELECT
                MOBILE_NUMBER,
                COUNT(ID) AS DUPLICATE_COUNT,
                GROUP_CONCAT(ID ORDER BY ID ASC) AS CUSTOMER_IDS,
                GROUP_CONCAT(FULL_NAME ORDER BY ID ASC SEPARATOR ' | ') AS CUSTOMER_NAMES
            FROM CUSTOMERS
            WHERE MOBILE_NUMBER IS NOT NULL
              AND TRIM(MOBILE_NUMBER) != ''
              AND IS_ACTIVE != -1
            GROUP BY MOBILE_NUMBER
            HAVING COUNT(ID) > 1
            ORDER BY DUPLICATE_COUNT DESC, MOBILE_NUMBER ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$groups) {
            $groups = array();
        }

        echo json_encode(array("SUCCESS" => 1, "RS" => $groups));
    }

    public function merge_duplicates() {
        if (!$this->initialize())
            return;

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr) || empty($arr)) {
            $arr = json_decode(file_get_contents("php://input"), true);
            if (!is_array($arr)) {
                $arr = array();
            }
        }

        $mobile = isset($arr["MOBILE_NUMBER"]) ? trim($arr["MOBILE_NUMBER"]) : "";
        $masterId = isset($arr["MASTER_ID"]) ? intval($arr["MASTER_ID"]) : 0;
        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "SUB_MESSAGE" => "No duplicate guest found.");

        if ($mobile === "") {
            $response["SUB_MESSAGE"] = "Mobile number is required.";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array("*"), "CUSTOMERS")
                ->filter("MOBILE_NUMBER = ? AND IS_ACTIVE != ?", array($mobile, -1))
                ->order("ID", "ASC")
                ->fetchAll();

        if (!$rows || count($rows) < 2) {
            echo json_encode($response);
            return;
        }

        $master = null;
        foreach ($rows as $row) {
            if ($masterId > 0 && intval($row["ID"]) === $masterId) {
                $master = $row;
                break;
            }
        }
        if (!$master) {
            $master = $rows[0];
            $masterId = intval($master["ID"]);
        }

        $duplicateIds = array();
        foreach ($rows as $row) {
            $id = intval($row["ID"]);
            if ($id > 0 && $id !== $masterId) {
                $duplicateIds[] = $id;
            }
        }

        if (count($duplicateIds) === 0) {
            echo json_encode($response);
            return;
        }

        $dbSave = new DbCompanySave($this->database);
        $placeholders = implode(",", array_fill(0, count($duplicateIds), "?"));

        $bookingStmt = $db->prepare("UPDATE HOTEL_BOOKINGS SET CUSTOMER_ID = ? WHERE CUSTOMER_ID IN (" . $placeholders . ")");
        $bookingStmt->execute(array_merge(array($masterId), $duplicateIds));
        $bookingMoved = $bookingStmt->rowCount();

        $roomStmt = $db->prepare("UPDATE HOTEL_BOOKING_ROOMS SET CUSTOMER_ID = ? WHERE CUSTOMER_ID IN (" . $placeholders . ")");
        $roomStmt->execute(array_merge(array($masterId), $duplicateIds));
        $roomMoved = $roomStmt->rowCount();

        $mergeNotes = trim(isset($master["REMARKS"]) ? $master["REMARKS"] : "");
        $mergeText = "Merged duplicate customer IDs: " . implode(",", $duplicateIds) . " on " . date("Y-m-d H:i:s");
        $mergeNotes = $mergeNotes !== "" ? ($mergeNotes . "\n" . $mergeText) : $mergeText;

        $dbSave->set_table("CUSTOMERS")
                ->set_columns(array(
                    "REMARKS" => $mergeNotes,
                    "UPDATED_AT" => time()
                ))
                ->update(array("ID" => $masterId));

        $duplicateStmt = $db->prepare("UPDATE CUSTOMERS SET IS_ACTIVE = -1, BOOKING_ID = 0, UPDATED_AT = ?, REMARKS = CONCAT(COALESCE(REMARKS,''), ?) WHERE ID IN (" . $placeholders . ")");
        $duplicateStmt->execute(array_merge(array(time(), "\nMerged into customer ID " . $masterId . " on " . date("Y-m-d H:i:s")), $duplicateIds));

        $response["SUCCESS"] = 1;
        $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUB_MESSAGE"] = "Duplicate guests merged successfully.";
        $response["RS"] = array(
            "MASTER_ID" => $masterId,
            "MERGED_IDS" => $duplicateIds,
            "BOOKINGS_MOVED" => $bookingMoved,
            "ROOM_STAYS_MOVED" => $roomMoved
        );
        echo json_encode($response);
    }

    public function save_guest() {
        if (!$this->initialize())
            return;

        $arr = filter_input_array(INPUT_POST);
        if (!$arr) {
            $arr = json_decode(file_get_contents("php://input"), true);
        }
        if (!is_array($arr)) {
            $arr = array();
        }

        if (empty($arr['BOOKING_ID']) || empty($arr['FULL_NAME'])) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Booking ID and Name are required"]);
            return;
        }

        $bookingId = intval($arr['BOOKING_ID']);
        $db = new DbCompanyLoader($this->database);
        $booking = $db->select(array("ID", "STATUS"), "HOTEL_BOOKINGS")
                ->where(array("ID" => $bookingId))
                ->fetchRow();

        if (!$booking) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Booking not found"));
            return;
        }

        if (isset($booking["STATUS"]) && in_array($booking["STATUS"], array("Cancelled", "CheckedOut"))) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Cannot add guest to a closed booking"));
            return;
        }

        $mobile = isset($arr["MOBILE_NUMBER"]) ? trim($arr["MOBILE_NUMBER"]) : "";
        if ($mobile !== "") {
            $existing = $db->select(array("ID"), "CUSTOMERS")
                    ->where(array(
                        "BOOKING_ID" => $bookingId,
                        "MOBILE_NUMBER" => $mobile,
                        "GUEST_TYPE" => "Companion",
                        "IS_ACTIVE" => 1
                    ))
                    ->fetchRow();
            if ($existing) {
                echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "This guest mobile is already added to the booking"));
                return;
            }
        }

        $dbSave = new DbCompanySave($this->database);

        $arr['BOOKING_ID'] = $bookingId;
        $arr['GUEST_TYPE'] = 'Companion';
        $arr['IS_ACTIVE'] = 1;
        $arr['CREATED_AT'] = time();
        $arr['UPDATED_AT'] = time();
        $arr['VIP'] = isset($arr['VIP']) ? 1 : 0;
        $arr['BLACKLISTED'] = isset($arr['BLACKLISTED']) ? 1 : 0;

        if (isset($arr['ROOM_ID'])) {
            unset($arr['ROOM_ID']);
        }

        // Sanitize all empty strings to prevent Strict Mode errors for integer/date columns
        foreach ($arr as $k => $v) {
            if (is_string($v) && trim($v) === '') {
                unset($arr[$k]);
            }
        }

        ob_start();
        $dbSave->set_table("CUSTOMERS")->set_columns($arr);
        $id = $dbSave->insert();
        $dbErr1 = ob_get_clean();

        if ($id) {
            // Auto-create Sundry Debtor Ledger for Companion
            $ledgerArr = array(
                "LEDGER_NAME" => isset($arr["FULL_NAME"]) ? $arr["FULL_NAME"] : ("Guest " . $id),
                "PHONE_NO" => isset($arr["MOBILE_NUMBER"]) ? $arr["MOBILE_NUMBER"] : "",
                "CHILD_GROUP_ID" => 25, // Sundry Debtors
                "CREATE_ON" => Dates::get_current_millis(),
                "CREATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );
            $dbLedger = new DbCompanySave($this->database);
            ob_start();
            $ledgerId = $dbLedger->set_table("LEDGER_MASTER")->set_columns($ledgerArr)->insert();
            $dbErr2 = ob_get_clean();
            
            if ($ledgerId) {
                $dbUpdate = new DbCompanySave($this->database);
                ob_start();
                $dbUpdate->set_table("CUSTOMERS")->set_columns(["LEDGER_ID" => $ledgerId])->update(["ID" => $id]);
                $dbErr3 = ob_get_clean();
            }

            echo json_encode(["SUCCESS" => 1, "ID" => $id, "DB_WARNINGS" => array_filter([$dbErr1, $dbErr2, $dbErr3])]);
        } else {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Database error"]);
        }
    }

    public function getGuests($bookingId) {
        if (!$this->initialize())
            return;
        $db = new DbCompanyLoader($this->database);
        $guests = $db->select(["*"], "CUSTOMERS")
                ->where(["BOOKING_ID" => intval($bookingId), "GUEST_TYPE" => "Companion", "IS_ACTIVE" => 1])
                ->fetchAll();

        echo json_encode(["SUCCESS" => 1, "RS" => $guests]);
    }

    public function deleteGuest($id) {
        if (!$this->initialize())
            return;
        $dbSave = new DbCompanySave($this->database);

        // Instead of deleting from CUSTOMERS (which is a master table), 
        // we just detach them from this booking
        $res = $dbSave->set_table("CUSTOMERS")
                ->set_columns(["BOOKING_ID" => 0, "IS_ACTIVE" => -1, "UPDATED_AT" => time()])
                ->update(["ID" => intval($id), "GUEST_TYPE" => "Companion"]);

        echo json_encode(["SUCCESS" => $res ? 1 : 0]);
    }

}
