<?php

class rooms extends Controller {

    private $database = NULL;
    private $userId = 1;

    private function initialize() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if ($auth->authCompany()) {
            $this->database = $auth->getDatabase();
            $this->userId = $auth->getUid();
            return true;
        }

        // The room list is also opened directly from the authenticated hotel
        // pages. In that case the browser sends the PHP session cookie but not
        // the fetch-only API headers. Reuse the already validated web session
        // without making the endpoint public.
        if (Session::is_login()) {
            $sessionUserId = intval(Session::getAppUserId());
            if ($sessionUserId <= 0) {
                $sessionUserId = intval(Session::getUserId());
            }
            if (intval(Session::getCompanyId()) > 0 && $sessionUserId > 0) {
                $this->database = Config::getDatabase();
                $this->userId = $sessionUserId;
                return true;
            }
        }

        echo json_encode(array("SUCCESS" => -1, "MESSAGE" => "UNAUTHORIZED"));
        return false;
    }

    private function requireHotelPermission($code, $action) {
        
        $userSession = new Session();
        $userAuth = $userSession->setUserDetals($this->database, $this->userId);
        $access = $userAuth->getAccess();
        if ($access == "ADMIN") {return true;}

        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("IS_READ", "IS_CREATE", "IS_UPDATE", "IS_DELETE"), tableName::T_USER_SETTINGS)
                ->filter("USER_ID = ? AND CODE = ? AND IS_ACTIVE = ?", array($this->userId, $code, 1))
                ->fetchRow();
        $allowed = false;
        if ($row) {
            if ($action === "read")
                $allowed = intval($row["IS_READ"]) > 0;
            if ($action === "create")
                $allowed = intval($row["IS_CREATE"]) > 0;
            if ($action === "update")
                $allowed = intval($row["IS_UPDATE"]) > 0;
            if ($action === "delete")
                $allowed = intval($row["IS_DELETE"]) > 0;
            if ($action === "create_or_update")
                $allowed = intval($row["IS_CREATE"]) > 0 || intval($row["IS_UPDATE"]) > 0;
        }
        if ($allowed)
            return true;
        echo json_encode(array("SUCCESS" => -2, "MESSAGE" => "NO_PERMISSION", "SUB_MESSAGE" => "Permission denied."));
        return false;
    }

    private function getCurrentBookingStatus($roomId) {
        $roomId = intval($roomId);
        if ($roomId <= 0) {
            return null;
        }

        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("HOTEL_BOOKING_ROOMS.STATUS"), "HOTEL_BOOKING_ROOMS")
                ->leftJoin("HOTEL_BOOKINGS b", "HOTEL_BOOKING_ROOMS.BOOKING_ID", "b.ID")
                ->filter("HOTEL_BOOKING_ROOMS.ROOM_ID = ? AND (HOTEL_BOOKING_ROOMS.STATUS IN (?, ?) OR (HOTEL_BOOKING_ROOMS.STATUS = ? AND b.STATUS IN (?, ?, ?, ?, ?, ?, ?)))", array($roomId, "Reserved", "Occupied", "", "Reserved", "Booked", "Confirmed", "Tentative", "CheckedIn", "Occupied", "Pending"))
                ->order("FIELD(HOTEL_BOOKING_ROOMS.STATUS, 'CheckedIn', 'Occupied', 'Reserved', 'Booked')", "ASC")
                ->fetchRow();

        return $row ? $row["STATUS"] : null;
    }

    public function index() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOMS, "read"))
            return;

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);

        $limit = isset($arr["length"]) ? max(1, (int) $arr["length"]) : 25;
        $offset = isset($arr["start"]) ? max(0, (int) $arr["start"]) : 0;
        $searchValue = isset($arr["search"]["value"]) ? trim($arr["search"]["value"]) : "";

        // Build base filters
        $filters = [];
        $params = [];

        // Global Search
        if (!empty($searchValue)) {
            $filters[] = "(ROOM_NUMBER LIKE ? OR ROOM_NAME LIKE ? OR TYPE LIKE ?)";
            $params[] = "$searchValue%";
            $params[] = "%$searchValue%";
            $params[] = "%$searchValue%";
        }

        // Column Specific Filters (e.g., Status Filter from frontend column 6)
        if (isset($arr["columns"]) && is_array($arr["columns"])) {
            foreach ($arr["columns"] as $col) {
                if (!empty($col["search"]["value"])) {
                    $val = $col["search"]["value"];
                    if ($col["data"] == "STATUS" || $col["name"] == "STATUS" || (isset($col["index"]) && $col["index"] == 6)) {
                        $filters[] = "STATUS = ?";
                        $params[] = $val;
                    }
                }
            }
        }

        $whereClause = implode(" AND ", $filters);

        // COUNT
        $dbCount = new DbCompanyLoader($this->database);
        $countQuery = $dbCount->select(array("COUNT(ID) as TOTAL"), "HOTEL_ROOMS");
        if (!empty($whereClause)) {
            $countQuery->filter($whereClause, $params);
        }
        $totalRow = $countQuery->fetchRow();
        $total = $totalRow ? $totalRow['TOTAL'] : 0;

        // DATA
        $dbData = new DbCompanyLoader($this->database);
        $query = $dbData->select(array("*"), "HOTEL_ROOMS");
        if (!empty($whereClause)) {
            $query->filter($whereClause, $params);
        }

        $rows = $query->order("ROOM_NUMBER", "ASC")
                ->limit($limit)
                ->offset($offset)
                ->fetchAll();

        echo json_encode(array(
            "draw" => isset($arr["draw"]) ? (int) $arr["draw"] : 1,
            "recordsTotal" => $total,
            "recordsFiltered" => $total,
            "data" => $rows
        ));
    }

    public function lists() {
        if (!$this->initialize())
            return;
        $canReadRooms = false;
        $userSession = new Session();
        $userAuth = $userSession->setUserDetals($this->database, $this->userId);
        if ($userAuth->getAccess() === "ADMIN" || 
            UserSettings::canRead(UserSettings::HOTEL_ROOMS) || 
            UserSettings::canRead(UserSettings::HOTEL_ADVANCE_BOOKINGS) || 
            UserSettings::canRead(UserSettings::HOTEL_ROOM_ALLOCATIONS) || 
            UserSettings::canRead(UserSettings::HOTEL_DASHBOARD)) {
            $canReadRooms = true;
        }
        if (!$canReadRooms && !$this->requireHotelPermission(UserSettings::HOTEL_ROOMS, "read"))
            return;

        $db = new DbCompanyLoader($this->database);
        $arr = filter_input_array(INPUT_POST);
        if (!$arr) {
            $arr = json_decode(file_get_contents("php://input"), true);
            if (!is_array($arr)) {
                $arr = array();
            }
        }

        $checkIn = isset($arr['check_in']) ? $arr['check_in'] : (isset($_GET['check_in']) ? $_GET['check_in'] : filter_input(INPUT_GET, 'check_in'));
        if (!$checkIn) {
            $checkIn = isset($arr['CHECK_IN']) ? $arr['CHECK_IN'] : (isset($_GET['CHECK_IN']) ? $_GET['CHECK_IN'] : filter_input(INPUT_GET, 'CHECK_IN'));
        }
        if (!$checkIn) {
            $checkIn = isset($arr['CHECK_IN_DATE']) ? $arr['CHECK_IN_DATE'] : (isset($_GET['CHECK_IN_DATE']) ? $_GET['CHECK_IN_DATE'] : filter_input(INPUT_GET, 'CHECK_IN_DATE'));
        }

        $checkOut = isset($arr['check_out']) ? $arr['check_out'] : (isset($_GET['check_out']) ? $_GET['check_out'] : filter_input(INPUT_GET, 'check_out'));
        if (!$checkOut) {
            $checkOut = isset($arr['CHECK_OUT']) ? $arr['CHECK_OUT'] : (isset($_GET['CHECK_OUT']) ? $_GET['CHECK_OUT'] : filter_input(INPUT_GET, 'CHECK_OUT'));
        }
        if (!$checkOut) {
            $checkOut = isset($arr['CHECK_OUT_DATE']) ? $arr['CHECK_OUT_DATE'] : (isset($_GET['CHECK_OUT_DATE']) ? $_GET['CHECK_OUT_DATE'] : filter_input(INPUT_GET, 'CHECK_OUT_DATE'));
        }

        $excludeBookingId = intval(isset($arr['exclude_booking_id']) ? $arr['exclude_booking_id'] : (isset($_GET['exclude_booking_id']) ? $_GET['exclude_booking_id'] : filter_input(INPUT_GET, 'exclude_booking_id')));
        $excludeBookingRoomId = intval(isset($arr['exclude_booking_room_id']) ? $arr['exclude_booking_room_id'] : (isset($_GET['exclude_booking_room_id']) ? $_GET['exclude_booking_room_id'] : filter_input(INPUT_GET, 'exclude_booking_room_id')));
        $dateFiltered = false;

        $hasCheckIn = trim((string) $checkIn) !== "";
        $hasCheckOut = trim((string) $checkOut) !== "";
        if ($hasCheckIn || $hasCheckOut) {
            $checkInClean = substr(trim($checkIn), 0, 10);
            $checkOutClean = substr(trim($checkOut), 0, 10);
            $checkInDate = DateTime::createFromFormat('!Y-m-d', $checkInClean);
            $checkOutDate = DateTime::createFromFormat('!Y-m-d', $checkOutClean);
            $validCheckIn = $checkInDate && $checkInDate->format('Y-m-d') === $checkInClean;
            $validCheckOut = $checkOutDate && $checkOutDate->format('Y-m-d') === $checkOutClean;
            if (!$validCheckIn || !$validCheckOut || $checkOutClean <= $checkInClean) {
                echo json_encode(array(
                    "SUCCESS" => 0,
                    "MESSAGE" => "INVALID_DATE_RANGE",
                    "SUB_MESSAGE" => "check_in and check_out must be valid YYYY-MM-DD dates, with check_out after check_in."
                ));
                return;
            }
            $checkIn = $checkInClean;
            $checkOut = $checkOutClean;
            $dateFiltered = true;
        }

        // Basic Room List
        $rooms = $db->select(array("*"), "HOTEL_ROOMS")
                ->where(array("IS_ACTIVE" => 1))
                ->order("ROOM_NUMBER", "ASC")
                ->fetchAll();

        // Fetch active bookings to map Booking IDs.
        $activeStatuses = array("Reserved", "Booked", "Occupied");
        $activeBookingFilter = "((br.STATUS IN (?, ?, ?) AND (b.STATUS IS NULL OR b.STATUS NOT IN (?, ?, ?))) OR (br.STATUS = ? AND b.STATUS IN (?, ?, ?, ?, ?, ?, ?)))";
        $activeBookingParams = array("Reserved", "Booked", "Occupied", "Cancelled", "CheckedOut", "NoShow", "", "Reserved", "Booked", "Confirmed", "Tentative", "CheckedIn", "Occupied", "Pending");
        if ($dateFiltered) {
            $activeBookingFilter .= " AND br.CHECK_IN_DATE < ? AND br.CHECK_OUT_DATE > ?";
            $activeBookingParams[] = $checkOut;
            $activeBookingParams[] = $checkIn;
        }
        if ($excludeBookingId > 0) {
            $activeBookingFilter .= " AND br.BOOKING_ID != ?";
            $activeBookingParams[] = $excludeBookingId;
        }
        if ($excludeBookingRoomId > 0) {
            $activeBookingFilter .= " AND br.ID != ?";
            $activeBookingParams[] = $excludeBookingRoomId;
        }
        $activeBookings = $db->select(array(
                    "br.ID AS CURRENT_BOOKING_ROOM_ID",
                    "br.BOOKING_ID",
                    "br.ROOM_ID",
                    "br.ROOM_NUMBER",
                    "br.STATUS AS CURRENT_BOOKING_STATUS",
                    "b.STATUS AS CURRENT_PARENT_BOOKING_STATUS",
                    "br.CHECK_IN_DATE AS CURRENT_CHECK_IN_DATE",
                    "br.CHECK_OUT_DATE AS CURRENT_CHECK_OUT_DATE",
                    "br.STAY_NIGHTS",
                    "COALESCE(NULLIF(br.BASE_RATE,0), hr.BASE_RATE, 0) AS BASE_RATE",
                    "COALESCE(NULLIF(br.EXTRA_BED_CHARGE,0), hr.EXTRA_BED_CHARGE, 0) AS EXTRA_BED_CHARGE",
                    "br.EXTRA_BEDS",
                    "br.TOTAL_TAX",
                    "CASE WHEN COALESCE(br.TOTAL_AMOUNT,0) > 0 THEN br.TOTAL_AMOUNT ELSE ((COALESCE(NULLIF(br.BASE_RATE,0), hr.BASE_RATE, 0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + (COALESCE(NULLIF(br.EXTRA_BED_CHARGE,0), hr.EXTRA_BED_CHARGE, 0) * COALESCE(br.EXTRA_BEDS,0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + COALESCE(br.TOTAL_TAX,0)) END AS ROOM_BOOKING_AMOUNT",
                    "CASE WHEN COALESCE(b.TOTAL_AMOUNT,0) > 0 THEN b.TOTAL_AMOUNT ELSE (CASE WHEN COALESCE(br.TOTAL_AMOUNT,0) > 0 THEN br.TOTAL_AMOUNT ELSE ((COALESCE(NULLIF(br.BASE_RATE,0), hr.BASE_RATE, 0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + (COALESCE(NULLIF(br.EXTRA_BED_CHARGE,0), hr.EXTRA_BED_CHARGE, 0) * COALESCE(br.EXTRA_BEDS,0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + COALESCE(br.TOTAL_TAX,0)) END) END AS BOOKING_TOTAL_AMOUNT",
                    "(SELECT COALESCE(SUM(fp.AMOUNT),0) FROM HOTEL_FOLIO_PAYMENTS fp WHERE fp.BOOKING_ID = br.BOOKING_ID AND fp.IS_VOID = 0) AS BOOKING_PAID_AMOUNT",
                    "GREATEST((CASE WHEN COALESCE(b.TOTAL_AMOUNT,0) > 0 THEN b.TOTAL_AMOUNT ELSE (CASE WHEN COALESCE(br.TOTAL_AMOUNT,0) > 0 THEN br.TOTAL_AMOUNT ELSE ((COALESCE(NULLIF(br.BASE_RATE,0), hr.BASE_RATE, 0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + (COALESCE(NULLIF(br.EXTRA_BED_CHARGE,0), hr.EXTRA_BED_CHARGE, 0) * COALESCE(br.EXTRA_BEDS,0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + COALESCE(br.TOTAL_TAX,0)) END) END) - (SELECT COALESCE(SUM(fp2.AMOUNT),0) FROM HOTEL_FOLIO_PAYMENTS fp2 WHERE fp2.BOOKING_ID = br.BOOKING_ID AND fp2.IS_VOID = 0), 0) AS BOOKING_BALANCE_AMOUNT",
                    "CASE WHEN GREATEST((CASE WHEN COALESCE(b.TOTAL_AMOUNT,0) > 0 THEN b.TOTAL_AMOUNT ELSE (CASE WHEN COALESCE(br.TOTAL_AMOUNT,0) > 0 THEN br.TOTAL_AMOUNT ELSE ((COALESCE(NULLIF(br.BASE_RATE,0), hr.BASE_RATE, 0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + (COALESCE(NULLIF(br.EXTRA_BED_CHARGE,0), hr.EXTRA_BED_CHARGE, 0) * COALESCE(br.EXTRA_BEDS,0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + COALESCE(br.TOTAL_TAX,0)) END) END) - (SELECT COALESCE(SUM(fp3.AMOUNT),0) FROM HOTEL_FOLIO_PAYMENTS fp3 WHERE fp3.BOOKING_ID = br.BOOKING_ID AND fp3.IS_VOID = 0), 0) <= 0 AND (CASE WHEN COALESCE(b.TOTAL_AMOUNT,0) > 0 THEN b.TOTAL_AMOUNT ELSE (CASE WHEN COALESCE(br.TOTAL_AMOUNT,0) > 0 THEN br.TOTAL_AMOUNT ELSE ((COALESCE(NULLIF(br.BASE_RATE,0), hr.BASE_RATE, 0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + (COALESCE(NULLIF(br.EXTRA_BED_CHARGE,0), hr.EXTRA_BED_CHARGE, 0) * COALESCE(br.EXTRA_BEDS,0) * GREATEST(COALESCE(br.STAY_NIGHTS,0),1)) + COALESCE(br.TOTAL_TAX,0)) END) END) > 0 THEN 'Paid' WHEN (SELECT COALESCE(SUM(fp4.AMOUNT),0) FROM HOTEL_FOLIO_PAYMENTS fp4 WHERE fp4.BOOKING_ID = br.BOOKING_ID AND fp4.IS_VOID = 0) > 0 THEN 'Partial' ELSE 'Unpaid' END AS BOOKING_PAYMENT_STATUS"
                        ), "HOTEL_BOOKING_ROOMS br")
                ->leftJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                ->leftJoin("HOTEL_ROOMS hr", "br.ROOM_ID", "hr.ID")
                ->filter($activeBookingFilter, $activeBookingParams)
                ->order("CASE WHEN br.STATUS = 'Occupied' OR b.STATUS IN ('CheckedIn', 'Occupied') THEN 1 WHEN br.STATUS = 'Reserved' THEN 2 ELSE 3 END, br.ID", "DESC")
                ->fetchAll();

        // Keep the date rule enforced in PHP as well as SQL. This protects
        // the endpoint when legacy date columns contain time/text variants
        // that the database comparison does not normalize consistently.
        if ($dateFiltered && is_array($activeBookings)) {
            $activeBookings = array_values(array_filter($activeBookings, function ($booking) use ($checkIn, $checkOut) {
                $existingCheckIn = substr(trim((string) (isset($booking['CURRENT_CHECK_IN_DATE']) ? $booking['CURRENT_CHECK_IN_DATE'] : '')), 0, 10);
                $existingCheckOut = substr(trim((string) (isset($booking['CURRENT_CHECK_OUT_DATE']) ? $booking['CURRENT_CHECK_OUT_DATE'] : '')), 0, 10);
                // A live booking without usable dates remains a conservative
                // conflict rather than being silently treated as available.
                if ($existingCheckIn === '' || $existingCheckOut === '') {
                    return true;
                }
                return $existingCheckIn < $checkOut && $existingCheckOut > $checkIn;
            }));
        }

        // Map Booking ID to Room
        $bookingMap = [];
        $numberMap = [];
        $billingMap = [];
        $billingNumberMap = [];
        foreach ($activeBookings as $b) {
            $bId = $b['BOOKING_ID'];
            $bookingStatus = isset($b['CURRENT_BOOKING_STATUS']) ? trim((string) $b['CURRENT_BOOKING_STATUS']) : "";
            $parentBookingStatus = isset($b['CURRENT_PARENT_BOOKING_STATUS']) ? trim((string) $b['CURRENT_PARENT_BOOKING_STATUS']) : "";
            if ($bookingStatus === "") {
                if (in_array($parentBookingStatus, array("CheckedIn", "Occupied"))) {
                    $bookingStatus = "Occupied";
                } else if (in_array($parentBookingStatus, array("Reserved", "Booked", "Confirmed", "Pending", "Tentative"))) {
                    $bookingStatus = "Reserved";
                }
            }
            $billing = array(
                "CURRENT_BOOKING_ROOM_ID" => isset($b['CURRENT_BOOKING_ROOM_ID']) ? intval($b['CURRENT_BOOKING_ROOM_ID']) : 0,
                "CURRENT_BOOKING_STATUS" => $bookingStatus,
                "CURRENT_CHECK_IN_DATE" => isset($b['CURRENT_CHECK_IN_DATE']) ? $b['CURRENT_CHECK_IN_DATE'] : "",
                "CURRENT_CHECK_OUT_DATE" => isset($b['CURRENT_CHECK_OUT_DATE']) ? $b['CURRENT_CHECK_OUT_DATE'] : "",
                "ROOM_BOOKING_AMOUNT" => isset($b['ROOM_BOOKING_AMOUNT']) ? floatval($b['ROOM_BOOKING_AMOUNT']) : 0,
                "BOOKING_TOTAL_AMOUNT" => isset($b['BOOKING_TOTAL_AMOUNT']) ? floatval($b['BOOKING_TOTAL_AMOUNT']) : 0,
                "BOOKING_PAID_AMOUNT" => isset($b['BOOKING_PAID_AMOUNT']) ? floatval($b['BOOKING_PAID_AMOUNT']) : 0,
                "BOOKING_BALANCE_AMOUNT" => isset($b['BOOKING_BALANCE_AMOUNT']) ? floatval($b['BOOKING_BALANCE_AMOUNT']) : 0,
                "BOOKING_PAYMENT_STATUS" => isset($b['BOOKING_PAYMENT_STATUS']) ? $b['BOOKING_PAYMENT_STATUS'] : ""
            );
            if ($b['ROOM_ID'] > 0 && !isset($bookingMap[$b['ROOM_ID']])) {
                $bookingMap[$b['ROOM_ID']] = $bId;
                $billingMap[$b['ROOM_ID']] = $billing;
            }
            if (!empty($b['ROOM_NUMBER']) && !isset($numberMap[$b['ROOM_NUMBER']])) {
                $numberMap[$b['ROOM_NUMBER']] = $bId;
                $billingNumberMap[$b['ROOM_NUMBER']] = $billing;
            }
        }

        foreach ($rooms as &$room) {
            $roomId = $room['ID'];
            $roomNum = $room['ROOM_NUMBER'];

            // Map by ID first, then by Room Number (PHP 5.6 compatible)
            $bookingId = 0;
            if (isset($bookingMap[$roomId])) {
                $bookingId = $bookingMap[$roomId];
                $billing = isset($billingMap[$roomId]) ? $billingMap[$roomId] : array();
            } elseif (isset($numberMap[$roomNum])) {
                $bookingId = $numberMap[$roomNum];
                $billing = isset($billingNumberMap[$roomNum]) ? $billingNumberMap[$roomNum] : array();
            } else {
                $billing = array();
            }
            $room['CURRENT_BOOKING_ID'] = $bookingId;
            $room['IS_AVAILABLE'] = ($bookingId == 0 && ($dateFiltered || in_array(trim($room['STATUS']), array("Available", "")))) ? 1 : 0;
            $room['CURRENT_BOOKING_ROOM_ID'] = isset($billing['CURRENT_BOOKING_ROOM_ID']) ? $billing['CURRENT_BOOKING_ROOM_ID'] : 0;
            $room['CURRENT_BOOKING_STATUS'] = isset($billing['CURRENT_BOOKING_STATUS']) ? $billing['CURRENT_BOOKING_STATUS'] : "";
            $room['CURRENT_CHECK_IN_DATE'] = isset($billing['CURRENT_CHECK_IN_DATE']) ? $billing['CURRENT_CHECK_IN_DATE'] : "";
            $room['CURRENT_CHECK_OUT_DATE'] = isset($billing['CURRENT_CHECK_OUT_DATE']) ? $billing['CURRENT_CHECK_OUT_DATE'] : "";
            $room['BOOKING_CHECK_IN_DATE'] = isset($billing['CURRENT_CHECK_IN_DATE']) ? $billing['CURRENT_CHECK_IN_DATE'] : "";
            $room['BOOKING_CHECK_OUT_DATE'] = isset($billing['CURRENT_CHECK_OUT_DATE']) ? $billing['CURRENT_CHECK_OUT_DATE'] : "";
            $room['ROOM_BOOKING_AMOUNT'] = isset($billing['ROOM_BOOKING_AMOUNT']) ? $billing['ROOM_BOOKING_AMOUNT'] : 0;
            $room['BOOKING_TOTAL_AMOUNT'] = isset($billing['BOOKING_TOTAL_AMOUNT']) ? $billing['BOOKING_TOTAL_AMOUNT'] : 0;
            $room['BOOKING_PAID_AMOUNT'] = isset($billing['BOOKING_PAID_AMOUNT']) ? $billing['BOOKING_PAID_AMOUNT'] : 0;
            $room['BOOKING_BALANCE_AMOUNT'] = isset($billing['BOOKING_BALANCE_AMOUNT']) ? $billing['BOOKING_BALANCE_AMOUNT'] : 0;
            $room['BOOKING_PAYMENT_STATUS'] = isset($billing['BOOKING_PAYMENT_STATUS']) ? $billing['BOOKING_PAYMENT_STATUS'] : "";
        }

        echo json_encode(array("SUCCESS" => 1, "RS" => $rooms, "DATE_FILTERED" => $dateFiltered ? 1 : 0));
    }

    public function getById($id = 0) {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOMS, "read"))
            return;
        $id = (int) $id;

        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("*"), "HOTEL_ROOMS")->where(array("ID" => $id))->fetchRow();

        if ($row) {
            echo json_encode(array("SUCCESS" => 1, "RS" => $row));
        } else {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room not found"));
        }
    }

    public function save() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOMS, "create_or_update"))
            return;

        $arr = filter_input_array(INPUT_POST);
        if (!$arr) {
            $arr = json_decode(file_get_contents("php://input"), true);
        }

        $id = isset($arr['ID']) ? (int) $arr['ID'] : 0;

        // Validation
        if (empty($arr['ROOM_NUMBER']) || empty($arr['BASE_RATE'])) {
            echo json_encode(["SUCCESS" => 0, "SUB_MESSAGE" => "Room Number and Base Rate are required."]);
            return;
        }

        // Check for duplicate Room Number or Room Name
        $dbLoader = new DbCompanyLoader($this->database);
        $roomName = isset($arr['ROOM_NAME']) ? trim($arr['ROOM_NAME']) : '';
        $roomNumber = trim($arr['ROOM_NUMBER']);

        $dupQuery = $dbLoader->select(["ID", "ROOM_NUMBER", "ROOM_NAME"], "HOTEL_ROOMS")
                ->filter("(ROOM_NUMBER = ? OR (ROOM_NAME != '' AND ROOM_NAME = ?))", [$roomNumber, $roomName]);

        if ($id > 0) {
            $dupQuery->filter("ID != ?", [$id]);
        }

        $duplicate = $dupQuery->fetchRow();
        if ($duplicate) {
            $conflict = ($duplicate['ROOM_NUMBER'] === $roomNumber) ? "Room Number '$roomNumber'" : "Room Name '$roomName'";
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Validation Error", "SUB_MESSAGE" => "$conflict already exists. Please choose a unique one."]);
            return;
        }

        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("HOTEL_ROOMS")->set_columns($arr);

        if ($id > 0) {
            $arr['UPDATED_AT'] = time();
            $dbSave->update(["ID" => $id]);
            echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Updated", "SUB_MESSAGE" => "Room updated successfully."]);
        } else {
            unset($arr['ID']);
            $arr['CREATED_AT'] = time();
            $arr['UPDATED_AT'] = time();
            if (!isset($arr['STATUS']))
                $arr['STATUS'] = "Available";

            $dbSave->set_columns($arr);
            $newId = $dbSave->insert();

            if ($newId) {
                echo json_encode(["SUCCESS" => $newId, "MESSAGE" => "Created", "SUB_MESSAGE" => "Room added successfully."]);
            } else {
                echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Failed", "SUB_MESSAGE" => "Database error."]);
            }
        }
    }

    // New Update Method for Status Changes
    public function update() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOMS, "update"))
            return;

        $arr = filter_input_array(INPUT_POST);
        if (!$arr) {
            $arr = json_decode(file_get_contents("php://input"), true);
        }

        $id = isset($arr['ID']) ? (int) $arr['ID'] : 0;

        if ($id <= 0) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Invalid Room ID."]);
            return;
        }

        // Filter allowed fields for update to avoid accidental overwrites
        $allowedFields = ['STATUS', 'NOTES', 'ROOM_NUMBER', 'TYPE', 'BASE_RATE', 'IS_ACTIVE'];
        $allowedRoomStatuses = ['Reserved', 'Booked', 'CheckedIn', 'Occupied', 'CheckedOut', 'Dirty', 'Available'];
        $updateData = [];

        foreach ($allowedFields as $field) {
            if (isset($arr[$field])) {
                $updateData[$field] = $arr[$field];
            }
        }

        if (isset($updateData['STATUS']) && !in_array($updateData['STATUS'], $allowedRoomStatuses)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Invalid room status."]);
            return;
        }

        $bookingStatus = $this->getCurrentBookingStatus($id);
        if (isset($updateData['STATUS']) && in_array($updateData['STATUS'], array('Available', 'Dirty'))) {
            if ($bookingStatus === 'CheckedIn' || $bookingStatus === 'Occupied') {
                echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room has an in-house guest. Use booking checkout/cancel/change-room flow to release it."));
                return;
            }
            if ($updateData['STATUS'] === 'Available' && ($bookingStatus === 'Reserved' || $bookingStatus === 'Booked')) {
                $updateData['STATUS'] = $bookingStatus; // Keep it reserved but allow cleaning
            }
        }

        if (isset($arr['LAST_CLEANED_AT'])) {
            $updateData['LAST_CLEANED_AT'] = $arr['LAST_CLEANED_AT'];
        }

        if (empty($updateData)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "No data to update."]);
            return;
        }

        $updateData['UPDATED_AT'] = time();

        $dbSave = new DbCompanySave($this->database);
        $result = $dbSave->set_table("HOTEL_ROOMS")->set_columns($updateData)->update(["ID" => $id]);

        if ($result) {
            echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Status updated successfully.", "SUB_MESSAGE" => "Room status changed."]);
        } else {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Database error during update."]);
        }
    }

    public function bulk_update() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOMS, "update"))
            return;

        $arr = filter_input_array(INPUT_POST);
        if (!$arr) {
            $arr = json_decode(file_get_contents("php://input"), true);
        }

        $ids = isset($arr['IDS']) ? $arr['IDS'] : [];
        $status = isset($arr['STATUS']) ? $arr['STATUS'] : '';
        $allowedRoomStatuses = ['Reserved', 'Booked', 'CheckedIn', 'Occupied', 'CheckedOut', 'Dirty', 'Available'];

        if (empty($ids) || !is_array($ids) || empty($status) || !in_array($status, $allowedRoomStatuses)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Invalid Request."]);
            return;
        }

        $updateData = [
            'STATUS' => $status,
            'UPDATED_AT' => time()
        ];

        if ($status === 'Available') {
            $updateData['LAST_CLEANED_AT'] = date('Y-m-d H:i:s');
        }

        $dbSave = new DbCompanySave($this->database);
        $successCount = 0;
        $blockedCount = 0;

        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $bookingStatus = $this->getCurrentBookingStatus($id);
                if (in_array($status, array('Available', 'Dirty'))) {
                    if ($bookingStatus === 'CheckedIn' || $bookingStatus === 'Occupied') {
                        $blockedCount++;
                        continue;
                    }
                    if ($status === 'Available' && ($bookingStatus === 'Reserved' || $bookingStatus === 'Booked')) {
                        $updateData['STATUS'] = $bookingStatus;
                    } else {
                        $updateData['STATUS'] = $status;
                    }
                }
                if ($dbSave->set_table("HOTEL_ROOMS")->set_columns($updateData)->update(["ID" => $id])) {
                    $successCount++;
                }
            }
        }

        if ($successCount > 0) {
            $message = "$successCount rooms updated to $status.";
            if ($blockedCount > 0) {
                $message .= " $blockedCount active rooms skipped.";
            }
            echo json_encode(["SUCCESS" => 1, "MESSAGE" => $message]);
        } else {
            $message = $blockedCount > 0 ? "Rooms have active bookings. Use booking checkout/cancel/change-room flow to release them." : "Failed to update rooms.";
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => $message]);
        }
    }

    public function check_availability() {
        if (!$this->initialize())
            return;
        $canReadRooms = false;
        $userSession = new Session();
        $userAuth = $userSession->setUserDetals($this->database, $this->userId);
        if ($userAuth->getAccess() === "ADMIN" || 
            UserSettings::canRead(UserSettings::HOTEL_ROOMS) || 
            UserSettings::canRead(UserSettings::HOTEL_ADVANCE_BOOKINGS) || 
            UserSettings::canRead(UserSettings::HOTEL_ROOM_ALLOCATIONS) || 
            UserSettings::canRead(UserSettings::HOTEL_DASHBOARD)) {
            $canReadRooms = true;
        }
        if (!$canReadRooms && !$this->requireHotelPermission(UserSettings::HOTEL_ROOMS, "read"))
            return;

        $arr = json_decode(file_get_contents("php://input"), true);
        if (!is_array($arr)) {
            $arr = filter_input_array(INPUT_POST) ?: array();
        }

        $checkIn = isset($arr['CHECK_IN']) ? $arr['CHECK_IN'] : (isset($arr['check_in']) ? $arr['check_in'] : (isset($_GET['check_in']) ? $_GET['check_in'] : filter_input(INPUT_GET, 'check_in')));
        if (!$checkIn) {
            $checkIn = isset($arr['CHECK_IN_DATE']) ? $arr['CHECK_IN_DATE'] : (isset($_GET['CHECK_IN_DATE']) ? $_GET['CHECK_IN_DATE'] : filter_input(INPUT_GET, 'CHECK_IN_DATE'));
        }

        $checkOut = isset($arr['CHECK_OUT']) ? $arr['CHECK_OUT'] : (isset($arr['check_out']) ? $arr['check_out'] : (isset($_GET['check_out']) ? $_GET['check_out'] : filter_input(INPUT_GET, 'check_out')));
        if (!$checkOut) {
            $checkOut = isset($arr['CHECK_OUT_DATE']) ? $arr['CHECK_OUT_DATE'] : (isset($_GET['CHECK_OUT_DATE']) ? $_GET['CHECK_OUT_DATE'] : filter_input(INPUT_GET, 'CHECK_OUT_DATE'));
        }

        $roomType = isset($arr['ROOM_TYPE']) ? trim($arr['ROOM_TYPE']) : (isset($arr['room_type']) ? trim($arr['room_type']) : (isset($arr['ROOM_PREFERENCE']) ? trim($arr['ROOM_PREFERENCE']) : ''));

        if (empty($checkIn) || empty($checkOut)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Dates are required"]);
            return;
        }

        $checkIn = substr(trim($checkIn), 0, 10);
        $checkOut = substr(trim($checkOut), 0, 10);

        $db = new DbCompanyLoader($this->database);

        // 1. Get total rooms of this type (or all if type not specified)
        $totalRoomsQuery = $db->select(array("COUNT(ID) as TOTAL"), "HOTEL_ROOMS")
                ->where(array("IS_ACTIVE" => 1));
        if (!empty($roomType)) {
            $totalRoomsQuery->filter("(TYPE = ? OR CATEGORY = ? OR ROOM_NAME = ?)", array($roomType, $roomType, $roomType));
        }
        $totalRow = $totalRoomsQuery->fetchRow();
        $totalCount = $totalRow ? (int) $totalRow['TOTAL'] : 0;

        // 2. Get overlapping bookings
        // Overlap logic: (br.CHECK_IN_DATE < checkOut) AND (br.CHECK_OUT_DATE > checkIn)
        $bookedQuery = $db->select(array("COUNT(br.ID) as BOOKED"), "HOTEL_BOOKING_ROOMS br")
                ->leftJoin("HOTEL_ROOMS hr", "br.ROOM_ID", "hr.ID")
                ->filter("br.STATUS NOT IN ('Cancelled', 'CheckedOut') AND (br.CHECK_IN_DATE < ? AND br.CHECK_OUT_DATE > ?)", array($checkOut, $checkIn));

        if (!empty($roomType)) {
            $bookedQuery->filter("(hr.TYPE = ? OR hr.CATEGORY = ?)", array($roomType, $roomType));
        }

        $bookedRow = $bookedQuery->fetchRow();
        $bookedCount = $bookedRow ? (int) $bookedRow['BOOKED'] : 0;

        $available = max(0, $totalCount - $bookedCount);

        echo json_encode([
            "SUCCESS" => 1,
            "TOTAL" => $totalCount,
            "BOOKED" => $bookedCount,
            "AVAILABLE" => $available
        ]);
    }

    public function delete($id = 0) {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOMS, "delete"))
            return;
        $id = (int) $id;

        if ($id > 0) {
            $db = new DbCompanySave($this->database);
            // Check dependencies
            $loader = new DbCompanyLoader($this->database);
            $check = $loader->select(array("COUNT(ID) as CNT"), "HOTEL_BOOKING_ROOMS")->where(array("ROOM_ID" => $id))->fetchRow();

            if ($check && $check['CNT'] > 0) {
                echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Cannot delete room with existing bookings."]);
                return;
            }

            if ($db->set_table("HOTEL_ROOMS")->delete(array("ID" => $id))) {
                echo json_encode(array("SUCCESS" => 1, "MESSAGE" => "Room deleted."));
            } else {
                echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Failed to delete."]);
            }
        }
    }

}
