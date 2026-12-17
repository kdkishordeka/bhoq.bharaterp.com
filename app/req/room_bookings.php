<?php

class room_bookings extends Controller {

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

    private function getRoomStatusFromBookingStatus($status, $fallbackStatus) {
        if (in_array($status, array("CheckedIn", "Occupied"))) {
            return "Occupied";
        }
        if (in_array($status, array("Reserved", "Booked"))) {
            return $status;
        }
        if (in_array($fallbackStatus, array("CheckedIn", "Occupied", "CheckedOut"))) {
            return "Dirty";
        }
        return "Available";
    }

    private function getBookingRoomStatusFromBookingStatus($status) {
        if (in_array($status, array("CheckedIn", "Occupied"))) {
            return "Occupied";
        }
        if (in_array($status, array("Reserved", "Booked", "Pending", "Confirmed", "Tentative"))) {
            return "Reserved";
        }
        if ($status === "CheckedOut") {
            return "CheckedOut";
        }
        if ($status === "Cancelled") {
            return "Cancelled";
        }
        return "Reserved";
    }

    private function getHotelGstRate($perNightRate) {
        $perNightRate = floatval($perNightRate);
        if ($perNightRate > 7500) {
            return 0.18;
        } else if ($perNightRate > 1000) {
            return 0.05;
        } else {
            return 0.00;
        }
    }

    private function getRoomBookingServiceItem($taxPercent) {
        $taxPercent = floatval($taxPercent);
        if ($taxPercent <= 0) {
            $taxPercent = 12;
        }

        $db = new DbCompanyLoader($this->database);
        $item = $db->select(array("*"), "VIEW_INVENTORY_MASTER")
                ->where(array("ITEM_CODE" => "HOT-ROOM-BOOKING", "IS_ACTIVE" => 1))
                ->fetchRow();
        if ($item) {
            return $item;
        }

        $master = $db->select(array("*"), "INVENTORY_MASTER")
                ->where(array("ITEM_CODE" => "HOT-ROOM-BOOKING", "IS_ACTIVE" => 1))
                ->fetchRow();

        $dbSave = new DbCompanySave($this->database);
        $now = time();
        if (!$master) {
            $masterData = array(
                "ITEM_CODE" => "HOT-ROOM-BOOKING",
                "SHORT_CODE" => "ROOMBOOKING",
                "SKU" => "HOT-ROOM-BOOKING",
                "ITEM_NAME" => "Room Booking",
                "GROUP_ID" => 1,
                "GROUP_NAME" => "PRIMARY",
                "CATEGORY_ID" => 2,
                "CATEGORY_NAME" => "UNCATEGORISED",
                "BRAND_ID" => 1,
                "BRAND_NAME" => "NONBRAND",
                "HSN_CODE" => "996311",
                "UNIT" => "Night",
                "ALT_UNIT" => "Night",
                "UNIT_CONVERSION" => 1,
                "UNIT_DECIMAL_SCALE" => 0,
                "UNIT_IS_SIMPLE" => 1,
                "DEFAULT_SALE_UNIT" => "Night",
                "DEFAULT_PURCHASE_UNIT" => "Night",
                "SUPPLY_TYPE" => "SERVICES",
                "MAINTAIN_STOCK" => "NO",
                "MAINTAIN_BATCH" => "NO",
                "ENABLE_TAX" => "YES",
                "INV_STATUS" => 1,
                "VISIBLE_IN_BILLING" => 1,
                "CREATE_ON" => $now,
                "CREATE_BY" => $this->userId,
                "UPDATE_ON" => $now,
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );
            $masterId = $dbSave->set_table("INVENTORY_MASTER")->set_columns($masterData)->insert();
            if (!$masterId) {
                return null;
            }
            $master = $db->select(array("*"), "INVENTORY_MASTER")->where(array("ID" => $masterId))->fetchRow();
        }

        $price = $db->select(array("*"), "INVENTORY_STOCK_PRICE")
                ->where(array("INV_ID" => $master["ID"], "IS_ACTIVE" => 1))
                ->fetchRow();

        if (!$price) {
            $priceData = array(
                "INV_ID" => $master["ID"],
                "BATCH_NO" => "N/A",
                "GODOWN_ID" => 1,
                "TAX_TYPE" => "GST",
                "TAX_CAL_TYPE" => "I",
                "TAX_PERCENTAGE" => $taxPercent,
                "GST_PERCENTAGE" => $taxPercent,
                "IS_GST_RCM" => "N",
                "MRP" => 0,
                "MRP_SU" => 0,
                "COST_WITH_TAX" => 0,
                "COST_WITH_TAX_SU" => 0,
                "COST_WITHOUT_TAX" => 0,
                "COST_WITHOUT_TAX_SU" => 0,
                "PRICE_WITH_TAX" => 0,
                "PRICE_WITH_TAX_SU" => 0,
                "PRICE_WITHOUT_TAX" => 0,
                "PRICE_WITHOUT_TAX_SU" => 0,
                "OPENING_STOCK" => 0,
                "OPENING_VALUE" => 0,
                "CLOSING_STOCK" => 0,
                "CLOSING_VALUE" => 0,
                "CREATE_ON" => $now,
                "CREATE_BY" => $this->userId,
                "UPDATE_ON" => $now,
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );
            $dbSave->set_table("INVENTORY_STOCK_PRICE")->set_columns($priceData)->insert();
        }

        return $db->select(array("*"), "VIEW_INVENTORY_MASTER")
                        ->where(array("ITEM_CODE" => "HOT-ROOM-BOOKING", "IS_ACTIVE" => 1))
                        ->fetchRow();
    }

    private function addRoomBookingItemToChargeData(&$chargeData, $taxPercent) {
        $item = $this->getRoomBookingServiceItem($taxPercent);
        if (!$item) {
            return;
        }
        $chargeData["ITEM_ID"] = isset($item["INV_ID"]) ? intval($item["INV_ID"]) : (isset($item["ITEM_ID"]) ? intval($item["ITEM_ID"]) : 0);
        $chargeData["PRICING_ID"] = isset($item["ID"]) ? intval($item["ID"]) : 0;
        $chargeData["GODOWN_ID"] = isset($item["GODOWN_ID"]) ? intval($item["GODOWN_ID"]) : 1;
    }

    private function calculateShiftSegmentAmounts($nights, $baseRate, $extraBedCharge, $extraBeds, $discountType, $discountValue, $originalNights, $taxTemplate) {
        $nights = max(0, intval($nights));
        $baseRate = floatval($baseRate);
        $extraBedCharge = floatval($extraBedCharge);
        $extraBeds = max(0, intval($extraBeds));
        $originalNights = max(1, intval($originalNights));
        $discountType = trim((string) $discountType);
        $discountValue = floatval($discountValue);

        if ($nights <= 0) {
            return array(
                "BASE_RATE" => round($baseRate, 2),
                "EXTRA_BED_CHARGE" => round($extraBedCharge, 2),
                "TAXABLE_AMOUNT" => 0,
                "CGST" => 0,
                "SGST" => 0,
                "IGST" => 0,
                "TOTAL_TAX" => 0,
                "ROUND_OFF" => 0,
                "TOTAL_AMOUNT" => 0
            );
        }

        $gross = ($baseRate * $nights) + (($extraBedCharge * $extraBeds) * $nights);
        if (strcasecmp($discountType, "Percentage") === 0) {
            $discountAmount = $gross * ($discountValue / 100);
        } else {
            $discountAmount = $discountValue * ($nights / $originalNights);
        }

        $taxableAmount = max($gross - $discountAmount, 0);
        $taxRate = $this->getHotelGstRate($baseRate);
        $totalTax = round($taxableAmount * $taxRate, 2);

        $oldTotalTax = isset($taxTemplate["TOTAL_TAX"]) ? floatval($taxTemplate["TOTAL_TAX"]) : 0;
        $cgstRatio = ($oldTotalTax > 0) ? (floatval(isset($taxTemplate["CGST"]) ? $taxTemplate["CGST"] : 0) / $oldTotalTax) : 0;
        $sgstRatio = ($oldTotalTax > 0) ? (floatval(isset($taxTemplate["SGST"]) ? $taxTemplate["SGST"] : 0) / $oldTotalTax) : 0;
        $igstRatio = ($oldTotalTax > 0) ? (floatval(isset($taxTemplate["IGST"]) ? $taxTemplate["IGST"] : 0) / $oldTotalTax) : 0;

        $cgst = round($totalTax * $cgstRatio, 2);
        $sgst = round($totalTax * $sgstRatio, 2);
        $igst = round($totalTax * $igstRatio, 2);
        $roundOff = 0;
        $totalAmount = round($taxableAmount + $totalTax + $roundOff, 2);

        return array(
            "BASE_RATE" => round($baseRate, 2),
            "EXTRA_BED_CHARGE" => round($extraBedCharge, 2),
            "TAXABLE_AMOUNT" => round($taxableAmount, 2),
            "CGST" => $cgst,
            "SGST" => $sgst,
            "IGST" => $igst,
            "TOTAL_TAX" => $totalTax,
            "ROUND_OFF" => $roundOff,
            "TOTAL_AMOUNT" => $totalAmount
        );
    }

    private function recalculateRoomStatus($roomId, $excludeBookingRoomId, $fallbackStatus) {
        $roomId = intval($roomId);
        $excludeBookingRoomId = intval($excludeBookingRoomId);
        if ($roomId <= 0) {
            return "";
        }

        $db = new DbCompanyLoader($this->database);
        $clause = "ROOM_ID = ? AND STATUS IN (?, ?, ?, ?)";
        $params = array($roomId, "Reserved", "Booked", "CheckedIn", "Occupied");

        if ($excludeBookingRoomId > 0) {
            $clause .= " AND ID != ?";
            $params[] = $excludeBookingRoomId;
        }

        $activeRooms = $db->select(array("STATUS"), "HOTEL_BOOKING_ROOMS")
                ->filter($clause, $params)
                ->fetchAll();

        $newStatus = "";
        if ($activeRooms && count($activeRooms) > 0) {
            foreach ($activeRooms as $activeRoom) {
                $activeStatus = isset($activeRoom["STATUS"]) ? $activeRoom["STATUS"] : "";
                if (in_array($activeStatus, array("CheckedIn", "Occupied"))) {
                    $newStatus = "Occupied";
                    break;
                } else if ($newStatus === "" && in_array($activeStatus, array("Reserved", "Booked"))) {
                    $newStatus = $activeStatus;
                }
            }
        }

        if ($newStatus === "") {
            $newStatus = $this->getRoomStatusFromBookingStatus("", $fallbackStatus);
        }

        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("HOTEL_ROOMS")
                ->set_columns(array("STATUS" => $newStatus, "UPDATED_AT" => time()))
                ->update(array("ID" => $roomId));

        return $newStatus;
    }

