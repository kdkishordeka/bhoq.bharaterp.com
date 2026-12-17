<?php

class night_audit extends Controller {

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

    private function getAuditDate() {
        $inputDate = filter_input(INPUT_POST, 'AUDIT_DATE') ?: filter_input(INPUT_GET, 'AUDIT_DATE');
        $today = date('Y-m-d');
        if (!$inputDate) {
            return $today;
        }
        $parsed = date_create_from_format('Y-m-d', $inputDate);
        if (!$parsed || date_format($parsed, 'Y-m-d') !== $inputDate) {
            return $today;
        }
        if ($inputDate > $today) {
            return $today;
        }
        return $inputDate;
    }

    private function calculateRoomRentPreview($booking) {
        $baseRate = isset($booking['BASE_RATE']) ? floatval($booking['BASE_RATE']) : 0;
        $extra = (isset($booking['EXTRA_BED_CHARGE']) ? floatval($booking['EXTRA_BED_CHARGE']) : 0) * (isset($booking['EXTRA_BEDS']) ? intval($booking['EXTRA_BEDS']) : 0);
        $dailyTotal = $baseRate + $extra;
        $discount = 0;
        if (isset($booking['DISCOUNT_TYPE']) && $booking['DISCOUNT_TYPE'] == 'Percentage') {
            $discount = $dailyTotal * (floatval($booking['DISCOUNT_VALUE']) / 100);
        } else {
            $discount = isset($booking['DISCOUNT_VALUE']) ? floatval($booking['DISCOUNT_VALUE']) : 0;
        }
        $taxable = max(0, $dailyTotal - $discount);
        $taxRate = ($taxable > 7500) ? 0.18 : (($taxable > 1000) ? 0.05 : 0.00);
        $taxAmount = $taxable * $taxRate;
        $total = $taxable + $taxAmount;

        return array(
            "TAXABLE" => round($taxable, 2),
            "TAX_RATE" => $taxRate * 100,
            "TAX_AMOUNT" => round($taxAmount, 2),
            "TOTAL" => round($total, 2)
        );
    }

