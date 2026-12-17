<?php

class hotel_food_order extends Controller {

    private $database = null;
    private $userId = 1;

    private function initialize() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            $this->send_response(array("SUCCESS" => -1, "MESSAGE" => "UNAUTHORIZED", "RS" => array()));
            return false;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        return true;
    }

    private function send_response($response) {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode(is_array($response) ? $response : array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array()));
    }

    private function requireHotelPermission($code, $action) {
        $session = new Session();
        $userAuth = $session->setUserDetals($this->database, $this->userId);
        if ($userAuth && $userAuth->getAccess() === "ADMIN") {
            return true;
        }
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("IS_READ", "IS_CREATE", "IS_UPDATE", "IS_DELETE"), tableName::T_USER_SETTINGS)
                ->filter("USER_ID = ? AND CODE = ? AND IS_ACTIVE = ?", array($this->userId, $code, 1))
                ->fetchRow();
        $allowed = false;
        if ($row) {
            if ($action === "read") $allowed = intval($row["IS_READ"]) > 0;
            if ($action === "create") $allowed = intval($row["IS_CREATE"]) > 0;
            if ($action === "update") $allowed = intval($row["IS_UPDATE"]) > 0;
            if ($action === "delete") $allowed = intval($row["IS_DELETE"]) > 0;
        }
        if ($allowed) {
            return true;
        }
        $this->send_response(array("SUCCESS" => -2, "MESSAGE" => "NO_PERMISSION", "RS" => array()));
        return false;
    }

    private function requestData() {
        $data = filter_input_array(INPUT_POST);
        if (!is_array($data) || count($data) === 0) {
            $data = json_decode(file_get_contents("php://input"), true);
        }
        return is_array($data) ? $data : array();
    }

    public function lists() {
        if (!$this->initialize() || !$this->requireHotelPermission(UserSettings::HOTEL_FOOD_ORDERING, "read")) {
            return;
        }
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
        $roomId = intval(isset($_GET["booking_room_id"]) ? $_GET["booking_room_id"] : 0);
        $db = new DbCompanyLoader($this->database);
        $query = $db->select(array(
                    "h.*",
                    "m.VCH_NO AS VCH_NO",
                    "m.GRAND_TOTAL AS GRAND_TOTAL",
                    "m.VCH_STATUS AS KOT_STATUS",
                    "m.CREATE_ON AS KOT_CREATE_ON"
                ), tableName::HOTEL_FOOD_ORDERS . " h")
                ->leftJoin(tableName::INV_VOUCHER_MASTER_ORDER . " m", "h.KOT_MASTER_ID", "m.ID")
                ->where(array("h.IS_ACTIVE" => 1));
        if ($roomId > 0) {
            $query->filter("h.BOOKING_ROOM_ID = ?", array($roomId));
        }
        $rows = $query->order("h.ID", "DESC")->fetchAll();
        $this->send_response(array("SUCCESS" => 1, "MESSAGE" => "TXN_SUCCESS", "RS" => is_array($rows) ? $rows : array()));
    }

    public function mark_served() {
        if (!$this->initialize() || !$this->requireHotelPermission(UserSettings::HOTEL_FOOD_ORDERING, "update")) {
            return;
        }
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
        $data = $this->requestData();
        $masterId = intval(isset($data["KOT_MASTER_ID"]) ? $data["KOT_MASTER_ID"] : 0);
        if ($masterId <= 0) {
            $this->send_response(array("SUCCESS" => 0, "MESSAGE" => "KOT_REQUIRED", "RS" => array()));
            return;
        }
        $db = new DbCompanyLoader($this->database);
        $bridge = $db->select(array(" * "), tableName::HOTEL_FOOD_ORDERS)
                ->where(array("KOT_MASTER_ID" => $masterId, "IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$bridge) {
            $this->send_response(array("SUCCESS" => 0, "MESSAGE" => "HOTEL_FOOD_ORDER_NOT_FOUND", "RS" => array()));
            return;
        }
        $status = strtoupper(trim(isset($bridge["STATUS"]) ? $bridge["STATUS"] : "OPEN"));
        if ($status === "POSTED") {
            $this->send_response(array("SUCCESS" => 1, "MESSAGE" => "ALREADY_POSTED", "RS" => $bridge));
            return;
        }
        $saved = new DbCompanySave($this->database);
        $saved->set_table(tableName::HOTEL_FOOD_ORDERS)
                ->set_columns(array("STATUS" => "SERVED", "UPDATE_ON" => time(), "UPDATE_BY" => $this->userId, "LAST_ERROR" => null))
                ->update(array("ID" => intval($bridge["ID"]), "IS_ACTIVE" => 1));
        $bridge["STATUS"] = "SERVED";
        $this->send_response(array("SUCCESS" => 1, "MESSAGE" => "MARKED_SERVED", "RS" => $bridge));
    }

    public function post_to_folio() {
        if (!$this->initialize() || !$this->requireHotelPermission(UserSettings::HOTEL_FOOD_ORDERING, "update") || !$this->requireHotelPermission(UserSettings::HOTEL_FOLIO_CHARGES, "create")) {
            return;
        }
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
        $data = $this->requestData();
        $masterId = intval(isset($data["KOT_MASTER_ID"]) ? $data["KOT_MASTER_ID"] : 0);
        if ($masterId <= 0) {
            $this->send_response(array("SUCCESS" => 0, "MESSAGE" => "KOT_REQUIRED", "RS" => array()));
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $pdo = $db->pdo();
        try {
            $pdo->beginTransaction();
            $bridgeStmt = $pdo->prepare("SELECT * FROM " . tableName::HOTEL_FOOD_ORDERS . " WHERE KOT_MASTER_ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $bridgeStmt->execute(array($masterId));
            $bridge = $bridgeStmt->fetch(PDO::FETCH_ASSOC);
            if (!$bridge) {
                throw new RuntimeException("HOTEL_FOOD_ORDER_NOT_FOUND");
            }
            if (strtoupper(trim($bridge["STATUS"])) === "POSTED" && intval($bridge["FOLIO_CHARGE_ID"]) > 0) {
                $pdo->commit();
                $this->send_response(array("SUCCESS" => 1, "MESSAGE" => "ALREADY_POSTED", "RS" => $bridge));
                return;
            }
            if (strtoupper(trim($bridge["STATUS"])) !== "SERVED") {
                throw new RuntimeException("KOT_MUST_BE_SERVED");
            }

            $roomStmt = $pdo->prepare(
                    "SELECT br.ID, br.BOOKING_ID, br.ROOM_ID, br.ROOM_NUMBER, br.STATUS,
                            b.STATUS AS BOOKING_STATUS
                     FROM " . tableName::HOTEL_BOOKING_ROOMS . " br
                     INNER JOIN " . tableName::HOTEL_BOOKINGS . " b ON b.ID = br.BOOKING_ID
                     WHERE br.ID = ? AND br.BOOKING_ID = ?
                       AND br.STATUS IN ('CheckedIn', 'Occupied')
                       AND b.STATUS NOT IN ('Cancelled', 'CheckedOut', 'NoShow')
                     FOR UPDATE"
            );
            $roomStmt->execute(array(intval($bridge["BOOKING_ROOM_ID"]), intval($bridge["BOOKING_ID"])));
            $room = $roomStmt->fetch(PDO::FETCH_ASSOC);
            if (!$room) {
                throw new RuntimeException("ROOM_SERVICE_ROOM_INVALID");
            }

            $masterStmt = $pdo->prepare("SELECT ID, VCH_NO, GRAND_TOTAL, TOTAL_AMOUNT, TAX_AMOUNT FROM " . tableName::INV_VOUCHER_MASTER_ORDER . " WHERE ID = ? AND VCH_TYPE = 'KOT' AND IS_ACTIVE = 1 FOR UPDATE");
            $masterStmt->execute(array($masterId));
            $master = $masterStmt->fetch(PDO::FETCH_ASSOC);
            if (!$master) {
                throw new RuntimeException("KOT_NOT_FOUND");
            }
            $total = floatval($master["GRAND_TOTAL"]);
            if ($total <= 0) {
                $total = floatval($master["TOTAL_AMOUNT"]);
            }
            if ($total <= 0) {
                $itemStmt = $pdo->prepare("SELECT COALESCE(SUM(COALESCE(TOTAL_AMOUNT_INCL_TAX, TOTAL_AMOUNT)), 0) FROM " . tableName::INV_VOUCHER_ITEM_ORDER . " WHERE MASTER_ID = ? AND IS_ACTIVE = 1 AND COALESCE(QNTY_BILLED, QNTY, 0) > 0");
                $itemStmt->execute(array($masterId));
                $total = floatval($itemStmt->fetchColumn());
            }
            if ($total <= 0) {
                throw new RuntimeException("KOT_AMOUNT_REQUIRED");
            }
            $taxAmount = max(0, floatval($master["TAX_AMOUNT"]));
            $taxPercent = $total > $taxAmount && $taxAmount > 0 ? round(($taxAmount / ($total - $taxAmount)) * 100, 2) : 0;
            $description = "Food KOT " . (trim(strval($master["VCH_NO"])) !== "" ? $master["VCH_NO"] : ("#" . $masterId)) . " - Room " . $room["ROOM_NUMBER"];
            $chargeStmt = $pdo->prepare(
                    "INSERT INTO " . tableName::HOTEL_FOLIO_CHARGES . "
                     (BOOKING_ID, ROOM_ID, CHARGE_DATE, CHARGE_TYPE, DESCRIPTION, QTY, UNIT_PRICE,
                      TAX_PERCENT, TAX_AMOUNT, TOTAL_AMOUNT, ITEM_ID, GODOWN_ID, PRICING_ID,
                      CREATED_BY, CREATE_ON, IS_ACTIVE)
                     VALUES (?, ?, ?, 'FOOD_KOT', ?, 1, ?, ?, ?, ?, 0, 0, 0, ?, ?, 1)"
            );
            $chargeStmt->execute(array(
                intval($room["BOOKING_ID"]), intval($room["ROOM_ID"]), Dates::get_current_millis(), $description,
                $total, $taxPercent, $taxAmount, $total, intval($this->userId), time()
            ));
            $chargeId = intval($pdo->lastInsertId());
            if ($chargeId <= 0) {
                throw new RuntimeException("FOLIO_CHARGE_CREATE_FAILED");
            }

            $folioChargesStmt = $pdo->prepare("SELECT COALESCE(SUM(TOTAL_AMOUNT), 0) FROM " . tableName::HOTEL_FOLIO_CHARGES . " WHERE BOOKING_ID = ? AND IS_VOID = 0 AND IS_ACTIVE = 1");
            $folioChargesStmt->execute(array(intval($room["BOOKING_ID"])));
            $folioCharges = floatval($folioChargesStmt->fetchColumn());
            $roomAmountStmt = $pdo->prepare("SELECT COALESCE(SUM(TOTAL_AMOUNT), 0) FROM " . tableName::HOTEL_BOOKING_ROOMS . " WHERE BOOKING_ID = ? AND STATUS != 'Cancelled'");
            $roomAmountStmt->execute(array(intval($room["BOOKING_ID"])));
            $roomAmount = floatval($roomAmountStmt->fetchColumn());
            $paidStmt = $pdo->prepare("SELECT COALESCE(SUM(AMOUNT), 0) FROM " . tableName::HOTEL_FOLIO_PAYMENTS . " WHERE BOOKING_ID = ? AND IS_VOID = 0 AND IS_ACTIVE = 1");
            $paidStmt->execute(array(intval($room["BOOKING_ID"])));
            $paid = floatval($paidStmt->fetchColumn());
            $totalCharges = $folioCharges + $roomAmount;
            $rawBalance = $totalCharges - $paid;
            $balance = max(0, $rawBalance);
            $paymentStatus = $rawBalance < 0 ? "Overpaid" : ($balance <= 0 && $totalCharges > 0 ? "Paid" : ($paid > 0 ? "Partial" : "Unpaid"));
            $bookingUpdate = $pdo->prepare("UPDATE " . tableName::HOTEL_BOOKINGS . " SET TOTAL_AMOUNT = ?, ADVANCE_PAID = ?, BALANCE_AMOUNT = ?, PAYMENT_STATUS = ?, UPDATED_AT = ? WHERE ID = ?");
            $bookingUpdate->execute(array($totalCharges, $paid, $balance, $paymentStatus, time(), intval($room["BOOKING_ID"])));

            $bridgeUpdate = $pdo->prepare("UPDATE " . tableName::HOTEL_FOOD_ORDERS . " SET STATUS = 'POSTED', FOLIO_CHARGE_ID = ?, POSTED_AT = ?, POSTED_BY = ?, UPDATE_ON = ?, UPDATE_BY = ?, LAST_ERROR = NULL WHERE ID = ? AND IS_ACTIVE = 1");
            $bridgeUpdate->execute(array($chargeId, time(), intval($this->userId), time(), intval($this->userId), intval($bridge["ID"])));
            $bridge["STATUS"] = "POSTED";
            $bridge["FOLIO_CHARGE_ID"] = $chargeId;
            $pdo->commit();
            $this->send_response(array("SUCCESS" => 1, "MESSAGE" => "FOLIO_POSTED", "RS" => $bridge));
        } catch (Exception $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = in_array($exception->getMessage(), array("HOTEL_FOOD_ORDER_NOT_FOUND", "KOT_MUST_BE_SERVED", "ROOM_SERVICE_ROOM_INVALID", "KOT_NOT_FOUND", "KOT_AMOUNT_REQUIRED"), true) ? $exception->getMessage() : "FOLIO_POST_FAILED";
            $this->send_response(array("SUCCESS" => 0, "MESSAGE" => $message, "RS" => array()));
        }
    }
}
