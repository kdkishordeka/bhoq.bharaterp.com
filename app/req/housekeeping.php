<?php

class housekeeping extends Controller {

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
        echo json_encode(array("SUCCESS" => -1, "MESSAGE" => "UNAUTHORIZED"));
        return false;
    }

    private function requireHotelPermission($code, $action) {
        if (Session::isAdmin()) {
            return true;
        }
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
        $row = $db->select(array("STATUS"), "HOTEL_BOOKING_ROOMS")
                ->filter("ROOM_ID = ? AND STATUS IN (?, ?, ?, ?)", array($roomId, "Reserved", "Booked", "CheckedIn", "Occupied"))
                ->order("FIELD(STATUS, 'CheckedIn', 'Occupied', 'Reserved', 'Booked')", "ASC")
                ->fetchRow();

        return $row ? $row["STATUS"] : null;
    }

    /**
     * Get list of rooms that require housekeeping.
     */
    public function index() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_HOUSEKEEPING, "read"))
            return;

        $db = new DbCompanyLoader($this->database);

        // With the final room status enum, housekeeping works from Dirty -> Available.
        $statusFilter = "STATUS IN ('Dirty', 'CheckedOut')";

        $rooms = $db->select(array("ID", "ROOM_NUMBER", "ROOM_NAME", "FLOOR", "STATUS", "NOTES", "LAST_CLEANED_AT"), "HOTEL_ROOMS")
                ->filter($statusFilter, array())
                ->order("FLOOR", "ASC")
                ->fetchAll();

        echo json_encode(array("SUCCESS" => 1, "RS" => $rooms));
    }

    /**
     * Mark a room as Available.
     */
    public function mark_clean() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_HOUSEKEEPING, "update"))
            return;

        $id = filter_input(INPUT_POST, 'ROOM_ID', FILTER_VALIDATE_INT);
        $notes = filter_input(INPUT_POST, 'NOTES');

        if (!$id) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Invalid Room ID"]);
            return;
        }

        $bookingStatus = $this->getCurrentBookingStatus($id);
        if ($bookingStatus === "CheckedIn" || $bookingStatus === "Occupied") {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room has an in-house guest. Complete checkout/cancel/change-room before marking available."));
            return;
        }

        $targetStatus = ($bookingStatus === "Reserved" || $bookingStatus === "Booked") ? $bookingStatus : "Available";

        $dbSave = new DbCompanySave($this->database);
        $update = $dbSave->set_table("HOTEL_ROOMS")
                ->set_columns(array(
                    "STATUS" => $targetStatus,
                    "LAST_CLEANED_AT" => date('Y-m-d H:i:s'),
                    "NOTES" => $notes, // Optional log
                    "UPDATED_AT" => time()
                ))
                ->update(array("ID" => $id));

        if ($update !== false) {
            echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Room marked as $targetStatus"]);
        } else {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Database Update Failed"]);
        }
    }

    /**
     * Set a housekeeping room status.
     */
    public function set_status() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_HOUSEKEEPING, "update"))
            return;

        $id = filter_input(INPUT_POST, 'ROOM_ID', FILTER_VALIDATE_INT);
        $status = filter_input(INPUT_POST, 'STATUS');
        $notes = filter_input(INPUT_POST, 'NOTES');

        if (!$id || !in_array($status, array('Dirty', 'Available'))) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Invalid Data"));
            return;
        }

        $bookingStatus = $this->getCurrentBookingStatus($id);
        if ($bookingStatus === 'CheckedIn' || $bookingStatus === 'Occupied') {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room has an in-house guest. Complete checkout/cancel/change-room before changing housekeeping status."));
            return;
        }

        $isClean = $status === 'Available';
        if ($status === 'Available' && ($bookingStatus === 'Reserved' || $bookingStatus === 'Booked')) {
            $status = $bookingStatus; // Keep it reserved but mark as clean
        }

        $columns = array(
            "STATUS" => $status,
            "NOTES" => $notes,
            "UPDATED_AT" => time()
        );
        if ($isClean) {
            $columns["LAST_CLEANED_AT"] = date('Y-m-d H:i:s');
        }

        $dbSave = new DbCompanySave($this->database);
        $update = $dbSave->set_table("HOTEL_ROOMS")
                ->set_columns($columns)
                ->update(array("ID" => $id));

        if ($update !== false) {
            echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Room status updated to $status"]);
        } else {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Database Update Failed"]);
        }
    }

    /**
     *  Assign Housekeeper (Simplistic implementation - just updating a note or field)
     *  Ideally we would have a STAFF table. For now, we put name in NOTES or similar helper.
     */
    public function assign() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_HOUSEKEEPING, "update"))
            return;
        // Placeholder for future expansion
    }

}
