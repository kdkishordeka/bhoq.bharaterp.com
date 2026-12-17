<?php

class folio extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $db = NULL;

    /**
     * Initializes the controller, authenticates, and sets up the database connection.
     * @return bool True on success, false on failure.
     */
    private function initialize() {
        Session::apiHeader();
        $auth = new OpenAuth();

        if ($auth->authCompany()) {
            $this->database = $auth->getDatabase();
            $this->userId = $auth->getUid();
            $this->db = new DbCompanyLoader($this->database);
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

    private function normalizeHotelAccountingDate($value) {
        $value = trim((string) $value);
        if ($value === "" || $value === "0") {
            return Dates::get_first_millis(date("Y-m-d"));
        }
        if (is_numeric($value)) {
            $num = floatval($value);
            if ($num > 10000000000) {
                return intval($num);
            }
            if ($num > 1000000000) {
                return Dates::get_first_millis(date("Y-m-d", intval($num)));
            }
            if (strlen($value) == 8) {
                $date = substr($value, 0, 4) . "-" . substr($value, 4, 2) . "-" . substr($value, 6, 2);
                return Dates::get_first_millis($date);
            }
        }
        return Dates::get_first_millis($value);
    }

    private function ensureBookingCustomerLedger($bookingId) {
        $bookingId = intval($bookingId);
        if ($bookingId <= 0) {
            return 0;
        }

        $db = new DbCompanyLoader($this->database);
        $booking = $db->select(array(
                    "b.CUSTOMER_ID",
                    "b.CUSTOMER_NAME",
                    "c.FULL_NAME",
                    "c.MOBILE_NUMBER",
                    "c.EMAIL",
                    "c.LEDGER_ID"
                ), "HOTEL_BOOKINGS b")
                ->innerJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->where(array("b.ID" => $bookingId))
                ->fetchRow();

        if (!$booking) {
            return 0;
        }
        if (intval($booking["LEDGER_ID"]) > 0) {
            return intval($booking["LEDGER_ID"]);
        }

        $ledgerName = !empty($booking["FULL_NAME"]) ? $booking["FULL_NAME"] : (!empty($booking["CUSTOMER_NAME"]) ? $booking["CUSTOMER_NAME"] : ("Guest " . intval($booking["CUSTOMER_ID"])));
        $dbSave = new DbCompanySave($this->database);
        $ledgerId = $dbSave->set_table("LEDGER_MASTER")->set_columns(array(
                    "LEDGER_NAME" => $ledgerName,
                    "PHONE_NO" => isset($booking["MOBILE_NUMBER"]) ? $booking["MOBILE_NUMBER"] : "",
                    "EMAIL" => isset($booking["EMAIL"]) ? $booking["EMAIL"] : "",
                    "CHILD_GROUP_ID" => 25,
                    "CREATE_ON" => time(),
                    "CREATE_BY" => $this->userId,
                    "IS_ACTIVE" => 1
                ))->insert();

        if ($ledgerId) {
            $dbSave->set_table("CUSTOMERS")
                   ->set_columns(array("LEDGER_ID" => $ledgerId))
                   ->update(array("ID" => intval($booking["CUSTOMER_ID"])));
            return intval($ledgerId);
        }

        return 0;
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

    /**
     * Get full folio details (Charges & Payments) for a booking
     */
    public function get($bookingId) {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_FOLIO, "read"))
            return;
        $bookingId = intval($bookingId);

        $db = new DbCompanyLoader($this->database);

        // Get Summary
        $booking = $db->select(["b.*", "c.MOBILE_NUMBER", "c.EMAIL", "c.ADDRESS_LINE1 AS ADDRESS",
                    "c.ADDRESS_LINE2", "c.CITY AS CUSTOMER_CITY", "c.STATE AS CUSTOMER_STATE",
                    "c.ZIP_CODE AS CUSTOMER_ZIP_CODE", "c.GSTIN AS CUSTOMER_GSTIN"], "HOTEL_BOOKINGS b")
                ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->where(["b.ID" => $bookingId])
                ->fetchRow();

        $rooms = $db->select(array(
                    "COALESCE(NULLIF(TRIM(br.ROOM_NUMBER), ''), hr.ROOM_NUMBER) AS ROOM_NUMBER",
                    "br.PAX"
                        ), "HOTEL_BOOKING_ROOMS br")
                ->leftJoin("HOTEL_ROOMS hr", "br.ROOM_ID", "hr.ID")
                ->filter("br.BOOKING_ID = ? AND COALESCE(br.STATUS, '') != ?", array($bookingId, "Cancelled"))
                ->order("br.ID", "ASC")
                ->fetchAll();

        // Get Charges
        $charges = $db->select(["*"], "HOTEL_FOLIO_CHARGES")
                ->where(["BOOKING_ID" => $bookingId, "IS_VOID" => 0])
                ->order("CHARGE_DATE", "ASC")
                ->fetchAll();

        // Get Payments with linked accounting voucher details when available
        $payments = $db->select(array(
                    "p.*",
                    "vm.VCH_NO AS AC_VOUCHER_NO",
                    "vm.LONGDATE AS AC_VOUCHER_DATE",
                    "vm.VCH_TYPE AS AC_VOUCHER_TYPE"
                        ), "HOTEL_FOLIO_PAYMENTS p")
                ->leftJoin("INV_VOUCHER_MASTER vm", "p.AC_VOUCHER_ID", "vm.ID")
                ->where(array("p.BOOKING_ID" => $bookingId, "p.IS_VOID" => 0))
                ->order("p.PAYMENT_DATE", "ASC")
                ->fetchAll();

        $invoice = $db->select(array(
                    "ID",
                    "VCH_NO",
                    "SL_NO",
                    "LONGDATE",
                    "TOTAL_AMOUNT",
                    "GRAND_TOTAL"
                        ), "INV_VOUCHER_MASTER")
                ->where(array("VCH_TYPE" => "SALE", "LEAD_ID" => 0 - $bookingId, "IS_ACTIVE" => 1))
                ->order("ID", "DESC")
                ->fetchRow();

        // Calculate dynamically. Reserved/Booked folios should show the room
        // booking amount as pending, but must not post room rent charge rows.
        $summary = $this->calculateFolioSummary($bookingId);
        $this->saveBookingTotalsFromSummary($bookingId, $summary);
        if ($booking) {
            $booking['TOTAL_AMOUNT'] = $summary['TOTAL_CHARGES'];
            $booking['ADVANCE_PAID'] = $summary['TOTAL_PAID'];
            $booking['BALANCE_AMOUNT'] = $summary['BALANCE'];
            $booking['PAYMENT_STATUS'] = $summary['PAYMENT_STATUS'];
        }

        echo json_encode([
            "SUCCESS" => 1,
            "RS" => [
                "BOOKING" => $booking,
                "ROOMS" => $rooms ?: array(),
                "CHARGES" => $charges,
                "PAYMENTS" => $payments,
                "INVOICE" => $invoice,
                "SUMMARY" => $summary
            ]
        ]);
    }

    private function materializeRoomBookingCharges($bookingId) {
        $bookingId = intval($bookingId);
        if ($bookingId <= 0) {
            return 0;
        }

        $db = new DbCompanyLoader($this->database);
        $rooms = $db->select(array("*"), "HOTEL_BOOKING_ROOMS")
                ->filter("BOOKING_ID = ? AND STATUS != ?", array($bookingId, "Cancelled"))
                ->fetchAll();

        if (!$rooms || count($rooms) == 0) {
            return 0;
        }

        $dbSave = new DbCompanySave($this->database);
        $posted = 0;

        foreach ($rooms as $room) {
            $roomId = isset($room["ROOM_ID"]) ? intval($room["ROOM_ID"]) : 0;
            $total = isset($room["TOTAL_AMOUNT"]) ? floatval($room["TOTAL_AMOUNT"]) : 0;
            if ($roomId <= 0 || $total <= 0) {
                continue;
            }

            $existing = $db->select(array("ID"), "HOTEL_FOLIO_CHARGES")
                    ->where(array(
                        "BOOKING_ID" => $bookingId,
                        "ROOM_ID" => $roomId,
                        "CHARGE_TYPE" => "ROOM_RENT",
                        "IS_VOID" => 0
                    ))
                    ->fetchRow();

            if ($existing) {
                continue;
            }

            $taxAmount = isset($room["TOTAL_TAX"]) ? floatval($room["TOTAL_TAX"]) : 0;
            $unitPrice = max($total - $taxAmount, 0);
            $taxPercent = ($unitPrice > 0 && $taxAmount > 0) ? (($taxAmount / $unitPrice) * 100) : 0;

            $chargeData = array(
                "BOOKING_ID" => $bookingId,
                "ROOM_ID" => $roomId,
                "CHARGE_DATE" => Dates::get_first_millis((isset($room["CHECK_IN_DATE"]) && !empty($room["CHECK_IN_DATE"])) ? $room["CHECK_IN_DATE"] : date("Y-m-d")),
                "CHARGE_TYPE" => "ROOM_RENT",
                "DESCRIPTION" => "Room booking amount - Room " . (isset($room["ROOM_NUMBER"]) ? $room["ROOM_NUMBER"] : ""),
                "QTY" => 1,
                "UNIT_PRICE" => $unitPrice,
                "TAX_PERCENT" => $taxPercent,
                "TAX_AMOUNT" => $taxAmount,
                "TOTAL_AMOUNT" => $total,
                "CREATED_BY" => $this->userId,
                "CREATE_ON" => time()
            );
            $this->addRoomBookingItemToChargeData($chargeData, $taxPercent);

            if ($dbSave->set_table("HOTEL_FOLIO_CHARGES")->set_columns($chargeData)->insert()) {
                $posted++;
            }
        }

        if ($posted > 0) {
            $this->updateBookingTotals($bookingId);
        }

        return $posted;
    }

    /**
     * Add a charge (Room rent, Food, etc)
     */
    public function add_charge() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_FOLIO_CHARGES, "create"))
            return;

        $arr = filter_input_array(INPUT_POST);
        if (!$arr)
            $arr = json_decode(file_get_contents("php://input"), true);

        if (empty($arr['BOOKING_ID']) || empty($arr['TOTAL_AMOUNT'])) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Missing required fields"]);
            return;
        }

        $qty = isset($arr['QTY']) ? floatval($arr['QTY']) : 1;
        $price = isset($arr['UNIT_PRICE']) ? floatval($arr['UNIT_PRICE']) : floatval($arr['TOTAL_AMOUNT']);

        $itemId = isset($arr['ITEM_ID']) ? intval($arr['ITEM_ID']) : 0;
        $godownId = isset($arr['GODOWN_ID']) ? intval($arr['GODOWN_ID']) : 0;
        $pricingId = isset($arr['PRICING_ID']) ? intval($arr['PRICING_ID']) : 0;

        $data = [
            "BOOKING_ID" => $arr['BOOKING_ID'],
            "ROOM_ID" => isset($arr['ROOM_ID']) ? $arr['ROOM_ID'] : 0,
            "CHARGE_DATE" => (isset($arr['CHARGE_DATE']) && !empty($arr['CHARGE_DATE'])) ? Dates::get_first_millis($arr["CHARGE_DATE"]) : Dates::get_current_millis(),
            "CHARGE_TYPE" => isset($arr['CHARGE_TYPE']) ? $arr['CHARGE_TYPE'] : 'OTHER',
            "DESCRIPTION" => isset($arr['DESCRIPTION']) ? $arr['DESCRIPTION'] : '',
            "QTY" => $qty,
            "UNIT_PRICE" => $price,
            "TAX_PERCENT" => isset($arr['TAX_PERCENT']) ? floatval($arr['TAX_PERCENT']) : 0,
            "TAX_AMOUNT" => isset($arr['TAX_AMOUNT']) ? floatval($arr['TAX_AMOUNT']) : 0,
            "TOTAL_AMOUNT" => floatval($arr['TOTAL_AMOUNT']),
            "ITEM_ID" => $itemId,
            "PRICING_ID" => $pricingId,
            "GODOWN_ID" => $godownId, // Saved so stock can be reversed if charge is voided
            "CREATED_BY" => $this->userId,
            "CREATE_ON" => time()
        ];
        if ($data["CHARGE_TYPE"] === "ROOM_RENT" && ($itemId <= 0 || $pricingId <= 0)) {
            $this->addRoomBookingItemToChargeData($data, $data["TAX_PERCENT"]);
            $itemId = isset($data["ITEM_ID"]) ? intval($data["ITEM_ID"]) : 0;
            $godownId = isset($data["GODOWN_ID"]) ? intval($data["GODOWN_ID"]) : 0;
        }

        $dbSave = new DbCompanySave($this->database);
        $id = $dbSave->set_table("HOTEL_FOLIO_CHARGES")
                ->set_columns($data)
                ->insert();

        if ($id) {
            // Deduct Stock & Create Inventory Voucher Trail for Physical Items
            if ($itemId > 0 && $godownId > 0 && $data["CHARGE_TYPE"] !== "ROOM_RENT") {
                $db_stock = new DbCompanyLoader($this->database);
                $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                        ->where(["ID" => $itemId, "GODOWN_ID" => $godownId])
                        ->fetchRow();

                if ($data_stock) {
                    // --- 1. Update Stock Levels ---
                    $stock = array();
                    $stock["OUTWARD_STOCK"] = $data_stock["OUTWARD_STOCK"] + $qty;
                    $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] - $qty;
                    $stock["OUTWARD_VALUE"] = $stock["OUTWARD_STOCK"] * floatval($data_stock["PRICE_WITHOUT_TAX_SU"]);
                    $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * floatval($data_stock["COST_WITHOUT_TAX_SU"]);

                    $dbSave->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                    // --- 2. Create Inventory Voucher Trail (STOCK ADJUSTMENT OUT) ---
                    $this->createStockOutVoucher($id, $arr['BOOKING_ID'], $qty, $price, $data_stock);
                }
            }

            $this->updateBookingTotals($arr['BOOKING_ID']);
            echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Charge Added"]);
        } else {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Database Error"]);
        }
    }

    /**
     * Add a payment
     */
    public function add_payment() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_FOLIO_PAYMENTS, "create"))
            return;

        $arr = filter_input_array(INPUT_POST);
        if (!$arr)
            $arr = json_decode(file_get_contents("php://input"), true);

        if (empty($arr['BOOKING_ID']) || empty($arr['AMOUNT'])) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Missing required fields"]);
            return;
        }

        $amount = floatval($arr['AMOUNT']);
        if ($amount <= 0) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Payment amount must be greater than zero"]);
            return;
        }

        $data = [
            "BOOKING_ID" => $arr['BOOKING_ID'],
            "PAYMENT_DATE" => $this->normalizeHotelAccountingDate(isset($arr['PAYMENT_DATE']) ? $arr['PAYMENT_DATE'] : ""),
            "PAYMENT_MODE" => isset($arr['PAYMENT_MODE']) ? $arr['PAYMENT_MODE'] : 'CASH',
            "AMOUNT" => $amount,
            "REFERENCE_NO" => isset($arr['REFERENCE_NO']) ? $arr['REFERENCE_NO'] : '',
            "NOTES" => isset($arr['NOTES']) ? $arr['NOTES'] : '',
            "CREATED_BY" => $this->userId,
            "CREATE_ON" => time()
        ];


        $dbSave = new DbCompanySave($this->database);
        $id = $dbSave->set_table("HOTEL_FOLIO_PAYMENTS")
                ->set_columns($data)
                ->insert();

        if ($id) {
            $this->updateBookingTotals($arr['BOOKING_ID']);

            // Phase 2: Post Payment to Accounting Ledger
            $this->ensureBookingCustomerLedger($arr['BOOKING_ID']);
            $this->postPaymentToAccounting($id, $arr['BOOKING_ID'], $data);

            echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Payment Added"]);
        } else {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Database Error"]);
        }
    }

    /**
     * Record a refund against an overpaid folio.
     * Refunds are stored as negative payment rows so folio totals remain simple.
     */
    public function add_refund() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_FOLIO_REFUNDS, "create"))
            return;

        $arr = filter_input_array(INPUT_POST);
        if (!$arr)
            $arr = json_decode(file_get_contents("php://input"), true);

        if (empty($arr['BOOKING_ID']) || empty($arr['AMOUNT'])) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Missing required fields"]);
            return;
        }

        $bookingId = intval($arr['BOOKING_ID']);
        $amount = floatval($arr['AMOUNT']);
        if ($bookingId <= 0 || $amount <= 0) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Refund amount must be greater than zero"]);
            return;
        }

        $summary = $this->calculateFolioSummary($bookingId);
        $overpaid = isset($summary['OVERPAID']) ? floatval($summary['OVERPAID']) : 0;
        if ($overpaid <= 0) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "This folio has no overpaid amount to refund"]);
            return;
        }
        if ($amount > $overpaid) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Refund cannot exceed overpaid amount"]);
            return;
        }

        $mode = isset($arr['PAYMENT_MODE']) ? strtoupper(trim($arr['PAYMENT_MODE'])) : 'CASH';
        if ($mode === '') {
            $mode = 'CASH';
        }

        $data = [
            "BOOKING_ID" => $bookingId,
            "PAYMENT_DATE" => $this->normalizeHotelAccountingDate(isset($arr['PAYMENT_DATE']) ? $arr['PAYMENT_DATE'] : ""),
            "PAYMENT_MODE" => "REFUND_" . $mode,
            "AMOUNT" => 0 - $amount,
            "REFERENCE_NO" => isset($arr['REFERENCE_NO']) ? $arr['REFERENCE_NO'] : '',
            "NOTES" => isset($arr['NOTES']) ? $arr['NOTES'] : 'Refund of overpaid hotel folio amount',
            "CREATED_BY" => $this->userId,
            "CREATE_ON" => time()
        ];


        $dbSave = new DbCompanySave($this->database);
        $id = $dbSave->set_table("HOTEL_FOLIO_PAYMENTS")
                ->set_columns($data)
                ->insert();

        if ($id) {
            $this->updateBookingTotals($bookingId);
            $this->postRefundToAccounting($id, $bookingId, $data);
            echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Refund recorded"]);
        } else {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Database Error"]);
        }
    }

    /**
     * Void a folio charge.
     * - Marks the charge IS_VOID = 1
     * - Reverses stock if an inventory item was consumed
     * - Deactivates the STOCK ADJUSTMENT OUT voucher
     * - Recalculates booking totals
     */
    public function void_charge() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_FOLIO_VOID, "create"))
            return;

        $chargeId = filter_input(INPUT_POST, 'CHARGE_ID', FILTER_VALIDATE_INT);
        if (!$chargeId) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "CHARGE_ID is required"]);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $charge = $db->select(["*"], "HOTEL_FOLIO_CHARGES")
                ->where(["ID" => $chargeId, "IS_VOID" => 0])
                ->fetchRow();

        if (!$charge) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Charge not found or already voided"]);
            return;
        }

        $dbSave = new DbCompanySave($this->database);

        // 1. Mark charge as voided
        $dbSave->set_table("HOTEL_FOLIO_CHARGES")
                ->set_columns(["IS_VOID" => 1, "VOIDED_BY" => $this->userId, "VOIDED_AT" => time()])
                ->update(["ID" => $chargeId]);

        // 2. Reverse stock if this was an inventory item charge
        $itemId = isset($charge['ITEM_ID']) ? intval($charge['ITEM_ID']) : 0;
        $godownId = isset($charge['GODOWN_ID']) ? intval($charge['GODOWN_ID']) : 0;
        $qty = isset($charge['QTY']) ? floatval($charge['QTY']) : 0;
        $stockReversed = false;

        if ($itemId > 0 && $godownId > 0 && $qty > 0) {
            $db_stock = new DbCompanyLoader($this->database);
            $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                    ->where(["ID" => $itemId, "GODOWN_ID" => $godownId])
                    ->fetchRow();

            if ($data_stock) {
                // Reverse: add back to closing, subtract from outward
                $stock = array();
                $stock["OUTWARD_STOCK"] = $data_stock["OUTWARD_STOCK"] - $qty;
                $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] + $qty;
                $stock["OUTWARD_VALUE"] = $stock["OUTWARD_STOCK"] * floatval($data_stock["PRICE_WITHOUT_TAX_SU"]);
                $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * floatval($data_stock["COST_WITHOUT_TAX_SU"]);

                $dbSave->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);
                $stockReversed = true;
            }

            // 3. Deactivate the stock voucher trail
            $stockVoucherId = isset($charge['STOCK_VOUCHER_ITEM_ID']) ? intval($charge['STOCK_VOUCHER_ITEM_ID']) : 0;
            if ($stockVoucherId > 0) {
                // Deactivate the INV_VOUCHER_ITEM row
                $dbSave->set_table("INV_VOUCHER_ITEM")
                        ->set_columns(["IS_ACTIVE" => 0])
                        ->update(["ID" => $stockVoucherId]);

                // Find and deactivate the parent master voucher
                $voucherItem = $db->select(["MASTER_ID"], "INV_VOUCHER_ITEM")
                        ->where(["ID" => $stockVoucherId])
                        ->fetchRow();
                if ($voucherItem && intval($voucherItem['MASTER_ID']) > 0) {
                    $dbSave->set_table("INV_VOUCHER_MASTER")
                            ->set_columns(["IS_ACTIVE" => 0])
                            ->update(["ID" => $voucherItem['MASTER_ID']]);
                }
            }
        }

        // 4. Recalculate booking totals
        $this->updateBookingTotals($charge['BOOKING_ID']);

        echo json_encode(["SUCCESS" => 1, "MESSAGE" => $stockReversed ? "Charge voided and stock reversed" : "Charge voided"]);
    }

    /**
     * Void a folio payment.
     * - Marks the payment IS_VOID = 1
     * - Deactivates the RECEIPT accounting voucher + its ledger items
     * - Recalculates booking totals
     */
    public function void_payment() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_FOLIO_VOID, "create"))
            return;

        $paymentId = filter_input(INPUT_POST, 'PAYMENT_ID', FILTER_VALIDATE_INT);
        if (!$paymentId) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "PAYMENT_ID is required"]);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $payment = $db->select(["*"], "HOTEL_FOLIO_PAYMENTS")
                ->where(["ID" => $paymentId, "IS_VOID" => 0])
                ->fetchRow();

        if (!$payment) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Payment not found or already voided"]);
            return;
        }

        $dbSave = new DbCompanySave($this->database);

        // 1. Mark payment as voided
        $dbSave->set_table("HOTEL_FOLIO_PAYMENTS")
                ->set_columns(["IS_VOID" => 1, "VOIDED_BY" => $this->userId, "VOIDED_AT" => time()])
                ->update(["ID" => $paymentId]);

        // 2. Deactivate accounting RECEIPT voucher if it was posted
        $acVoucherId = intval($payment['AC_VOUCHER_ID']);
        if ($acVoucherId > 0) {
            // Deactivate master voucher
            $dbSave->set_table("INV_VOUCHER_MASTER")
                    ->set_columns(["IS_ACTIVE" => 0])
                    ->update(["ID" => $acVoucherId]);

            // Deactivate all ledger item entries for this voucher
            $dbSave->set_table("INV_VOUCHER_ITEM")
                    ->set_columns(["IS_ACTIVE" => 0])
                    ->update(["MODULE_ID" => $acVoucherId]);
        }

        // 3. Recalculate booking totals
        $this->updateBookingTotals($payment['BOOKING_ID']);

        echo json_encode(["SUCCESS" => 1, "MESSAGE" => "Payment voided and accounting reversed"]);
    }

    /**
     * Helper to update the master BOOKING table with new totals
     */
    private function updateBookingTotals($bookingId) {
        $summary = $this->calculateFolioSummary($bookingId);
        $this->saveBookingTotalsFromSummary($bookingId, $summary);
    }

    private function calculateFolioSummary($bookingId) {
        $db = new DbCompanyLoader($this->database);

        $cRow = $db->select(array("SUM(TOTAL_AMOUNT) as T"), "HOTEL_FOLIO_CHARGES")
                ->where(array("BOOKING_ID" => $bookingId, "IS_VOID" => 0))
                ->fetchRow();
        $folioCharges = $cRow ? floatval($cRow['T']) : 0;

        $rentRow = $db->select(array("SUM(TOTAL_AMOUNT) as T"), "HOTEL_FOLIO_CHARGES")
                ->where(array("BOOKING_ID" => $bookingId, "IS_VOID" => 0, "CHARGE_TYPE" => "ROOM_RENT"))
                ->fetchRow();
        $roomRentPosted = $rentRow ? floatval($rentRow['T']) : 0;

        $roomRow = $db->select(array("SUM(TOTAL_AMOUNT) as T"), "HOTEL_BOOKING_ROOMS")
                ->filter("BOOKING_ID = ? AND STATUS != ?", array($bookingId, "Cancelled"))
                ->fetchRow();
        $roomBookingAmount = $roomRow ? floatval($roomRow['T']) : 0;

        // Advance reservations keep room rent in HOTEL_BOOKING_ROOMS until
        // checkout. Preserve its taxable value and GST so preview/final
        // invoices do not silently show the entire room amount as tax-free.
        $roomTaxRow = $db->select(array(
                    "SUM(COALESCE(TAXABLE_AMOUNT, 0)) as TAXABLE",
                    "SUM(COALESCE(TOTAL_TAX, 0)) as TAX"
                ), "HOTEL_BOOKING_ROOMS")
                ->filter("BOOKING_ID = ? AND STATUS != ?", array($bookingId, "Cancelled"))
                ->fetchRow();
        $roomTaxableAmount = $roomTaxRow ? floatval($roomTaxRow['TAXABLE']) : 0;
        $roomTaxAmount = $roomTaxRow ? floatval($roomTaxRow['TAX']) : 0;

        $postedTaxRow = $db->select(array(
                    "SUM(COALESCE(TOTAL_AMOUNT, 0) - COALESCE(TAX_AMOUNT, 0)) as TAXABLE",
                    "SUM(COALESCE(TAX_AMOUNT, 0)) as TAX"
                ), "HOTEL_FOLIO_CHARGES")
                ->where(array("BOOKING_ID" => $bookingId, "IS_VOID" => 0, "CHARGE_TYPE" => "ROOM_RENT"))
                ->fetchRow();
        $postedRoomTaxable = $postedTaxRow ? floatval($postedTaxRow['TAXABLE']) : 0;
        $postedRoomTax = $postedTaxRow ? floatval($postedTaxRow['TAX']) : 0;

        $pRow = $db->select(array("SUM(AMOUNT) as T"), "HOTEL_FOLIO_PAYMENTS")
                ->where(array("BOOKING_ID" => $bookingId, "IS_VOID" => 0))
                ->fetchRow();
        $totalPaid = $pRow ? floatval($pRow['T']) : 0;

        $unpostedRoomAmount = ($roomBookingAmount > $roomRentPosted) ? ($roomBookingAmount - $roomRentPosted) : 0;
        $unpostedRoomTaxable = max($roomTaxableAmount - $postedRoomTaxable, 0);
        $unpostedRoomTax = max($roomTaxAmount - $postedRoomTax, 0);
        // Legacy room rows may not have taxable/tax values. Keep the gross
        // amount visible as taxable in that case, without inventing tax.
        if ($unpostedRoomTaxable <= 0 && $unpostedRoomTax <= 0 && $unpostedRoomAmount > 0) {
            $unpostedRoomTaxable = $unpostedRoomAmount;
        }
        $totalCharges = $folioCharges + $unpostedRoomAmount;
        $rawBalance = $totalCharges - $totalPaid;
        $balance = $rawBalance > 0 ? $rawBalance : 0;
        $overpaid = $rawBalance < 0 ? abs($rawBalance) : 0;
        $paymentStatus = 'Unpaid';
        if ($overpaid > 0) {
            $paymentStatus = 'Overpaid';
        } else if ($balance <= 0 && $totalCharges > 0) {
            $paymentStatus = 'Paid';
        } else if ($totalPaid > 0) {
            $paymentStatus = 'Partial';
        }

        return array(
            "TOTAL_CHARGES" => $totalCharges,
            "TOTAL_PAID" => $totalPaid,
            "BALANCE" => $balance,
            "OVERPAID" => $overpaid,
            "ROOM_BOOKING_AMOUNT" => $roomBookingAmount,
            "FOLIO_CHARGES_AMOUNT" => $folioCharges,
            "ROOM_RENT_POSTED" => $roomRentPosted,
            "UNPOSTED_ROOM_AMOUNT" => $unpostedRoomAmount,
            "UNPOSTED_ROOM_TAXABLE" => $unpostedRoomTaxable,
            "UNPOSTED_ROOM_TAX" => $unpostedRoomTax,
            "PAYMENT_STATUS" => $paymentStatus
        );
    }

    private static $hotelBookingPaymentStatusMigrated = false;

    private function ensureHotelBookingPaymentStatusEnum() {
        if (self::$hotelBookingPaymentStatusMigrated) return;
        try {
            if (!class_exists("TableMigrator")) {
                require_once dirname(__DIR__) . "/core/TableMigrator.php";
            }
            $migrator = new TableMigrator($this->database);
            $migrator->modifyColumn("HOTEL_BOOKINGS", "PAYMENT_STATUS", "ENUM('Unpaid','Partial','Paid','Overpaid') DEFAULT 'Unpaid'");
            self::$hotelBookingPaymentStatusMigrated = true;
        } catch (Exception $e) {}
    }

    private function saveBookingTotalsFromSummary($bookingId, $summary) {
        $this->ensureHotelBookingPaymentStatusEnum();
        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("HOTEL_BOOKINGS")
                ->set_columns(array(
                    "TOTAL_AMOUNT" => $summary['TOTAL_CHARGES'],
                    "ADVANCE_PAID" => $summary['TOTAL_PAID'],
                    "BALANCE_AMOUNT" => $summary['BALANCE'],
                    "PAYMENT_STATUS" => $summary['PAYMENT_STATUS'],
                    "UPDATED_AT" => time()
                ))
                ->update(array("ID" => $bookingId));
    }

    /**
     * Creates an Inventory STOCK ADJUSTMENT OUT voucher entry when a physical
     * stock item is consumed via hotel folio charge.
     * This provides audit trail for inventory reports (inward/outward details).
     *
     * @param int   $chargeId   The HOTEL_FOLIO_CHARGES.ID just inserted
     * @param int   $bookingId  The booking this charge belongs to
     * @param float $qty        Quantity consumed
     * @param float $unitPrice  Selling unit price (excl tax)
     * @param array $stockRow   The full row from VIEW_INVENTORY_MASTER
     */
    private function createStockOutVoucher($chargeId, $bookingId, $qty, $unitPrice, $stockRow) {
        $db = new DbCompanyLoader($this->database);
        $dbS = new DbCompanySave($this->database);

        // Lookup the STOCK OUT voucher type (Group 19)
        $vchType = $db->select(["*"], "INV_VOUCHER_TYPES")
                ->where(["ID" => 19])
                ->fetchRow();

        if (!$vchType)
            return; // Safety: voucher type not configured


            
// Get next serial number
        $slData = $db->select(["MAX(SL_NO) AS SL_NO"], "INV_VOUCHER_MASTER")
                ->where(["VCH_TYPE" => "STOCK ADJUSTMENT OUT"])
                ->fetchRow();
        $slNo = intval($slData["SL_NO"]) + 1;
        $vchNo = Session::getFy() . "/HTLSTK/" . $slNo;

        $costExcl = $qty * floatval($stockRow["COST_WITHOUT_TAX_SU"]);

        // --- Master Voucher ---
        $masterData = [
            "FYEAR" => Session::getFy(),
            "VCH_TYPE" => "STOCK ADJUSTMENT OUT",
            "VCH_GROUP" => 19,
            "CATEGORY" => "STOCK OUT",
            "SL_NO" => $slNo,
            "VCH_NO" => $vchNo,
            "LONGDATE" => Dates::get_first_millis(date('Y-m-d')),
            "PARTICULARS" => "Hotel Folio: " . ((isset($stockRow["ITEM_NAME"]) ? $stockRow["ITEM_NAME"] : '') ?: ("Item #" . (isset($stockRow["INV_ID"]) ? $stockRow["INV_ID"] : (isset($stockRow["ID"]) ? $stockRow["ID"] : 'Unknown')))) . " (Booking #$bookingId)",
            "TOTAL_AMOUNT" => $costExcl,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ];

        $masterId = $dbS->set_table("INV_VOUCHER_MASTER")->set_columns($masterData)->insert();
        if (!$masterId)
            return;

        // --- Item Line (Outward) ---
        $itemData = [
            "MODULE_TYPE" => "STOCK ADJUSTMENT OUT",
            "MODULE_ID" => $masterId,
            "MASTER_ID" => $masterId,
            "VCH_NO" => $vchNo,
            "LONGDATE" => $masterData["LONGDATE"],
            "ITEM_ID" => isset($stockRow["INV_ID"]) ? $stockRow["INV_ID"] : (isset($stockRow["ITEM_ID"]) ? $stockRow["ITEM_ID"] : (isset($stockRow["PRICING_ID"]) ? $stockRow["PRICING_ID"] : 0)),
            "PRICING_ID" => isset($stockRow["ID"]) ? $stockRow["ID"] : (isset($stockRow["PRICING_ID"]) ? $stockRow["PRICING_ID"] : 0),
            "GODOWN_ID" => isset($stockRow["GODOWN_ID"]) ? $stockRow["GODOWN_ID"] : 1,
            "ITEM_NAME" => $stockRow["ITEM_NAME"],
            "ITEM_CODE" => isset($stockRow["ITEM_CODE"]) ? $stockRow["ITEM_CODE"] : '',
            "HSN_CODE" => isset($stockRow["HSN_CODE"]) ? $stockRow["HSN_CODE"] : '',
            "UNIT" => isset($stockRow["UNIT"]) ? $stockRow["UNIT"] : '',
            "QNTY_BILLED" => $qty,
            "PARTICULARS" => "Hotel Consumption: Booking #$bookingId",
            "TOTAL_AMOUNT_EXCL_TAX" => $costExcl,
            "COST_TOTAL_EXCL_TAX" => $costExcl,
            "TOTAL_AMOUNT" => $costExcl,
            "COST_TOTAL" => $costExcl,
            "DEBIT" => 0,
            "CREDIT" => $costExcl,
            "CRDR" => "Cr",
            "BALANCE" => -$costExcl,
            "IO_TYPE" => "O",
            "IS_ACTIVE" => 1
        ];

        $voucherItemId = $dbS->set_table("INV_VOUCHER_ITEM")->set_columns($itemData)->insert();

        // The current HOTEL_FOLIO_CHARGES schema has no STOCK_VOUCHER_ITEM_ID column.
        // Keep stock posting independent here; add that column later if trace reversal is required.
    }

    /**
     * Helper to post payment to Accounting RECEIPT voucher
     */
    private function postPaymentToAccounting($paymentId, $bookingId, $paymentData) {
        $db = new DbCompanyLoader($this->database);

        // 1. Read-only look-ups (all SELECTs)
        $booking = $db->select(["c.LEDGER_ID", "b.BOOKING_CODE"], "HOTEL_BOOKINGS b")
                ->innerJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->where(["b.ID" => $bookingId])
                ->fetchRow();

        if (!$booking || empty($booking['LEDGER_ID'])) {
            $ledgerId = $this->ensureBookingCustomerLedger($bookingId);
            if ($ledgerId <= 0) {
                return; // Cannot post without a ledger
            }
            $booking = array("LEDGER_ID" => $ledgerId, "BOOKING_CODE" => $booking ? $booking['BOOKING_CODE'] : $bookingId);
        }

        $customerLedgerId = $booking['LEDGER_ID'];
        $amount = floatval($paymentData['AMOUNT']);
        $isBank = (strtoupper($paymentData['PAYMENT_MODE']) !== 'CASH');

        $vchType = $db->select(["*"], "INV_VOUCHER_TYPES")
                ->where(["VOUCHER_NAME" => "RECEIPT"])
                ->fetchRow();

        if (!$vchType)
            return;

        $cashOrBankLedgerId = $isBank ? $vchType["BANK_LEDGER_ID"] : $vchType["CASH_LEDGER_ID"];

        $slData = $db->select(["MAX(SL_NO) AS SL_NO"], "INV_VOUCHER_MASTER")
                ->where(["VCH_TYPE" => "RECEIPT"])
                ->fetchRow();

        $slNo = intval($slData["SL_NO"]) + 1;
        $vchNo = Session::getFy() . "/" . $slNo;
        $longDate = $this->normalizeHotelAccountingDate(isset($paymentData['PAYMENT_DATE']) ? $paymentData['PAYMENT_DATE'] : '');
        $refNo = isset($booking['BOOKING_CODE']) && trim($booking['BOOKING_CODE']) !== '' ? $booking['BOOKING_CODE'] : ("HOTEL-" . $bookingId);

        $masterData = [
            "FYEAR" => Session::getFy(),
            "VCH_TYPE" => "RECEIPT",
            "VCH_GROUP" => $vchType["ID"],
            "VCH_NO" => $vchNo,
            "SL_NO" => $slNo,
            "LONGDATE" => $longDate,
            "DR_LEDGER_ID" => $cashOrBankLedgerId,
            "CR_LEDGER_ID" => $customerLedgerId,
            "TOTAL_AMOUNT" => $amount,
            "PARTICULARS" => "Hotel payment for booking " . $booking['BOOKING_CODE'],
            "NOTES" => isset($paymentData['NOTES']) ? $paymentData['NOTES'] : '',
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ];

        $dbSave = new DbCompanySave($this->database);

        // Insert RECEIPT master
        $masterId = $dbSave->set_table("INV_VOUCHER_MASTER")->set_columns($masterData)->insert();

        if ($masterId) {
            $longdate = $masterData["LONGDATE"];
            $module = $vchType["CATEGORY_NAME"];

            // DR Item: Cash/Bank account is Debited (money comes IN)
            $drItem = [
                "LONGDATE" => $masterData["LONGDATE"],
                "LEDGER_ID_AC" => $cashOrBankLedgerId,
                "MASTER_ID" => $masterId,
                "MODULE_TYPE" => $vchType["CATEGORY_NAME"],
                "MODULE_ID" => $masterId,
                "VOUCHER_GROUP" => $vchType["ID"],
                "VCH_TYPE" => "RECEIPT",
                "VCH_NO" => $vchNo,
                "PARTICULARS" => $masterData["PARTICULARS"],
                "DESCRIPTION" => isset($paymentData['NOTES']) ? $paymentData['NOTES'] : '',
                "DEBIT" => $amount,
                "CREDIT" => 0,
                "CRDR" => "DR",
                "BALANCE" => $amount,
                "CREATE_ON" => time(),
                "CREATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            ];

            // CR Item (Customer) - Balance decreases Debtor (Asset goes down, Cr +)
            $crItem = [
                "LONGDATE" => $masterData["LONGDATE"],
                "LEDGER_ID_AC" => $customerLedgerId,
                "MASTER_ID" => $masterId,
                "MODULE_TYPE" => $vchType["CATEGORY_NAME"],
                "MODULE_ID" => $masterId,
                "VOUCHER_GROUP" => $vchType["ID"],
                "VCH_TYPE" => "RECEIPT",
                "VCH_NO" => $vchNo,
                "PARTICULARS" => $masterData["PARTICULARS"],
                "DESCRIPTION" => isset($paymentData['NOTES']) ? $paymentData['NOTES'] : '',
                "DEBIT" => 0,
                "CREDIT" => $amount,
                "CRDR" => "CR",
                "BALANCE" => -$amount,
                "REF_TYPE" => "Advance",
                "REF_NO" => $refNo,
                "REF_BALANCE_TOTAL" => (0 - $amount),
                "REF_DUE_DATE" => $masterData["LONGDATE"],
                "CREATE_ON" => time(),
                "CREATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            ];

            $drId = $dbSave->set_table("INV_VOUCHER_ITEM")->set_columns($drItem)->insert();
            $crId = $dbSave->set_table("INV_VOUCHER_ITEM")->set_columns($crItem)->insert();

            // Link ACID_DR / ACID_CR back onto the master
            $dbSave->set_table("INV_VOUCHER_MASTER")
                    ->set_columns(["ACID_DR" => $drId, "ACID_CR" => $crId])
                    ->update(["ID" => $masterId]);

            // Stamp folio payment row with voucher ID (back-reference for traceability)
            $dbSave->set_table("HOTEL_FOLIO_PAYMENTS")
                    ->set_columns(["AC_VOUCHER_ID" => $masterId])
                    ->update(["ID" => $paymentId]);
        }
    }

    /**
     * Helper to post refund to Accounting PAYMENT voucher.
     * Refund reverses cash flow: customer/debtor ledger Dr, cash/bank Cr.
     */
    private function postRefundToAccounting($paymentId, $bookingId, $refundData) {
        $db = new DbCompanyLoader($this->database);

        $booking = $db->select(["c.LEDGER_ID", "b.BOOKING_CODE"], "HOTEL_BOOKINGS b")
                ->innerJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->where(["b.ID" => $bookingId])
                ->fetchRow();

        if (!$booking || empty($booking['LEDGER_ID'])) {
            return;
        }

        $customerLedgerId = intval($booking['LEDGER_ID']);
        $amount = abs(floatval($refundData['AMOUNT']));
        if ($amount <= 0) {
            return;
        }

        $mode = strtoupper(str_replace("REFUND_", "", isset($refundData['PAYMENT_MODE']) ? $refundData['PAYMENT_MODE'] : 'CASH'));
        $isBank = ($mode !== 'CASH');

        $vchType = $db->select(["*"], "INV_VOUCHER_TYPES")
                ->where(["VOUCHER_NAME" => "PAYMENT"])
                ->fetchRow();
        if (!$vchType) {
            return;
        }

        $cashOrBankLedgerId = $isBank ? intval($vchType["BANK_LEDGER_ID"]) : intval($vchType["CASH_LEDGER_ID"]);
        if ($cashOrBankLedgerId <= 0) {
            $receiptType = $db->select(["CASH_LEDGER_ID", "BANK_LEDGER_ID"], "INV_VOUCHER_TYPES")
                    ->where(["VOUCHER_NAME" => "RECEIPT"])
                    ->fetchRow();
            if ($receiptType) {
                $cashOrBankLedgerId = $isBank ? intval($receiptType["BANK_LEDGER_ID"]) : intval($receiptType["CASH_LEDGER_ID"]);
            }
        }

        $slData = $db->select(["MAX(SL_NO) AS SL_NO"], "INV_VOUCHER_MASTER")
                ->where(["VCH_TYPE" => "PAYMENT"])
                ->fetchRow();

        $slNo = intval($slData["SL_NO"]) + 1;
        $vchNo = Session::getFy() . "/PAY/" . $slNo;
        $particulars = "Hotel refund for booking " . $booking['BOOKING_CODE'];

        $masterData = [
            "FYEAR" => Session::getFy(),
            "VCH_TYPE" => "PAYMENT",
            "VCH_GROUP" => $vchType["ID"],
            "VCH_NO" => $vchNo,
            "SL_NO" => $slNo,
            "LONGDATE" => $refundData['PAYMENT_DATE'],
            "DR_LEDGER_ID" => $customerLedgerId,
            "CR_LEDGER_ID" => $cashOrBankLedgerId,
            "TOTAL_AMOUNT" => $amount,
            "PARTICULARS" => $particulars,
            "NOTES" => isset($refundData['NOTES']) ? $refundData['NOTES'] : '',
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ];

        $dbSave = new DbCompanySave($this->database);
        $masterId = $dbSave->set_table("INV_VOUCHER_MASTER")->set_columns($masterData)->insert();
        if (!$masterId) {
            return;
        }

        $drItem = [
            "LONGDATE" => $masterData["LONGDATE"],
            "LEDGER_ID_AC" => $customerLedgerId,
            "MODULE_TYPE" => $vchType["CATEGORY_NAME"],
            "MODULE_ID" => $masterId,
            "VOUCHER_GROUP" => $vchType["ID"],
            "VCH_TYPE" => "PAYMENT",
            "VCH_NO" => $vchNo,
            "PARTICULARS" => $particulars,
            "DEBIT" => $amount,
            "CREDIT" => 0,
            "CRDR" => "DR",
            "BALANCE" => $amount,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ];

        $crItem = [
            "LONGDATE" => $masterData["LONGDATE"],
            "LEDGER_ID_AC" => $cashOrBankLedgerId,
            "MODULE_TYPE" => $vchType["CATEGORY_NAME"],
            "MODULE_ID" => $masterId,
            "VOUCHER_GROUP" => $vchType["ID"],
            "VCH_TYPE" => "PAYMENT",
            "VCH_NO" => $vchNo,
            "PARTICULARS" => $particulars,
            "DEBIT" => 0,
            "CREDIT" => $amount,
            "CRDR" => "CR",
            "BALANCE" => -$amount,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ];

        $drId = $dbSave->set_table("INV_VOUCHER_ITEM")->set_columns($drItem)->insert();
        $crId = $dbSave->set_table("INV_VOUCHER_ITEM")->set_columns($crItem)->insert();

        $dbSave->set_table("INV_VOUCHER_MASTER")
                ->set_columns(["ACID_DR" => $drId, "ACID_CR" => $crId])
                ->update(["ID" => $masterId]);

        $dbSave->set_table("HOTEL_FOLIO_PAYMENTS")
                ->set_columns(["AC_VOUCHER_ID" => $masterId])
                ->update(["ID" => $paymentId]);
    }

    /**
     * DAILY CRON JOB: Auto-post Room Rent for all active rooms
     * Call this via a cron job or a 'Night Audit' button
     */
    public function autoPostRoomCharges() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_NIGHT_AUDIT, "create"))
            return;

        // Accept an optional audit date so staff can re-run a missed night audit.
        // Accepts POST or GET. Must be Y-m-d format and not in the future.
        $inputDate = filter_input(INPUT_POST, 'AUDIT_DATE') ?: filter_input(INPUT_GET, 'AUDIT_DATE');

        $today = date('Y-m-d');
        $auditDate = $today; // default to today

        if ($inputDate) {
            // Validate: must be a real calendar date
            $parsed = date_create_from_format('Y-m-d', $inputDate);
            if ($parsed && date_format($parsed, 'Y-m-d') === $inputDate) {
                if ($inputDate <= $today) {
                    $auditDate = $inputDate;
                } else {
                    echo json_encode(["SUCCESS" => 0, "MESSAGE" => "AUDIT_DATE cannot be in the future"]);
                    return;
                }
            } else {
                echo json_encode(["SUCCESS" => 0, "MESSAGE" => "Invalid AUDIT_DATE format. Use Y-m-d"]);
                return;
            }
        }

        $db = new DbCompanyLoader($this->database);
        $dbSave = new DbCompanySave($this->database);

        // Get all rooms that were actually checked-in on the audit date.
        // Reserved/Booked rooms must not post room rent until check-in.
        $activeBookings = $db->select(["br.*", "b.BOOKING_CODE"], "HOTEL_BOOKING_ROOMS br")
                ->innerJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                ->filter("br.STATUS IN (?, ?) AND br.CHECK_IN_DATE <= ? AND (br.CHECK_OUT_DATE > ? OR br.STATUS IN (?, ?))", ["CheckedIn", "Occupied", $auditDate, $auditDate, "CheckedIn", "Occupied"])
                ->fetchAll();

        $count = 0;

        foreach ($activeBookings as $room) {
            $bookingId = $room['BOOKING_ID'];
            $roomId = $room['ROOM_ID'];

            // 2. Skip if rent already posted for this date and room
            $check = $db->select(["ID"], "HOTEL_FOLIO_CHARGES")
                    ->filter("BOOKING_ID = ? AND ROOM_ID = ? AND (CHARGE_DATE = ? OR CHARGE_DATE = ?) AND CHARGE_TYPE = ? AND (IS_VOID = 0 OR IS_VOID IS NULL)", [
                        $bookingId,
                        $roomId,
                        $auditDate,
                        Dates::get_first_millis($auditDate),
                        "ROOM_RENT"
                    ])
                    ->fetchRow();

            if (!$check) {
                // 3. Calculate daily rate
                $base = floatval($room['BASE_RATE']);
                $extra = floatval($room['EXTRA_BED_CHARGE']) * intval($room['EXTRA_BEDS']);
                $dailyTotal = $base + $extra;

                $discount = 0;
                if ($room['DISCOUNT_TYPE'] == 'Percentage') {
                    $discount = $dailyTotal * (floatval($room['DISCOUNT_VALUE']) / 100);
                } else {
                    $discount = floatval($room['DISCOUNT_VALUE']);
                }

                $taxable = max(0, $dailyTotal - $discount);
                $taxRate = ($taxable > 7500) ? 0.18 : (($taxable > 1000) ? 0.05 : 0.00);
                $taxAmt = $taxable * $taxRate;
                $finalAmt = $taxable + $taxAmt;

                // 4. Insert charge
                $data = [
                    "BOOKING_ID" => $bookingId,
                    "ROOM_ID" => $roomId,
                    "CHARGE_DATE" => Dates::get_first_millis($auditDate),
                    "CHARGE_TYPE" => "ROOM_RENT",
                    "DESCRIPTION" => "Room Rent - " . $auditDate,
                    "QTY" => 1,
                    "UNIT_PRICE" => $taxable,
                    "TAX_PERCENT" => $taxRate * 100,
                    "TAX_AMOUNT" => $taxAmt,
                    "TOTAL_AMOUNT" => $finalAmt,
                    "CREATED_BY" => $this->userId,
                    "CREATE_ON" => time()
                ];
                $this->addRoomBookingItemToChargeData($data, $taxRate * 100);

                $dbSave->set_table("HOTEL_FOLIO_CHARGES")->set_columns($data)->insert();
                $this->updateBookingTotals($bookingId);
                $count++;
            }
        }

        echo json_encode([
            "SUCCESS" => 1,
            "MESSAGE" => "Night Audit Complete",
            "AUDIT_DATE" => $auditDate,
            "CHARGES_POSTED" => $count
        ]);
    }

    /**
     * Fetch all collections (Payments) for a specific date
     */
    public function get_daily_collections() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_COLLECTION_REPORT, "read"))
            return;

        $date = filter_input(INPUT_GET, 'date');
        if (!$date)
            $date = date('Y-m-d');

        $db = new DbCompanyLoader($this->database);

        $payments = $db->select([
                    "p.*",
                    "COALESCE(b.CUSTOMER_NAME, 'Direct') as GUEST_NAME",
                    "b.BOOKING_CODE"
                        ], "HOTEL_FOLIO_PAYMENTS p")
                ->leftJoin("HOTEL_BOOKINGS b", "p.BOOKING_ID", "b.ID")
                ->where(["p.PAYMENT_DATE" => $date, "p.IS_VOID" => 0])
                ->order("p.ID", "DESC")
                ->fetchAll();

        $summary = [
            "CASH" => 0,
            "CARD" => 0,
            "UPI" => 0,
            "ONLINE" => 0,
            "OTHER" => 0,
            "TOTAL" => 0
        ];

        foreach ($payments as $p) {
            $amt = floatval($p['AMOUNT']);
            $mode = strtoupper($p['PAYMENT_MODE']);

            if (isset($summary[$mode])) {
                $summary[$mode] += $amt;
            } else {
                $summary["OTHER"] += $amt;
            }
            $summary["TOTAL"] += $amt;
        }

        echo json_encode([
            "SUCCESS" => 1,
            "DATE" => $date,
            "RS" => $payments,
            "SUMMARY" => $summary
        ]);
    }

    /**
     * Load inventory items for the Add Charge dropdown
     * Returns ID, ITEM_NAME, PRICE, TAX, STOCK, GODOWN etc.
     */
    public function load_inventory_items() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_SERVICE_BILLING, "read"))
            return;

        $searchKey = filter_input(INPUT_GET, 'q');
        $godownId = filter_input(INPUT_GET, 'GODOWN_ID');

        $db = new DbCompanyLoader($this->database);

        $columns = [
            "ID", "INV_ID", "ITEM_CODE", "ITEM_NAME", "HSN_CODE",
            "UNIT", "ALT_UNIT", "UNIT_CONVERSION",
            "GODOWN_ID", "BATCH_NO",
            "CLOSING_STOCK",
            "MRP", "MRP_SU",
            "PRICE_WITH_TAX", "PRICE_WITH_TAX_SU",
            "PRICE_WITHOUT_TAX", "PRICE_WITHOUT_TAX_SU",
            "TAX_CLASS", "TAX_TYPE", "TAX_PERCENTAGE", "GST_PERCENTAGE",
            "GROUP_NAME", "CATEGORY_NAME", "BRAND_NAME"
        ];



        $rows = $db->select($columns, "VIEW_INVENTORY_MASTER")
                        ->filter(" ITEM_NAME LIKE ? ", ["%$searchKey%"])
                        ->order("ITEM_NAME", "ASC")->fetchAll();

        echo json_encode([
            "SUCCESS" => count($rows),
            "MASSAGE" => count($rows) > 0 ? "TXN_SUCCESS" : "TXN_FAILED",
            "RS" => $rows
        ]);
    }

    /**
     * Load godown (warehouse) list for dropdown
     */
    public function load_godown_list() {
        if (!$this->initialize())
            return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_SERVICE_BILLING, "read"))
            return;

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select([" * "], "INVENTORY_GODOWN")
                ->where(["IS_ACTIVE" => 1])
                ->fetchAll();

        echo json_encode([
            "SUCCESS" => count($rows),
            "MASSAGE" => count($rows) > 0 ? "TXN_SUCCESS" : "TXN_FAILED",
            "RS" => $rows
        ]);
    }

}