    /**
     * Preview the Audit actions before committing
     */
    public function preview() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_NIGHT_AUDIT, "read"))
            return;

        $date = $this->getAuditDate();
        $db = new DbCompanyLoader($this->database);

        // Preview the same rooms that folio/autoPostRoomCharges will post:
        // only stays that are actually CheckedIn/Occupied for the audit date.
        $activeBookings = $db->select(["br.*", "b.ID as BOOKING_ID", "b.BOOKING_CODE", "b.CUSTOMER_NAME"], "HOTEL_BOOKING_ROOMS br")
                ->innerJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                ->filter("br.STATUS IN (?, ?) AND br.CHECK_IN_DATE <= ? AND (br.CHECK_OUT_DATE > ? OR br.STATUS IN (?, ?))", ["CheckedIn", "Occupied", $date, $date, "CheckedIn", "Occupied"])
                ->fetchAll();

        $auditList = [];
        $pendingTotal = 0;

        foreach ($activeBookings as $booking) {
            // 2. Check if Rent already posted for today
            $check = $db->select(["COUNT(ID) as CNT", "SUM(TOTAL_AMOUNT) AS TOTAL"], "HOTEL_FOLIO_CHARGES")
                    ->filter("BOOKING_ID = ? AND ROOM_ID = ? AND CHARGE_TYPE = ? AND (CHARGE_DATE = ? OR CHARGE_DATE = ?) AND (IS_VOID = 0 OR IS_VOID IS NULL)", [
                        $booking['BOOKING_ID'],
                        $booking['ROOM_ID'],
                        "ROOM_RENT",
                        $date,
                        Dates::get_first_millis($date)
                    ])
                    ->fetchRow();

            if ($check && intval($check['CNT']) == 0) {
                $rent = $this->calculateRoomRentPreview($booking);
                $pendingTotal += $rent["TOTAL"];

                $auditList[] = [
                    "BOOKING_ID" => $booking['BOOKING_ID'],
                    "BOOKING_CODE" => isset($booking['BOOKING_CODE']) ? $booking['BOOKING_CODE'] : "",
                    "GUEST" => $booking['CUSTOMER_NAME'],
                    "ROOM" => $booking['ROOM_NUMBER'],
                    "TAXABLE" => $rent["TAXABLE"],
                    "AMOUNT" => $rent["TOTAL"],
                    "TAX" => $rent["TAX_AMOUNT"],
                    "STATUS" => "PENDING"
                ];
            }
        }

        $chargeDateExpr = "CASE
            WHEN CAST(CHARGE_DATE AS CHAR) REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' THEN CAST(CHARGE_DATE AS CHAR)
            WHEN CAST(CHARGE_DATE AS CHAR) REGEXP '^[0-9]{13}$' THEN DATE(FROM_UNIXTIME(CHARGE_DATE / 1000))
            WHEN CAST(CHARGE_DATE AS CHAR) REGEXP '^[0-9]{10}$' THEN DATE(FROM_UNIXTIME(CHARGE_DATE))
            ELSE DATE(FROM_UNIXTIME(CASE WHEN CREATE_ON > 9999999999 THEN CREATE_ON / 1000 ELSE CREATE_ON END))
        END";
        $paymentDateExpr = "CASE
            WHEN CAST(PAYMENT_DATE AS CHAR) REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' THEN CAST(PAYMENT_DATE AS CHAR)
            WHEN CAST(PAYMENT_DATE AS CHAR) REGEXP '^[0-9]{13}$' THEN DATE(FROM_UNIXTIME(PAYMENT_DATE / 1000))
            WHEN CAST(PAYMENT_DATE AS CHAR) REGEXP '^[0-9]{10}$' THEN DATE(FROM_UNIXTIME(PAYMENT_DATE))
            ELSE DATE(FROM_UNIXTIME(CASE WHEN CREATE_ON > 9999999999 THEN CREATE_ON / 1000 ELSE CREATE_ON END))
        END";

        $chargeSql = "SELECT
                SUM(CASE WHEN CHARGE_TYPE = 'ROOM_RENT' THEN TOTAL_AMOUNT ELSE 0 END) AS ROOM_RENT_TOTAL,
                SUM(CASE WHEN CHARGE_TYPE != 'ROOM_RENT' THEN TOTAL_AMOUNT ELSE 0 END) AS SERVICE_TOTAL,
                COUNT(CASE WHEN CHARGE_TYPE = 'ROOM_RENT' THEN ID END) AS ROOM_RENT_COUNT,
                COUNT(CASE WHEN CHARGE_TYPE != 'ROOM_RENT' THEN ID END) AS SERVICE_COUNT
            FROM HOTEL_FOLIO_CHARGES
            WHERE (IS_VOID = 0 OR IS_VOID IS NULL) AND " . $chargeDateExpr . " = ?";
        $chargeStmt = $db->prepare($chargeSql);
        $chargeStmt->execute(array($date));
        $chargeSummary = $chargeStmt->fetch(PDO::FETCH_ASSOC);
        if (!$chargeSummary) {
            $chargeSummary = array();
        }

        $paymentSql = "SELECT
                SUM(CASE WHEN AMOUNT > 0 THEN AMOUNT ELSE 0 END) AS RECEIVED_TOTAL,
                SUM(CASE WHEN AMOUNT < 0 THEN ABS(AMOUNT) ELSE 0 END) AS REFUND_TOTAL,
                SUM(AMOUNT) AS NET_TOTAL,
                COUNT(ID) AS PAYMENT_COUNT
            FROM HOTEL_FOLIO_PAYMENTS
            WHERE (IS_VOID = 0 OR IS_VOID IS NULL) AND " . $paymentDateExpr . " = ?";
        $paymentStmt = $db->prepare($paymentSql);
        $paymentStmt->execute(array($date));
        $paymentSummary = $paymentStmt->fetch(PDO::FETCH_ASSOC);
        if (!$paymentSummary) {
            $paymentSummary = array();
        }

        $checkoutRows = $db->select(array("ID", "BOOKING_CODE", "CUSTOMER_NAME", "CHECK_OUT_DATE", "STATUS", "BALANCE_AMOUNT"), "HOTEL_BOOKINGS")
                ->filter("CHECK_OUT_DATE = ? AND STATUS IN (?, ?)", array($date, "CheckedIn", "Occupied"))
                ->order("ID", "ASC")
                ->fetchAll();
        if (!$checkoutRows) {
            $checkoutRows = array();
        }

        $dirtyRooms = $db->select(array("ID", "ROOM_NUMBER", "ROOM_NAME", "FLOOR", "STATUS", "LAST_CLEANED_AT"), "HOTEL_ROOMS")
                ->filter("STATUS IN (?, ?)", array("Dirty", "CheckedOut"))
                ->order("FLOOR", "ASC")
                ->fetchAll();
        if (!$dirtyRooms) {
            $dirtyRooms = array();
        }

        $duesSql = "SELECT
                b.ID,
                b.BOOKING_CODE,
                b.CUSTOMER_NAME,
                b.STATUS,
                GREATEST(GREATEST(COALESCE(b.TOTAL_AMOUNT,0), COALESCE(rt.ROOM_TOTAL,0), COALESCE(fc.POSTED_TOTAL,0)) - COALESCE(fp.NET_TOTAL,0), 0) AS BALANCE_AMOUNT
            FROM HOTEL_BOOKINGS b
            LEFT JOIN (
                SELECT BOOKING_ID, SUM(TOTAL_AMOUNT) AS ROOM_TOTAL
                FROM HOTEL_BOOKING_ROOMS
                WHERE STATUS != 'Cancelled'
                GROUP BY BOOKING_ID
            ) rt ON rt.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID, SUM(TOTAL_AMOUNT) AS POSTED_TOTAL
                FROM HOTEL_FOLIO_CHARGES
                WHERE (IS_VOID = 0 OR IS_VOID IS NULL)
                GROUP BY BOOKING_ID
            ) fc ON fc.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID, SUM(AMOUNT) AS NET_TOTAL
                FROM HOTEL_FOLIO_PAYMENTS
                WHERE (IS_VOID = 0 OR IS_VOID IS NULL)
                GROUP BY BOOKING_ID
            ) fp ON fp.BOOKING_ID = b.ID
            WHERE b.IS_ACTIVE != 0 AND b.STATUS IN ('CheckedIn','Occupied','CheckedOut')
            HAVING BALANCE_AMOUNT > 0
            ORDER BY BALANCE_AMOUNT DESC";
        $duesStmt = $db->prepare($duesSql);
        $duesStmt->execute();
        $dueRows = $duesStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$dueRows) {
            $dueRows = array();
        }
        $dueTotal = 0;
        foreach ($dueRows as $dueRow) {
            $dueTotal += isset($dueRow["BALANCE_AMOUNT"]) ? floatval($dueRow["BALANCE_AMOUNT"]) : 0;
        }

        $summary = array(
            "AUDIT_DATE" => $date,
            "ACTIVE_ROOM_COUNT" => count($activeBookings),
            "PENDING_POSTING_COUNT" => count($auditList),
            "PENDING_POSTING_TOTAL" => round($pendingTotal, 2),
            "POSTED_ROOM_RENT_TOTAL" => isset($chargeSummary["ROOM_RENT_TOTAL"]) ? round(floatval($chargeSummary["ROOM_RENT_TOTAL"]), 2) : 0,
            "ROOM_RENT_COUNT" => isset($chargeSummary["ROOM_RENT_COUNT"]) ? intval($chargeSummary["ROOM_RENT_COUNT"]) : 0,
            "SERVICE_CHARGE_TOTAL" => isset($chargeSummary["SERVICE_TOTAL"]) ? round(floatval($chargeSummary["SERVICE_TOTAL"]), 2) : 0,
            "SERVICE_CHARGE_COUNT" => isset($chargeSummary["SERVICE_COUNT"]) ? intval($chargeSummary["SERVICE_COUNT"]) : 0,
            "PAYMENT_RECEIVED_TOTAL" => isset($paymentSummary["RECEIVED_TOTAL"]) ? round(floatval($paymentSummary["RECEIVED_TOTAL"]), 2) : 0,
            "REFUND_TOTAL" => isset($paymentSummary["REFUND_TOTAL"]) ? round(floatval($paymentSummary["REFUND_TOTAL"]), 2) : 0,
            "NET_COLLECTION_TOTAL" => isset($paymentSummary["NET_TOTAL"]) ? round(floatval($paymentSummary["NET_TOTAL"]), 2) : 0,
            "PAYMENT_COUNT" => isset($paymentSummary["PAYMENT_COUNT"]) ? intval($paymentSummary["PAYMENT_COUNT"]) : 0,
            "CHECKOUT_PENDING_COUNT" => count($checkoutRows),
            "DIRTY_ROOM_COUNT" => count($dirtyRooms),
            "PENDING_DUE_COUNT" => count($dueRows),
            "PENDING_DUE_TOTAL" => round($dueTotal, 2)
        );

        echo json_encode(array(
            "SUCCESS" => 1,
            "DATE" => $date,
            "SUMMARY" => $summary,
            "PENDING_POSTINGS" => $auditList,
            "CHECKOUT_PENDING" => $checkoutRows,
            "DIRTY_ROOMS" => $dirtyRooms,
            "PENDING_DUES" => $dueRows
        ));
    }

    /**
     * Execute the Night Audit
     */
    public function run() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_NIGHT_AUDIT, "create"))
            return;
        require_once "app/req/folio.php";
        $folio = new folio();
        $folio->autoPostRoomCharges();
    }

}