    private function voidRoomRentChargesForDeletedStay($bookingId, $roomId) {
        $bookingId = intval($bookingId);
        $roomId = intval($roomId);
        if ($bookingId <= 0 || $roomId <= 0) {
            return 0;
        }

        $db = new DbCompanyLoader($this->database);
        $charges = $db->select(array("ID"), "HOTEL_FOLIO_CHARGES")
                ->where(array(
                    "BOOKING_ID" => $bookingId,
                    "ROOM_ID" => $roomId,
                    "CHARGE_TYPE" => "ROOM_RENT",
                    "IS_VOID" => 0
                ))
                ->fetchAll();

        if (!$charges || count($charges) == 0) {
            return 0;
        }

        $dbSave = new DbCompanySave($this->database);
        $voided = 0;
        foreach ($charges as $charge) {
            $chargeId = isset($charge["ID"]) ? intval($charge["ID"]) : 0;
            if ($chargeId <= 0) {
                continue;
            }
            $updated = $dbSave->set_table("HOTEL_FOLIO_CHARGES")
                    ->set_columns(array(
                        "IS_VOID" => 1,
                        "VOIDED_BY" => $this->userId,
                        "VOIDED_AT" => time()
                    ))
                    ->update(array("ID" => $chargeId));
            if ($updated !== false) {
                $voided++;
            }
        }

        return $voided;
    }

    private function refreshBookingBalance($bookingId) {
        $bookingId = intval($bookingId);
        if ($bookingId <= 0) {
            return;
        }

        $db = new DbCompanyLoader($this->database);

        $chargeRow = $db->select(array("SUM(TOTAL_AMOUNT) as T"), "HOTEL_FOLIO_CHARGES")
                ->where(array("BOOKING_ID" => $bookingId, "IS_VOID" => 0))
                ->fetchRow();
        $folioCharges = $chargeRow ? floatval($chargeRow["T"]) : 0;

        $rentRow = $db->select(array("SUM(TOTAL_AMOUNT) as T"), "HOTEL_FOLIO_CHARGES")
                ->where(array("BOOKING_ID" => $bookingId, "IS_VOID" => 0, "CHARGE_TYPE" => "ROOM_RENT"))
                ->fetchRow();
        $roomRentPosted = $rentRow ? floatval($rentRow["T"]) : 0;

        $roomRow = $db->select(array("SUM(TOTAL_AMOUNT) as T"), "HOTEL_BOOKING_ROOMS")
                ->filter("BOOKING_ID = ? AND STATUS != ?", array($bookingId, "Cancelled"))
                ->fetchRow();
        $roomBookingAmount = $roomRow ? floatval($roomRow["T"]) : 0;

        $paymentRow = $db->select(array("SUM(AMOUNT) as T"), "HOTEL_FOLIO_PAYMENTS")
                ->where(array("BOOKING_ID" => $bookingId, "IS_VOID" => 0))
                ->fetchRow();
        $totalPaid = $paymentRow ? floatval($paymentRow["T"]) : 0;

        $unpostedRoomAmount = ($roomBookingAmount > $roomRentPosted) ? ($roomBookingAmount - $roomRentPosted) : 0;
        $totalAmount = $folioCharges + $unpostedRoomAmount;
        $balance = $totalAmount - $totalPaid;
        if ($balance < 0) {
            $balance = 0;
        }
        $paymentStatus = ($balance <= 0 && $totalAmount > 0) ? "Paid" : (($totalPaid > 0) ? "Partial" : "Unpaid");
        if ($totalPaid > $totalAmount && $totalAmount > 0) {
            $paymentStatus = "Overpaid";
        }

        try {
            if (!class_exists("TableMigrator")) {
                require_once dirname(__DIR__) . "/core/TableMigrator.php";
            }
            $migrator = new TableMigrator($this->database);
            $migrator->modifyColumn("HOTEL_BOOKINGS", "PAYMENT_STATUS", "ENUM('Unpaid','Partial','Paid','Overpaid') DEFAULT 'Unpaid'");
        } catch (Exception $e) {}

        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("HOTEL_BOOKINGS")
                ->set_columns(array(
                    "TOTAL_AMOUNT" => $totalAmount,
                    "ADVANCE_PAID" => $totalPaid,
                    "BALANCE_AMOUNT" => $balance,
                    "PAYMENT_STATUS" => $paymentStatus,
                    "UPDATED_AT" => time()
                ))
                ->update(array("ID" => $bookingId));
    }

    private function syncRoomRentChargeForStay($oldRow, $newRow) {
        if (!$oldRow || !$newRow) {
            return false;
        }

        $bookingId = isset($newRow["BOOKING_ID"]) ? intval($newRow["BOOKING_ID"]) : 0;
        $roomId = isset($newRow["ROOM_ID"]) ? intval($newRow["ROOM_ID"]) : 0;
        $status = isset($newRow["STATUS"]) ? trim($newRow["STATUS"]) : "";
        $total = isset($newRow["TOTAL_AMOUNT"]) ? floatval($newRow["TOTAL_AMOUNT"]) : 0;

        if ($bookingId <= 0 || $roomId <= 0 || $total <= 0) {
            return false;
        }

        // Reserved/Booked stays are shown as pending booking amount, but rent
        // should only become a real folio charge after the guest is in-house.
        if (!in_array($status, array("CheckedIn", "Occupied", "CheckedOut"))) {
            return false;
        }

        $oldCheckout = isset($oldRow["CHECK_OUT_DATE"]) ? $oldRow["CHECK_OUT_DATE"] : "";
        $newCheckout = isset($newRow["CHECK_OUT_DATE"]) ? $newRow["CHECK_OUT_DATE"] : "";
        $oldTotal = isset($oldRow["TOTAL_AMOUNT"]) ? floatval($oldRow["TOTAL_AMOUNT"]) : 0;
        $oldTax = isset($oldRow["TOTAL_TAX"]) ? floatval($oldRow["TOTAL_TAX"]) : 0;
        $newTax = isset($newRow["TOTAL_TAX"]) ? floatval($newRow["TOTAL_TAX"]) : 0;

        if ($oldCheckout === $newCheckout && round($oldTotal, 2) === round($total, 2) && round($oldTax, 2) === round($newTax, 2)) {
            return false;
        }

        $db = new DbCompanyLoader($this->database);
        $existing = $db->select(array("ID"), "HOTEL_FOLIO_CHARGES")
                ->where(array(
                    "BOOKING_ID" => $bookingId,
                    "ROOM_ID" => $roomId,
                    "CHARGE_TYPE" => "ROOM_RENT",
                    "IS_VOID" => 0
                ))
                ->fetchRow();

        $taxAmount = $newTax;
        $unitPrice = max($total - $taxAmount, 0);
        $taxPercent = ($unitPrice > 0 && $taxAmount > 0) ? (($taxAmount / $unitPrice) * 100) : 0;
        $roomNumber = isset($newRow["ROOM_NUMBER"]) ? $newRow["ROOM_NUMBER"] : "";
        $nights = isset($newRow["STAY_NIGHTS"]) ? intval($newRow["STAY_NIGHTS"]) : 0;
        $description = "Room rent adjusted - Room " . $roomNumber;
        if ($nights > 0) {
            $description .= " (" . $nights . " night" . ($nights > 1 ? "s" : "") . ")";
        }

        $chargeData = array(
            "BOOKING_ID" => $bookingId,
            "ROOM_ID" => $roomId,
            "CHARGE_DATE" => Dates::get_first_millis(isset($newRow["CHECK_IN_DATE"]) ? $newRow["CHECK_IN_DATE"] : date("Y-m-d")),
            "CHARGE_TYPE" => "ROOM_RENT",
            "DESCRIPTION" => $description,
            "QTY" => 1,
            "UNIT_PRICE" => $unitPrice,
            "TAX_PERCENT" => $taxPercent,
            "TAX_AMOUNT" => $taxAmount,
            "TOTAL_AMOUNT" => $total
        );
        $this->addRoomBookingItemToChargeData($chargeData, $taxPercent);

        $dbSave = new DbCompanySave($this->database);
        if ($existing) {
            $chargeData["UPDATE_ON"] = time();
            $chargeData["UPDATE_BY"] = $this->userId;
            return $dbSave->set_table("HOTEL_FOLIO_CHARGES")
                            ->set_columns($chargeData)
                            ->update(array("ID" => intval($existing["ID"])));
        }

        $chargeData["CREATED_BY"] = $this->userId;
        $chargeData["CREATE_ON"] = time();
        return $dbSave->set_table("HOTEL_FOLIO_CHARGES")
                        ->set_columns($chargeData)
                        ->insert();
    }

    private function appendStayAdjustmentAudit($oldRow, $arr) {
        if (!$oldRow) {
            return $arr;
        }

        $status = isset($arr["STATUS"]) ? trim($arr["STATUS"]) : "";
        if (!in_array($status, array("CheckedIn", "Occupied"))) {
            return $arr;
        }

        $oldCheckout = isset($oldRow["CHECK_OUT_DATE"]) ? $oldRow["CHECK_OUT_DATE"] : "";
        $newCheckout = isset($arr["CHECK_OUT_DATE"]) ? $arr["CHECK_OUT_DATE"] : "";
        $oldNights = isset($oldRow["STAY_NIGHTS"]) ? intval($oldRow["STAY_NIGHTS"]) : 0;
        $newNights = isset($arr["STAY_NIGHTS"]) ? intval($arr["STAY_NIGHTS"]) : 0;
        $oldTotal = isset($oldRow["TOTAL_AMOUNT"]) ? floatval($oldRow["TOTAL_AMOUNT"]) : 0;
        $newTotal = isset($arr["TOTAL_AMOUNT"]) ? floatval($arr["TOTAL_AMOUNT"]) : 0;

        if ($oldCheckout === $newCheckout && $oldNights === $newNights && round($oldTotal, 2) === round($newTotal, 2)) {
            return $arr;
        }

        $notes = trim(isset($arr["NOTES"]) ? $arr["NOTES"] : (isset($oldRow["NOTES"]) ? $oldRow["NOTES"] : ""));
        $auditLine = "[STAY_ADJUSTED] " . date("Y-m-d H:i:s") . " by user " . $this->userId .
                " | Checkout: " . $oldCheckout . " -> " . $newCheckout .
                " | Nights: " . $oldNights . " -> " . $newNights .
                " | Amount: " . number_format($oldTotal, 2, ".", "") . " -> " . number_format($newTotal, 2, ".", "");

        $arr["NOTES"] = $notes === "" ? $auditLine : ($notes . "\n" . $auditLine);
        return $arr;
    }

    /**
     * Handles server-side processing for the main bookings DataTable.
     * Performs a JOIN to get queryer and room details.
     */
    public function index() {

        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "draw" => 1,
            "recordsTotal" => 0,
            "recordsFiltered" => 0,
            "data" => array()
        );

        if ($isAuth && !$this->requireHotelPermission(UserSettings::HOTEL_ROOM_ALLOCATIONS, "read"))
            return;

