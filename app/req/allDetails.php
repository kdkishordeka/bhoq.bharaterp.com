<?php

class allDetails extends Controller {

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

        return false;
    }

    public function index($id = 0) {
        $this->get_id($id);
    }

    public function getById($id = 0) {
        $this->get_id($id);
    }

    public function get_id($id = 0) {
        $isAuth = $this->initialize();
        $id = (int) $id;

        $response = array(
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "RS" => null
        );

        if (!$isAuth) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if ($id <= 0) {
            $response["MESSAGE"] = "INVALID_ID";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);

        // 1. Fetch Booking Master Record
        $booking = $db->select(["*"], "VIEW_HOTEL_BOOKING_ROOMS")
                ->where(["ID" => $id])
                ->fetchRow();

        if (!$booking) {
            $booking = $db->select(["*"], "HOTEL_BOOKINGS")
                    ->where(["ID" => $id])
                    ->fetchRow();
        }

        if (!$booking) {
            $response["MESSAGE"] = "BOOKING_NOT_FOUND";
            $response["RS"] = "Booking ID $id not found.";
            echo json_encode($response);
            return;
        }

        $bookingId = (int) (isset($booking["BOOKING_ID"]) && intval($booking["BOOKING_ID"]) > 0 ? $booking["BOOKING_ID"] : $booking["ID"]);

        // 2. Fetch Allocated Rooms
        $rooms = $db->select(array(
                    "br.*",
                    "hr.ROOM_NUMBER AS MASTER_ROOM_NUMBER",
                    "hr.TYPE AS MASTER_ROOM_TYPE",
                    "hr.CATEGORY AS MASTER_ROOM_CATEGORY",
                    "hr.FLOOR AS MASTER_ROOM_FLOOR",
                    "hr.BASE_RATE AS MASTER_BASE_RATE"
                ), "HOTEL_BOOKING_ROOMS br")
                ->leftJoin("HOTEL_ROOMS hr", "br.ROOM_ID", "hr.ID")
                ->where(array("br.BOOKING_ID" => $bookingId))
                ->fetchAll();
        if (!$rooms) {
            $rooms = array();
        }

        // 3. Fetch Customer/Guest Info
        $customerId = intval(isset($booking["CUSTOMER_ID"]) ? $booking["CUSTOMER_ID"] : 0);
        $customer = null;
        if ($customerId > 0) {
            $customer = $db->select(["*"], "CUSTOMERS")
                    ->where(["ID" => $customerId])
                    ->fetchRow();
        }

        // 4. Fetch Folio Charges
        $charges = $db->select(["*"], "HOTEL_FOLIO_CHARGES")
                ->where(["BOOKING_ID" => $bookingId, "IS_VOID" => 0])
                ->order("ID", "ASC")
                ->fetchAll();
        if (!$charges) {
            $charges = array();
        }

        // 5. Fetch Folio Payments
        $payments = $db->select(["*"], "HOTEL_FOLIO_PAYMENTS")
                ->where(["BOOKING_ID" => $bookingId, "IS_VOID" => 0])
                ->order("ID", "ASC")
                ->fetchAll();
        if (!$payments) {
            $payments = array();
        }

        // 6. Compute Financial Summary
        $totalCharges = 0;
        foreach ($charges as $c) {
            $totalCharges += floatval(isset($c["TOTAL_AMOUNT"]) ? $c["TOTAL_AMOUNT"] : 0);
        }

        $totalPaid = 0;
        foreach ($payments as $p) {
            $totalPaid += floatval(isset($p["AMOUNT"]) ? $p["AMOUNT"] : 0);
        }

        if ($totalCharges <= 0 && isset($booking["TOTAL_AMOUNT"])) {
            $totalCharges = floatval($booking["TOTAL_AMOUNT"]);
        }

        $balance = $totalCharges - $totalPaid;
        if ($balance < 0) {
            $balance = 0;
        }

        $paymentStatus = "Unpaid";
        if ($totalPaid >= $totalCharges && $totalCharges > 0) {
            $paymentStatus = "Paid";
        } else if ($totalPaid > 0) {
            $paymentStatus = "Partial";
        }

        $booking["ROOMS"] = $rooms;
        $booking["CUSTOMER"] = $customer;
        $booking["CHARGES"] = $charges;
        $booking["PAYMENTS"] = $payments;
        $booking["SUMMARY"] = array(
            "TOTAL_CHARGES" => round($totalCharges, 2),
            "TOTAL_PAID" => round($totalPaid, 2),
            "BALANCE" => round($balance, 2),
            "PAYMENT_STATUS" => $paymentStatus
        );

        $response["SUCCESS"] = 1;
        $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $booking;

        echo json_encode($response);
    }
}