        if ($isAuth) {
            $jsonData = file_get_contents("php://input");
            $arr = json_decode($jsonData, true);

            $limit = isset($arr["length"]) ? max(1, (int) $arr["length"]) : 25;
            $offset = isset($arr["start"]) ? max(0, (int) $arr["start"]) : 0;
            $searchValue = isset($arr["search"]["value"]) ? trim($arr["search"]["value"]) : "";
            $filterType = isset($arr["FILTER_TYPE"]) ? trim($arr["FILTER_TYPE"]) : "all";
            if (!in_array($filterType, array("all", "occupied", "checkout_today", "overdue", "unpaid"))) {
                $filterType = "all";
            }
            $today = date("Y-m-d");
            $totalExpr = "(CASE WHEN COALESCE(b.TOTAL_AMOUNT,0) > 0 THEN b.TOTAL_AMOUNT ELSE br.TOTAL_AMOUNT END)";
            $paidExpr = "(SELECT COALESCE(SUM(fp.AMOUNT),0) FROM HOTEL_FOLIO_PAYMENTS fp WHERE fp.BOOKING_ID = br.BOOKING_ID AND fp.IS_VOID = 0)";
            $balanceExpr = "GREATEST(" . $totalExpr . " - " . $paidExpr . ", 0)";

            // Build base filters
            $filters = array();
            $params = array();
            $summaryFilters = array();
            $summaryParams = array();

            if (!empty($searchValue)) {
                $searchClause = "(COALESCE(b.CUSTOMER_NAME, c.FULL_NAME) LIKE ? OR b.BOOKING_CODE LIKE ? OR br.ROOM_NUMBER LIKE ? OR c.MOBILE_NUMBER LIKE ?)";
                $searchParams = array("$searchValue%", "$searchValue%", "$searchValue%", "$searchValue%");
                $filters[] = $searchClause;
                $summaryFilters[] = $searchClause;
                foreach ($searchParams as $searchParam) {
                    $params[] = $searchParam;
                    $summaryParams[] = $searchParam;
                }
            }

            if ($filterType === "occupied") {
                $filters[] = "br.STATUS IN (?, ?)";
                $params[] = "CheckedIn";
                $params[] = "Occupied";
            } else if ($filterType === "checkout_today") {
                $filters[] = "br.CHECK_OUT_DATE = ? AND br.STATUS IN (?, ?)";
                $params[] = $today;
                $params[] = "CheckedIn";
                $params[] = "Occupied";
            } else if ($filterType === "overdue") {
                $filters[] = "br.CHECK_OUT_DATE < ? AND br.STATUS IN (?, ?)";
                $params[] = $today;
                $params[] = "CheckedIn";
                $params[] = "Occupied";
            } else if ($filterType === "unpaid") {
                $filters[] = $balanceExpr . " > ?";
                $params[] = 0;
            }

            $whereClause = implode(" AND ", $filters);
            $summaryWhereClause = implode(" AND ", $summaryFilters);

            // COUNT
            $dbTotal = new DbCompanyLoader($this->database);
            $totalCountRow = $dbTotal->select(["COUNT(br.ID) AS TOTAL"], "HOTEL_BOOKING_ROOMS br")
                    ->leftJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                    ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                    ->fetchRow();

            $db1 = new DbCompanyLoader($this->database);
            $query = $db1->select(["COUNT(br.ID) AS TOTAL"], "HOTEL_BOOKING_ROOMS br")
                    ->leftJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                    ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID");
            if (!empty($whereClause)) {
                $query->filter($whereClause, $params);
            }
            $count = $query->fetchRow();

            // DATA
            $db2 = new DbCompanyLoader($this->database);
            $queryData = $db2->select([
                        "br.*",
                        "b.BOOKING_CODE AS BOOKING_CODE",
                        $totalExpr . " AS BOOKING_TOTAL_AMOUNT",
                        $paidExpr . " AS BOOKING_PAID_AMOUNT",
                        $balanceExpr . " AS BOOKING_BALANCE_AMOUNT",
                        "CASE WHEN " . $balanceExpr . " <= 0 AND " . $totalExpr . " > 0 THEN 'Paid' WHEN " . $paidExpr . " > 0 THEN 'Partial' ELSE 'Unpaid' END AS BOOKING_PAYMENT_STATUS",
                        "COALESCE(b.CUSTOMER_NAME, c.FULL_NAME) AS CUSTOMER_NAME",
                        "c.MOBILE_NUMBER AS MOBILE_NUMBER"
                            ], "HOTEL_BOOKING_ROOMS br")
                    ->leftJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                    ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID");
            if (!empty($whereClause)) {
                $queryData->filter($whereClause, $params);
            }
            $rows = $queryData->order("br.ID", "DESC")
                    ->limit($limit)
                    ->offset($offset)
                    ->fetchAll();

            $summary = array(
                "all" => 0,
                "occupied" => 0,
                "arrivals" => 0,
                "checkout_today" => 0,
                "overdue" => 0,
                "unpaid_count" => 0,
                "unpaid_amount" => 0
            );
            $dbSummary = new DbCompanyLoader($this->database);
            $summaryRows = $dbSummary->select(array(
                        "br.BOOKING_ID",
                        "br.STATUS",
                        "br.CHECK_IN_DATE",
                        "br.CHECK_OUT_DATE",
                        $balanceExpr . " AS BOOKING_BALANCE_AMOUNT"
                            ), "HOTEL_BOOKING_ROOMS br")
                    ->leftJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                    ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID");
            if (!empty($summaryWhereClause)) {
                $summaryRows->filter($summaryWhereClause, $summaryParams);
            }
            $summaryData = $summaryRows->fetchAll();
            if ($summaryData) {
                $seenAllBookings = array();
                $seenOccupiedBookings = array();
                $seenArrivalBookings = array();
                $seenCheckoutBookings = array();
                $seenOverdueBookings = array();
                $seenUnpaidBookings = array();
                foreach ($summaryData as $summaryRow) {
                    $bookingId = isset($summaryRow["BOOKING_ID"]) ? (int) $summaryRow["BOOKING_ID"] : 0;
                    $status = isset($summaryRow["STATUS"]) ? $summaryRow["STATUS"] : "";
                    $checkIn = isset($summaryRow["CHECK_IN_DATE"]) ? $summaryRow["CHECK_IN_DATE"] : "";
                    $checkOut = isset($summaryRow["CHECK_OUT_DATE"]) ? $summaryRow["CHECK_OUT_DATE"] : "";
                    $balance = isset($summaryRow["BOOKING_BALANCE_AMOUNT"]) ? floatval($summaryRow["BOOKING_BALANCE_AMOUNT"]) : 0;

                    if ($bookingId > 0 && !isset($seenAllBookings[$bookingId])) {
                        $seenAllBookings[$bookingId] = 1;
                        $summary["all"] ++;
                    }

                    if ($bookingId > 0 && in_array($status, array("CheckedIn", "Occupied")) && !isset($seenOccupiedBookings[$bookingId])) {
                        $seenOccupiedBookings[$bookingId] = 1;
                        $summary["occupied"] ++;
                    }

                    if ($bookingId > 0 && $checkIn === $today && in_array($status, array("Reserved", "Booked")) && !isset($seenArrivalBookings[$bookingId])) {
                        $seenArrivalBookings[$bookingId] = 1;
                        $summary["arrivals"] ++;
                    }

                    if ($bookingId > 0 && $checkOut === $today && in_array($status, array("CheckedIn", "Occupied")) && !isset($seenCheckoutBookings[$bookingId])) {
                        $seenCheckoutBookings[$bookingId] = 1;
                        $summary["checkout_today"] ++;
                    }

                    if ($bookingId > 0 && $checkOut !== "" && $checkOut < $today && in_array($status, array("CheckedIn", "Occupied")) && !isset($seenOverdueBookings[$bookingId])) {
                        $seenOverdueBookings[$bookingId] = 1;
                        $summary["overdue"] ++;
                    }

                    if ($bookingId > 0 && $balance > 0 && !isset($seenUnpaidBookings[$bookingId])) {
                        $seenUnpaidBookings[$bookingId] = 1;
                        $summary["unpaid_count"] ++;
                        $summary["unpaid_amount"] += $balance;
                    }
                }
            }

            $response = [
                "draw" => isset($arr["draw"]) ? (int) $arr["draw"] : 1,
                "recordsTotal" => isset($totalCountRow["TOTAL"]) ? (int) $totalCountRow["TOTAL"] : 0,
                "recordsFiltered" => isset($count["TOTAL"]) ? (int) $count["TOTAL"] : 0,
                "data" => $rows,
                "SUMMARY" => $summary
            ];
        }

        echo json_encode($response);
    }

    /**
     * Fetches details for a single booked room.
     */
    public function getById($id = 0) {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOM_ALLOCATIONS, "read"))
            return;
        $id = (int) $id;
        $response = array("SUCCESS" => 0, "RS" => null);

        if ($id > 0) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select(array(
                        "br.*",
                        "b.BOOKING_CODE",
                        "COALESCE(b.CUSTOMER_NAME, c.FULL_NAME, br.CUSTOMER_NAME) AS GUEST_NAME",
                        "COALESCE(b.CUSTOMER_NAME, c.FULL_NAME, br.CUSTOMER_NAME) AS CUSTOMER_NAME",
                        "c.MOBILE_NUMBER AS SEARCH_MOBILE",
                        "c.MOBILE_NUMBER AS MOBILE_NUMBER",
                        "c.ID_TYPE",
                        "c.ID_NUMBER"
                            ), "HOTEL_BOOKING_ROOMS br")
                    ->leftJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                    ->leftJoin("CUSTOMERS c", "br.CUSTOMER_ID", "c.ID")
                    ->where(array("br.ID" => $id))
                    ->fetchRow();
            if ($row) {
                $response["SUCCESS"] = 1;
                $response["RS"] = $row;
            }
        }
        echo json_encode($response);
    }

    public function room_service_orders($id = 0) {
        header("Content-Type: application/json; charset=utf-8");
        header("Cache-Control: private, no-store");
        if (!$this->initialize() || !$this->requireHotelPermission(UserSettings::HOTEL_ROOM_ALLOCATIONS, "read")) {
            return;
        }

        $stayId = filter_var($id, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));
        if ($stayId === false) {
            http_response_code(400);
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "ROOM_STAY_REQUIRED"));
            return;
        }

        try {
            $db = new DbCompanyLoader($this->database);
            if (!$db->tableExists(tableName::HOTEL_FOOD_ORDERS)) {
                http_response_code(503);
                echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "ROOM_SERVICE_UNAVAILABLE"));
                return;
            }

            $query = $db->pdo()->prepare(
                    "SELECT food.KOT_MASTER_ID, food.STATUS AS SERVICE_STATUS, food.FOLIO_CHARGE_ID,
                            kot.ID AS KOT_ID, kot.VCH_NO, kot.VCH_STATUS, kot.KITCHEN_STATUS, kot.IS_ACTIVE AS KOT_IS_ACTIVE,
                            charge.ID AS CHARGE_ID, charge.IS_VOID AS CHARGE_IS_VOID, charge.IS_ACTIVE AS CHARGE_IS_ACTIVE
                     FROM " . tableName::HOTEL_BOOKING_ROOMS . " stay
                     LEFT JOIN " . tableName::HOTEL_FOOD_ORDERS . " food
                       ON food.BOOKING_ROOM_ID = stay.ID AND food.BOOKING_ID = stay.BOOKING_ID
                      AND food.IS_ACTIVE = 1 AND food.KOT_MASTER_ID > 0
                     LEFT JOIN " . tableName::INV_VOUCHER_MASTER_ORDER . " kot
                       ON kot.ID = food.KOT_MASTER_ID AND kot.VCH_TYPE = 'KOT'
                     LEFT JOIN " . tableName::HOTEL_FOLIO_CHARGES . " charge
                       ON charge.ID = food.FOLIO_CHARGE_ID AND charge.BOOKING_ID = stay.BOOKING_ID
                      AND charge.CHARGE_TYPE = 'FOOD_KOT'
                     WHERE stay.ID = ?
                     ORDER BY food.ID DESC"
            );
            if (!$query || !$query->execute(array($stayId))) {
                throw new RuntimeException("ROOM_SERVICE_READ_FAILED");
            }
            $rows = $query->fetchAll(PDO::FETCH_ASSOC);
            if (!is_array($rows)) {
                throw new RuntimeException("ROOM_SERVICE_READ_FAILED");
            }
        } catch (Exception $exception) {
            error_log("Room service orders could not be loaded.");
            http_response_code(503);
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "ROOM_SERVICE_UNAVAILABLE"));
            return;
        }

        if (!$rows) {
            http_response_code(404);
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "ROOM_STAY_NOT_FOUND"));
            return;
        }

        $orders = array();
        foreach ($rows as $row) {
            if ($row["KOT_MASTER_ID"] === null) {
                continue;
            }

            $kitchenStatus = strtoupper(trim((string) $row["KITCHEN_STATUS"]));
            if (strtoupper(trim((string) $row["VCH_STATUS"])) === "CANCELLED" || $kitchenStatus === "CANCELLED") {
                $kitchenStatus = "CANCELLED";
            } elseif ($row["KOT_ID"] === null || intval($row["KOT_IS_ACTIVE"]) !== 1) {
                $kitchenStatus = "UNKNOWN";
            } elseif ($kitchenStatus === "") {
                $kitchenStatus = "SENT_TO_KITCHEN";
            } elseif (!in_array($kitchenStatus, array("SENT_TO_KITCHEN", "PREPARING", "READY", "SERVED"), true)) {
                $kitchenStatus = "UNKNOWN";
            }

            // The folio charge controls whether the posting still appears on the room bill.
            $billStatus = "NOT_POSTED";
            if ($row["CHARGE_ID"] !== null && intval($row["CHARGE_IS_VOID"]) > 0) {
                $billStatus = "VOIDED";
            } elseif ($row["CHARGE_ID"] !== null && intval($row["CHARGE_IS_ACTIVE"]) === 1 && (string) $row["CHARGE_IS_VOID"] === "0") {
                $billStatus = "POSTED";
            } elseif (intval($row["FOLIO_CHARGE_ID"]) > 0 || strtoupper(trim((string) $row["SERVICE_STATUS"])) === "POSTED") {
                $billStatus = "UNAVAILABLE";
            }

            $number = trim((string) $row["VCH_NO"]);
            $orders[] = array(
                "KOT_NUMBER" => $number !== "" ? $number : "KOT #" . $row["KOT_MASTER_ID"],
                "KITCHEN_STATUS" => $kitchenStatus,
                "BILL_STATUS" => $billStatus,
            );
        }

        echo json_encode(array("SUCCESS" => 1, "RS" => $orders));
    }

    /**
     * Creates or updates a room booking record.
     */
    public function save() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOM_ALLOCATIONS, "create_or_update"))
            return;

        $response = array("SUCCESS" => 0, "MESSAGE" => "Failed", "SUB_MESSAGE" => "An error occurred.");

        // Handle both form-data and JSON
        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr) || empty($arr)) {
            $arr = json_decode(file_get_contents("php://input"), true);
            if (!is_array($arr)) {
                $arr = array();
            }
        }

        $id = isset($arr["ID"]) ? (int) $arr["ID"] : 0;
        $status = isset($arr['STATUS']) ? trim($arr['STATUS']) : "";

        if ($status === "Cancelled") {
            $response["MESSAGE"] = "USE_CANCEL_FLOW";
            $response["SUB_MESSAGE"] = "Cancelled status is not allowed here. Use a cancel/release flow with reason and audit.";
            echo json_encode($response);
            return;
        }

        // Validation
        if (empty($arr['BOOKING_ID']) || empty($arr['ROOM_ID']) || empty($arr['CHECK_IN_DATE']) || empty($arr['CHECK_OUT_DATE'])) {
            $response["SUB_MESSAGE"] = "Booking ID, Room, and Check-in/Out dates are required.";
            echo json_encode($response);
            return;
        }

        if (strtotime($arr['CHECK_OUT_DATE']) <= strtotime($arr['CHECK_IN_DATE'])) {
            $response["SUB_MESSAGE"] = "Check-out date must be after check-in date.";
            echo json_encode($response);
            return;
        }

        if ($id === 0 && $status === "CheckedOut") {
            $response["MESSAGE"] = "INVALID_STATUS";
            $response["SUB_MESSAGE"] = "Checked-out status is not allowed while allocating a room.";
            echo json_encode($response);
            return;
        }

        $oldBookingRoom = null;
        if ($id > 0) {
            $dbOldBookingRoom = new DbCompanyLoader($this->database);
            $oldBookingRoom = $dbOldBookingRoom->select(array("*"), "HOTEL_BOOKING_ROOMS")
                    ->where(array("ID" => $id))
                    ->fetchRow();
        }

        // Check Availability
        if (!$this->isRoomAvailable($arr['ROOM_ID'], $arr['CHECK_IN_DATE'], $arr['CHECK_OUT_DATE'], $id)) {
            $response["SUB_MESSAGE"] = "Room is not available for the selected dates.";
            echo json_encode($response);
            return;
        }

        // --- NEW: Express Checkout Validation ---
        if ($id > 0 && $status === "CheckedOut") {
            $forceCheckout = isset($arr['FORCE_CHECKOUT']) && $arr['FORCE_CHECKOUT'] == '1';

            $dbLoader = new DbCompanyLoader($this->database);
            $summary = $dbLoader->query("
                SELECT 
                    (SELECT COALESCE(SUM(TOTAL_AMOUNT),0) FROM HOTEL_FOLIO_CHARGES WHERE BOOKING_ID = B.BOOKING_ID AND IS_VOID = 0) as TOTAL_CHARGES,
                    (SELECT COALESCE(SUM(TOTAL_AMOUNT),0) FROM HOTEL_FOLIO_CHARGES WHERE BOOKING_ID = B.BOOKING_ID AND CHARGE_TYPE = 'ROOM_RENT' AND IS_VOID = 0) as ROOM_RENT_POSTED,
                    (SELECT COALESCE(SUM(TOTAL_AMOUNT),0) FROM HOTEL_BOOKING_ROOMS WHERE BOOKING_ID = B.BOOKING_ID AND STATUS != 'Cancelled') as ROOM_BOOKING_AMOUNT,
                    (SELECT COALESCE(SUM(AMOUNT),0) FROM HOTEL_FOLIO_PAYMENTS WHERE BOOKING_ID = B.BOOKING_ID AND IS_VOID = 0) as TOTAL_PAID
                FROM HOTEL_BOOKING_ROOMS B
                WHERE B.ID = " . intval($id) . "
            ")->fetchRow();

            $balance = 0;
            $overpaid = 0;
            if ($summary) {
                $totalCharges = floatval($summary['TOTAL_CHARGES']);
                $roomRentPosted = floatval($summary['ROOM_RENT_POSTED']);
                $roomBookingAmount = floatval($summary['ROOM_BOOKING_AMOUNT']);
                $totalPaid = floatval($summary['TOTAL_PAID']);
                $unpostedRoomAmount = ($roomBookingAmount > $roomRentPosted) ? ($roomBookingAmount - $roomRentPosted) : 0;
                $totalDue = $totalCharges + $unpostedRoomAmount;
                $rawBalance = round($totalDue - $totalPaid, 2);
                $balance = $rawBalance > 0 ? $rawBalance : 0;
                $overpaid = $rawBalance < 0 ? abs($rawBalance) : 0;
            }

            if ($overpaid > 0) {
                $response["SUB_MESSAGE"] = "Guest has an overpaid amount of â‚¹" . number_format($overpaid, 2) . ". Please record refund before checkout.";
                $response["MESSAGE"] = "Refund Required";
                $response["NEEDS_REFUND"] = true;
                echo json_encode($response);
                return;
            }

            if ($balance > 0 && !$forceCheckout) {
                $response["SUB_MESSAGE"] = "Guest has an unpaid balance of ₹" . number_format($balance, 2) . " on this Folio. Please settle the Folio or check 'Force Checkout'.";
                $response["MESSAGE"] = "Checkout Blocked";
                $response["NEEDS_FORCE"] = true;
                echo json_encode($response);
                return;
            }
        }

        if ($id > 0 && $status === "CheckedOut") {
            $arr['CHECK_OUT_DATE'] = date("Y-m-d");
            $arr['CHECK_OUT_TIME'] = date("H:i:s");
            $arr['CHECKED_OUT_BY'] = $this->userId;
        }

        $arr['LAST_UPDATED_BY'] = $this->userId;
        $arr['UPDATED_AT'] = time();
        if ($id > 0) {
            $arr = $this->appendStayAdjustmentAudit($oldBookingRoom, $arr);
        }

        // Handle ID Proof Upload
        if (isset($_FILES['ID_PROOF_FILE']) && $_FILES['ID_PROOF_FILE']['error'] == 0) {
            $uploadDir = 'uploads/id_proofs/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $ext = pathinfo($_FILES['ID_PROOF_FILE']['name'], PATHINFO_EXTENSION);
            $filename = 'id_' . time() . '_' . rand(100, 999) . '.' . $ext;
            $targetPath = $uploadDir . $filename;

            if (move_uploaded_file($_FILES['ID_PROOF_FILE']['tmp_name'], $targetPath)) {
                $arr['ID_PROOF_PATH'] = $targetPath;
            }
        }

        $customerUpdate = array();
        if (isset($arr['ID_TYPE'])) {
            $customerUpdate['ID_TYPE'] = $arr['ID_TYPE'];
            unset($arr['ID_TYPE']);
        }
        if (isset($arr['ID_NUMBER'])) {
            $customerUpdate['ID_NUMBER'] = $arr['ID_NUMBER'];
            unset($arr['ID_NUMBER']);
        }
        if (isset($arr['ID_PROOF_PATH'])) {
            $customerUpdate['ID_PROOF_IMAGE_URL'] = $arr['ID_PROOF_PATH'];
        }
        if (!empty($customerUpdate) && !empty($arr['CUSTOMER_ID'])) {
            $customerUpdate['UPDATED_AT'] = time();
            $dbCustomer = new DbCompanySave($this->database);
            $dbCustomer->set_table("CUSTOMERS")
                    ->set_columns($customerUpdate)
                    ->update(array("ID" => intval($arr['CUSTOMER_ID'])));
        }

        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("HOTEL_BOOKING_ROOMS");

        $roomStayData = $arr;
        $roomStayData['STATUS'] = $this->getBookingRoomStatusFromBookingStatus($status);
        $dbSave->set_columns($roomStayData);

        $success = false;
        if ($id > 0) {
            if ($dbSave->update(array("ID" => $id))) {
                $response = array("SUCCESS" => 1, "MESSAGE" => "Updated", "SUB_MESSAGE" => "Booking updated successfully.");
                $success = true;
            }
        } else {
            unset($arr["ID"]);
            $arr["ALLOCATED_BY"] = $this->userId;
            $arr["ALLOCATED_AT"] = time();
            $dbSave->set_columns($arr);
            $newId = $dbSave->insert();
            if ($newId) {
                $response = array("SUCCESS" => $newId, "MESSAGE" => "Created", "SUB_MESSAGE" => "Booking created successfully.");
                $success = true;
            }
        }

        // --- NEW: Professional Room Status Sync ---
        if ($success && !empty($arr['ROOM_ID']) && !empty($arr['STATUS'])) {
            $newRoomStatus = $this->getRoomStatusFromBookingStatus($arr['STATUS'], $arr['STATUS']);

            if ($newRoomStatus !== "") {
                $dbRoom = new DbCompanySave($this->database);
                $dbRoom->set_table("HOTEL_ROOMS")
                        ->set_columns(array("STATUS" => $newRoomStatus, "UPDATED_AT" => time()))
                        ->update(array("ID" => $arr['ROOM_ID']));
            }

            if (in_array($arr['STATUS'], array("Reserved", "Booked"))) {
                $dbBooking = new DbCompanySave($this->database);
                $dbBooking->set_table("HOTEL_BOOKINGS")
                        ->set_columns(array(
                            "STATUS" => $arr['STATUS'],
                            "CHECK_IN_DATE" => $arr['CHECK_IN_DATE'],
                            "CHECK_OUT_DATE" => $arr['CHECK_OUT_DATE'],
                            "UPDATED_AT" => time()
                        ))
                        ->update(array("ID" => $arr['BOOKING_ID']));
            }

            if (in_array($arr['STATUS'], array("CheckedIn", "Occupied"))) {
                $dbBooking = new DbCompanySave($this->database);
                $dbBooking->set_table("HOTEL_BOOKINGS")
                        ->set_columns(array(
                            "STATUS" => $arr['STATUS'],
                            "CHECK_IN_DATE" => $arr['CHECK_IN_DATE'],
                            "CHECK_OUT_DATE" => $arr['CHECK_OUT_DATE'],
                            "CHECKED_IN_BY" => $this->userId,
                            "UPDATED_AT" => time()
                        ))
                        ->update(array("ID" => $arr['BOOKING_ID']));
            }

            if ($arr['STATUS'] === "CheckedOut") {
                $dbBooking = new DbCompanySave($this->database);
                $dbBooking->set_table("HOTEL_BOOKINGS")
                        ->set_columns(array(
                            "STATUS" => "CheckedOut",
                            "CHECK_OUT_DATE" => $arr['CHECK_OUT_DATE'],
                            "CHECKED_OUT_BY" => $this->userId,
                            "UPDATED_AT" => time()
                        ))
                        ->update(array("ID" => $arr['BOOKING_ID']));
            }
        }

        if ($success && $id > 0 && !empty($arr['BOOKING_ID'])) {
            $this->syncRoomRentChargeForStay($oldBookingRoom, $arr);
        }

        if ($success && !empty($arr['BOOKING_ID'])) {
            $this->refreshBookingBalance($arr['BOOKING_ID']);
        }
        echo json_encode($response);
    }

    /**
     * Creates or updates a room booking record.
     */
    public function room_book_direct() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_DIRECT_BOOKINGS, "create"))
            return;

        $response = array("SUCCESS" => 0, "MESSAGE" => "Failed", "SUB_MESSAGE" => "An error occurred.");

        // Handle both form-data and JSON
        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr) || empty($arr)) {
            $arr = json_decode(file_get_contents("php://input"), true);
            if (!is_array($arr)) {
                $arr = array();
            }
        }

        $id = isset($arr["ID"]) ? (int) $arr["ID"] : 0;
        $status = isset($arr['STATUS']) ? trim($arr['STATUS']) : "";

        if ($status === "Cancelled") {
            $response["MESSAGE"] = "USE_CANCEL_FLOW";
            $response["SUB_MESSAGE"] = "Cancelled status is not allowed here. Use a cancel/release flow with reason and audit.";
            echo json_encode($response);
            return;
        }

        // Validation
        if (empty($arr['BOOKING_ID']) || empty($arr['ROOM_ID']) || empty($arr['CHECK_IN_DATE']) || empty($arr['CHECK_OUT_DATE'])) {
            $response["SUB_MESSAGE"] = "Booking ID, Room, and Check-in/Out dates are required.";
            echo json_encode($response);
            return;
        }

        // Check Availability
        if (!$this->isRoomAvailable($arr['ROOM_ID'], $arr['CHECK_IN_DATE'], $arr['CHECK_OUT_DATE'], $id)) {
            $response["SUB_MESSAGE"] = "Room is not available for the selected dates.";
            echo json_encode($response);
            return;
        }

        $arr['LAST_UPDATED_BY'] = $this->userId;

        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("HOTEL_BOOKING_ROOMS");

        $roomStayData = $arr;
        $roomStayData['STATUS'] = $this->getBookingRoomStatusFromBookingStatus($status);
        $dbSave->set_columns($roomStayData);

        $success = false;
        if ($id > 0) {
            if ($dbSave->update(array("ID" => $id))) {
                $response = array("SUCCESS" => 1, "MESSAGE" => "Updated", "SUB_MESSAGE" => "Booking updated successfully.");
                $success = true;
            }
        } else {
            unset($arr["ID"]);
            $dbSave->set_columns($arr);
            $newId = $dbSave->insert();
            if ($newId) {
                $response = array("SUCCESS" => $newId, "MESSAGE" => "Created", "SUB_MESSAGE" => "Booking created successfully.");
                $success = true;
            }
        }

        // Sync Room Status (same logic as save())
        if ($success && !empty($arr['ROOM_ID']) && !empty($arr['STATUS'])) {
            $newRoomStatus = $this->getRoomStatusFromBookingStatus($arr['STATUS'], $arr['STATUS']);

            if ($newRoomStatus !== "") {
                $dbRoom = new DbCompanySave($this->database);
                $dbRoom->set_table("HOTEL_ROOMS")
                        ->set_columns(array("STATUS" => $newRoomStatus, "UPDATED_AT" => time()))
                        ->update(array("ID" => $arr['ROOM_ID']));
            }
        }
        echo json_encode($response);
    }

    /**
     * Cancels/releases a room booking record without deleting stay history.
     */
    public function delete($id = 0) {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOM_ALLOCATIONS, "delete"))
            return;
        $id = (int) $id;
        $response = array("SUCCESS" => 0, "MESSAGE" => "Failed");
        $cancelReason = trim((string) filter_input(INPUT_POST, 'CANCEL_REASON'));
        if ($cancelReason === "") {
            $response["MESSAGE"] = "Cancel reason is required";
            echo json_encode($response);
            return;
        }

        if ($id > 0) {
            $dbLoader = new DbCompanyLoader($this->database);
            $bookingRoom = $dbLoader->select(array("ID", "BOOKING_ID", "ROOM_ID", "ROOM_NUMBER", "STATUS", "NOTES"), "HOTEL_BOOKING_ROOMS")
                    ->where(array("ID" => $id))
                    ->fetchRow();

            if (!$bookingRoom) {
                echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Booking record not found"));
                return;
            }

            $roomId = isset($bookingRoom["ROOM_ID"]) ? intval($bookingRoom["ROOM_ID"]) : 0;
            $bookingId = isset($bookingRoom["BOOKING_ID"]) ? intval($bookingRoom["BOOKING_ID"]) : 0;
            $oldStatus = isset($bookingRoom["STATUS"]) ? $bookingRoom["STATUS"] : "";
            $releasedRoomStatus = "";
            if ($oldStatus === "CheckedOut" || $oldStatus === "Cancelled") {
                echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Checked-out or already cancelled stays cannot be released here."));
                return;
            }

            $db = new DbCompanySave($this->database);
            $auditNote = trim(isset($bookingRoom["NOTES"]) ? $bookingRoom["NOTES"] : "");
            $auditLine = "[CANCELLED] " . date("Y-m-d H:i:s") . " by user " . $this->userId . " | Old Status: " . $oldStatus . " | Reason: " . $cancelReason;
            $auditNote = $auditNote === "" ? $auditLine : ($auditNote . "\n" . $auditLine);

            $updated = $db->set_table("HOTEL_BOOKING_ROOMS")
                    ->set_columns(array(
                        "STATUS" => "Cancelled",
                        "NOTES" => $auditNote,
                        "LAST_UPDATED_BY" => $this->userId,
                        "UPDATED_AT" => time()
                    ))
                    ->update(array("ID" => $id));

            if ($updated !== false) {
                $voidedRentCharges = $this->voidRoomRentChargesForDeletedStay($bookingId, $roomId);
                $releasedRoomStatus = $this->recalculateRoomStatus($roomId, $id, $oldStatus);
                $this->refreshBookingBalance($bookingId);

                $response = array(
                    "SUCCESS" => 1,
                    "MESSAGE" => "Stay cancelled and room released",
                    "ROOM_ID" => $roomId,
                    "BOOKING_ID" => $bookingId,
                    "ROOM_STATUS" => $releasedRoomStatus,
                    "VOIDED_RENT_CHARGES" => $voidedRentCharges
                );
            }
        }
        echo json_encode($response);
    }

    private function isRoomAvailable($roomId, $checkIn, $checkOut, $excludeId = 0) {
        $db = new DbCompanyLoader($this->database);

        $clause = "ROOM_ID = ? AND STATUS IN (?, ?, ?, ?) AND CHECK_IN_DATE < ? AND CHECK_OUT_DATE > ?";
        $params = array($roomId, "Reserved", "Booked", "CheckedIn", "Occupied", $checkOut, $checkIn);

        if ($excludeId > 0) {
            $clause .= " AND ID != ?";
            $params[] = $excludeId;
        }

        $row = $db->select(array("COUNT(ID) AS CNT"), "HOTEL_BOOKING_ROOMS")
                ->filter($clause, $params)
                ->fetchRow();

        return ($row && intval($row['CNT']) == 0);
    }

    public function get_monthly_bookings() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_DASHBOARD, "read"))
            return;

        $month = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT);
        $year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);

        if (!$month || !$year) {
            $month = date('n');
            $year = date('Y');
        }
        $month = max(1, min(12, intval($month)));
        $year = max(2000, min(2100, intval($year)));

        // Start and End of the selected month
        $startOfMonth = date("Y-m-d", strtotime(sprintf("%04d-%02d-01", $year, $month)));
        $endOfMonth = date("Y-m-t", strtotime($startOfMonth));
        $nextMonthStart = date("Y-m-d", strtotime($endOfMonth . " +1 day"));

        $db = new DbCompanyLoader($this->database);

        // Fetch Rooms - Select all rooms even if they have no bookings
        $rooms = $db->select(["*"], "HOTEL_ROOMS")
                ->where(["IS_ACTIVE" => 1])
                ->order("ROOM_NUMBER", "ASC")
                ->fetchAll();

        // Fetch active reservation / occupancy rows overlapping this month.
        // Checkout date is not an occupied night, so use an exclusive end-date overlap.
        $filter = "br.STATUS IN (?, ?, ?, ?) AND br.CHECK_IN_DATE < ? AND br.CHECK_OUT_DATE > ?";
        $params = array("Reserved", "Booked", "CheckedIn", "Occupied", $nextMonthStart, $startOfMonth);

        $bookings = $db->select([
                    "br.ID",
                    "br.ID AS BOOKING_ROOM_ID",
                    "br.ROOM_ID",
                    "br.CHECK_IN_DATE",
                    "br.CHECK_OUT_DATE",
                    "br.STATUS",
                    "br.BOOKING_ID",
                    "br.ROOM_NUMBER",
                    "br.ROOM_TYPE",
                    "br.TOTAL_AMOUNT AS ROOM_TOTAL_AMOUNT",
                    "COALESCE(b.CUSTOMER_NAME, c.FULL_NAME, 'Guest') as CUSTOMER_NAME",
                    "COALESCE(c.MOBILE_NUMBER, '') AS MOBILE_NUMBER",
                    "COALESCE(c.EMAIL, '') AS EMAIL",
                    "b.TOTAL_AMOUNT",
                    "b.ADVANCE_PAID AS ADVANCE_PAYMENT",
                    "b.BALANCE_AMOUNT",
                    "b.PAYMENT_STATUS",
                    "COALESCE(br.NOTES, '') AS NOTES"
                        ], "HOTEL_BOOKING_ROOMS br")
                ->leftJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->filter($filter, $params)
                ->fetchAll();

        $stats = array(
            "TOTAL_ROOMS" => $rooms ? count($rooms) : 0,
            "ACTIVE_BOOKINGS" => 0,
            "OCCUPIED_ROOMS" => 0,
            "AVAILABLE_ROOMS" => 0,
            "ARRIVALS" => 0,
            "CHECKOUTS" => 0,
            "ROOM_NIGHTS" => 0,
            "OCCUPANCY_PERC" => 0,
            "PENDING_AMOUNT" => 0
        );

        $occupiedRoomMap = array();
        $seenBookingMap = array();
        $seenPendingMap = array();

        if ($bookings) {
            foreach ($bookings as $booking) {
                $bookingId = isset($booking["BOOKING_ID"]) ? intval($booking["BOOKING_ID"]) : 0;
                $roomId = isset($booking["ROOM_ID"]) ? intval($booking["ROOM_ID"]) : 0;
                $status = isset($booking["STATUS"]) ? $booking["STATUS"] : "";
                $checkIn = isset($booking["CHECK_IN_DATE"]) ? $booking["CHECK_IN_DATE"] : "";
                $checkOut = isset($booking["CHECK_OUT_DATE"]) ? $booking["CHECK_OUT_DATE"] : "";

                if ($bookingId > 0 && !isset($seenBookingMap[$bookingId])) {
                    $seenBookingMap[$bookingId] = 1;
                    $stats["ACTIVE_BOOKINGS"] ++;
                }

                if ($roomId > 0 && in_array($status, array("CheckedIn", "Occupied"))) {
                    $occupiedRoomMap[$roomId] = 1;
                }

                if ($checkIn >= $startOfMonth && $checkIn <= $endOfMonth) {
                    $stats["ARRIVALS"] ++;
                }
                if ($checkOut >= $startOfMonth && $checkOut <= $endOfMonth) {
                    $stats["CHECKOUTS"] ++;
                }

                $viewStartTs = max(strtotime($checkIn), strtotime($startOfMonth));
                $viewEndTs = min(strtotime($checkOut), strtotime($nextMonthStart));
                if ($viewStartTs !== false && $viewEndTs !== false && $viewEndTs > $viewStartTs) {
                    $stats["ROOM_NIGHTS"] += (int) floor(($viewEndTs - $viewStartTs) / 86400);
                }

                if ($bookingId > 0 && !isset($seenPendingMap[$bookingId])) {
                    $seenPendingMap[$bookingId] = 1;
                    $stats["PENDING_AMOUNT"] += isset($booking["BALANCE_AMOUNT"]) ? floatval($booking["BALANCE_AMOUNT"]) : 0;
                }
            }
        }

        $stats["OCCUPIED_ROOMS"] = count($occupiedRoomMap);
        $stats["AVAILABLE_ROOMS"] = max(0, $stats["TOTAL_ROOMS"] - $stats["OCCUPIED_ROOMS"]);
        $availableRoomNights = max(1, $stats["TOTAL_ROOMS"] * (int) date("t", strtotime($startOfMonth)));
        $stats["OCCUPANCY_PERC"] = round(($stats["ROOM_NIGHTS"] / $availableRoomNights) * 100, 1);
        $stats["PENDING_AMOUNT"] = round($stats["PENDING_AMOUNT"], 2);

        echo json_encode(array(
            "SUCCESS" => 1,
            "RS" => array(
                "rooms" => $rooms,
                "bookings" => $bookings,
                "period" => array("start" => $startOfMonth, "end" => $endOfMonth),
                "stats" => $stats
            )
        ));
    }

    public function get_daily_arrivals() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_DASHBOARD, "read"))
            return;

        $date = filter_input(INPUT_GET, 'date');
        if (!$date) {
            $jsonData = file_get_contents("php://input");
            $arr = json_decode($jsonData, true);
            $date = isset($arr['date']) ? $arr['date'] : date('Y-m-d');
        }

        $db = new DbCompanyLoader($this->database);

        $guests = $db->select([
                    "br.BOOKING_ID",
                    "br.ROOM_NUMBER",
                    "COALESCE(b.CUSTOMER_NAME, c.FULL_NAME) AS GUEST_NAME",
                    "c.AGE",
                    "c.GENDER",
                    "c.NATIONALITY",
                    "c.ADDRESS_LINE1 AS ADDRESS",
                    "c.MOBILE_NUMBER",
                    "c.ID_TYPE",
                    "c.ID_NUMBER",
                    "br.CHECK_IN_TIME",
                    "br.CHECK_OUT_DATE"
                        ], "HOTEL_BOOKING_ROOMS br")
                ->innerJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                ->innerJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->filter("br.CHECK_IN_DATE = ? AND br.STATUS != ?", [$date, "Cancelled"])
                ->fetchAll();

        $final_list = [];
        if ($guests) {
            foreach ($guests as $g) {
                // Add primary guest
                $g['GUEST_TYPE'] = 'Primary';
                $final_list[] = $g;

                // Fetch companions for this booking
                $companions = $db->select([
                            "FULL_NAME as GUEST_NAME",
                            "AGE",
                            "GENDER",
                            "ID_TYPE",
                            "ID_NUMBER",
                            "MOBILE_NUMBER",
                            "ADDRESS_LINE1 as ADDRESS"
                                ], "CUSTOMERS")
                        ->where(["BOOKING_ID" => $g['BOOKING_ID'], "GUEST_TYPE" => "Companion", "IS_ACTIVE" => 1])
                        ->fetchAll();

                if ($companions) {
                    foreach ($companions as $comp) {
                        $comp['GUEST_TYPE'] = 'Companion';
                        $comp['BOOKING_ID'] = $g['BOOKING_ID'];
                        $comp['ROOM_NUMBER'] = $g['ROOM_NUMBER'];
                        $comp['CHECK_IN_TIME'] = $g['CHECK_IN_TIME'];
                        $comp['CHECK_OUT_DATE'] = $g['CHECK_OUT_DATE'];
                        $comp['NATIONALITY'] = $g['NATIONALITY']; // Assume same nationality if not provided
                        $final_list[] = $comp;
                    }
                }
            }
        }

        echo json_encode(array(
            "SUCCESS" => 1,
            "RS" => $final_list
        ));
    }

    public function get_revenue_stats() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_REVENUE_ANALYTICS, "read"))
            return;

        $db = new DbCompanyLoader($this->database);
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $daysElapsed = max(1, ((int) floor((strtotime($today) - strtotime($monthStart)) / 86400)) + 1);

        // 1. Total Inventory
        $roomCount = $db->select(["COUNT(ID) AS CNT"], "HOTEL_ROOMS")->where(["IS_ACTIVE" => 1])->fetchRow();
        $totalRooms = max(1, (int) $roomCount['CNT']);

        // 2. Current Occupancy (Live Stays)
        $occCount = $db->select(["COUNT(ID) AS CNT"], "HOTEL_BOOKING_ROOMS")
                ->filter("STATUS IN (?, ?) AND CHECK_IN_DATE <= ? AND CHECK_OUT_DATE > ?", ["Occupied", "CheckedIn", $today, $today])
                ->fetchRow();
        $occupiedRooms = (int) $occCount['CNT'];

        // 3. Realized room revenue (month-to-date) should come from posted room-rent folio charges,
        // not from future reserved/booked stays. This keeps revenue, ADR, and RevPAR finance-safe.
        $revenueRow = $db->select([
                    "SUM(TOTAL_AMOUNT) AS TOTAL_REVENUE",
                    "SUM(COALESCE(QTY, 1)) AS ROOM_NIGHTS_SOLD"
                        ], "HOTEL_FOLIO_CHARGES")
                ->filter("CHARGE_TYPE = ? AND IS_VOID = ? AND CHARGE_DATE >= ? AND CHARGE_DATE <= ?", ["ROOM_RENT", 0, $monthStart, $today])
                ->fetchRow();

        $monthlyRevenue = ($revenueRow && isset($revenueRow['TOTAL_REVENUE'])) ? (float) $revenueRow['TOTAL_REVENUE'] : 0;
        $roomNightsSold = ($revenueRow && isset($revenueRow['ROOM_NIGHTS_SOLD'])) ? (float) $revenueRow['ROOM_NIGHTS_SOLD'] : 0;
        $availableRoomNights = max(1, $totalRooms * $daysElapsed);
        $availableRooms = max(0, $totalRooms - $occupiedRooms);

        $trendRows = $db->select(array(
                    "CHARGE_DATE",
                    "SUM(TOTAL_AMOUNT) AS DAY_REVENUE"
                        ), "HOTEL_FOLIO_CHARGES")
                ->filter("CHARGE_TYPE = ? AND IS_VOID = ? AND CHARGE_DATE >= ? AND CHARGE_DATE <= ?", array("ROOM_RENT", 0, $monthStart, $today))
                ->groupBy("CHARGE_DATE")
                ->order("CHARGE_DATE", "ASC")
                ->fetchAll();

        $trendMap = array();
        if ($trendRows) {
            foreach ($trendRows as $trendRow) {
                $trendDate = isset($trendRow["CHARGE_DATE"]) ? $trendRow["CHARGE_DATE"] : "";
                if ($trendDate !== "") {
                    $trendMap[$trendDate] = round((float) $trendRow["DAY_REVENUE"], 2);
                }
            }
        }

        $trendLabels = array();
        $trendSeries = array();
        for ($i = 0; $i < $daysElapsed; $i++) {
            $day = date('Y-m-d', strtotime($monthStart . ' +' . $i . ' day'));
            $trendLabels[] = date('d M', strtotime($day));
            $trendSeries[] = isset($trendMap[$day]) ? (float) $trendMap[$day] : 0;
        }

        // Calculations
        $occupancyPerc = ($roomNightsSold / $availableRoomNights) * 100;
        $adr = $roomNightsSold > 0 ? ($monthlyRevenue / $roomNightsSold) : 0;
        $revpar = $monthlyRevenue / $availableRoomNights;

        echo json_encode(array(
            "SUCCESS" => 1,
            "STATS" => array(
                "TOTAL_ROOMS" => $totalRooms,
                "OCCUPIED_ROOMS" => $occupiedRooms,
                "OCCUPANCY_PERC" => round($occupancyPerc, 1),
                "MONTHLY_REVENUE" => $monthlyRevenue,
                "ROOM_NIGHTS_SOLD" => round($roomNightsSold, 2),
                "AVAILABLE_ROOM_NIGHTS" => $availableRoomNights,
                "DAYS_ELAPSED" => $daysElapsed,
                "REVENUE_BASIS" => "POSTED_ROOM_RENT",
                "AVAILABLE_ROOMS" => $availableRooms,
                "ADR" => round($adr, 2),
                "REVPAR" => round($revpar, 2),
                "REVENUE_TREND" => array(
                    "LABELS" => $trendLabels,
                    "SERIES" => $trendSeries
                ),
                "ROOM_STOCK" => array(
                    "LABELS" => array("Occupied", "Available"),
                    "SERIES" => array($occupiedRooms, $availableRooms)
                )
            )
        ));
    }

    public function get_history_by_customer($customerId) {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_GUEST_HISTORY, "read"))
            return;

        $db = new DbCompanyLoader($this->database);

        $stays = $db->select([
                    "br.*",
                    "b.BOOKING_CODE",
                    "b.STATUS AS BOOKING_STATUS",
                    "b.TOTAL_AMOUNT AS BOOKING_TOTAL_PAYABLE",
                    "b.ADVANCE_PAID AS BOOKING_PAID_AMOUNT",
                    "b.BALANCE_AMOUNT AS BOOKING_BALANCE_AMOUNT",
                    "b.PAYMENT_STATUS AS BOOKING_PAYMENT_STATUS",
                    "(SELECT COALESCE(SUM(CASE WHEN fp.AMOUNT > 0 THEN fp.AMOUNT ELSE 0 END),0) FROM HOTEL_FOLIO_PAYMENTS fp WHERE fp.BOOKING_ID = br.BOOKING_ID AND fp.IS_VOID = 0) AS BOOKING_TOTAL_PAID",
                    "(SELECT COALESCE(SUM(CASE WHEN fp2.AMOUNT < 0 THEN ABS(fp2.AMOUNT) ELSE 0 END),0) FROM HOTEL_FOLIO_PAYMENTS fp2 WHERE fp2.BOOKING_ID = br.BOOKING_ID AND fp2.IS_VOID = 0) AS BOOKING_REFUND_AMOUNT",
                    "br.TOTAL_AMOUNT AS ROOM_STAY_TOTAL"
                        ], "HOTEL_BOOKING_ROOMS br")
                ->innerJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                ->filter("b.CUSTOMER_ID = ?", [intval($customerId)])
                ->order("br.CHECK_IN_DATE", "DESC")
                ->fetchAll();

        echo json_encode(array(
            "SUCCESS" => 1,
            "RS" => $stays
        ));
    }

    public function pending_occupied() {
        if (!$this->initialize() || !$this->requireHotelPermission(UserSettings::HOTEL_DASHBOARD, "read"))
            return;

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(array("br.ID AS BOOKING_ROOM_ID", "br.ROOM_ID", "br.BOOKING_ID", "b.BOOKING_CODE", "br.CUSTOMER_NAME",
                    "COALESCE(NULLIF(TRIM(br.ROOM_NUMBER), ''), hr.ROOM_NUMBER) AS ROOM_NUMBER",
                    "br.CHECK_IN_DATE", "br.CHECK_OUT_DATE"), "HOTEL_BOOKING_ROOMS br")
                ->leftJoin("HOTEL_BOOKINGS b", "b.ID", "br.BOOKING_ID")
                ->leftJoin("HOTEL_ROOMS hr", "hr.ID", "br.ROOM_ID")
                ->filter(
                        "br.CHECK_OUT_DATE < ?
                         AND (b.STATUS IS NULL OR b.STATUS NOT IN ('Cancelled', 'CheckedOut', 'NoShow'))
                         AND (br.STATUS IN ('CheckedIn', 'Occupied') OR
                            (COALESCE(TRIM(br.STATUS), '') = '' AND b.STATUS IN ('CheckedIn', 'Occupied')))",
                        array(date('Y-m-d'))
                )
                ->order("br.CHECK_OUT_DATE, br.ID", "ASC")->fetchAll();
        echo json_encode(array("SUCCESS" => $rows === null ? 0 : 1, "RS" => $rows ?: array()));
    }

    private function roomShiftConflictFilter() {
        return "(b.STATUS IS NULL OR b.STATUS NOT IN ('Cancelled', 'CheckedOut', 'NoShow'))
                             AND (
                                 br.STATUS IN ('CheckedIn', 'Occupied') OR
                                 (COALESCE(TRIM(br.STATUS), '') = '' AND b.STATUS IN ('CheckedIn', 'Occupied')) OR
                                 (
                                     (br.STATUS IN ('Reserved', 'Booked') OR
                                         (COALESCE(TRIM(br.STATUS), '') = '' AND b.STATUS IN ('Reserved', 'Booked', 'Confirmed', 'Tentative', 'Pending')))
                                     AND br.CHECK_IN_DATE < ? AND br.CHECK_OUT_DATE > ?
                                 )
                             )";
    }

    private function roomShiftTargets($db, $bookingRoom, $today) {
        return $db->select(array("hr.ID", "hr.ROOM_NUMBER", "hr.ROOM_NAME", "hr.TYPE", "hr.CATEGORY",
                    "hr.BASE_RATE", "hr.EXTRA_BED_CHARGE", "hr.BED_TYPE"), "HOTEL_ROOMS hr")
                ->filter(
                        "hr.IS_ACTIVE = 1 AND hr.ID != ?
                         AND TRIM(hr.STATUS) IN ('Available', 'Reserved', 'Booked', 'Occupied', 'CheckedIn')
                         AND NOT EXISTS (
                             SELECT 1 FROM HOTEL_BOOKING_ROOMS br
                             LEFT JOIN HOTEL_BOOKINGS b ON b.ID = br.BOOKING_ID
                             WHERE br.ROOM_ID = hr.ID AND " . $this->roomShiftConflictFilter() . "
                         )",
                        array($bookingRoom['ROOM_ID'], $bookingRoom['CHECK_OUT_DATE'], $today)
                );
    }

    public function shift_targets($bookingRoomId = 0) {
        if (!$this->initialize() || !$this->requireHotelPermission(UserSettings::HOTEL_ROOM_SHIFT, "create"))
            return;

        $db = new DbCompanyLoader($this->database);
        $bookingRoom = $db->select(array("ROOM_ID", "CHECK_OUT_DATE", "STATUS"), "HOTEL_BOOKING_ROOMS")
                ->where(array("ID" => intval($bookingRoomId)))
                ->fetchRow();
        $today = date('Y-m-d');
        if (!$bookingRoom || !in_array(trim($bookingRoom['STATUS']), array("CheckedIn", "Occupied"))) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room shift is allowed only for in-house guests."));
            return;
        }
        if (strtotime($bookingRoom['CHECK_OUT_DATE']) <= strtotime($today)) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room shift is only available before the planned checkout date."));
            return;
        }

        $rooms = $this->roomShiftTargets($db, $bookingRoom, $today)->order("hr.ROOM_NUMBER", "ASC")->fetchAll();
        if ($rooms === null) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Could not check room availability. Reopen Shift Room to retry."));
            return;
        }
        $response = array("SUCCESS" => 1, "RS" => $rooms);
        if (!$rooms) {
            $candidates = $db->select(array("ID", "ROOM_NUMBER", "STATUS"), "HOTEL_ROOMS")
                    ->filter("IS_ACTIVE = 1 AND ID != ?", array($bookingRoom['ROOM_ID']))
                    ->order("ROOM_NUMBER", "ASC")->fetchAll();
            $reasons = array();
            foreach ((array) $candidates as $candidate) {
                $status = trim($candidate['STATUS']);
                $reason = $status !== "" ? $status : "room status is unset";
                if (in_array($status, array("Available", "Reserved", "Booked", "Occupied", "CheckedIn"))) {
                    $conflict = $db->select(array("br.STATUS", "b.STATUS AS BOOKING_STATUS", "br.CHECK_IN_DATE", "br.CHECK_OUT_DATE"), "HOTEL_BOOKING_ROOMS br")
                            ->leftJoin("HOTEL_BOOKINGS b", "b.ID", "br.BOOKING_ID")
                            ->filter("br.ROOM_ID = ? AND " . $this->roomShiftConflictFilter(), array($candidate['ID'], $bookingRoom['CHECK_OUT_DATE'], $today))
                            ->order("br.CHECK_IN_DATE", "ASC")->limit(1)->fetchRow();
                    $reason = $conflict
                            ? (trim($conflict['STATUS']) ?: $conflict['BOOKING_STATUS']) . " " .
                                substr($conflict['CHECK_IN_DATE'], 0, 10) . " to " . substr($conflict['CHECK_OUT_DATE'], 0, 10)
                            : "availability changed; reopen Shift Room";
                }
                $reasons[] = "Room " . $candidate['ROOM_NUMBER'] . ": " . $reason;
            }
            $response["MESSAGE"] = $reasons ? implode("; ", $reasons) : "No other active rooms.";
        }
        echo json_encode($response);
    }

    public function change_room() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOM_SHIFT, "create"))
            return;

        $arr = filter_input_array(INPUT_POST);
        if (!$arr)
            $arr = json_decode(file_get_contents("php://input"), true);

        $bookingRoomId = isset($arr['BOOKING_ROOM_ID']) ? intval($arr['BOOKING_ROOM_ID']) : 0;
        $newRoomId = isset($arr['NEW_ROOM_ID']) ? intval($arr['NEW_ROOM_ID']) : 0;
        $shiftReason = isset($arr['SHIFT_REASON']) ? trim($arr['SHIFT_REASON']) : '';
        $shiftRateMode = isset($arr['SHIFT_RATE_MODE']) ? strtolower(trim($arr['SHIFT_RATE_MODE'])) : 'same';
        $manualBaseRate = isset($arr['SHIFT_BASE_RATE']) ? floatval($arr['SHIFT_BASE_RATE']) : 0;

        if ($bookingRoomId <= 0 || $newRoomId <= 0) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Missing required room ID parameters!"));
            return;
        }

        if ($shiftReason === '') {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Shift reason is required."));
            return;
        }

        if (!in_array($shiftRateMode, array('same', 'room', 'manual'))) {
            $shiftRateMode = 'same';
        }
        if ($shiftRateMode === 'manual' && $manualBaseRate <= 0) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Manual base rate must be greater than zero."));
            return;
        }

        $db = new DbCompanyLoader($this->database);

        // 1. Fetch current booking room state
        $br = $db->select(array("*"), "HOTEL_BOOKING_ROOMS")
                ->where(array("ID" => $bookingRoomId))
                ->fetchRow();

        if (!$br) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Not found!"));
            return;
        }

        $currentStatus = isset($br['STATUS']) ? trim($br['STATUS']) : '';
        if (!in_array($currentStatus, array('CheckedIn', 'Occupied'))) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room shift is allowed only for in-house guests."));
            return;
        }

        $oldRoomId = isset($br['ROOM_ID']) ? intval($br['ROOM_ID']) : 0;
        if ($oldRoomId == $newRoomId) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room is already set to the new room."));
            return;
        }

        $today = date('Y-m-d');
        $nowTime = date('H:i:s');
        $checkInDate = isset($br['CHECK_IN_DATE']) ? trim($br['CHECK_IN_DATE']) : '';
        $plannedCheckOut = isset($br['CHECK_OUT_DATE']) ? trim($br['CHECK_OUT_DATE']) : '';
        $checkInTs = strtotime($checkInDate);
        $plannedCheckOutTs = strtotime($plannedCheckOut);
        $todayTs = strtotime($today);

        if ($plannedCheckOutTs === false || $todayTs === false || $todayTs >= $plannedCheckOutTs) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room shift is only available before the planned checkout date."));
            return;
        }

        // 2. Fetch new room details
        $newRoom = $this->roomShiftTargets($db, $br, $today)
                ->filter("hr.ID = ?", array($newRoomId))
                ->fetchRow();

        if (!$newRoom) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "The chosen room is not available for the remaining stay."));
            return;
        }

        $originalNights = isset($br['STAY_NIGHTS']) ? intval($br['STAY_NIGHTS']) : 0;
        if ($originalNights <= 0 && $checkInTs !== false && $plannedCheckOutTs !== false && $plannedCheckOutTs > $checkInTs) {
            $originalNights = (int) floor(($plannedCheckOutTs - $checkInTs) / 86400);
        }
        if ($originalNights < 1) {
            $originalNights = 1;
        }

        $elapsedNights = 0;
        if ($checkInTs !== false && $todayTs !== false && $todayTs > $checkInTs) {
            $elapsedNights = (int) floor(($todayTs - $checkInTs) / 86400);
        }
        if ($elapsedNights < 0) {
            $elapsedNights = 0;
        }
        if ($elapsedNights > $originalNights) {
            $elapsedNights = $originalNights;
        }

        $remainingNights = $originalNights - $elapsedNights;
        if ($remainingNights < 1) {
            $remainingNights = 1;
        }

        $shiftNote = "[ROOM_SHIFT] " . date('Y-m-d H:i:s') . " by user " . $this->userId . " | From Room " . $br['ROOM_NUMBER'] . " to Room " . $newRoom['ROOM_NUMBER'];
        $shiftNote .= " | Reason: " . $shiftReason;

        $oldBaseRate = isset($br['BASE_RATE']) ? floatval($br['BASE_RATE']) : 0;
        $oldExtraBedCharge = isset($br['EXTRA_BED_CHARGE']) ? floatval($br['EXTRA_BED_CHARGE']) : 0;
        $extraBeds = isset($br['EXTRA_BEDS']) ? intval($br['EXTRA_BEDS']) : 0;
        $discountType = isset($br['DISCOUNT_TYPE']) ? $br['DISCOUNT_TYPE'] : 'Flat';
        $discountValue = isset($br['DISCOUNT_VALUE']) ? floatval($br['DISCOUNT_VALUE']) : 0;

        $newBaseRate = $oldBaseRate;
        $newExtraBedCharge = $oldExtraBedCharge;
        if ($shiftRateMode === 'room') {
            $newBaseRate = isset($newRoom['BASE_RATE']) ? floatval($newRoom['BASE_RATE']) : $oldBaseRate;
            $newExtraBedCharge = isset($newRoom['EXTRA_BED_CHARGE']) ? floatval($newRoom['EXTRA_BED_CHARGE']) : $oldExtraBedCharge;
        } else if ($shiftRateMode === 'manual') {
            $newBaseRate = $manualBaseRate;
        }

        $taxTemplate = array(
            "CGST" => isset($br["CGST"]) ? $br["CGST"] : 0,
            "SGST" => isset($br["SGST"]) ? $br["SGST"] : 0,
            "IGST" => isset($br["IGST"]) ? $br["IGST"] : 0,
            "TOTAL_TAX" => isset($br["TOTAL_TAX"]) ? $br["TOTAL_TAX"] : 0
        );
        $oldSegmentValues = $this->calculateShiftSegmentAmounts($elapsedNights, $oldBaseRate, $oldExtraBedCharge, $extraBeds, $discountType, $discountValue, $originalNights, $taxTemplate);
        $newSegmentValues = $this->calculateShiftSegmentAmounts($remainingNights, $newBaseRate, $newExtraBedCharge, $extraBeds, $discountType, $discountValue, $originalNights, $taxTemplate);

        $moneyFields = array("TAXABLE_AMOUNT", "CGST", "SGST", "IGST", "TOTAL_TAX", "ROUND_OFF", "TOTAL_AMOUNT");
        $dbSave = new DbCompanySave($this->database);

        try {
            $dbSave->beginTransaction();

            $oldNotes = trim(isset($br['NOTES']) ? $br['NOTES'] : '');
            $oldHkNotes = trim(isset($br['HOUSEKEEPING_NOTES']) ? $br['HOUSEKEEPING_NOTES'] : '');
            $updatedOldRow = array(
                "STATUS" => "CheckedOut",
                "CHECK_OUT_DATE" => $today,
                "ACTUAL_CHECK_OUT_DATE" => $today,
                "CHECK_OUT_TIME" => $nowTime,
                "CHECKED_OUT_BY" => $this->userId,
                "LAST_UPDATED_BY" => $this->userId,
                "UPDATED_AT" => time(),
                "STAY_NIGHTS" => $elapsedNights,
                "BASE_RATE" => $oldSegmentValues["BASE_RATE"],
                "EXTRA_BED_CHARGE" => $oldSegmentValues["EXTRA_BED_CHARGE"],
                "NOTES" => $oldNotes === '' ? $shiftNote : ($oldNotes . "\n" . $shiftNote),
                "HOUSEKEEPING_NOTES" => $oldHkNotes === '' ? $shiftNote : ($oldHkNotes . "\n" . $shiftNote)
            );
            foreach ($moneyFields as $field) {
                $updatedOldRow[$field] = $oldSegmentValues[$field];
            }

            $dbSave->set_table("HOTEL_BOOKING_ROOMS")
                    ->set_columns($updatedOldRow)
                    ->update(array("ID" => $bookingRoomId));

            $newStatus = $currentStatus === 'CheckedIn' ? 'CheckedIn' : 'Occupied';
            $newRow = array(
                "BOOKING_ID" => intval($br['BOOKING_ID']),
                "ROOM_ID" => $newRoomId,
                "CUSTOMER_ID" => isset($br['CUSTOMER_ID']) ? intval($br['CUSTOMER_ID']) : 0,
                "CUSTOMER_NAME" => isset($br['CUSTOMER_NAME']) ? $br['CUSTOMER_NAME'] : '',
                "ROOM_NUMBER" => $newRoom['ROOM_NUMBER'],
                "ROOM_TYPE" => $newRoom['TYPE'],
                "BED_TYPE" => isset($newRoom['BED_TYPE']) ? $newRoom['BED_TYPE'] : (isset($br['BED_TYPE']) ? $br['BED_TYPE'] : ''),
                "CHECK_IN_DATE" => $today,
                "CHECK_OUT_DATE" => $plannedCheckOut,
                "CHECK_IN_TIME" => $nowTime,
                "CHECK_OUT_TIME" => null,
                "STAY_NIGHTS" => $remainingNights,
                "BASE_RATE" => $newSegmentValues["BASE_RATE"],
                "EXTRA_BED_CHARGE" => $newSegmentValues["EXTRA_BED_CHARGE"],
                "DISCOUNT_TYPE" => isset($br['DISCOUNT_TYPE']) ? $br['DISCOUNT_TYPE'] : 'Flat',
                "DISCOUNT_VALUE" => isset($br['DISCOUNT_VALUE']) ? floatval($br['DISCOUNT_VALUE']) : 0,
                "PAX" => isset($br['PAX']) ? intval($br['PAX']) : 1,
                "CHILDREN" => isset($br['CHILDREN']) ? intval($br['CHILDREN']) : 0,
                "EXTRA_BEDS" => isset($br['EXTRA_BEDS']) ? intval($br['EXTRA_BEDS']) : 0,
                "MAX_ALLOWED_PAX" => isset($br['MAX_ALLOWED_PAX']) ? intval($br['MAX_ALLOWED_PAX']) : 0,
                "STATUS" => $newStatus,
                "IS_REFUNDABLE" => isset($br['IS_REFUNDABLE']) ? $br['IS_REFUNDABLE'] : 0,
                "IS_SMOKING_ALLOWED" => isset($br['IS_SMOKING_ALLOWED']) ? $br['IS_SMOKING_ALLOWED'] : 0,
                "NOTES" => $shiftNote,
                "HOUSEKEEPING_NOTES" => $shiftNote,
                "CHECKED_IN_BY" => isset($br['CHECKED_IN_BY']) && intval($br['CHECKED_IN_BY']) > 0 ? intval($br['CHECKED_IN_BY']) : $this->userId,
                "LAST_UPDATED_BY" => $this->userId,
                "CREATED_AT" => time(),
                "UPDATED_AT" => time()
            );
            if (isset($br['ID_PROOF_PATH'])) {
                $newRow['ID_PROOF_PATH'] = $br['ID_PROOF_PATH'];
            }
            foreach ($moneyFields as $field) {
                $newRow[$field] = $newSegmentValues[$field];
            }

            $newBookingRoomId = $dbSave->set_table("HOTEL_BOOKING_ROOMS")
                    ->set_columns($newRow)
                    ->insert();

            if (!$newBookingRoomId) {
                echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Failed to create shifted room stay row."));
                return;
            }

            // If room-rent charges were already posted on the old room stay, keep them
            // aligned with the consumed stay segment. Future stay value remains unposted
            // and will continue through the same booking folio totals.
            $this->syncRoomRentChargeForStay($br, array_merge($br, $updatedOldRow));

            $dbSave->set_table("HOTEL_ROOMS")
                    ->set_columns(array("STATUS" => "Dirty", "UPDATED_AT" => time()))
                    ->update(array("ID" => $oldRoomId));

            $dbSave->set_table("HOTEL_ROOMS")
                    ->set_columns(array("STATUS" => "Occupied", "UPDATED_AT" => time()))
                    ->update(array("ID" => $newRoomId));

            $dbSave->set_table("HOTEL_BOOKINGS")
                    ->set_columns(array("UPDATED_AT" => time()))
                    ->update(array("ID" => intval($br['BOOKING_ID'])));

            $dbSave->commit();
        } catch (Exception $ex) {
            if ($dbSave->inTransaction()) {
                $dbSave->rollBack();
            }
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Room shift failed. " . $ex->getMessage()));
            return;
        }

        $this->refreshBookingBalance(intval($br['BOOKING_ID']));

        echo json_encode(array(
            "SUCCESS" => 1,
            "MESSAGE" => "Guest successfully shifted to Room " . $newRoom['ROOM_NUMBER'],
            "BOOKING_ID" => intval($br['BOOKING_ID']),
            "OLD_BOOKING_ROOM_ID" => $bookingRoomId,
            "NEW_BOOKING_ROOM_ID" => $newBookingRoomId,
            "OLD_ROOM_ID" => $oldRoomId,
            "OLD_ROOM_STATUS" => "Dirty",
            "NEW_ROOM_ID" => $newRoomId,
            "NEW_ROOM_STATUS" => "Occupied",
            "SHIFT_RATE_MODE" => $shiftRateMode,
            "NEW_BASE_RATE" => $newBaseRate
        ));
    }

}
