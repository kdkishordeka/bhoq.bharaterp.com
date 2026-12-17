<?php

class bookings extends Controller {

    private $database = NULL;
    private $userId = 1;

    private function requireHotelPermission($code, $action) {
        $userSession = new Session();
        $userAuth = $userSession->setUserDetals($this->database, $this->userId);
        $access = $userAuth->getAccess();
        if ($access == "ADMIN") {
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

    private function openBookingReadDatabase($endpoint, $permission, $response, $unauthorizedMessage = null) {
        Session::apiHeader();
        try {
            $auth = new OpenAuth();
            if (!$auth->authCompany()) {
                if ($unauthorizedMessage !== null) {
                    $response["MASSAGE"] = $unauthorizedMessage;
                }
                echo json_encode($response);
                return null;
            }

            $this->database = $auth->getDatabase();
            $this->userId = $auth->getUid();
            if (!$this->requireHotelPermission($permission, "read")) {
                return null;
            }
            return new DbCompanyLoader($this->database);
        } catch (Exception $e) {
            $this->sendBookingReadFailure($endpoint, $response, $e);
            return null;
        }
    }

    private function sendBookingReadFailure($endpoint, $response, $exception = null) {
        $detail = $exception ? $exception->getMessage() : "Booking database query failed. See the database read error in the PHP log.";
        error_log("Hotel bookings/" . $endpoint . ": " . $detail);
        http_response_code(503);
        $response["MASSAGE"] = "BOOKING_LOAD_FAILED";
        echo json_encode($response);
    }

    private function sendHotelWhatsAppAlert($bookingId, $event) {
        $bookingId = intval($bookingId);
        if ($bookingId <= 0 || !class_exists("OpenMarketing")) {
            return false;
        }

        try {
            $db = new DbCompanyLoader($this->database);
            $booking = $db->select(array(
                        "b.ID",
                        "b.BOOKING_CODE",
                        "b.CUSTOMER_NAME",
                        "b.STATUS",
                        "b.CHECK_IN_DATE",
                        "b.CHECK_OUT_DATE",
                        "b.TOTAL_AMOUNT",
                        "b.ADVANCE_PAID",
                        "b.BALANCE_AMOUNT",
                        "b.CANCEL_REASON",
                        "c.FULL_NAME AS CUSTOMER_FULL_NAME",
                        "c.MOBILE_NUMBER"
                            ), "HOTEL_BOOKINGS b")
                    ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                    ->where(array("b.ID" => $bookingId))
                    ->fetchRow();
            if (!$booking) {
                return false;
            }

            $phone = trim((string) (isset($booking["MOBILE_NUMBER"]) ? $booking["MOBILE_NUMBER"] : ""));
            if ($phone === "") {
                return false;
            }

            $roomRows = $db->select(array("ROOM_NUMBER", "ROOM_TYPE"), "HOTEL_BOOKING_ROOMS")
                    ->where(array("BOOKING_ID" => $bookingId))
                    ->fetchAll();
            $roomLabels = array();
            foreach (is_array($roomRows) ? $roomRows : array() as $room) {
                $roomNumber = trim((string) (isset($room["ROOM_NUMBER"]) ? $room["ROOM_NUMBER"] : ""));
                $roomType = trim((string) (isset($room["ROOM_TYPE"]) ? $room["ROOM_TYPE"] : ""));
                $roomLabel = $roomNumber !== "" ? $roomNumber : $roomType;
                if ($roomLabel !== "" && !in_array($roomLabel, $roomLabels, true)) {
                    $roomLabels[] = $roomLabel;
                }
            }

            $name = trim((string) (isset($booking["CUSTOMER_FULL_NAME"]) && $booking["CUSTOMER_FULL_NAME"] !== "" ? $booking["CUSTOMER_FULL_NAME"] : (isset($booking["CUSTOMER_NAME"]) ? $booking["CUSTOMER_NAME"] : "Guest")));
            $name = $name !== "" ? $name : "Guest";
            $company = class_exists("Session") && method_exists("Session", "getCompanyName") ? trim((string) Session::getCompanyName()) : "Our hotel";
            $company = $company !== "" ? $company : "Our hotel";
            $bookingCode = trim((string) (isset($booking["BOOKING_CODE"]) ? $booking["BOOKING_CODE"] : ""));
            $bookingCode = $bookingCode !== "" ? $bookingCode : "HOTEL-" . $bookingId;
            $roomText = count($roomLabels) > 0 ? implode(", ", $roomLabels) : "your room";
            $checkIn = trim((string) (isset($booking["CHECK_IN_DATE"]) ? $booking["CHECK_IN_DATE"] : ""));
            $checkOut = trim((string) (isset($booking["CHECK_OUT_DATE"]) ? $booking["CHECK_OUT_DATE"] : ""));
            $total = number_format(floatval(isset($booking["TOTAL_AMOUNT"]) ? $booking["TOTAL_AMOUNT"] : 0), 2);
            $balance = number_format(floatval(isset($booking["BALANCE_AMOUNT"]) ? $booking["BALANCE_AMOUNT"] : 0), 2);
            $event = strtoupper(trim((string) $event));

            if ($event === "CHECKED_IN") {
                $message = "Hello {$name}, welcome to {$company}. You are checked in for booking {$bookingCode}. Room: {$roomText}. Check-out: {$checkOut}. We wish you a pleasant stay.";
            } else if ($event === "CHECKED_OUT") {
                $message = "Hello {$name}, thank you for staying at {$company}. Booking {$bookingCode} has been checked out. Total: ₹{$total}. We hope to welcome you again.";
            } else if ($event === "CANCELLED") {
                $reason = trim((string) (isset($booking["CANCEL_REASON"]) ? $booking["CANCEL_REASON"] : ""));
                $message = "Hello {$name}, your reservation {$bookingCode} at {$company} has been cancelled." . ($reason !== "" ? " Reason: {$reason}" : "");
            } else if ($event === "NO_SHOW") {
                $message = "Hello {$name}, reservation {$bookingCode} at {$company} was marked as no-show. Please contact the hotel if you need assistance.";
            } else {
                $message = "Hello {$name}, your reservation request has been received at {$company}. Booking: {$bookingCode}. Room: {$roomText}. Check-in: {$checkIn}. Check-out: {$checkOut}. Total: ₹{$total}. Advance/balance: ₹{$balance}.";
            }

            return OpenMarketing::sendTextAlert($phone, $message, $this->database);
        } catch (Throwable $e) {
            error_log("Hotel WhatsApp alert failed: " . $e->getMessage());
            return false;
        }
    }

    private function ensureCustomerLedger($customerId, $fallbackName = "", $fallbackPhone = "", $fallbackEmail = "") {
        $customerId = intval($customerId);
        if ($customerId <= 0) {
            return 0;
        }

        $db = new DbCompanyLoader($this->database);
        $customer = $db->select(array("ID", "FULL_NAME", "MOBILE_NUMBER", "EMAIL", "LEDGER_ID"), "CUSTOMERS")
                ->where(array("ID" => $customerId))
                ->fetchRow();
        if ($customer && intval($customer["LEDGER_ID"]) > 0) {
            return intval($customer["LEDGER_ID"]);
        }

        $ledgerName = $fallbackName !== "" ? $fallbackName : ($customer && !empty($customer["FULL_NAME"]) ? $customer["FULL_NAME"] : ("Guest " . $customerId));
        $phone = $fallbackPhone !== "" ? $fallbackPhone : ($customer && !empty($customer["MOBILE_NUMBER"]) ? $customer["MOBILE_NUMBER"] : "");
        $email = $fallbackEmail !== "" ? $fallbackEmail : ($customer && !empty($customer["EMAIL"]) ? $customer["EMAIL"] : "");

        $dbSave = new DbCompanySave($this->database);
        $ledgerId = $dbSave->set_table("LEDGER_MASTER")->set_columns(array(
                    "LEDGER_NAME" => $ledgerName,
                    "PHONE_NO" => $phone,
                    "EMAIL" => $email,
                    "CHILD_GROUP_ID" => 26,
                    "CREATE_ON" => time(),
                    "CREATE_BY" => $this->userId,
                    "IS_ACTIVE" => 1
                ))->insert();

        if ($ledgerId) {
            $dbSave->set_table("CUSTOMERS")
                    ->set_columns(array("LEDGER_ID" => $ledgerId))
                    ->update(array("ID" => $customerId));
            return intval($ledgerId);
        }

        return 0;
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

    private function getHotelFolioPaidAmount($bookingId) {
        $bookingId = intval($bookingId);
        if ($bookingId <= 0) {
            return 0;
        }
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("SUM(AMOUNT) AS TOTAL_PAID"), "HOTEL_FOLIO_PAYMENTS")
                ->where(array("BOOKING_ID" => $bookingId, "IS_VOID" => 0))
                ->fetchRow();
        return $row && isset($row["TOTAL_PAID"]) ? floatval($row["TOTAL_PAID"]) : 0;
    }

    private function recordHotelAdvancePayment($bookingId, $customerId, $amount, $arr, $notes, $requireReceipt = false, &$receiptIssue = null) {
        $bookingId = intval($bookingId);
        $amount = floatval($amount);
        if ($bookingId <= 0 || $amount <= 0) {
            return 0;
        }

        $this->ensureCustomerLedger(
                $customerId, isset($arr["FULL_NAME"]) ? $arr["FULL_NAME"] : (isset($arr["CUSTOMER_NAME"]) ? $arr["CUSTOMER_NAME"] : ""), isset($arr["MOBILE_NUMBER"]) ? $arr["MOBILE_NUMBER"] : "", isset($arr["EMAIL"]) ? $arr["EMAIL"] : ""
        );

        $paymentDate = date("Y-m-d");
        if (isset($arr["PAYMENT_DATE"]) && trim($arr["PAYMENT_DATE"]) !== "") {
            $paymentDate = trim($arr["PAYMENT_DATE"]);
        } else if (isset($arr["ADVANCE_PAYMENT_DATE"]) && trim($arr["ADVANCE_PAYMENT_DATE"]) !== "") {
            $paymentDate = trim($arr["ADVANCE_PAYMENT_DATE"]);
        }

        $paymentData = array(
            "BOOKING_ID" => $bookingId,
            "PAYMENT_DATE" => $this->normalizeHotelAccountingDate($paymentDate),
            "PAYMENT_MODE" => isset($arr["PAYMENT_MODE"]) ? $arr["PAYMENT_MODE"] : "CASH",
            "AMOUNT" => $amount,
            "REFERENCE_NO" => isset($arr["REFERENCE_NO"]) ? $arr["REFERENCE_NO"] : "",
            "NOTES" => $notes,
            "CREATED_BY" => $this->userId,
            "CREATE_ON" => time()
        );

        $dbSave = new DbCompanySave($this->database);
        $paymentId = $dbSave->set_table("HOTEL_FOLIO_PAYMENTS")
                ->set_columns($paymentData)
                ->insert();
        if ($paymentId) {
            if ($requireReceipt && !empty($arr["RECEIVING_LEDGER_ID"])) {
                $paymentData["RECEIVING_LEDGER_ID"] = intval($arr["RECEIVING_LEDGER_ID"]);
            }
            if (!$this->postHotelPaymentToAccounting($paymentId, $bookingId, $paymentData, $receiptIssue) && $requireReceipt) {
                return 0;
            }
            $this->refreshBookingBalance($bookingId);
            return intval($paymentId);
        }

        return 0;
    }

    private function postHotelPaymentToAccounting($paymentId, $bookingId, $paymentData, &$receiptIssue = null) {
        $pdo = DbManager::pdo($this->database);
        if ($pdo->inTransaction()) {
            return $this->writeHotelReceipt($pdo, $paymentId, $bookingId, $paymentData, $receiptIssue);
        }

        $result = RmsTransaction::runResponse($pdo, function ($pdo) use ($paymentId, $bookingId, $paymentData, &$receiptIssue) {
            return array("SUCCESS" => (int) $this->writeHotelReceipt($pdo, $paymentId, $bookingId, $paymentData, $receiptIssue));
        });
        return $result["SUCCESS"] === 1;
    }

    private function writeHotelReceipt($pdo, $paymentId, $bookingId, $paymentData, &$receiptIssue) {
        $paymentId = intval($paymentId);
        $bookingId = intval($bookingId);
        $amount = isset($paymentData["AMOUNT"]) ? floatval($paymentData["AMOUNT"]) : 0;
        if ($paymentId <= 0 || $bookingId <= 0 || $amount <= 0) {
            return false;
        }

        $paymentLock = $pdo->prepare("SELECT AC_VOUCHER_ID FROM HOTEL_FOLIO_PAYMENTS WHERE ID = ? AND BOOKING_ID = ? AND (IS_VOID = 0 OR IS_VOID IS NULL) FOR UPDATE");
        $paymentLock->execute(array($paymentId, $bookingId));
        $payment = $paymentLock->fetch(PDO::FETCH_ASSOC);
        if (!$payment) {
            return false;
        }
        if (intval($payment["AC_VOUCHER_ID"]) > 0) {
            return true;
        }

        $db = new DbCompanyLoader($this->database);
        $booking = $db->select(array("c.LEDGER_ID", "b.BOOKING_CODE"), "HOTEL_BOOKINGS b")
                ->innerJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->innerJoin("LEDGER_MASTER l", "c.LEDGER_ID", "l.ID")
                ->where(array("b.ID" => $bookingId, "l.IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$booking || empty($booking["LEDGER_ID"])) {
            $receiptIssue = array("REASON" => "GUEST_LEDGER_REQUIRED", "MESSAGE" => "Link an active Accounts ledger to this guest and retry check-in.");
            return false;
        }

        $receiptSetup = $pdo->prepare("SELECT ID, BANK_LEDGER_ID, CASH_LEDGER_ID, AC_LEDGER_ID FROM INV_VOUCHER_TYPES WHERE IS_ACTIVE = 1 AND (VOUCHER_NAME = ? OR (ID = ? AND CATEGORY_NAME = ?)) ORDER BY ID LIMIT 1 FOR UPDATE");
        $receiptSetup->execute(array("RECEIPT", voucherGroup::RECEIPT, "RECEIPT"));
        $vchType = $receiptSetup->fetch(PDO::FETCH_ASSOC);
        if (!$vchType) {
            $receiptIssue = array("REASON" => "RECEIPT_SETUP_REQUIRED", "MESSAGE" => "Activate the Receipt voucher in Settings → Voucher Setup and retry check-in.");
            return false;
        }

        $paymentMode = isset($paymentData["PAYMENT_MODE"]) ? strtoupper(trim($paymentData["PAYMENT_MODE"])) : "CASH";
        $isBank = ($paymentMode !== "CASH");
        $customerLedgerId = intval($booking["LEDGER_ID"]);
        $cashOrBankLedgerId = $this->resolveHotelReceiptLedger($db, $vchType, $isBank, $customerLedgerId, $paymentData, $receiptIssue);
        if (!$cashOrBankLedgerId) {
            return false;
        }

        $financialYear = OpenAuth::getFy();
        $lastReceipt = $pdo->prepare("SELECT SL_NO FROM INV_VOUCHER_MASTER WHERE VCH_TYPE = ? AND FYEAR = ? ORDER BY SL_NO DESC LIMIT 1 FOR UPDATE");
        $lastReceipt->execute(array("RECEIPT", $financialYear));
        $slNo = intval($lastReceipt->fetchColumn()) + 1;
        $vchNo = $financialYear . "/" . $slNo;
        $longDate = $this->normalizeHotelAccountingDate(isset($paymentData["PAYMENT_DATE"]) ? $paymentData["PAYMENT_DATE"] : "");
        $refNo = isset($booking["BOOKING_CODE"]) && trim($booking["BOOKING_CODE"]) !== "" ? $booking["BOOKING_CODE"] : ("HOTEL-" . $bookingId);

        $masterData = array(
            "FYEAR" => $financialYear,
            "VCH_TYPE" => "RECEIPT",
            "VCH_GROUP" => $vchType["ID"],
            "VCH_NO" => $vchNo,
            "SL_NO" => $slNo,
            "LONGDATE" => $longDate,
            "DR_LEDGER_ID" => $cashOrBankLedgerId,
            "CR_LEDGER_ID" => $customerLedgerId,
            "TOTAL_AMOUNT" => $amount,
            "GRAND_TOTAL" => $amount,
            "PARTICULARS" => "Hotel payment for booking " . $booking["BOOKING_CODE"],
            "NOTES" => isset($paymentData["NOTES"]) ? $paymentData["NOTES"] : "",
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );

        $dbSave = new DbCompanySave($this->database);
        $masterId = $dbSave->set_table("INV_VOUCHER_MASTER")
                ->set_columns($masterData)
                ->insert();
        if (!$masterId) {
            return false;
        }

        $drItem = array(
            "LONGDATE" => $longDate,
            "LEDGER_ID_AC" => $cashOrBankLedgerId,
            "MASTER_ID" => $masterId,
            "MODULE_TYPE" => "RECEIPT",
            "MODULE_ID" => $masterId,
            "VOUCHER_GROUP" => $vchType["ID"],
            "VCH_TYPE" => "RECEIPT",
            "VCH_NO" => $vchNo,
            "PARTICULARS" => $masterData["PARTICULARS"],
            "DESCRIPTION" => isset($paymentData["NOTES"]) ? $paymentData["NOTES"] : "",
            "DEBIT" => $amount,
            "CREDIT" => 0,
            "CRDR" => "DR",
            "BALANCE" => $amount,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );
        $crItem = array(
            "LONGDATE" => $longDate,
            "LEDGER_ID_AC" => $customerLedgerId,
            "MASTER_ID" => $masterId,
            "MODULE_TYPE" => "RECEIPT",
            "MODULE_ID" => $masterId,
            "VOUCHER_GROUP" => $vchType["ID"],
            "VCH_TYPE" => "RECEIPT",
            "VCH_NO" => $vchNo,
            "PARTICULARS" => $masterData["PARTICULARS"],
            "DESCRIPTION" => isset($paymentData["NOTES"]) ? $paymentData["NOTES"] : "",
            "DEBIT" => 0,
            "CREDIT" => $amount,
            "CRDR" => "CR",
            "BALANCE" => -$amount,
            "REF_TYPE" => "Advance",
            "REF_NO" => $refNo,
            "REF_BALANCE_TOTAL" => (0 - $amount),
            "REF_DUE_DATE" => $longDate,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );

        $drId = $dbSave->set_table("INV_VOUCHER_ITEM")->set_columns($drItem)->insert();
        if (!$drId) {
            return false;
        }
        $crId = $dbSave->set_table("INV_VOUCHER_ITEM")->set_columns($crItem)->insert();
        if (!$crId) {
            return false;
        }
        $linkedItems = $dbSave->set_table("INV_VOUCHER_MASTER")
                ->set_columns(array("ACID_DR" => $drId, "ACID_CR" => $crId))
                ->update(array("ID" => $masterId));
        if (!$linkedItems) {
            return false;
        }
        return (bool) $dbSave->set_table("HOTEL_FOLIO_PAYMENTS")
                ->set_columns(array("AC_VOUCHER_ID" => $masterId))
                ->update(array("ID" => $paymentId));
    }

    private function resolveHotelReceiptLedger($db, $vchType, $isBank, $customerLedgerId, $paymentData, &$receiptIssue) {
        $selectedId = isset($paymentData["RECEIVING_LEDGER_ID"]) ? intval($paymentData["RECEIVING_LEDGER_ID"]) : 0;
        $configuredId = intval($vchType[$isBank ? "BANK_LEDGER_ID" : "CASH_LEDGER_ID"]);
        if (!$selectedId && $configuredId > 0 && $configuredId !== $customerLedgerId &&
                $db->select(array("ID"), "LEDGER_MASTER")->where(array("ID" => $configuredId, "IS_ACTIVE" => 1))->fetchRow()) {
            return $configuredId;
        }

        // Accounts receipt entry uses Bank A/C (13) and Cash in Hand (16) as receiving groups.
        $ledgers = $db->select(array("ID", "LEDGER_NAME"), "LEDGER_MASTER")
                ->where(array("IS_ACTIVE" => 1, "CHILD_GROUP_ID" => $isBank ? 13 : 16))
                ->filter("ID != ?", array($customerLedgerId))
                ->order("LEDGER_NAME", "ASC")
                ->fetchAll();
        $fallbackId = $selectedId ? $selectedId : intval($vchType["AC_LEDGER_ID"]);
        foreach ($ledgers as $ledger) {
            if (intval($ledger["ID"]) === $fallbackId) {
                return $fallbackId;
            }
        }

        if (!$isBank && !$selectedId && $configuredId <= 0 && count($ledgers) === 1) {
            return intval($ledgers[0]["ID"]);
        }

        $ledgerType = $isBank ? "bank" : "cash";
        $receiptIssue = array(
            "REASON" => "RECEIVING_LEDGER_REQUIRED",
            "MESSAGE" => $ledgers ? "Select the receiving $ledgerType account and retry check-in." : "Create an active $ledgerType ledger and assign it to the Receipt voucher in Settings → Voucher Setup.",
            "LEDGERS" => $ledgers
        );
        return 0;
    }

    public function repair_advance_payment_ledgers() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "SCANNED" => 0,
            "POSTED" => 0,
            "UPDATED" => 0,
            "SKIPPED" => 0,
            "FAILED" => 0,
            "RS" => array()
        );

        if (!$isAuth) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->requireHotelPermission(UserSettings::HOTEL_FOLIO_PAYMENTS, "update"))
            return;

        $limit = intval(filter_input(INPUT_POST, "LIMIT"));
        if ($limit <= 0) {
            $limit = 500;
        }
        if ($limit > 2000) {
            $limit = 2000;
        }

        $db = new DbCompanyLoader($this->database);
        $payments = $db->select(array(
                    "p.*",
                    "b.CUSTOMER_ID",
                    "b.CUSTOMER_NAME",
                    "b.BOOKING_CODE",
                    "c.FULL_NAME",
                    "c.MOBILE_NUMBER",
                    "c.EMAIL"
                        ), "HOTEL_FOLIO_PAYMENTS p")
                ->innerJoin("HOTEL_BOOKINGS b", "p.BOOKING_ID", "b.ID")
                ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->filter("p.AMOUNT > ? AND (p.IS_VOID = ? OR p.IS_VOID IS NULL) AND (p.AC_VOUCHER_ID IS NULL OR p.AC_VOUCHER_ID = ?)", array(0, 0, 0))
                ->order("p.ID", "ASC")
                ->limit($limit)
                ->fetchAll();

        if (!$payments) {
            $payments = array();
        }

        foreach ($payments as $payment) {
            $response["SCANNED"] ++;
            $paymentId = intval($payment["ID"]);
            $bookingId = intval($payment["BOOKING_ID"]);
            $customerId = intval($payment["CUSTOMER_ID"]);
            $amount = floatval($payment["AMOUNT"]);

            if ($paymentId <= 0 || $bookingId <= 0 || $customerId <= 0 || $amount <= 0) {
                $response["SKIPPED"] ++;
                $response["RS"][] = array("PAYMENT_ID" => $paymentId, "STATUS" => "SKIPPED", "REASON" => "Invalid payment or booking data");
                continue;
            }

            $ledgerId = $this->ensureCustomerLedger(
                    $customerId, isset($payment["FULL_NAME"]) && $payment["FULL_NAME"] !== "" ? $payment["FULL_NAME"] : (isset($payment["CUSTOMER_NAME"]) ? $payment["CUSTOMER_NAME"] : ""), isset($payment["MOBILE_NUMBER"]) ? $payment["MOBILE_NUMBER"] : "", isset($payment["EMAIL"]) ? $payment["EMAIL"] : ""
            );
            if ($ledgerId <= 0) {
                $response["FAILED"] ++;
                $response["RS"][] = array("PAYMENT_ID" => $paymentId, "STATUS" => "FAILED", "REASON" => "Customer ledger could not be created");
                continue;
            }

            $paymentData = array(
                "PAYMENT_DATE" => $this->normalizeHotelAccountingDate(isset($payment["PAYMENT_DATE"]) ? $payment["PAYMENT_DATE"] : ""),
                "PAYMENT_MODE" => isset($payment["PAYMENT_MODE"]) && trim($payment["PAYMENT_MODE"]) !== "" ? $payment["PAYMENT_MODE"] : "CASH",
                "AMOUNT" => $amount,
                "REFERENCE_NO" => isset($payment["REFERENCE_NO"]) ? $payment["REFERENCE_NO"] : "",
                "NOTES" => isset($payment["NOTES"]) ? $payment["NOTES"] : "Repaired hotel advance payment ledger posting"
            );

            if ($this->postHotelPaymentToAccounting($paymentId, $bookingId, $paymentData)) {
                $this->refreshBookingBalance($bookingId);
                $response["POSTED"] ++;
                $response["RS"][] = array("PAYMENT_ID" => $paymentId, "BOOKING_ID" => $bookingId, "STATUS" => "POSTED");
            } else {
                $response["FAILED"] ++;
                $response["RS"][] = array("PAYMENT_ID" => $paymentId, "BOOKING_ID" => $bookingId, "STATUS" => "FAILED", "REASON" => "Receipt voucher could not be created");
            }
        }

        $missingAdvanceRows = $db->select(array(
                    "b.ID",
                    "b.CUSTOMER_ID",
                    "b.CUSTOMER_NAME",
                    "b.ADVANCE_PAID",
                    "b.CREATED_AT",
                    "COALESCE((SELECT SUM(fp.AMOUNT) FROM HOTEL_FOLIO_PAYMENTS fp WHERE fp.BOOKING_ID = b.ID AND fp.IS_VOID = 0), 0) AS FOLIO_PAID",
                    "c.FULL_NAME",
                    "c.MOBILE_NUMBER",
                    "c.EMAIL"
                        ), "HOTEL_BOOKINGS b")
                ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->filter("COALESCE(b.ADVANCE_PAID,0) > COALESCE((SELECT SUM(fp.AMOUNT) FROM HOTEL_FOLIO_PAYMENTS fp WHERE fp.BOOKING_ID = b.ID AND fp.IS_VOID = 0), 0) AND COALESCE(b.ADVANCE_PAID,0) > ?", array(0))
                ->order("b.ID", "ASC")
                ->limit($limit)
                ->fetchAll();

        if ($missingAdvanceRows) {
            foreach ($missingAdvanceRows as $bookingAdvance) {
                $response["SCANNED"] ++;
                $bookingId = intval($bookingAdvance["ID"]);
                $customerId = intval($bookingAdvance["CUSTOMER_ID"]);
                $advancePaid = floatval($bookingAdvance["ADVANCE_PAID"]);
                $folioPaid = floatval($bookingAdvance["FOLIO_PAID"]);
                $missingAmount = round($advancePaid - $folioPaid, 2);

                if ($bookingId <= 0 || $customerId <= 0 || $missingAmount <= 0) {
                    $response["SKIPPED"] ++;
                    $response["RS"][] = array("BOOKING_ID" => $bookingId, "STATUS" => "SKIPPED", "REASON" => "Invalid master advance data");
                    continue;
                }

                $paymentDate = date("Y-m-d");
                if (!empty($bookingAdvance["CREATED_AT"])) {
                    if (is_numeric($bookingAdvance["CREATED_AT"]) && intval($bookingAdvance["CREATED_AT"]) > 1000000000) {
                        $paymentDate = date("Y-m-d", intval($bookingAdvance["CREATED_AT"]));
                    } else if (strtotime($bookingAdvance["CREATED_AT"]) !== false) {
                        $paymentDate = date("Y-m-d", strtotime($bookingAdvance["CREATED_AT"]));
                    }
                }

                $repairArr = array(
                    "CUSTOMER_NAME" => isset($bookingAdvance["CUSTOMER_NAME"]) ? $bookingAdvance["CUSTOMER_NAME"] : "",
                    "FULL_NAME" => isset($bookingAdvance["FULL_NAME"]) ? $bookingAdvance["FULL_NAME"] : "",
                    "MOBILE_NUMBER" => isset($bookingAdvance["MOBILE_NUMBER"]) ? $bookingAdvance["MOBILE_NUMBER"] : "",
                    "EMAIL" => isset($bookingAdvance["EMAIL"]) ? $bookingAdvance["EMAIL"] : "",
                    "PAYMENT_DATE" => $paymentDate,
                    "PAYMENT_MODE" => "CASH",
                    "REFERENCE_NO" => "AUTO-REPAIR-" . $bookingId
                );

                $paymentId = $this->recordHotelAdvancePayment($bookingId, $customerId, $missingAmount, $repairArr, "Repaired missing advance payment from booking master");
                if ($paymentId > 0) {
                    $response["POSTED"] ++;
                    $response["RS"][] = array("PAYMENT_ID" => $paymentId, "BOOKING_ID" => $bookingId, "STATUS" => "CREATED_AND_POSTED", "AMOUNT" => $missingAmount);
                } else {
                    $response["FAILED"] ++;
                    $response["RS"][] = array("BOOKING_ID" => $bookingId, "STATUS" => "FAILED", "REASON" => "Missing advance payment could not be created");
                }
            }
        }



        $postedPayments = $db->select(array(
                    "p.ID",
                    "p.BOOKING_ID",
                    "p.AC_VOUCHER_ID",
                    "p.AMOUNT",
                    "p.PAYMENT_DATE",
                    "p.NOTES",
                    "b.BOOKING_CODE",
                    "c.LEDGER_ID"
                        ), "HOTEL_FOLIO_PAYMENTS p")
                ->innerJoin("HOTEL_BOOKINGS b", "p.BOOKING_ID", "b.ID")
                ->innerJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->filter("p.AMOUNT > ? AND (p.IS_VOID = ? OR p.IS_VOID IS NULL) AND p.AC_VOUCHER_ID > ? AND c.LEDGER_ID > ?", array(0, 0, 0, 0))
                ->order("p.ID", "ASC")
                ->limit($limit)
                ->fetchAll();

        if ($postedPayments) {
            foreach ($postedPayments as $postedPayment) {
                $voucherId = intval($postedPayment["AC_VOUCHER_ID"]);
                $customerLedgerId = intval($postedPayment["LEDGER_ID"]);
                $amount = floatval($postedPayment["AMOUNT"]);
                if ($voucherId <= 0 || $customerLedgerId <= 0 || $amount <= 0) {
                    continue;
                }

                $dbSave = new DbCompanySave($this->database);
                $dbSave->set_table("INV_VOUCHER_ITEM")
                        ->set_columns(array("MASTER_ID" => $voucherId))
                        ->update(array("MODULE_ID" => $voucherId, "VCH_TYPE" => "RECEIPT"));

                $customerVoucherItem = $db->select(array("ID"), "INV_VOUCHER_ITEM")
                        ->filter("MODULE_ID = ? AND LEDGER_ID_AC = ? AND VCH_TYPE = ? AND IS_ACTIVE = ? AND (REF_TYPE IS NULL OR REF_TYPE = ? OR COALESCE(MASTER_ID,0) = ?)", array($voucherId, $customerLedgerId, "RECEIPT", 1, "", 0))
                        ->fetchRow();
                if (!$customerVoucherItem || intval($customerVoucherItem["ID"]) <= 0) {
                    continue;
                }

                $refNo = isset($postedPayment["BOOKING_CODE"]) && trim($postedPayment["BOOKING_CODE"]) !== "" ? $postedPayment["BOOKING_CODE"] : ("HOTEL-" . intval($postedPayment["BOOKING_ID"]));
                $dbSave->set_table("INV_VOUCHER_ITEM")
                        ->set_columns(array(
                            "MASTER_ID" => $voucherId,
                            "DESCRIPTION" => isset($postedPayment["NOTES"]) ? $postedPayment["NOTES"] : "",
                            "REF_TYPE" => "Advance",
                            "REF_NO" => $refNo,
                            "REF_BALANCE_TOTAL" => (0 - abs($amount)),
                            "REF_DUE_DATE" => $this->normalizeHotelAccountingDate(isset($postedPayment["PAYMENT_DATE"]) ? $postedPayment["PAYMENT_DATE"] : "")
                        ))
                        ->update(array("ID" => intval($customerVoucherItem["ID"])));
                $response["UPDATED"] ++;
                $response["RS"][] = array("PAYMENT_ID" => intval($postedPayment["ID"]), "BOOKING_ID" => intval($postedPayment["BOOKING_ID"]), "STATUS" => "REFERENCE_UPDATED");
            }
        }

        $response["SUCCESS"] = 1;
        $response["MESSAGE"] = ($response["POSTED"] > 0 || $response["UPDATED"] > 0 || $response["FAILED"] > 0 || $response["SKIPPED"] > 0) ? "REPAIR_COMPLETED" : "NO_PENDING_PAYMENTS";
        echo json_encode($response);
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
        if ($status === "NoShow") {
            return "Cancelled";
        }
        return "Reserved";
    }

    private function getRoomStatusFromBookingStatus($status, $fallbackStatus) {
        if (in_array($status, array("CheckedIn", "Occupied"))) {
            return "Occupied";
        }
        if (in_array($status, array("Reserved", "Booked", "Confirmed", "Pending", "Tentative"))) {
            // Advance bookings use Confirmed/Pending/Tentative at the booking
            // level, but the room master must remain reserved until check-in.
            return "Reserved";
        }
        if (in_array($fallbackStatus, array("CheckedIn", "Occupied", "CheckedOut"))) {
            return "Dirty";
        }
        return "Available";
    }

    private function recalculateRoomStatus($roomId, $excludeBookingId, $fallbackStatus) {
        $roomId = intval($roomId);
        $excludeBookingId = intval($excludeBookingId);
        if ($roomId <= 0) {
            return "";
        }

        $db = new DbCompanyLoader($this->database);
        $clause = "ROOM_ID = ? AND STATUS IN (?, ?)";
        $params = array($roomId, "Reserved", "Occupied");

        if ($excludeBookingId > 0) {
            $clause .= " AND BOOKING_ID != ?";
            $params[] = $excludeBookingId;
        }

        $activeRooms = $db->select(array("STATUS"), "HOTEL_BOOKING_ROOMS")
                ->filter($clause, $params)
                ->fetchAll();

        $newStatus = "";
        if ($activeRooms && count($activeRooms) > 0) {
            foreach ($activeRooms as $activeRoom) {
                $activeStatus = isset($activeRoom["STATUS"]) ? $activeRoom["STATUS"] : "";
                if ($activeStatus === "Occupied") {
                    $newStatus = "Occupied";
                    break;
                } else if ($newStatus === "" && $activeStatus === "Reserved") {
                    $newStatus = "Reserved";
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

    private function getHotelGstRate($amount) {
        $amount = floatval($amount);
        if ($amount > 7500) {
            return 0.18;
        } else if ($amount > 1000) {
            return 0.05;
        } else {
            return 0.00;
        }
    }

    private function normalizeRoomIds($roomIdsText) {
        $roomIds = array();
        $parts = explode(',', (string) $roomIdsText);
        foreach ($parts as $part) {
            $roomId = intval(trim($part));
            if ($roomId > 0 && !in_array($roomId, $roomIds)) {
                $roomIds[] = $roomId;
            }
        }
        return $roomIds;
    }

    private function getRoomNumberById($roomId) {
        $roomId = intval($roomId);
        if ($roomId <= 0) {
            return "";
        }
        $db = new DbCompanyLoader($this->database);
        $room = $db->select(array("ROOM_NUMBER"), "HOTEL_ROOMS")
                ->where(array("ID" => $roomId))
                ->fetchRow();
        return $room && isset($room["ROOM_NUMBER"]) ? $room["ROOM_NUMBER"] : "";
    }

    private function findRoomBookingConflict($roomIds, $checkIn, $checkOut, $excludeBookingId) {
        if (!$roomIds || count($roomIds) == 0 || $checkIn === "" || $checkOut === "") {
            return null;
        }

        $checkInTs = strtotime($checkIn);
        $checkOutTs = strtotime($checkOut);
        if ($checkInTs === false || $checkOutTs === false || $checkOutTs <= $checkInTs) {
            return array(
                "ROOM_ID" => 0,
                "ROOM_NUMBER" => "",
                "BOOKING_ID" => 0,
                "BOOKING_CODE" => "",
                "CHECK_IN_DATE" => $checkIn,
                "CHECK_OUT_DATE" => $checkOut,
                "MESSAGE" => "Check-out date must be after check-in date."
            );
        }

        foreach ($roomIds as $roomId) {
            $db = new DbCompanyLoader($this->database);
            $filter = "br.ROOM_ID = ? AND br.CHECK_IN_DATE < ? AND br.CHECK_OUT_DATE > ? AND br.STATUS NOT IN (?, ?) AND (b.STATUS IS NULL OR b.STATUS NOT IN (?, ?))";
            $params = array($roomId, $checkOut, $checkIn, "Cancelled", "CheckedOut", "Cancelled", "CheckedOut");
            if (intval($excludeBookingId) > 0) {
                $filter .= " AND br.BOOKING_ID != ?";
                $params[] = intval($excludeBookingId);
            }

            $conflict = $db->select(array(
                        "br.ROOM_ID",
                        "COALESCE(NULLIF(br.ROOM_NUMBER,''), hr.ROOM_NUMBER) AS ROOM_NUMBER",
                        "br.BOOKING_ID",
                        "b.BOOKING_CODE",
                        "br.CHECK_IN_DATE",
                        "br.CHECK_OUT_DATE",
                        "br.STATUS"
                            ), "HOTEL_BOOKING_ROOMS br")
                    ->leftJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                    ->leftJoin("HOTEL_ROOMS hr", "br.ROOM_ID", "hr.ID")
                    ->filter($filter, $params)
                    ->fetchRow();

            if ($conflict) {
                return $conflict;
            }
        }

        return null;
    }

    private function findDirectCheckinReservationConflict($roomId, $checkIn, $checkOut) {
        $roomId = intval($roomId);
        if ($roomId <= 0 || $checkIn === "" || $checkOut === "") {
            return null;
        }

        $db = new DbCompanyLoader($this->database);
        $filter = "br.ROOM_ID = ? AND br.CHECK_IN_DATE < ? AND br.CHECK_OUT_DATE > ? AND (br.STATUS IN (?, ?, ?, ?, ?) OR (br.STATUS = ? AND b.STATUS IN (?, ?, ?, ?, ?)))";
        $params = array(
            $roomId,
            $checkOut,
            $checkIn,
            "Pending", "Confirmed", "Reserved", "Booked", "Tentative",
            "",
            "Pending", "Confirmed", "Reserved", "Booked", "Tentative"
        );

        return $db->select(array(
                            "br.ROOM_ID",
                            "COALESCE(NULLIF(br.ROOM_NUMBER,''), hr.ROOM_NUMBER) AS ROOM_NUMBER",
                            "br.BOOKING_ID",
                            "b.BOOKING_CODE",
                            "br.CHECK_IN_DATE",
                            "br.CHECK_OUT_DATE",
                            "br.STATUS AS ROOM_BOOKING_STATUS",
                            "b.STATUS AS BOOKING_STATUS",
                            "COALESCE(b.CUSTOMER_NAME, c.FULL_NAME, 'Guest') AS CUSTOMER_NAME"
                                ), "HOTEL_BOOKING_ROOMS br")
                        ->leftJoin("HOTEL_BOOKINGS b", "br.BOOKING_ID", "b.ID")
                        ->leftJoin("HOTEL_ROOMS hr", "br.ROOM_ID", "hr.ID")
                        ->leftJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                        ->filter($filter, $params)
                        ->order("br.CHECK_IN_DATE", "ASC")
                        ->fetchRow();
    }

    private function cleanCancelReason($reason) {
        $reason = (string) $reason;
        $parts = explode("\n[AUDIT]", $reason);
        return trim($parts[0]);
    }

    private function getCancelAuditValue($reason, $key) {
        $reason = (string) $reason;
        $needle = "[AUDIT] " . $key . ":";
        $lines = preg_split("/\r\n|\n|\r/", $reason);
        foreach ($lines as $line) {
            $line = trim($line);
            if (strpos($line, $needle) === 0) {
                return trim(substr($line, strlen($needle)));
            }
        }
        return "";
    }

    private function buildCancelAuditReason($reason, $cancelledAt, $cancelledBy, $oldStatus, $releasedRooms) {
        $cleanReason = $this->cleanCancelReason($reason);
        $audit = array();
        $audit[] = "[AUDIT] Cancelled At: " . $cancelledAt;
        $audit[] = "[AUDIT] Cancelled By: " . $cancelledBy;
        $audit[] = "[AUDIT] Old Status: " . $oldStatus;
        $audit[] = "[AUDIT] Released Rooms: " . intval($releasedRooms);
        return trim($cleanReason . "\n\n" . implode("\n", $audit));
    }

    private function buildNoShowAuditReason($reason, $markedAt, $markedBy, $oldStatus, $releasedRooms) {
        $cleanReason = $this->cleanCancelReason($reason);
        $audit = array();
        $audit[] = "[AUDIT] No-Show At: " . $markedAt;
        $audit[] = "[AUDIT] No-Show By: " . $markedBy;
        $audit[] = "[AUDIT] Old Status: " . $oldStatus;
        $audit[] = "[AUDIT] Released Rooms: " . intval($releasedRooms);
        return trim($cleanReason . "\n\n" . implode("\n", $audit));
    }

    private function getNoShowPaidAmount($bookingId) {
        $db = new DbCompanyLoader($this->database);
        $paymentRow = $db->select(array("SUM(AMOUNT) as T"), "HOTEL_FOLIO_PAYMENTS")
                ->where(array("BOOKING_ID" => $bookingId, "IS_VOID" => 0))
                ->fetchRow();
        $paid = $paymentRow ? floatval($paymentRow["T"]) : 0;
        return $paid > 0 ? $paid : 0;
    }

    private function calculateNoShowChargeAmount($bookingId, $policy, $manualAmount) {
        $policy = strtolower(trim((string) $policy));
        if (!in_array($policy, array("no_charge", "keep_advance", "one_night", "manual"))) {
            $policy = "no_charge";
        }

        if ($policy === "manual") {
            return max(floatval($manualAmount), 0);
        }

        if ($policy === "keep_advance") {
            return $this->getNoShowPaidAmount($bookingId);
        }

        if ($policy === "one_night") {
            $db = new DbCompanyLoader($this->database);
            $rooms = $db->select(array("TOTAL_AMOUNT", "STAY_NIGHTS"), "HOTEL_BOOKING_ROOMS")
                    ->filter("BOOKING_ID = ? AND STATUS != ?", array($bookingId, "Cancelled"))
                    ->fetchAll();
            $amount = 0;
            if ($rooms && count($rooms) > 0) {
                foreach ($rooms as $room) {
                    $total = isset($room["TOTAL_AMOUNT"]) ? floatval($room["TOTAL_AMOUNT"]) : 0;
                    $nights = isset($room["STAY_NIGHTS"]) ? intval($room["STAY_NIGHTS"]) : 0;
                    if ($total > 0) {
                        $amount += ($nights > 0) ? ($total / $nights) : $total;
                    }
                }
            }
            return round($amount, 2);
        }

        return 0;
    }

    private function postNoShowCharge($bookingId, $amount, $policy, $reason) {
        $amount = round(floatval($amount), 2);
        if ($bookingId <= 0 || $amount <= 0) {
            return 0;
        }

        $db = new DbCompanyLoader($this->database);
        $existing = $db->select(array("ID"), "HOTEL_FOLIO_CHARGES")
                ->where(array(
                    "BOOKING_ID" => $bookingId,
                    "CHARGE_TYPE" => "NO_SHOW",
                    "IS_VOID" => 0
                ))
                ->fetchRow();
        if ($existing) {
            return intval($existing["ID"]);
        }

        $firstRoom = $db->select(array("ROOM_ID"), "HOTEL_BOOKING_ROOMS")
                ->filter("BOOKING_ID = ? AND STATUS != ?", array($bookingId, "Cancelled"))
                ->order("ID", "ASC")
                ->fetchRow();
        $roomId = $firstRoom && isset($firstRoom["ROOM_ID"]) ? intval($firstRoom["ROOM_ID"]) : 0;

        $dbSave = new DbCompanySave($this->database);
        $chargeId = $dbSave->set_table("HOTEL_FOLIO_CHARGES")
                ->set_columns(array(
                    "BOOKING_ID" => $bookingId,
                    "ROOM_ID" => $roomId,
                    "CHARGE_DATE" => Dates::get_first_millis(date("Y-m-d")),
                    "CHARGE_TYPE" => "NO_SHOW",
                    "DESCRIPTION" => "No-show charge (" . $policy . ") - " . $reason,
                    "QTY" => 1,
                    "UNIT_PRICE" => $amount,
                    "TAX_PERCENT" => 0,
                    "TAX_AMOUNT" => 0,
                    "TOTAL_AMOUNT" => $amount,
                    "CREATED_BY" => $this->userId,
                    "CREATE_ON" => time()
                ))
                ->insert();

        return $chargeId ? intval($chargeId) : 0;
    }

    private function formatHotelDateTime($value) {
        $value = trim((string) $value);
        if ($value === "" || $value === "0") {
            return "";
        }
        if (is_numeric($value)) {
            return date("Y-m-d H:i:s", intval($value));
        }
        return $value;
    }

    private function calculateRoomBookingAmountsFromInput(&$arr, $useEnteredTariff) {
        $checkInDateOnly = (isset($arr["CHECK_IN_DATE"]) && $arr["CHECK_IN_DATE"] !== "") ? substr((string) $arr["CHECK_IN_DATE"], 0, 10) : "";
        $checkOutDateOnly = (isset($arr["CHECK_OUT_DATE"]) && $arr["CHECK_OUT_DATE"] !== "") ? substr((string) $arr["CHECK_OUT_DATE"], 0, 10) : "";

        $checkInTs = ($checkInDateOnly !== "") ? strtotime($checkInDateOnly) : false;
        $checkOutTs = ($checkOutDateOnly !== "") ? strtotime($checkOutDateOnly) : false;

        $nights = 0;
        if ($checkInTs !== false && $checkOutTs !== false && $checkOutTs > $checkInTs) {
            $nights = (int) round(($checkOutTs - $checkInTs) / 86400);
        } else if (isset($arr["STAY_NIGHTS"]) && intval($arr["STAY_NIGHTS"]) > 0) {
            $nights = intval($arr["STAY_NIGHTS"]);
            if ($checkInTs !== false) {
                $checkOutDateOnly = date("Y-m-d", $checkInTs + ($nights * 86400));
                $arr["CHECK_OUT_DATE"] = $checkOutDateOnly;
            }
        }

        if ($nights <= 0) {
            $nights = 1;
            if ($checkInTs !== false && ($checkOutTs === false || $checkOutTs <= $checkInTs)) {
                $checkOutDateOnly = date("Y-m-d", $checkInTs + 86400);
                $arr["CHECK_OUT_DATE"] = $checkOutDateOnly;
            }
        }
        $arr["STAY_NIGHTS"] = $nights;

        $baseRate = isset($arr["BASE_RATE"]) ? floatval($arr["BASE_RATE"]) : 0;
        $extraBeds = isset($arr["EXTRA_BEDS"]) ? intval($arr["EXTRA_BEDS"]) : 0;
        $extraBedCharge = isset($arr["EXTRA_BED_CHARGE"]) ? floatval($arr["EXTRA_BED_CHARGE"]) : 0;
        if (!$useEnteredTariff && ($baseRate <= 0 || $extraBedCharge <= 0) && isset($arr["ROOM_ID"]) && intval($arr["ROOM_ID"]) > 0) {
            $db = new DbCompanyLoader($this->database);
            $room = $db->select(array("BASE_RATE", "EXTRA_BED_CHARGE"), "HOTEL_ROOMS")
                    ->where(array("ID" => intval($arr["ROOM_ID"])))
                    ->fetchRow();
            if ($room) {
                if ($baseRate <= 0) {
                    $baseRate = isset($room["BASE_RATE"]) ? floatval($room["BASE_RATE"]) : 0;
                }
                if ($extraBedCharge <= 0) {
                    $extraBedCharge = isset($room["EXTRA_BED_CHARGE"]) ? floatval($room["EXTRA_BED_CHARGE"]) : 0;
                }
            }
        }
        $subTotal = ($baseRate * $nights) + ($extraBeds * $extraBedCharge * $nights);

        $discountType = isset($arr["DISCOUNT_TYPE"]) ? $arr["DISCOUNT_TYPE"] : "Flat";
        $discountValue = isset($arr["DISCOUNT_VALUE"]) ? floatval($arr["DISCOUNT_VALUE"]) : 0;
        $discountAmount = ($discountType === "Percentage") ? ($subTotal * ($discountValue / 100)) : $discountValue;
        $taxableAmount = max($subTotal - $discountAmount, 0);
        // GST slab is determined from the nightly tariff, not the total stay
        // amount. Include extra beds in that nightly tariff before applying
        // the rate to the discounted taxable amount.
        $nightlyTaxRateBasis = $baseRate + ($extraBeds * $extraBedCharge);
        $taxRate = (isset($arr["TAX_PERCENT"]) && floatval($arr["TAX_PERCENT"]) > 0) ? (floatval($arr["TAX_PERCENT"]) / 100) : $this->getHotelGstRate($nightlyTaxRateBasis);
        $totalTax = $taxableAmount * $taxRate;
        $totalAmount = $taxableAmount + $totalTax;

        return array(
            "STAY_NIGHTS" => $nights,
            "TAXABLE_AMOUNT" => round($taxableAmount, 2),
            "TOTAL_TAX" => round($totalTax, 2),
            "TOTAL_AMOUNT" => round($totalAmount, 2)
        );
    }

    private function buildActualCheckoutRoomUpdate($bookingRoom, $includeCheckoutStatus, $earlyCheckoutPolicy = "actual", $manualTotalAmount = 0) {
        $today = date("Y-m-d");
        $checkIn = isset($bookingRoom["CHECK_IN_DATE"]) ? $bookingRoom["CHECK_IN_DATE"] : "";
        $oldCheckOut = isset($bookingRoom["CHECK_OUT_DATE"]) ? $bookingRoom["CHECK_OUT_DATE"] : "";
        $earlyCheckoutPolicy = strtolower(trim($earlyCheckoutPolicy));
        if (!in_array($earlyCheckoutPolicy, array("actual", "full", "manual"))) {
            $earlyCheckoutPolicy = "actual";
        }

        $checkInTs = strtotime($checkIn);
        $todayTs = strtotime($today);
        $oldCheckOutTs = strtotime($oldCheckOut);
        $oldNights = isset($bookingRoom["STAY_NIGHTS"]) ? intval($bookingRoom["STAY_NIGHTS"]) : 0;

        $newNights = $oldNights > 0 ? $oldNights : 1;
        if ($checkInTs !== false && $todayTs !== false) {
            $days = (int) floor(($todayTs - $checkInTs) / 86400);
            $newNights = max(1, $days);
        }

        $data = array(
            "CHECK_OUT_DATE" => $today,
            "ACTUAL_CHECK_OUT_DATE" => $today,
            "LAST_UPDATED_BY" => $this->userId,
            "UPDATED_AT" => time()
        );

        if ($includeCheckoutStatus) {
            $data["CHECK_OUT_TIME"] = date("H:i:s");
            $data["STATUS"] = "CheckedOut";
            $data["CHECKED_OUT_BY"] = $this->userId;
        }

        if ($oldCheckOutTs !== false && $todayTs !== false && $todayTs < $oldCheckOutTs && $oldNights > 0 && $newNights < $oldNights) {
            $oldTotal = isset($bookingRoom["TOTAL_AMOUNT"]) ? floatval($bookingRoom["TOTAL_AMOUNT"]) : 0;
            $newTotal = $oldTotal;
            $data["ORIGINAL_CHECK_OUT_DATE"] = !empty($bookingRoom["ORIGINAL_CHECK_OUT_DATE"]) ? $bookingRoom["ORIGINAL_CHECK_OUT_DATE"] : $oldCheckOut;
            $data["ORIGINAL_STAY_NIGHTS"] = !empty($bookingRoom["ORIGINAL_STAY_NIGHTS"]) ? intval($bookingRoom["ORIGINAL_STAY_NIGHTS"]) : $oldNights;

            if ($earlyCheckoutPolicy === "manual") {
                $newTotal = max(floatval($manualTotalAmount), 0);
            } else if ($earlyCheckoutPolicy === "actual") {
                $ratio = $newNights / $oldNights;
                $newTotal = round($oldTotal * $ratio, 2);
                $moneyFields = array("TAXABLE_AMOUNT", "CGST", "SGST", "IGST", "TOTAL_TAX", "ROUND_OFF", "TOTAL_AMOUNT");
                foreach ($moneyFields as $field) {
                    if (isset($bookingRoom[$field])) {
                        $data[$field] = round(floatval($bookingRoom[$field]) * $ratio, 2);
                    }
                }
            }

            if ($earlyCheckoutPolicy === "manual") {
                $oldTaxable = isset($bookingRoom["TAXABLE_AMOUNT"]) ? floatval($bookingRoom["TAXABLE_AMOUNT"]) : 0;
                $oldTax = isset($bookingRoom["TOTAL_TAX"]) ? floatval($bookingRoom["TOTAL_TAX"]) : 0;
                $taxRatio = ($oldTotal > 0) ? ($newTotal / $oldTotal) : 0;
                $data["TAXABLE_AMOUNT"] = round($oldTaxable * $taxRatio, 2);
                $data["TOTAL_TAX"] = round($oldTax * $taxRatio, 2);
                $data["TOTAL_AMOUNT"] = round($newTotal, 2);
            }

            if ($earlyCheckoutPolicy !== "full") {
                $data["STAY_NIGHTS"] = $newNights;
            }

            $adjustment = round($oldTotal - $newTotal, 2);
            $data["EARLY_CHECKOUT_ADJUSTMENT"] = $adjustment;
            $data["EARLY_CHECKOUT_REASON"] = "Policy: " . $earlyCheckoutPolicy;
            $note = "Early checkout: " . $oldNights . " nights to " . $newNights . " nights; policy " . $earlyCheckoutPolicy . "; adjustment " . number_format($adjustment, 2) . "; old checkout " . $oldCheckOut . "; actual checkout " . $today . ".";
            if (isset($bookingRoom["NOTES"])) {
                $existingNotes = trim($bookingRoom["NOTES"]);
                $data["NOTES"] = trim($existingNotes . "\n" . $note);
            }
            if (isset($bookingRoom["HOUSEKEEPING_NOTES"])) {
                $existingHkNotes = trim($bookingRoom["HOUSEKEEPING_NOTES"]);
                if (stripos($existingHkNotes, "Early checkout:") === false) {
                    $data["HOUSEKEEPING_NOTES"] = trim($existingHkNotes . "\n" . $note);
                }
            }
        }

        return $data;
    }

    public function index() {
        Session::apiHeader();
        $response = array(
            "draw" => 1,
            "recordsTotal" => 0,
            "recordsFiltered" => 0,
            "data" => array()
        );

        $db = $this->openBookingReadDatabase(__FUNCTION__, UserSettings::HOTEL_ADVANCE_BOOKINGS, $response);
        if ($db !== null) {
            $jsonData = file_get_contents("php://input");
            $arr = json_decode($jsonData, true);

            if (!is_array($arr)) {
                $arr = array();
            }
            $response["draw"] = isset($arr["draw"]) ? (int) $arr["draw"] : 1;

            $limit = isset($arr["length"]) ? max(1, (int) $arr["length"]) : 25;
            $offset = isset($arr["start"]) ? max(0, (int) $arr["start"]) : 0;
            $searchValue = isset($arr["search"]["value"]) ? trim($arr["search"]["value"]) : "";
            $filterType = isset($arr["FILTER_TYPE"]) ? trim($arr["FILTER_TYPE"]) : "all";
            $statusFilter = isset($arr["status"]) ? trim($arr["status"]) : "";
            $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : "";
            $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : "";
            $today = date("Y-m-d");

            if (!in_array($filterType, array("all", "arrivals", "overdue", "settled", "unpaid"))) {
                $filterType = "all";
            }
            if (!in_array($statusFilter, array("", "Pending", "Confirmed", "Reserved", "Booked", "CheckedIn", "CheckedOut", "Cancelled", "NoShow"))) {
                $statusFilter = "";
            }
            if ($fromDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
                $fromDate = "";
            }
            if ($toDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
                $toDate = "";
            }
            if ($fromDate !== "") {
                $fromParts = explode("-", $fromDate);
                if (count($fromParts) !== 3 || !checkdate((int) $fromParts[1], (int) $fromParts[2], (int) $fromParts[0])) {
                    $fromDate = "";
                }
            }
            if ($toDate !== "") {
                $toParts = explode("-", $toDate);
                if (count($toParts) !== 3 || !checkdate((int) $toParts[1], (int) $toParts[2], (int) $toParts[0])) {
                    $toDate = "";
                }
            }

            // Build base filters
            $filters = array();
            $params = array();
            $reportTotalExpr = "GREATEST(COALESCE(TOTAL_AMOUNT,0), (SELECT COALESCE(SUM(fc.TOTAL_AMOUNT),0) FROM HOTEL_FOLIO_CHARGES fc WHERE fc.BOOKING_ID = HOTEL_BOOKINGS.ID AND fc.IS_VOID = 0), (SELECT COALESCE(SUM(br.TOTAL_AMOUNT),0) FROM HOTEL_BOOKING_ROOMS br WHERE br.BOOKING_ID = HOTEL_BOOKINGS.ID AND br.STATUS != 'Cancelled'))";
            $reportPaidExpr = "(SELECT COALESCE(SUM(fp.AMOUNT),0) FROM HOTEL_FOLIO_PAYMENTS fp WHERE fp.BOOKING_ID = HOTEL_BOOKINGS.ID AND fp.IS_VOID = 0)";
            $reportBalanceExpr = "(" . $reportTotalExpr . " - " . $reportPaidExpr . ")";

            if (!empty($searchValue)) {
                $filters[] = "(CUSTOMER_NAME LIKE ? OR BOOKING_CODE LIKE ?)";
                $params[] = "$searchValue%";
                $params[] = "$searchValue%";
            }

            if ($statusFilter !== "") {
                if ($statusFilter === "Cancelled") {
                    $filters[] = "(STATUS = ? OR IS_ACTIVE = ? OR (STATUS = ? AND CANCEL_REASON IS NOT NULL))";
                    $params[] = "Cancelled";
                    $params[] = -1;
                    $params[] = "";
                } else {
                    $filters[] = "STATUS = ?";
                    $params[] = $statusFilter;
                }
            }

            if ($fromDate !== "" && $toDate !== "") {
                $filters[] = "CHECK_IN_DATE BETWEEN ? AND ?";
                $params[] = $fromDate;
                $params[] = $toDate;
            } else if ($fromDate !== "") {
                $filters[] = "CHECK_IN_DATE >= ?";
                $params[] = $fromDate;
            } else if ($toDate !== "") {
                $filters[] = "CHECK_IN_DATE <= ?";
                $params[] = $toDate;
            }

            if ($filterType === "arrivals") {
                $filters[] = "CHECK_IN_DATE = ?";
                $params[] = $today;
            } else if ($filterType === "overdue") {
                $filters[] = "CHECK_IN_DATE < ? AND STATUS IN (?, ?, ?, ?, ?)";
                $params[] = $today;
                $params[] = "Pending";
                $params[] = "Confirmed";
                $params[] = "Reserved";
                $params[] = "Booked";
                $params[] = "";
            } else if ($filterType === "settled") {
                $filters[] = $reportTotalExpr . " > 0 AND " . $reportBalanceExpr . " <= 0";
            } else if ($filterType === "unpaid") {
                $filters[] = $reportBalanceExpr . " > 0";
            }

            $whereClause = implode(" AND ", $filters);

            $summary = array(
                "all" => 0,
                "arrivals" => 0,
                "pending" => 0,
                "overdue" => 0,
                "settled" => 0,
                "unpaid" => 0,
                "advance" => 0,
                "revenue" => 0,
                "expected_revenue" => 0,
                "posted_revenue" => 0,
                "invoiced_revenue" => 0,
                "collections" => 0,
                "refunds" => 0,
                "net_collection" => 0,
                "balance" => 0,
                "overpaid" => 0
            );

            $totalRow = $db->select(array("COUNT(ID) AS TOTAL"), "HOTEL_BOOKINGS")->fetchRow();
            $recordsTotal = $totalRow ? (int) $totalRow["TOTAL"] : 0;

            // COUNT
            $query = $db->select(array("COUNT(ID) AS TOTAL"), "HOTEL_BOOKINGS");
            if (!empty($whereClause)) {
                $query->filter($whereClause, $params);
            }
            $count = $query->fetchRow();

            // DATA
            $queryData = $db->select(array("*"), "HOTEL_BOOKINGS");
            if (!empty($whereClause)) {
                $queryData->filter($whereClause, $params);
            }
            $rows = $queryData->order("ID", "DESC")
                    ->limit($limit)
                    ->offset($offset)
                    ->fetchAll();

            $summaryQuery = $db->select(array("*"), "HOTEL_BOOKINGS");
            if (!empty($whereClause)) {
                $summaryQuery->filter($whereClause, $params);
            }
            $summaryRows = $summaryQuery->fetchAll();
            if ($totalRow === null || $count === null || $rows === null || $summaryRows === null) {
                $this->sendBookingReadFailure(__FUNCTION__, $response);
                return;
            }

            $reportBookingIds = array();
            if ($rows && count($rows) > 0) {
                foreach ($rows as $row) {
                    if (isset($row["ID"]) && intval($row["ID"]) > 0) {
                        $reportBookingIds[intval($row["ID"])] = intval($row["ID"]);
                    }
                }
            }
            if ($summaryRows && count($summaryRows) > 0) {
                foreach ($summaryRows as $summaryRowRef) {
                    if (isset($summaryRowRef["ID"]) && intval($summaryRowRef["ID"]) > 0) {
                        $reportBookingIds[intval($summaryRowRef["ID"])] = intval($summaryRowRef["ID"]);
                    }
                }
            }

            $bookingRoomMap = array();
            $chargeMap = array();
            $roomTotalMap = array();
            $invoiceMap = array();
            $paymentMap = array();

            if (count($reportBookingIds) > 0) {
                $reportBookingIds = array_values($reportBookingIds);
                $bookingPlaceholders = implode(",", array_fill(0, count($reportBookingIds), "?"));

                $bulkRoomRows = $db->select(array("BOOKING_ID", "ROOM_ID", "ROOM_NUMBER", "STATUS"), "HOTEL_BOOKING_ROOMS")
                        ->filter("BOOKING_ID IN (" . $bookingPlaceholders . ")", $reportBookingIds)
                        ->fetchAll();
                if ($bulkRoomRows && count($bulkRoomRows) > 0) {
                    foreach ($bulkRoomRows as $bulkRoomRow) {
                        $bulkBookingId = isset($bulkRoomRow["BOOKING_ID"]) ? intval($bulkRoomRow["BOOKING_ID"]) : 0;
                        if ($bulkBookingId <= 0) {
                            continue;
                        }
                        if (!isset($bookingRoomMap[$bulkBookingId])) {
                            $bookingRoomMap[$bulkBookingId] = array();
                        }
                        $bookingRoomMap[$bulkBookingId][] = $bulkRoomRow;
                    }
                }

                $bulkChargeRows = $db->select(array("BOOKING_ID", "SUM(TOTAL_AMOUNT) AS TOTAL"), "HOTEL_FOLIO_CHARGES")
                        ->filter("IS_VOID = ? AND BOOKING_ID IN (" . $bookingPlaceholders . ")", array_merge(array(0), $reportBookingIds))
                        ->groupBy("BOOKING_ID")
                        ->fetchAll();
                if ($bulkChargeRows && count($bulkChargeRows) > 0) {
                    foreach ($bulkChargeRows as $bulkChargeRow) {
                        $bulkBookingId = isset($bulkChargeRow["BOOKING_ID"]) ? intval($bulkChargeRow["BOOKING_ID"]) : 0;
                        if ($bulkBookingId > 0) {
                            $chargeMap[$bulkBookingId] = isset($bulkChargeRow["TOTAL"]) ? floatval($bulkChargeRow["TOTAL"]) : 0;
                        }
                    }
                }

                $bulkRoomTotals = $db->select(array("BOOKING_ID", "SUM(TOTAL_AMOUNT) AS TOTAL"), "HOTEL_BOOKING_ROOMS")
                        ->filter("STATUS != ? AND BOOKING_ID IN (" . $bookingPlaceholders . ")", array_merge(array("Cancelled"), $reportBookingIds))
                        ->groupBy("BOOKING_ID")
                        ->fetchAll();
                if ($bulkRoomTotals && count($bulkRoomTotals) > 0) {
                    foreach ($bulkRoomTotals as $bulkRoomTotalRow) {
                        $bulkBookingId = isset($bulkRoomTotalRow["BOOKING_ID"]) ? intval($bulkRoomTotalRow["BOOKING_ID"]) : 0;
                        if ($bulkBookingId > 0) {
                            $roomTotalMap[$bulkBookingId] = isset($bulkRoomTotalRow["TOTAL"]) ? floatval($bulkRoomTotalRow["TOTAL"]) : 0;
                        }
                    }
                }

                $negativeBookingIds = array();
                foreach ($reportBookingIds as $reportBookingId) {
                    $negativeBookingIds[] = -1 * intval($reportBookingId);
                }
                $bulkInvoiceRows = $db->select(array(
                            "ABS(LEAD_ID) AS BOOKING_ID",
                            "SUM(CASE WHEN COALESCE(GRAND_TOTAL,0) > 0 THEN GRAND_TOTAL ELSE TOTAL_AMOUNT END) AS TOTAL"
                                ), "INV_VOUCHER_MASTER")
                        ->filter("VCH_TYPE = ? AND IS_ACTIVE = ? AND LEAD_ID IN (" . $bookingPlaceholders . ")", array_merge(array("SALE", 1), $negativeBookingIds))
                        ->groupBy("LEAD_ID")
                        ->fetchAll();
                if ($bulkInvoiceRows) {
                    foreach ($bulkInvoiceRows as $bulkInvoiceRow) {
                        $bulkBookingId = isset($bulkInvoiceRow["BOOKING_ID"]) ? intval($bulkInvoiceRow["BOOKING_ID"]) : 0;
                        if ($bulkBookingId > 0) {
                            $invoiceMap[$bulkBookingId] = isset($bulkInvoiceRow["TOTAL"]) ? floatval($bulkInvoiceRow["TOTAL"]) : 0;
                        }
                    }
                }

                $bulkPaymentRows = $db->select(array(
                            "BOOKING_ID",
                            "SUM(CASE WHEN AMOUNT > 0 THEN AMOUNT ELSE 0 END) AS RECEIVED_TOTAL",
                            "SUM(CASE WHEN AMOUNT < 0 THEN ABS(AMOUNT) ELSE 0 END) AS REFUND_TOTAL",
                            "SUM(AMOUNT) AS NET_TOTAL"
                                ), "HOTEL_FOLIO_PAYMENTS")
                        ->filter("IS_VOID = ? AND BOOKING_ID IN (" . $bookingPlaceholders . ")", array_merge(array(0), $reportBookingIds))
                        ->groupBy("BOOKING_ID")
                        ->fetchAll();
                if ($bulkRoomRows === null || $bulkChargeRows === null || $bulkRoomTotals === null || $bulkInvoiceRows === null || $bulkPaymentRows === null) {
                    $this->sendBookingReadFailure(__FUNCTION__, $response);
                    return;
                }
                if ($bulkPaymentRows && count($bulkPaymentRows) > 0) {
                    foreach ($bulkPaymentRows as $bulkPaymentRow) {
                        $bulkBookingId = isset($bulkPaymentRow["BOOKING_ID"]) ? intval($bulkPaymentRow["BOOKING_ID"]) : 0;
                        if ($bulkBookingId > 0) {
                            $paymentMap[$bulkBookingId] = array(
                                "RECEIVED_TOTAL" => isset($bulkPaymentRow["RECEIVED_TOTAL"]) ? floatval($bulkPaymentRow["RECEIVED_TOTAL"]) : 0,
                                "REFUND_TOTAL" => isset($bulkPaymentRow["REFUND_TOTAL"]) ? floatval($bulkPaymentRow["REFUND_TOTAL"]) : 0,
                                "NET_TOTAL" => isset($bulkPaymentRow["NET_TOTAL"]) ? floatval($bulkPaymentRow["NET_TOTAL"]) : 0
                            );
                        }
                    }
                }
            }

            if ($rows && count($rows) > 0) {
                foreach ($rows as $rowIndex => $row) {
                    $bookingId = isset($row["ID"]) ? intval($row["ID"]) : 0;
                    $roomIds = array();
                    $roomNumbers = array();
                    $roomStatuses = array();
                    if ($bookingId > 0 && isset($bookingRoomMap[$bookingId])) {
                        foreach ($bookingRoomMap[$bookingId] as $bookingRoom) {
                            if (isset($bookingRoom["ROOM_ID"]) && $bookingRoom["ROOM_ID"] !== "") {
                                $roomIds[] = $bookingRoom["ROOM_ID"];
                            }
                            if (isset($bookingRoom["ROOM_NUMBER"]) && $bookingRoom["ROOM_NUMBER"] !== "") {
                                $roomNumbers[] = $bookingRoom["ROOM_NUMBER"];
                            } else if (isset($bookingRoom["ROOM_ID"]) && $bookingRoom["ROOM_ID"] !== "") {
                                $roomNumbers[] = $bookingRoom["ROOM_ID"];
                            }
                            if (isset($bookingRoom["STATUS"]) && $bookingRoom["STATUS"] !== "") {
                                $roomStatuses[] = $bookingRoom["STATUS"];
                            }
                        }
                    }

                    $bookingTotal = isset($row["TOTAL_AMOUNT"]) ? floatval($row["TOTAL_AMOUNT"]) : 0;
                    $folioTotal = isset($chargeMap[$bookingId]) ? floatval($chargeMap[$bookingId]) : 0;
                    $roomTotal = isset($roomTotalMap[$bookingId]) ? floatval($roomTotalMap[$bookingId]) : 0;
                    $invoiceTotal = isset($invoiceMap[$bookingId]) ? floatval($invoiceMap[$bookingId]) : 0;
                    $receivedTotal = (isset($paymentMap[$bookingId]) && isset($paymentMap[$bookingId]["RECEIVED_TOTAL"])) ? floatval($paymentMap[$bookingId]["RECEIVED_TOTAL"]) : 0;
                    $refundTotal = (isset($paymentMap[$bookingId]) && isset($paymentMap[$bookingId]["REFUND_TOTAL"])) ? floatval($paymentMap[$bookingId]["REFUND_TOTAL"]) : 0;
                    $paidTotal = (isset($paymentMap[$bookingId]) && isset($paymentMap[$bookingId]["NET_TOTAL"])) ? floatval($paymentMap[$bookingId]["NET_TOTAL"]) : 0;
                    $reportTotal = max($bookingTotal, $folioTotal, $roomTotal);
                    $rawBalance = $reportTotal - $paidTotal;
                    $reportBalance = $rawBalance > 0 ? $rawBalance : 0;
                    $reportOverpaid = $rawBalance < 0 ? abs($rawBalance) : 0;
                    $paymentStatus = "Unpaid";
                    if ($reportOverpaid > 0) {
                        $paymentStatus = "Overpaid";
                    } else if ($reportBalance <= 0 && $reportTotal > 0) {
                        $paymentStatus = $refundTotal > 0 ? "Refunded / Settled" : "Paid";
                    } else if ($paidTotal > 0) {
                        $paymentStatus = "Partial";
                    }

                    $rows[$rowIndex]["REPORT_TOTAL_AMOUNT"] = $reportTotal;
                    $rows[$rowIndex]["REPORT_POSTED_REVENUE"] = $folioTotal;
                    $rows[$rowIndex]["REPORT_INVOICED_AMOUNT"] = $invoiceTotal;
                    $rows[$rowIndex]["REPORT_RECEIVED_AMOUNT"] = $receivedTotal;
                    $rows[$rowIndex]["REPORT_REFUND_AMOUNT"] = $refundTotal;
                    $rows[$rowIndex]["REPORT_PAID_AMOUNT"] = $paidTotal;
                    $rows[$rowIndex]["REPORT_NET_PAID_AMOUNT"] = $paidTotal;
                    $rows[$rowIndex]["REPORT_BALANCE_AMOUNT"] = $reportBalance;
                    $rows[$rowIndex]["REPORT_OVERPAID_AMOUNT"] = $reportOverpaid;
                    $rows[$rowIndex]["REPORT_PAYMENT_STATUS"] = $paymentStatus;
                    $rows[$rowIndex]["ROOM_IDS"] = implode(",", array_unique($roomIds));
                    $rows[$rowIndex]["ROOM_NUMBERS"] = implode(",", array_unique($roomNumbers));
                    $rows[$rowIndex]["ROOM_STATUSES"] = implode(",", array_unique($roomStatuses));
                }
            }

            if ($summaryRows && count($summaryRows) > 0) {
                foreach ($summaryRows as $summaryRow) {
                    $summary["all"] ++;
                    $status = isset($summaryRow["STATUS"]) ? trim($summaryRow["STATUS"]) : "";
                    $checkIn = isset($summaryRow["CHECK_IN_DATE"]) ? substr($summaryRow["CHECK_IN_DATE"], 0, 10) : "";
                    $totalAmount = isset($summaryRow["TOTAL_AMOUNT"]) ? floatval($summaryRow["TOTAL_AMOUNT"]) : 0;
                    $paidAmount = isset($summaryRow["ADVANCE_PAID"]) ? floatval($summaryRow["ADVANCE_PAID"]) : 0;
                    $summaryBookingId = isset($summaryRow["ID"]) ? intval($summaryRow["ID"]) : 0;
                    if ($summaryBookingId > 0) {
                        $folioTotal = isset($chargeMap[$summaryBookingId]) ? floatval($chargeMap[$summaryBookingId]) : 0;
                        $roomTotal = isset($roomTotalMap[$summaryBookingId]) ? floatval($roomTotalMap[$summaryBookingId]) : 0;
                        $invoiceTotal = isset($invoiceMap[$summaryBookingId]) ? floatval($invoiceMap[$summaryBookingId]) : 0;
                        $totalAmount = max($totalAmount, $folioTotal, $roomTotal);
                        $receivedAmount = (isset($paymentMap[$summaryBookingId]) && isset($paymentMap[$summaryBookingId]["RECEIVED_TOTAL"])) ? floatval($paymentMap[$summaryBookingId]["RECEIVED_TOTAL"]) : 0;
                        $refundAmount = (isset($paymentMap[$summaryBookingId]) && isset($paymentMap[$summaryBookingId]["REFUND_TOTAL"])) ? floatval($paymentMap[$summaryBookingId]["REFUND_TOTAL"]) : 0;
                        $paidAmount = (isset($paymentMap[$summaryBookingId]) && isset($paymentMap[$summaryBookingId]["NET_TOTAL"])) ? floatval($paymentMap[$summaryBookingId]["NET_TOTAL"]) : $paidAmount;
                    } else {
                        $receivedAmount = $paidAmount > 0 ? $paidAmount : 0;
                        $refundAmount = 0;
                        $folioTotal = 0;
                        $invoiceTotal = 0;
                    }
                    $rawBalance = $totalAmount - $paidAmount;
                    $balanceAmount = $rawBalance > 0 ? $rawBalance : 0;
                    $overpaidAmount = $rawBalance < 0 ? abs($rawBalance) : 0;

                    $summary["advance"] += $paidAmount;
                    $summary["revenue"] += $totalAmount;
                    $summary["expected_revenue"] += $totalAmount;
                    $summary["posted_revenue"] += $folioTotal;
                    $summary["invoiced_revenue"] += $invoiceTotal;
                    $summary["collections"] += $receivedAmount;
                    $summary["refunds"] += $refundAmount;
                    $summary["net_collection"] += $paidAmount;
                    $summary["balance"] += $balanceAmount;
                    $summary["overpaid"] += $overpaidAmount;
                    if ($checkIn === $today) {
                        $summary["arrivals"] ++;
                    }
                    if (in_array($status, array("Pending", "Confirmed", "Reserved", "Booked", ""))) {
                        $summary["pending"] ++;
                    }
                    if ($checkIn !== "" && $checkIn < $today && in_array($status, array("Pending", "Confirmed", "Reserved", "Booked", ""))) {
                        $summary["overdue"] ++;
                    }
                    if ($totalAmount > 0 && $paidAmount >= $totalAmount && $overpaidAmount <= 0) {
                        $summary["settled"] ++;
                    }
                    if ($balanceAmount > 0) {
                        $summary["unpaid"] ++;
                    }
                }
            }

            $response = array(
                "draw" => $response["draw"],
                "recordsTotal" => $recordsTotal,
                "recordsFiltered" => $count ? (int) $count["TOTAL"] : 0,
                "data" => $rows,
                "SUMMARY" => $summary
            );
            echo json_encode($response);
        }
    }

    public function load_booking() {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $db = $this->openBookingReadDatabase(__FUNCTION__, UserSettings::HOTEL_ADVANCE_BOOKINGS, $response, "USER_NOT_LOGGED_IN");
        if ($db === null)
            return;


        $roomSummary = "(
            SELECT br.BOOKING_ID,
                COUNT(CASE WHEN br.STATUS != 'Cancelled' THEN br.ID END) AS ALLOCATED_ROOM_COUNT,
                SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN br.STATUS != 'Cancelled' THEN br.ID END ORDER BY FIELD(br.STATUS, 'Occupied', 'Reserved', 'CheckedOut'), br.ID DESC), ',', 1) AS CURRENT_BOOKING_ROOM_ID,
                SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN br.STATUS != 'Cancelled' THEN br.ROOM_ID END ORDER BY FIELD(br.STATUS, 'Occupied', 'Reserved', 'CheckedOut'), br.ID DESC), ',', 1) AS CURRENT_ROOM_ID,
                SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN br.STATUS != 'Cancelled' THEN COALESCE(hr.ROOM_NUMBER, br.ROOM_NUMBER, br.ROOM_ID) END ORDER BY FIELD(br.STATUS, 'Occupied', 'Reserved', 'CheckedOut'), br.ID DESC), ',', 1) AS CURRENT_ROOM_NUMBER,
                SUBSTRING_INDEX(GROUP_CONCAT(CASE WHEN br.STATUS != 'Cancelled' THEN br.STATUS END ORDER BY FIELD(br.STATUS, 'Occupied', 'Reserved', 'CheckedOut'), br.ID DESC), ',', 1) AS CURRENT_ROOM_STATUS
            FROM HOTEL_BOOKING_ROOMS br
            LEFT JOIN HOTEL_ROOMS hr ON hr.ID = br.ROOM_ID
            GROUP BY br.BOOKING_ID
        ) AS room_summary";
        $rows = $db->select(array(
                    "b.*",
                    "COALESCE(room_summary.ALLOCATED_ROOM_COUNT, 0) AS ALLOCATED_ROOM_COUNT",
                    "room_summary.CURRENT_BOOKING_ROOM_ID",
                    "room_summary.CURRENT_ROOM_ID",
                    "room_summary.CURRENT_ROOM_NUMBER",
                    "room_summary.CURRENT_ROOM_STATUS"
                        ), "HOTEL_BOOKINGS b")
                ->leftJoin($roomSummary, "room_summary.BOOKING_ID", "b.ID")
                ->filter("(b.STATUS IN (?, ?, ?, ?, ?) OR b.STATUS = ? OR b.STATUS IS NULL) AND b.IS_ACTIVE = ?", array("Pending", "Confirmed", "Reserved", "Booked", "Tentative", "", 1))
                ->fetchAll();

        if ($rows === null) {
            $this->sendBookingReadFailure(__FUNCTION__, $response);
            return;
        }
        if ($rows) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        }
        echo json_encode($response);
    }

    public function load_checkout() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $db = $this->openBookingReadDatabase(__FUNCTION__, UserSettings::HOTEL_CHECKIN_CHECKOUT, $response, "USER_NOT_LOGGED_IN");
        if ($db === null)
            return;

        $todaysDate = date('Y-m-d');

        $rows = $db->select(["*"], "VIEW_HOTEL_BOOKING_ROOMS")
                ->filter("(BOOKING_CHECK_OUT_DATE = ? OR CHECK_OUT_DATE = ?) AND (HBR_STATUS IN (?, ?) OR BOOKING_STATUS IN (?, ?, ?, ?) OR STATUS IN (?, ?, ?, ?))", array(
                    $todaysDate,
                    $todaysDate,
                    "Reserved", "Occupied",
                    "Reserved", "Booked", "CheckedIn", "Occupied",
                    "Reserved", "Booked", "CheckedIn", "Occupied"
                ))
                ->fetchAll();

        if ($rows === null) {
            $this->sendBookingReadFailure(__FUNCTION__, $response);
            return;
        }
        if ($rows) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        }
        echo json_encode($response);
    }

    public function room_book_direct() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "SUB_MESSAGE" => "",
            "RS" => array()
        );

        if (!$isAuth) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            $response["SUB_MESSAGE"] = "Authentication failed.";
            echo json_encode($response);
            return;
        }
        if (!$this->requireHotelPermission(UserSettings::HOTEL_DIRECT_BOOKINGS, "create"))
            return;

        $arr = filter_input_array(INPUT_POST);
        $customerId = isset($arr["CUSTOMER_ID"]) ? intval($arr["CUSTOMER_ID"]) : 0;

        // Validate required fields
        if (empty($arr["MOBILE_NUMBER"])) {
            $response["MESSAGE"] = "VALIDATION_ERROR";
            $response["SUB_MESSAGE"] = "Mobile number is required.";
            echo json_encode($response);
            return;
        }

        if (empty($arr["FULL_NAME"])) {
            $response["MESSAGE"] = "VALIDATION_ERROR";
            $response["SUB_MESSAGE"] = "Full name is required.";
            echo json_encode($response);
            return;
        }

        if (empty($arr["CHECK_IN_DATE"]) || empty($arr["CHECK_OUT_DATE"])) {
            $response["MESSAGE"] = "VALIDATION_ERROR";
            $response["SUB_MESSAGE"] = "Check-in and check-out dates are required.";
            echo json_encode($response);
            return;
        }

        if (empty($arr["ROOM_NUMBER"])) {
            $response["MESSAGE"] = "VALIDATION_ERROR";
            $response["SUB_MESSAGE"] = "Room number is required.";
            echo json_encode($response);
            return;
        }

        if (empty($arr["ROOM_ID"])) {
            $response["MESSAGE"] = "VALIDATION_ERROR";
            $response["SUB_MESSAGE"] = "Room ID is required.";
            echo json_encode($response);
            return;
        }

        $useEnteredTariff = isset($arr["BOOKING_MODE"]) && $arr["BOOKING_MODE"] === "direct";
        if ($useEnteredTariff) {
            $submittedBaseRate = isset($arr["BASE_RATE"]) ? $arr["BASE_RATE"] : "";
            $baseRate = filter_var($submittedBaseRate, FILTER_VALIDATE_FLOAT);
            if ($baseRate === false || !is_finite($baseRate) || $baseRate < 0 || $baseRate > 99999999.99 || round($baseRate, 2) !== $baseRate) {
                $response["MESSAGE"] = "VALIDATION_ERROR";
                $response["SUB_MESSAGE"] = "Enter a valid base rate per night with up to two decimal places.";
                echo json_encode($response);
                return;
            }
            $arr["BASE_RATE"] = $baseRate;
        }

        $advanceInput = isset($arr["ADVANCE_PAYMENT"]) ? $arr["ADVANCE_PAYMENT"] : (isset($arr["ADVANCE_PAID"]) ? $arr["ADVANCE_PAID"] : "");
        $advancePaid = $advanceInput === "" ? 0.0 : filter_var($advanceInput, FILTER_VALIDATE_FLOAT);
        if ($advancePaid === false || !is_finite($advancePaid) || $advancePaid < 0 || $advancePaid > 99999999.99 || round($advancePaid, 2) !== $advancePaid) {
            $response["MESSAGE"] = "VALIDATION_ERROR";
            $response["SUB_MESSAGE"] = "Enter a valid paid amount with up to two decimal places.";
            echo json_encode($response);
            return;
        }

        $arr["PAYMENT_MODE"] = isset($arr["PAYMENT_MODE"]) ? strtoupper(trim($arr["PAYMENT_MODE"])) : "";
        if ($arr["PAYMENT_MODE"] === "") {
            $arr["PAYMENT_MODE"] = "CASH";
        }
        if (isset($arr["RECEIVING_LEDGER_ID"]) && $arr["RECEIVING_LEDGER_ID"] !== "" &&
                !filter_var($arr["RECEIVING_LEDGER_ID"], FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)))) {
            $response["MESSAGE"] = "VALIDATION_ERROR";
            $response["SUB_MESSAGE"] = "Select a valid receiving account.";
            echo json_encode($response);
            return;
        }
        if ($advancePaid > 0 && $arr["PAYMENT_MODE"] === "BILL_TO_COMPANY") {
            $response["MESSAGE"] = "VALIDATION_ERROR";
            $response["SUB_MESSAGE"] = "Select the payment mode used to collect the advance.";
            echo json_encode($response);
            return;
        }

        $idProofPath = "";
        try {
            $pdo = DbManager::pdo($this->database);
            $response = RmsTransaction::runResponse($pdo, function ($pdo) use ($arr, $customerId, $advancePaid, $useEnteredTariff, $response, &$idProofPath) {
                DbCompanySave::setStrictWritePdo($pdo);
                try {
                    return $this->createDirectRoomBooking($pdo, $arr, $customerId, $advancePaid, $useEnteredTariff, $response, $idProofPath);
                } finally {
                    DbCompanySave::setStrictWritePdo();
                }
            });
        } catch (Throwable $e) {
            error_log("Direct hotel check-in transaction failed.");
            $response["MESSAGE"] = "BOOKING_CREATE_FAILED";
            $response["SUB_MESSAGE"] = "Check-in could not be saved. Please try again.";
        }

        if (intval($response["SUCCESS"]) > 0) {
            $this->sendHotelWhatsAppAlert($response["BOOKING_ID"], "CHECKED_IN");
        } elseif ($idProofPath !== "") {
            unlink($idProofPath);
        }
        echo json_encode($response);
    }

    private function createDirectRoomBooking($pdo, $arr, $customerId, $advancePaid, $useEnteredTariff, $response, &$idProofPath) {
        $dbLoader = new DbCompanyLoader($this->database);
        $db = new DbCompanySave($this->database);
        $roomId = intval($arr["ROOM_ID"]);
        $roomLock = $pdo->prepare("SELECT STATUS FROM HOTEL_ROOMS WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
        $roomLock->execute(array($roomId));
        $room = $roomLock->fetch(PDO::FETCH_ASSOC);
        if (!$room || in_array($room["STATUS"], array("Occupied", "CheckedIn"), true)) {
            $response["MESSAGE"] = "ROOM_NOT_AVAILABLE";
            $response["SUB_MESSAGE"] = "This room is no longer available for check-in.";
            return $response;
        }
        $directCheckinConflict = $this->findDirectCheckinReservationConflict($roomId, $arr["CHECK_IN_DATE"], $arr["CHECK_OUT_DATE"]);
        if ($directCheckinConflict) {
            $response["MESSAGE"] = "ROOM_RESERVED_FOR_BOOKING";
            $response["SUB_MESSAGE"] = "Room " . $directCheckinConflict["ROOM_NUMBER"] . " already has an advance booking (" . $directCheckinConflict["BOOKING_CODE"] . ") for " . $directCheckinConflict["CUSTOMER_NAME"] . " from " . $directCheckinConflict["CHECK_IN_DATE"] . " to " . $directCheckinConflict["CHECK_OUT_DATE"] . ". Please use reservation check-in instead.";
            $response["RS"] = $directCheckinConflict;
            return $response;
        }

        if ($customerId == 0) {
            // Check if customer exists by mobile number
            $existingCustomer = $dbLoader->select(["ID"], "CUSTOMERS")
                    ->where(["MOBILE_NUMBER" => $arr["MOBILE_NUMBER"]])
                    ->fetchRow();

            if ($existingCustomer) {
                // Customer exists, use existing ID
                $customerId = $existingCustomer["ID"];
            } else {
                // Insert new customer
                $customerData = array(
                    "FULL_NAME" => $arr["FULL_NAME"],
                    "MOBILE_NUMBER" => $arr["MOBILE_NUMBER"],
                    "GENDER" => isset($arr["GENDER"]) ? $arr["GENDER"] : "Male",
                    "ID_TYPE" => isset($arr["ID_TYPE"]) ? $arr["ID_TYPE"] : "",
                    "ID_NUMBER" => isset($arr["ID_NUMBER"]) ? $arr["ID_NUMBER"] : "",
                    "CREATED_AT" => time(),
                    "UPDATED_AT" => time(),
                );

                $customerId = $db->set_table("CUSTOMERS")
                        ->set_columns($customerData)
                        ->insert();

                if (!$customerId) {
                    $response["MESSAGE"] = "CUSTOMER_CREATE_FAILED";
                    $response["SUB_MESSAGE"] = "Failed to create customer record.";
                    return $response;
                }

                // Auto-create Sundry Debtor Ledger for new direct booking customer
                $ledgerArr = array(
                    "LEDGER_NAME" => isset($arr["FULL_NAME"]) ? $arr["FULL_NAME"] : ("Guest " . $customerId),
                    "PHONE_NO" => isset($arr["MOBILE_NUMBER"]) ? $arr["MOBILE_NUMBER"] : "",
                    "EMAIL" => isset($arr["EMAIL"]) ? $arr["EMAIL"] : "",
                    "CHILD_GROUP_ID" => 26, // Sundry Debtors
                    "CREATE_ON" => time(),
                    "CREATE_BY" => $this->userId,
                    "IS_ACTIVE" => 1
                );
                $dbLedger = new DbCompanySave($this->database);
                $ledgerId = $dbLedger->set_table("LEDGER_MASTER")->set_columns($ledgerArr)->insert();
                if ($ledgerId) {
                    $dbUpdate = new DbCompanySave($this->database);
                    $dbUpdate->set_table("CUSTOMERS")->set_columns(["LEDGER_ID" => $ledgerId])->update(["ID" => $customerId]);
                }
            }
        }

        $totalAmount = isset($arr["TOTAL_AMOUNT"]) ? floatval($arr["TOTAL_AMOUNT"]) : 0;
        if ($totalAmount <= 0) {
            $calculatedAmounts = $this->calculateRoomBookingAmountsFromInput($arr, $useEnteredTariff);
            $arr["STAY_NIGHTS"] = $calculatedAmounts["STAY_NIGHTS"];
            $arr["TAXABLE_AMOUNT"] = $calculatedAmounts["TAXABLE_AMOUNT"];
            $arr["TOTAL_TAX"] = $calculatedAmounts["TOTAL_TAX"];
            $arr["TOTAL_AMOUNT"] = $calculatedAmounts["TOTAL_AMOUNT"];
            if (!$useEnteredTariff && (!isset($arr["BASE_RATE"]) || floatval($arr["BASE_RATE"]) <= 0) && isset($arr["ROOM_ID"]) && intval($arr["ROOM_ID"]) > 0) {
                $roomRateRow = $dbLoader->select(array("BASE_RATE", "EXTRA_BED_CHARGE"), "HOTEL_ROOMS")
                        ->where(array("ID" => intval($arr["ROOM_ID"])))
                        ->fetchRow();
                if ($roomRateRow) {
                    $arr["BASE_RATE"] = isset($roomRateRow["BASE_RATE"]) ? floatval($roomRateRow["BASE_RATE"]) : 0;
                    if (!isset($arr["EXTRA_BED_CHARGE"]) || floatval($arr["EXTRA_BED_CHARGE"]) <= 0) {
                        $arr["EXTRA_BED_CHARGE"] = isset($roomRateRow["EXTRA_BED_CHARGE"]) ? floatval($roomRateRow["EXTRA_BED_CHARGE"]) : 0;
                    }
                }
            }
            $totalAmount = floatval($arr["TOTAL_AMOUNT"]);
        }
        $balanceAmount = max($totalAmount - $advancePaid, 0);
        $paymentStatus = ($balanceAmount <= 0 && $totalAmount > 0) ? "Paid" : (($advancePaid > 0) ? "Partial" : "Unpaid");

        // Generate unique booking code
        $bookingCode = "BK" . time() . rand(1000, 9999);

        $bookingData = array(
            "BOOKING_CODE" => $bookingCode,
            "CUSTOMER_ID" => $customerId,
            "CUSTOMER_NAME" => $arr["FULL_NAME"],
            "BOOKING_TYPE" => "Individual", // Direct walk-in
            "BOOKING_SOURCE" => "MobileApp", // Or "Direct", "Website" based on your source
            "SOURCE_REFERENCE" => NULL, // No reference for walk-in
            "CHECK_IN_DATE" => $arr["CHECK_IN_DATE"],
            "CHECK_OUT_DATE" => $arr["CHECK_OUT_DATE"],
            "STATUS" => "CheckedIn", // Direct check-in instantly
            "TOTAL_AMOUNT" => $totalAmount,
            "ADVANCE_PAID" => $advancePaid,
            "BALANCE_AMOUNT" => $balanceAmount,
            "PAYMENT_STATUS" => $paymentStatus,
            "CREATED_AT" => time(),
            "UPDATED_AT" => time(),
        );

        $bookingId = $db->set_table("HOTEL_BOOKINGS")
                ->set_columns($bookingData)
                ->insert();

        if (!$bookingId) {
            $response["MESSAGE"] = "BOOKING_CREATE_FAILED";
            $response["SUB_MESSAGE"] = "Failed to create booking record.";
            return $response;
        }

        // Update primary customer to link them to the booking
        $db->set_table("CUSTOMERS")
                ->set_columns(["BOOKING_ID" => $bookingId])
                ->update(["ID" => $customerId]);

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
                $idProofPath = $targetPath;
            }
        }

        // ===== STEP 3: CREATE ROOM BOOKING IN HOTEL_BOOKING_ROOMS =====
        $roomBookingData = array(
            "ID_PROOF_PATH" => $idProofPath,
            "BOOKING_ID" => $bookingId,
            "ROOM_ID" => intval($arr["ROOM_ID"]),
            "CUSTOMER_ID" => $customerId,
            "CUSTOMER_NAME" => $arr["FULL_NAME"],
            "ROOM_NUMBER" => $arr["ROOM_NUMBER"],
            "ROOM_TYPE" => isset($arr["ROOM_TYPE"]) ? $arr["ROOM_TYPE"] : "",
            "BED_TYPE" => isset($arr["BED_TYPE"]) ? $arr["BED_TYPE"] : "",
            "CHECK_IN_DATE" => $arr["CHECK_IN_DATE"],
            "CHECK_OUT_DATE" => $arr["CHECK_OUT_DATE"],
            "CHECK_IN_TIME" => NULL, // Will be updated at actual check-in
            "CHECK_OUT_TIME" => NULL,
            "STAY_NIGHTS" => isset($arr["STAY_NIGHTS"]) ? intval($arr["STAY_NIGHTS"]) : 1,
            "BASE_RATE" => isset($arr["BASE_RATE"]) ? floatval($arr["BASE_RATE"]) : 0,
            "EXTRA_BED_CHARGE" => isset($arr["EXTRA_BED_CHARGE"]) ? floatval($arr["EXTRA_BED_CHARGE"]) : 0,
            "DISCOUNT_TYPE" => isset($arr["DISCOUNT_TYPE"]) ? $arr["DISCOUNT_TYPE"] : "Flat",
            "DISCOUNT_VALUE" => isset($arr["DISCOUNT_VALUE"]) ? floatval($arr["DISCOUNT_VALUE"]) : 0,
            "TAXABLE_AMOUNT" => isset($arr["TAXABLE_AMOUNT"]) ? floatval($arr["TAXABLE_AMOUNT"]) : 0,
            "TOTAL_TAX" => isset($arr["TOTAL_TAX"]) ? floatval($arr["TOTAL_TAX"]) : 0,
            "TOTAL_AMOUNT" => $totalAmount,
            "PAX" => isset($arr["PAX"]) ? intval($arr["PAX"]) : 1,
            "CHILDREN" => isset($arr["CHILDREN"]) ? intval($arr["CHILDREN"]) : 0,
            "EXTRA_BEDS" => isset($arr["EXTRA_BEDS"]) ? intval($arr["EXTRA_BEDS"]) : 0,
            "STATUS" => "Occupied",
            "CREATED_AT" => time(),
            "UPDATED_AT" => time(),
        );

        $roomBookingId = $db->set_table("HOTEL_BOOKING_ROOMS")
                ->set_columns($roomBookingData)
                ->insert();

        if (!$roomBookingId) {
            $response["MESSAGE"] = "ROOM_BOOKING_CREATE_FAILED";
            $response["SUB_MESSAGE"] = "Failed to create room booking record.";
            return $response;
        }

        $receiptIssue = null;
        if ($advancePaid > 0 && !$this->recordHotelAdvancePayment($bookingId, $customerId, $advancePaid, $arr, "Advance collected at direct booking", true, $receiptIssue)) {
            $response["MESSAGE"] = "ADVANCE_RECEIPT_FAILED";
            $response["SUB_MESSAGE"] = isset($receiptIssue["MESSAGE"]) ? $receiptIssue["MESSAGE"] : "The advance receipt could not be saved. Please retry check-in.";
            if ($receiptIssue) {
                unset($receiptIssue["MESSAGE"]);
                $response["RS"] = $receiptIssue;
            }
            return $response;
        }

        $this->materializeRoomBookingCharge($bookingId);

        $db->set_table("HOTEL_ROOMS")
                ->set_columns(array(
                    "STATUS" => "Occupied",
                    "UPDATED_AT" => time(),
                ))
                ->update(array(
                    "ID" => $roomId,
        ));

        $response["SUCCESS"] = 1;
        $response["MESSAGE"] = "TXN_SUCCESS";
        $response["SUB_MESSAGE"] = "Room booked successfully for walk-in customer!";
        $response["BOOKING_ID"] = $bookingId;
        $response["ROOM_BOOKING_ID"] = $roomBookingId;
        $response["CUSTOMER_ID"] = $customerId;
        $response["BOOKING_CODE"] = $bookingCode;

        $roomBookingDetails = $dbLoader->select(["*"], "HOTEL_BOOKING_ROOMS")
                ->where(["ID" => $roomBookingId])
                ->fetchRow();

        $response["RS"] = $roomBookingDetails ? $roomBookingDetails : [];

        return $response;
    }

    public function datewise() {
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

        if ($isAuth && !$this->requireHotelPermission(UserSettings::HOTEL_ADVANCE_BOOKINGS, "read"))
            return;

        if ($isAuth) {
            $jsonData = file_get_contents("php://input");
            $arr = json_decode($jsonData, true);

            $limit = isset($arr["length"]) ? max(1, (int) $arr["length"]) : 25;
            $offset = isset($arr["start"]) ? max(0, (int) $arr["start"]) : 0;
            $searchValue = isset($arr["search"]["value"]) ? trim($arr["search"]["value"]) : "";

            $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : "";
            $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : "";

            $filters = [];
            $params = [];

            // 🔍 Search
            if (!empty($searchValue)) {
                $filters[] = "(CUSTOMER_NAME LIKE ? OR BOOKING_CODE LIKE ?)";
                $params[] = "$searchValue%";
                $params[] = "$searchValue%";
            }

            // 📅 Date Filter
            if (!empty($fromDate) && !empty($toDate)) {
                $filters[] = "(DATE(CHECK_IN_DATE) BETWEEN ? AND ?)";
                $params[] = $fromDate;
                $params[] = $toDate;
            } elseif (!empty($fromDate)) {
                $filters[] = "DATE(CHECK_IN_DATE) >= ?";
                $params[] = $fromDate;
            } elseif (!empty($toDate)) {
                $filters[] = "DATE(CHECK_IN_DATE) <= ?";
                $params[] = $toDate;
            }

            $whereClause = implode(" AND ", $filters);

            // 🔢 COUNT
            $db1 = new DbCompanyLoader($this->database);
            $query = $db1->select(["COUNT(ID) AS TOTAL"], "HOTEL_BOOKINGS");

            if (!empty($whereClause)) {
                $query->filter($whereClause, $params);
            }

            $count = $query->fetchRow();

            // 📋 DATA
            $db2 = new DbCompanyLoader($this->database);
            $queryData = $db2->select(["*"], "HOTEL_BOOKINGS");

            if (!empty($whereClause)) {
                $queryData->filter($whereClause, $params);
            }

            $rows = $queryData->order("ID", "DESC")
                    ->limit($limit)
                    ->offset($offset)
                    ->fetchAll();

            $response = array(
                "draw" => isset($arr["draw"]) ? (int) $arr["draw"] : 1,
                "recordsTotal" => $count["TOTAL"],
                "recordsFiltered" => $count["TOTAL"],
                "data" => $rows
            );
        }

        echo json_encode($response);
    }

    public function lists() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $db = $this->openBookingReadDatabase(__FUNCTION__, UserSettings::HOTEL_ADVANCE_BOOKINGS, $response);
        if ($db === null)
            return;

        $rows = $db->select([" * "], "HOTEL_BOOKINGS")->where(["IS_ACTIVE" => 1])->fetchAll();
        if ($rows === null) {
            $this->sendBookingReadFailure(__FUNCTION__, $response);
            return;
        }
        if ($rows) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        }
        echo json_encode($response);
    }

    /**
     * Retrieves a single booking by its ID.
     * @param int $id The ID of the booking.
     */
    public function invoice_register() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "draw" => 1,
            "recordsTotal" => 0,
            "recordsFiltered" => 0,
            "data" => array(),
            "SUMMARY" => array(
                "invoice_count" => 0,
                "invoice_total" => 0,
                "collection_total" => 0,
                "balance_total" => 0,
                "refund_total" => 0
            )
        );

        if (!$isAuth) {
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_INVOICE_REGISTER, "read")) return;

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        if (!is_array($arr)) {
            $arr = array();
        }

        $draw = isset($arr["draw"]) ? intval($arr["draw"]) : 1;
        $limit = isset($arr["length"]) ? max(1, intval($arr["length"])) : 25;
        $offset = isset($arr["start"]) ? max(0, intval($arr["start"])) : 0;
        $searchValue = isset($arr["search"]["value"]) ? trim($arr["search"]["value"]) : "";
        $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : "";
        $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : "";

        if ($fromDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = "";
        }
        if ($toDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = "";
        }

        $where = array("vm.VCH_TYPE = ?", "vm.IS_ACTIVE = ?", "vm.LEAD_ID < ?");
        $params = array("SALE", 1, 0);

        if ($searchValue !== "") {
            $where[] = "(vm.VCH_NO LIKE ? OR b.BOOKING_CODE LIKE ? OR b.CUSTOMER_NAME LIKE ? OR c.FULL_NAME LIKE ? OR c.MOBILE_NUMBER LIKE ?)";
            $searchLike = "%" . $searchValue . "%";
            $params[] = $searchLike;
            $params[] = $searchLike;
            $params[] = $searchLike;
            $params[] = $searchLike;
            $params[] = $searchLike;
        }

        $dateExpr = "COALESCE(NULLIF(NULLIF(b.INVOICE_DATE,''),'0'), DATE(FROM_UNIXTIME(CASE WHEN vm.LONGDATE > 9999999999 THEN vm.LONGDATE / 1000 ELSE vm.LONGDATE END)))";
        if ($fromDate !== "" && $toDate !== "") {
            $where[] = $dateExpr . " BETWEEN ? AND ?";
            $params[] = $fromDate;
            $params[] = $toDate;
        } else if ($fromDate !== "") {
            $where[] = $dateExpr . " >= ?";
            $params[] = $fromDate;
        } else if ($toDate !== "") {
            $where[] = $dateExpr . " <= ?";
            $params[] = $toDate;
        }

        $whereSql = implode(" AND ", $where);
        $baseSql = " FROM INV_VOUCHER_MASTER vm
            INNER JOIN HOTEL_BOOKINGS b ON vm.LEAD_ID = -b.ID
            LEFT JOIN CUSTOMERS c ON b.CUSTOMER_ID = c.ID
            LEFT JOIN (
                SELECT BOOKING_ID, GROUP_CONCAT(DISTINCT ROOM_NUMBER ORDER BY ROOM_NUMBER SEPARATOR ', ') AS ROOM_NUMBERS
                FROM HOTEL_BOOKING_ROOMS
                GROUP BY BOOKING_ID
            ) br ON br.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID,
                       SUM(CASE WHEN AMOUNT > 0 THEN AMOUNT ELSE 0 END) AS RECEIVED_TOTAL,
                       SUM(CASE WHEN AMOUNT < 0 THEN ABS(AMOUNT) ELSE 0 END) AS REFUND_TOTAL,
                       SUM(AMOUNT) AS NET_TOTAL
                FROM HOTEL_FOLIO_PAYMENTS
                WHERE IS_VOID = 0
                GROUP BY BOOKING_ID
            ) fp ON fp.BOOKING_ID = b.ID
            WHERE " . $whereSql;

        $db = new DbCompanyLoader($this->database);

        $countStmt = $db->prepare("SELECT COUNT(vm.ID) AS TOTAL " . $baseSql);
        $countStmt->execute($params);
        $countRow = $countStmt->fetch(PDO::FETCH_ASSOC);
        $recordsFiltered = $countRow ? intval($countRow["TOTAL"]) : 0;

        $totalStmt = $db->prepare("SELECT COUNT(ID) AS TOTAL FROM INV_VOUCHER_MASTER WHERE VCH_TYPE = ? AND IS_ACTIVE = ? AND LEAD_ID < ?");
        $totalStmt->execute(array("SALE", 1, 0));
        $totalRow = $totalStmt->fetch(PDO::FETCH_ASSOC);
        $recordsTotal = $totalRow ? intval($totalRow["TOTAL"]) : 0;

        $summaryStmt = $db->prepare("SELECT
                COUNT(vm.ID) AS INVOICE_COUNT,
                SUM(CASE WHEN COALESCE(vm.GRAND_TOTAL,0) > 0 THEN vm.GRAND_TOTAL ELSE vm.TOTAL_AMOUNT END) AS INVOICE_TOTAL,
                SUM(COALESCE(fp.RECEIVED_TOTAL,0)) AS COLLECTION_TOTAL,
                SUM(COALESCE(fp.REFUND_TOTAL,0)) AS REFUND_TOTAL,
                SUM(GREATEST((CASE WHEN COALESCE(vm.GRAND_TOTAL,0) > 0 THEN vm.GRAND_TOTAL ELSE vm.TOTAL_AMOUNT END) - COALESCE(fp.NET_TOTAL,0), 0)) AS BALANCE_TOTAL
            " . $baseSql);
        $summaryStmt->execute($params);
        $summaryRow = $summaryStmt->fetch(PDO::FETCH_ASSOC);

        $dataSql = "SELECT
                vm.ID AS SALE_VOUCHER_ID,
                vm.VCH_NO,
                vm.LONGDATE,
                " . $dateExpr . " AS INVOICE_DATE,
                CASE WHEN COALESCE(vm.GRAND_TOTAL,0) > 0 THEN vm.GRAND_TOTAL ELSE vm.TOTAL_AMOUNT END AS INVOICE_TOTAL,
                b.ID AS BOOKING_ID,
                b.BOOKING_CODE,
                b.STATUS AS BOOKING_STATUS,
                b.CHECK_IN_DATE,
                b.CHECK_OUT_DATE,
                COALESCE(b.CUSTOMER_NAME, c.FULL_NAME, vm.BUYER_NAME) AS CUSTOMER_NAME,
                COALESCE(c.MOBILE_NUMBER, vm.BUYER_PHONE_NO) AS MOBILE_NUMBER,
                COALESCE(br.ROOM_NUMBERS, '') AS ROOM_NUMBERS,
                COALESCE(fp.RECEIVED_TOTAL, 0) AS COLLECTION_TOTAL,
                COALESCE(fp.REFUND_TOTAL, 0) AS REFUND_TOTAL,
                COALESCE(fp.NET_TOTAL, 0) AS NET_COLLECTION,
                GREATEST((CASE WHEN COALESCE(vm.GRAND_TOTAL,0) > 0 THEN vm.GRAND_TOTAL ELSE vm.TOTAL_AMOUNT END) - COALESCE(fp.NET_TOTAL,0), 0) AS BALANCE_AMOUNT
            " . $baseSql . " ORDER BY vm.ID DESC LIMIT " . intval($limit) . " OFFSET " . intval($offset);
        $dataStmt = $db->prepare($dataSql);
        $dataStmt->execute($params);
        $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

        $response = array(
            "draw" => $draw,
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data" => $rows ? $rows : array(),
            "SUMMARY" => array(
                "invoice_count" => $summaryRow ? intval($summaryRow["INVOICE_COUNT"]) : 0,
                "invoice_total" => $summaryRow ? floatval($summaryRow["INVOICE_TOTAL"]) : 0,
                "collection_total" => $summaryRow ? floatval($summaryRow["COLLECTION_TOTAL"]) : 0,
                "balance_total" => $summaryRow ? floatval($summaryRow["BALANCE_TOTAL"]) : 0,
                "refund_total" => $summaryRow ? floatval($summaryRow["REFUND_TOTAL"]) : 0
            )
        );

        echo json_encode($response);
    }

    public function source_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "RS" => array(),
            "SUMMARY" => array(
                "source_count" => 0,
                "booking_count" => 0,
                "expected_value" => 0,
                "posted_revenue" => 0,
                "invoiced_revenue" => 0,
                "collection_total" => 0,
                "balance_total" => 0,
                "cancelled_count" => 0,
                "no_show_count" => 0
            )
        );

        if (!$isAuth) {
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_SOURCE_REPORT, "read")) return;

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        if (!is_array($arr)) {
            $arr = array();
        }

        $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : "";
        $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : "";

        if ($fromDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = "";
        }
        if ($toDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = "";
        }

        $where = array("b.IS_ACTIVE != ?");
        $params = array(0);

        if ($fromDate !== "" && $toDate !== "") {
            $where[] = "b.CHECK_IN_DATE BETWEEN ? AND ?";
            $params[] = $fromDate;
            $params[] = $toDate;
        } else if ($fromDate !== "") {
            $where[] = "b.CHECK_IN_DATE >= ?";
            $params[] = $fromDate;
        } else if ($toDate !== "") {
            $where[] = "b.CHECK_IN_DATE <= ?";
            $params[] = $toDate;
        }

        $whereSql = implode(" AND ", $where);
        $sql = "SELECT
                COALESCE(NULLIF(TRIM(b.BOOKING_SOURCE), ''), 'Walk-in') AS BOOKING_SOURCE,
                COUNT(b.ID) AS BOOKING_COUNT,
                SUM(CASE WHEN b.STATUS IN ('Pending','Confirmed','Reserved','Booked','') THEN 1 ELSE 0 END) AS OPEN_COUNT,
                SUM(CASE WHEN b.STATUS IN ('CheckedIn','Occupied') THEN 1 ELSE 0 END) AS INHOUSE_COUNT,
                SUM(CASE WHEN b.STATUS = 'CheckedOut' THEN 1 ELSE 0 END) AS CHECKEDOUT_COUNT,
                SUM(CASE WHEN b.STATUS = 'Cancelled' THEN 1 ELSE 0 END) AS CANCELLED_COUNT,
                SUM(CASE WHEN b.STATUS = 'NoShow' THEN 1 ELSE 0 END) AS NO_SHOW_COUNT,
                SUM(GREATEST(COALESCE(b.TOTAL_AMOUNT,0), COALESCE(rt.ROOM_TOTAL,0), COALESCE(fc.POSTED_TOTAL,0))) AS EXPECTED_VALUE,
                SUM(COALESCE(fc.POSTED_TOTAL, 0)) AS POSTED_REVENUE,
                SUM(COALESCE(inv.INVOICE_TOTAL, 0)) AS INVOICED_REVENUE,
                SUM(COALESCE(fp.RECEIVED_TOTAL, 0)) AS COLLECTION_TOTAL,
                SUM(COALESCE(fp.REFUND_TOTAL, 0)) AS REFUND_TOTAL,
                SUM(COALESCE(fp.NET_TOTAL, 0)) AS NET_COLLECTION,
                SUM(GREATEST(GREATEST(COALESCE(b.TOTAL_AMOUNT,0), COALESCE(rt.ROOM_TOTAL,0), COALESCE(fc.POSTED_TOTAL,0)) - COALESCE(fp.NET_TOTAL,0), 0)) AS BALANCE_TOTAL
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
                WHERE IS_VOID = 0
                GROUP BY BOOKING_ID
            ) fc ON fc.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT ABS(LEAD_ID) AS BOOKING_ID, SUM(CASE WHEN COALESCE(GRAND_TOTAL,0) > 0 THEN GRAND_TOTAL ELSE TOTAL_AMOUNT END) AS INVOICE_TOTAL
                FROM INV_VOUCHER_MASTER
                WHERE VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 AND LEAD_ID < 0
                GROUP BY LEAD_ID
            ) inv ON inv.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID,
                       SUM(CASE WHEN AMOUNT > 0 THEN AMOUNT ELSE 0 END) AS RECEIVED_TOTAL,
                       SUM(CASE WHEN AMOUNT < 0 THEN ABS(AMOUNT) ELSE 0 END) AS REFUND_TOTAL,
                       SUM(AMOUNT) AS NET_TOTAL
                FROM HOTEL_FOLIO_PAYMENTS
                WHERE IS_VOID = 0
                GROUP BY BOOKING_ID
            ) fp ON fp.BOOKING_ID = b.ID
            WHERE " . $whereSql . "
            GROUP BY COALESCE(NULLIF(TRIM(b.BOOKING_SOURCE), ''), 'Walk-in')
            ORDER BY BOOKING_COUNT DESC, EXPECTED_VALUE DESC";

        $db = new DbCompanyLoader($this->database);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            $rows = array();
        }

        $summary = $response["SUMMARY"];
        $summary["source_count"] = count($rows);
        foreach ($rows as $idx => $row) {
            $bookingCount = isset($row["BOOKING_COUNT"]) ? intval($row["BOOKING_COUNT"]) : 0;
            $cancelledCount = isset($row["CANCELLED_COUNT"]) ? intval($row["CANCELLED_COUNT"]) : 0;
            $noShowCount = isset($row["NO_SHOW_COUNT"]) ? intval($row["NO_SHOW_COUNT"]) : 0;
            $badCount = $cancelledCount + $noShowCount;
            $rows[$idx]["CANCEL_RATE"] = $bookingCount > 0 ? round(($badCount / $bookingCount) * 100, 2) : 0;
            $rows[$idx]["CONVERSION_RATE"] = $bookingCount > 0 ? round((intval($row["CHECKEDOUT_COUNT"]) / $bookingCount) * 100, 2) : 0;

            $summary["booking_count"] += $bookingCount;
            $summary["expected_value"] += isset($row["EXPECTED_VALUE"]) ? floatval($row["EXPECTED_VALUE"]) : 0;
            $summary["posted_revenue"] += isset($row["POSTED_REVENUE"]) ? floatval($row["POSTED_REVENUE"]) : 0;
            $summary["invoiced_revenue"] += isset($row["INVOICED_REVENUE"]) ? floatval($row["INVOICED_REVENUE"]) : 0;
            $summary["collection_total"] += isset($row["NET_COLLECTION"]) ? floatval($row["NET_COLLECTION"]) : 0;
            $summary["balance_total"] += isset($row["BALANCE_TOTAL"]) ? floatval($row["BALANCE_TOTAL"]) : 0;
            $summary["cancelled_count"] += $cancelledCount;
            $summary["no_show_count"] += $noShowCount;
        }

        $response["SUCCESS"] = 1;
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        echo json_encode($response);
    }

    public function collection_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "RS" => array(),
            "MODE_SUMMARY" => array(),
            "SUMMARY" => array(
                "payment_count" => 0,
                "received_total" => 0,
                "refund_total" => 0,
                "net_total" => 0,
                "cash_total" => 0,
                "bank_total" => 0
            )
        );

        if (!$isAuth || empty($this->database)) {
            $response["MASSAGE"] = "UNAUTHORIZED";
            $response["MESSAGE"] = "Authentication required.";
            echo json_encode($response);
            return;
        }

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        if (!is_array($arr) || empty($arr)) {
            $arr = array_merge($_GET, $_POST);
        }

        $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : (isset($arr["START_DATE"]) ? trim($arr["START_DATE"]) : date('Y-m-d'));
        $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : (isset($arr["END_DATE"]) ? trim($arr["END_DATE"]) : $fromDate);
        $mode = isset($arr["payment_mode"]) ? strtoupper(trim($arr["payment_mode"])) : (isset($arr["PAYMENT_MODE"]) ? strtoupper(trim($arr["PAYMENT_MODE"])) : "");

        if ($fromDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = date('Y-m-d');
        }
        if ($toDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = $fromDate;
        }

        $paymentDateExpr = "CASE
                WHEN CAST(p.PAYMENT_DATE AS CHAR) REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' THEN CAST(p.PAYMENT_DATE AS CHAR)
                WHEN CAST(p.PAYMENT_DATE AS CHAR) REGEXP '^[0-9]{13}$' THEN DATE(FROM_UNIXTIME(p.PAYMENT_DATE / 1000))
                WHEN CAST(p.PAYMENT_DATE AS CHAR) REGEXP '^[0-9]{10}$' THEN DATE(FROM_UNIXTIME(p.PAYMENT_DATE))
                WHEN CAST(p.PAYMENT_DATE AS CHAR) REGEXP '^[0-9]{8}$' THEN STR_TO_DATE(CAST(p.PAYMENT_DATE AS CHAR), '%Y%m%d')
                ELSE DATE(FROM_UNIXTIME(CASE WHEN p.CREATE_ON > 9999999999 THEN p.CREATE_ON / 1000 ELSE p.CREATE_ON END))
            END";

        $where = array("p.IS_VOID = 0", $paymentDateExpr . " BETWEEN ? AND ?");
        $params = array($fromDate, $toDate);
        if ($mode !== "") {
            $where[] = "UPPER(COALESCE(p.PAYMENT_MODE, 'OTHER')) = ?";
            $params[] = $mode;
        }
        $whereSql = implode(" AND ", $where);

        $db = new DbCompanyLoader($this->database);

        $modeSql = "SELECT
                UPPER(COALESCE(NULLIF(TRIM(p.PAYMENT_MODE), ''), 'OTHER')) AS PAYMENT_MODE,
                COUNT(p.ID) AS PAYMENT_COUNT,
                SUM(CASE WHEN p.AMOUNT > 0 THEN p.AMOUNT ELSE 0 END) AS RECEIVED_TOTAL,
                SUM(CASE WHEN p.AMOUNT < 0 THEN ABS(p.AMOUNT) ELSE 0 END) AS REFUND_TOTAL,
                SUM(p.AMOUNT) AS NET_TOTAL
            FROM HOTEL_FOLIO_PAYMENTS p
            WHERE " . $whereSql . "
            GROUP BY UPPER(COALESCE(NULLIF(TRIM(p.PAYMENT_MODE), ''), 'OTHER'))
            ORDER BY NET_TOTAL DESC";
        $modeStmt = $db->prepare($modeSql);
        $modeStmt->execute($params);
        $modeRows = $modeStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$modeRows) {
            $modeRows = array();
        }

        $dataSql = "SELECT
                p.ID,
                p.BOOKING_ID,
                " . $paymentDateExpr . " AS PAYMENT_DATE_DISPLAY,
                UPPER(COALESCE(NULLIF(TRIM(p.PAYMENT_MODE), ''), 'OTHER')) AS PAYMENT_MODE,
                p.AMOUNT,
                p.REFERENCE_NO,
                p.NOTES,
                p.CREATED_BY,
                p.CREATE_ON,
                b.BOOKING_CODE,
                b.STATUS AS BOOKING_STATUS,
                COALESCE(c.FULL_NAME, b.CUSTOMER_NAME, 'Direct') AS CUSTOMER_NAME,
                COALESCE(c.MOBILE_NUMBER, '') AS MOBILE_NUMBER,
                COALESCE(br.ROOM_NUMBERS, '') AS ROOM_NUMBERS
            FROM HOTEL_FOLIO_PAYMENTS p
            LEFT JOIN HOTEL_BOOKINGS b ON b.ID = p.BOOKING_ID
            LEFT JOIN CUSTOMERS c ON c.ID = b.CUSTOMER_ID
            LEFT JOIN (
                SELECT hbr.BOOKING_ID, GROUP_CONCAT(DISTINCT hr.ROOM_NUMBER ORDER BY hr.ROOM_NUMBER SEPARATOR ', ') AS ROOM_NUMBERS
                FROM HOTEL_BOOKING_ROOMS hbr
                LEFT JOIN HOTEL_ROOMS hr ON hr.ID = hbr.ROOM_ID
                WHERE hbr.STATUS != 'Cancelled'
                GROUP BY hbr.BOOKING_ID
            ) br ON br.BOOKING_ID = p.BOOKING_ID
            WHERE " . $whereSql . "
            ORDER BY PAYMENT_DATE_DISPLAY DESC, p.ID DESC";
        $dataStmt = $db->prepare($dataSql);
        $dataStmt->execute($params);
        $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            $rows = array();
        }

        $summary = $response["SUMMARY"];
        foreach ($modeRows as $modeRow) {
            $modeName = isset($modeRow["PAYMENT_MODE"]) ? strtoupper($modeRow["PAYMENT_MODE"]) : "OTHER";
            $netTotal = isset($modeRow["NET_TOTAL"]) ? floatval($modeRow["NET_TOTAL"]) : 0;
            $receivedTotal = isset($modeRow["RECEIVED_TOTAL"]) ? floatval($modeRow["RECEIVED_TOTAL"]) : 0;
            $refundTotal = isset($modeRow["REFUND_TOTAL"]) ? floatval($modeRow["REFUND_TOTAL"]) : 0;
            $summary["payment_count"] += isset($modeRow["PAYMENT_COUNT"]) ? intval($modeRow["PAYMENT_COUNT"]) : 0;
            $summary["received_total"] += $receivedTotal;
            $summary["refund_total"] += $refundTotal;
            $summary["net_total"] += $netTotal;
            if ($modeName === "CASH" || $modeName === "REFUND_CASH") {
                $summary["cash_total"] += $netTotal;
            } else {
                $summary["bank_total"] += $netTotal;
            }
        }

        $response["SUCCESS"] = 1;
        $response["RS"] = $rows;
        $response["MODE_SUMMARY"] = $modeRows;
        $response["SUMMARY"] = $summary;
        echo json_encode($response);
    }

    public function cancellation_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "RS" => array(),
            "REASON_SUMMARY" => array(),
            "SUMMARY" => array(
                "total_count" => 0,
                "cancelled_count" => 0,
                "no_show_count" => 0,
                "expected_value" => 0,
                "net_collection" => 0,
                "lost_value" => 0,
                "no_show_charge_total" => 0
            )
        );

        if (!$isAuth || empty($this->database)) {
            $response["MASSAGE"] = "UNAUTHORIZED";
            $response["MESSAGE"] = "Authentication required.";
            echo json_encode($response);
            return;
        }

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        if (!is_array($arr) || empty($arr)) {
            $arr = array_merge($_GET, $_POST);
        }

        $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : (isset($arr["START_DATE"]) ? trim($arr["START_DATE"]) : "");
        $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : (isset($arr["END_DATE"]) ? trim($arr["END_DATE"]) : "");
        $status = isset($arr["status"]) ? trim($arr["status"]) : (isset($arr["STATUS"]) ? trim($arr["STATUS"]) : "");

        if ($fromDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = "";
        }
        if ($toDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = "";
        }
        if (!in_array($status, array("", "Cancelled", "NoShow"))) {
            $status = "";
        }

        $eventDateExpr = "DATE(FROM_UNIXTIME(CASE WHEN COALESCE(NULLIF(b.UPDATED_AT,0), b.CREATED_AT) > 9999999999 THEN COALESCE(NULLIF(b.UPDATED_AT,0), b.CREATED_AT) / 1000 ELSE COALESCE(NULLIF(b.UPDATED_AT,0), b.CREATED_AT) END))";
        $eventTypeExpr = "CASE WHEN b.STATUS = 'NoShow' OR b.CANCEL_REASON LIKE '%No-Show At:%' THEN 'NoShow' ELSE 'Cancelled' END";

        $where = array("(b.STATUS IN ('Cancelled','NoShow') OR b.IS_ACTIVE = -1 OR (b.CANCEL_REASON IS NOT NULL AND TRIM(b.CANCEL_REASON) != ''))");
        $params = array();
        if ($status !== "") {
            if ($status === "NoShow") {
                $where[] = "(" . $eventTypeExpr . ") = ?";
            } else {
                $where[] = "(" . $eventTypeExpr . ") = ?";
            }
            $params[] = $status;
        }
        if ($fromDate !== "" && $toDate !== "") {
            $where[] = $eventDateExpr . " BETWEEN ? AND ?";
            $params[] = $fromDate;
            $params[] = $toDate;
        } else if ($fromDate !== "") {
            $where[] = $eventDateExpr . " >= ?";
            $params[] = $fromDate;
        } else if ($toDate !== "") {
            $where[] = $eventDateExpr . " <= ?";
            $params[] = $toDate;
        }

        $whereSql = implode(" AND ", $where);
        $sql = "SELECT
                b.ID,
                b.BOOKING_CODE,
                b.STATUS,
                b.IS_ACTIVE,
                b.CUSTOMER_NAME,
                b.CHECK_IN_DATE,
                b.CHECK_OUT_DATE,
                b.BOOKING_SOURCE,
                b.CANCEL_REASON,
                b.CANCELLED_BY,
                " . $eventDateExpr . " AS EVENT_DATE,
                " . $eventTypeExpr . " AS EVENT_TYPE,
                COALESCE(u.NAME, '') AS CANCELLED_BY_NAME,
                COALESCE(c.MOBILE_NUMBER, '') AS MOBILE_NUMBER,
                COALESCE(br.ROOM_NUMBERS, '') AS ROOM_NUMBERS,
                GREATEST(COALESCE(b.TOTAL_AMOUNT,0), COALESCE(br.ROOM_TOTAL,0), COALESCE(fc.POSTED_TOTAL,0)) AS EXPECTED_VALUE,
                COALESCE(fp.NET_TOTAL,0) AS NET_COLLECTION,
                COALESCE(ns.NO_SHOW_CHARGE,0) AS NO_SHOW_CHARGE
            FROM HOTEL_BOOKINGS b
            LEFT JOIN USERS u ON u.ID = b.CANCELLED_BY
            LEFT JOIN CUSTOMERS c ON c.ID = b.CUSTOMER_ID
            LEFT JOIN (
                SELECT hbr.BOOKING_ID,
                       GROUP_CONCAT(DISTINCT hr.ROOM_NUMBER ORDER BY hr.ROOM_NUMBER SEPARATOR ', ') AS ROOM_NUMBERS,
                       SUM(CASE WHEN hbr.STATUS != 'Cancelled' THEN hbr.TOTAL_AMOUNT ELSE 0 END) AS ROOM_TOTAL
                FROM HOTEL_BOOKING_ROOMS hbr
                LEFT JOIN HOTEL_ROOMS hr ON hr.ID = hbr.ROOM_ID
                GROUP BY hbr.BOOKING_ID
            ) br ON br.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID, SUM(TOTAL_AMOUNT) AS POSTED_TOTAL
                FROM HOTEL_FOLIO_CHARGES
                WHERE IS_VOID = 0
                GROUP BY BOOKING_ID
            ) fc ON fc.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID, SUM(TOTAL_AMOUNT) AS NO_SHOW_CHARGE
                FROM HOTEL_FOLIO_CHARGES
                WHERE IS_VOID = 0 AND CHARGE_TYPE = 'NO_SHOW'
                GROUP BY BOOKING_ID
            ) ns ON ns.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID, SUM(AMOUNT) AS NET_TOTAL
                FROM HOTEL_FOLIO_PAYMENTS
                WHERE IS_VOID = 0
                GROUP BY BOOKING_ID
            ) fp ON fp.BOOKING_ID = b.ID
            WHERE " . $whereSql . "
            ORDER BY EVENT_DATE DESC, b.ID DESC";

        $db = new DbCompanyLoader($this->database);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            $rows = array();
        }

        $summary = $response["SUMMARY"];
        $reasonMap = array();
        foreach ($rows as $idx => $row) {
            $eventType = isset($row["EVENT_TYPE"]) ? $row["EVENT_TYPE"] : "Cancelled";
            $reason = $this->cleanCancelReason(isset($row["CANCEL_REASON"]) ? $row["CANCEL_REASON"] : "");
            if ($reason === "") {
                $reason = "Reason not recorded";
            }
            $expected = isset($row["EXPECTED_VALUE"]) ? floatval($row["EXPECTED_VALUE"]) : 0;
            $netCollection = isset($row["NET_COLLECTION"]) ? floatval($row["NET_COLLECTION"]) : 0;
            $noShowCharge = isset($row["NO_SHOW_CHARGE"]) ? floatval($row["NO_SHOW_CHARGE"]) : 0;
            $lostValue = $expected - $netCollection;
            if ($lostValue < 0) {
                $lostValue = 0;
            }

            $rows[$idx]["REASON_TEXT"] = $reason;
            $rows[$idx]["LOST_VALUE"] = $lostValue;

            $summary["total_count"] += 1;
            if ($eventType === "NoShow") {
                $summary["no_show_count"] += 1;
            } else {
                $summary["cancelled_count"] += 1;
            }
            $summary["expected_value"] += $expected;
            $summary["net_collection"] += $netCollection;
            $summary["lost_value"] += $lostValue;
            $summary["no_show_charge_total"] += $noShowCharge;

            $reasonKey = strtolower($reason);
            if (!isset($reasonMap[$reasonKey])) {
                $reasonMap[$reasonKey] = array(
                    "REASON_TEXT" => $reason,
                    "TOTAL_COUNT" => 0,
                    "CANCELLED_COUNT" => 0,
                    "NO_SHOW_COUNT" => 0,
                    "LOST_VALUE" => 0
                );
            }
            $reasonMap[$reasonKey]["TOTAL_COUNT"] += 1;
            if ($eventType === "NoShow") {
                $reasonMap[$reasonKey]["NO_SHOW_COUNT"] += 1;
            } else {
                $reasonMap[$reasonKey]["CANCELLED_COUNT"] += 1;
            }
            $reasonMap[$reasonKey]["LOST_VALUE"] += $lostValue;
        }

        $reasonRows = array_values($reasonMap);
        usort($reasonRows, function($a, $b) {
            if ($a["TOTAL_COUNT"] == $b["TOTAL_COUNT"]) {
                return ($a["LOST_VALUE"] < $b["LOST_VALUE"]) ? 1 : -1;
            }
            return ($a["TOTAL_COUNT"] < $b["TOTAL_COUNT"]) ? 1 : -1;
        });

        $response["SUCCESS"] = 1;
        $response["RS"] = $rows;
        $response["REASON_SUMMARY"] = $reasonRows;
        $response["SUMMARY"] = $summary;
        echo json_encode($response);
    }

    public function occupancy_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "RS" => array(),
            "ROOM_STATUS_SUMMARY" => array(),
            "SUMMARY" => array(
                "date_count" => 0,
                "total_rooms" => 0,
                "total_room_nights" => 0,
                "occupied_room_nights" => 0,
                "reserved_room_nights" => 0,
                "sold_room_nights" => 0,
                "available_room_nights" => 0,
                "occupancy_percent" => 0,
                "sold_percent" => 0,
                "expected_revenue" => 0,
                "adr" => 0,
                "revpar" => 0
            )
        );

        if (!$isAuth) {
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_OCCUPANCY_REPORT, "read")) return;

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        if (!is_array($arr)) {
            $arr = array();
        }

        $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : date('Y-m-d');
        $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : $fromDate;
        $roomType = isset($arr["room_type"]) ? trim($arr["room_type"]) : "";
        $category = isset($arr["category"]) ? trim($arr["category"]) : "";

        if ($fromDate === "" || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = date('Y-m-d');
        }
        if ($toDate === "" || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = $fromDate;
        }
        if (strtotime($toDate) < strtotime($fromDate)) {
            $tmpDate = $fromDate;
            $fromDate = $toDate;
            $toDate = $tmpDate;
        }

        $fromTs = strtotime($fromDate);
        $toTs = strtotime($toDate);
        $maxToTs = strtotime("+365 days", $fromTs);
        if ($toTs > $maxToTs) {
            $toTs = $maxToTs;
            $toDate = date("Y-m-d", $toTs);
        }

        $db = new DbCompanyLoader($this->database);
        $roomWhere = array("IS_ACTIVE = 1");
        $roomParams = array();
        if ($roomType !== "") {
            $roomWhere[] = "TYPE = ?";
            $roomParams[] = $roomType;
        }
        if ($category !== "") {
            $roomWhere[] = "CATEGORY = ?";
            $roomParams[] = $category;
        }

        $roomSql = "SELECT ID, ROOM_NUMBER, TYPE, CATEGORY, STATUS FROM HOTEL_ROOMS WHERE " . implode(" AND ", $roomWhere) . " ORDER BY ROOM_NUMBER";
        $roomStmt = $db->prepare($roomSql);
        $roomStmt->execute($roomParams);
        $rooms = $roomStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rooms) {
            $rooms = array();
        }

        $roomIds = array();
        $roomStatusSummary = array();
        foreach ($rooms as $room) {
            $roomId = isset($room["ID"]) ? intval($room["ID"]) : 0;
            if ($roomId > 0) {
                $roomIds[] = $roomId;
            }
            $statusName = isset($room["STATUS"]) && trim($room["STATUS"]) !== "" ? trim($room["STATUS"]) : "Unknown";
            if (!isset($roomStatusSummary[$statusName])) {
                $roomStatusSummary[$statusName] = 0;
            }
            $roomStatusSummary[$statusName] += 1;
        }

        $bookingRows = array();
        if (count($roomIds) > 0) {
            $placeholders = implode(",", array_fill(0, count($roomIds), "?"));
            $bookingParams = array_merge($roomIds, array($toDate, $fromDate, "Cancelled", "Cancelled", "NoShow"));
            $bookingSql = "SELECT
                    br.ID,
                    br.BOOKING_ID,
                    br.ROOM_ID,
                    br.CHECK_IN_DATE,
                    br.CHECK_OUT_DATE,
                    br.STATUS,
                    br.TOTAL_AMOUNT,
                    br.STAY_NIGHTS,
                    b.STATUS AS BOOKING_STATUS,
                    b.BOOKING_CODE,
                    b.CUSTOMER_NAME
                FROM HOTEL_BOOKING_ROOMS br
                LEFT JOIN HOTEL_BOOKINGS b ON b.ID = br.BOOKING_ID
                WHERE br.ROOM_ID IN (" . $placeholders . ")
                  AND br.CHECK_IN_DATE <= ?
                  AND br.CHECK_OUT_DATE >= ?
                  AND br.STATUS != ?
                  AND (b.STATUS IS NULL OR b.STATUS NOT IN (?, ?))
                ORDER BY br.CHECK_IN_DATE ASC, br.ID ASC";
            $bookingStmt = $db->prepare($bookingSql);
            $bookingStmt->execute($bookingParams);
            $bookingRows = $bookingStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$bookingRows) {
                $bookingRows = array();
            }
        }

        $rows = array();
        $summary = $response["SUMMARY"];
        $summary["total_rooms"] = count($rooms);

        $currentTs = $fromTs;
        while ($currentTs <= $toTs) {
            $date = date("Y-m-d", $currentTs);
            $occupiedRooms = array();
            $reservedRooms = array();
            $revenue = 0;

            foreach ($bookingRows as $bookingRow) {
                $roomId = isset($bookingRow["ROOM_ID"]) ? intval($bookingRow["ROOM_ID"]) : 0;
                if ($roomId <= 0) {
                    continue;
                }

                $checkIn = isset($bookingRow["CHECK_IN_DATE"]) ? substr((string) $bookingRow["CHECK_IN_DATE"], 0, 10) : "";
                $checkOut = isset($bookingRow["CHECK_OUT_DATE"]) ? substr((string) $bookingRow["CHECK_OUT_DATE"], 0, 10) : "";
                if ($checkIn === "" || $checkOut === "") {
                    continue;
                }

                $sameDayStay = ($checkIn === $checkOut);
                $isInRange = ($date >= $checkIn && ($date < $checkOut || ($sameDayStay && $date === $checkIn)));
                if (!$isInRange) {
                    continue;
                }

                $roomStatus = isset($bookingRow["STATUS"]) ? trim($bookingRow["STATUS"]) : "";
                $bookingStatus = isset($bookingRow["BOOKING_STATUS"]) ? trim($bookingRow["BOOKING_STATUS"]) : "";
                $effectiveStatus = $roomStatus !== "" ? $roomStatus : $bookingStatus;

                $amount = isset($bookingRow["TOTAL_AMOUNT"]) ? floatval($bookingRow["TOTAL_AMOUNT"]) : 0;
                $nights = isset($bookingRow["STAY_NIGHTS"]) ? intval($bookingRow["STAY_NIGHTS"]) : 0;
                if ($nights <= 0) {
                    $nightDiff = (strtotime($checkOut) - strtotime($checkIn)) / 86400;
                    $nights = $nightDiff > 0 ? intval($nightDiff) : 1;
                }
                $dailyAmount = $nights > 0 ? ($amount / $nights) : $amount;

                if (in_array($effectiveStatus, array("Occupied", "CheckedIn", "CheckedOut"))) {
                    if (!isset($occupiedRooms[$roomId])) {
                        $occupiedRooms[$roomId] = 1;
                        $revenue += $dailyAmount;
                    }
                } else {
                    if (!isset($occupiedRooms[$roomId]) && !isset($reservedRooms[$roomId])) {
                        $reservedRooms[$roomId] = 1;
                        $revenue += $dailyAmount;
                    }
                }
            }

            foreach ($occupiedRooms as $occupiedRoomId => $flag) {
                if (isset($reservedRooms[$occupiedRoomId])) {
                    unset($reservedRooms[$occupiedRoomId]);
                }
            }

            $totalRooms = count($rooms);
            $occupiedCount = count($occupiedRooms);
            $reservedCount = count($reservedRooms);
            $soldCount = $occupiedCount + $reservedCount;
            $availableCount = $totalRooms - $soldCount;
            if ($availableCount < 0) {
                $availableCount = 0;
            }

            $occupancyPercent = $totalRooms > 0 ? round(($occupiedCount / $totalRooms) * 100, 2) : 0;
            $soldPercent = $totalRooms > 0 ? round(($soldCount / $totalRooms) * 100, 2) : 0;
            $adr = $soldCount > 0 ? round($revenue / $soldCount, 2) : 0;
            $revpar = $totalRooms > 0 ? round($revenue / $totalRooms, 2) : 0;

            $rows[] = array(
                "REPORT_DATE" => $date,
                "TOTAL_ROOMS" => $totalRooms,
                "OCCUPIED_ROOMS" => $occupiedCount,
                "RESERVED_ROOMS" => $reservedCount,
                "SOLD_ROOMS" => $soldCount,
                "AVAILABLE_ROOMS" => $availableCount,
                "OCCUPANCY_PERCENT" => $occupancyPercent,
                "SOLD_PERCENT" => $soldPercent,
                "EXPECTED_REVENUE" => round($revenue, 2),
                "ADR" => $adr,
                "REVPAR" => $revpar
            );

            $summary["date_count"] += 1;
            $summary["total_room_nights"] += $totalRooms;
            $summary["occupied_room_nights"] += $occupiedCount;
            $summary["reserved_room_nights"] += $reservedCount;
            $summary["sold_room_nights"] += $soldCount;
            $summary["available_room_nights"] += $availableCount;
            $summary["expected_revenue"] += $revenue;

            $currentTs = strtotime("+1 day", $currentTs);
        }

        $summary["occupancy_percent"] = $summary["total_room_nights"] > 0 ? round(($summary["occupied_room_nights"] / $summary["total_room_nights"]) * 100, 2) : 0;
        $summary["sold_percent"] = $summary["total_room_nights"] > 0 ? round(($summary["sold_room_nights"] / $summary["total_room_nights"]) * 100, 2) : 0;
        $summary["expected_revenue"] = round($summary["expected_revenue"], 2);
        $summary["adr"] = $summary["sold_room_nights"] > 0 ? round($summary["expected_revenue"] / $summary["sold_room_nights"], 2) : 0;
        $summary["revpar"] = $summary["total_room_nights"] > 0 ? round($summary["expected_revenue"] / $summary["total_room_nights"], 2) : 0;

        $statusRows = array();
        foreach ($roomStatusSummary as $statusName => $count) {
            $statusRows[] = array("STATUS" => $statusName, "ROOM_COUNT" => $count);
        }

        $response["SUCCESS"] = 1;
        $response["RS"] = $rows;
        $response["ROOM_STATUS_SUMMARY"] = $statusRows;
        $response["SUMMARY"] = $summary;
        echo json_encode($response);
    }

    public function pending_payment_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "RS" => array(),
            "SUMMARY" => array(
                "booking_count" => 0,
                "due_count" => 0,
                "partial_count" => 0,
                "unpaid_count" => 0,
                "overpaid_count" => 0,
                "expected_total" => 0,
                "paid_total" => 0,
                "due_total" => 0,
                "overpaid_total" => 0
            )
        );

        if (!$isAuth) {
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_PENDING_PAYMENT_REPORT, "read")) return;

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        if (!is_array($arr)) {
            $arr = array();
        }

        $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : "";
        $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : "";
        $statusGroup = isset($arr["status_group"]) ? trim($arr["status_group"]) : "all";
        $balanceMode = isset($arr["balance_mode"]) ? trim($arr["balance_mode"]) : "due";

        if ($fromDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = "";
        }
        if ($toDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = "";
        }
        if (!in_array($statusGroup, array("all", "advance", "inhouse", "checkedout", "cancelled"))) {
            $statusGroup = "all";
        }
        if (!in_array($balanceMode, array("due", "all", "overpaid"))) {
            $balanceMode = "due";
        }

        $where = array("b.IS_ACTIVE != 0");
        $params = array();
        if ($fromDate !== "" && $toDate !== "") {
            $where[] = "b.CHECK_IN_DATE BETWEEN ? AND ?";
            $params[] = $fromDate;
            $params[] = $toDate;
        } else if ($fromDate !== "") {
            $where[] = "b.CHECK_IN_DATE >= ?";
            $params[] = $fromDate;
        } else if ($toDate !== "") {
            $where[] = "b.CHECK_IN_DATE <= ?";
            $params[] = $toDate;
        }

        if ($statusGroup === "advance") {
            $where[] = "b.STATUS IN ('Pending','Confirmed','Reserved','Booked','')";
        } else if ($statusGroup === "inhouse") {
            $where[] = "b.STATUS IN ('CheckedIn','Occupied')";
        } else if ($statusGroup === "checkedout") {
            $where[] = "b.STATUS = 'CheckedOut'";
        } else if ($statusGroup === "cancelled") {
            $where[] = "(b.STATUS IN ('Cancelled','NoShow') OR b.IS_ACTIVE = -1)";
        }

        $totalExpr = "GREATEST(COALESCE(b.TOTAL_AMOUNT,0), COALESCE(br.ROOM_TOTAL,0), COALESCE(fc.POSTED_TOTAL,0))";
        $paidExpr = "COALESCE(fp.NET_TOTAL,0)";
        $balanceExpr = "(" . $totalExpr . " - " . $paidExpr . ")";
        if ($balanceMode === "due") {
            $where[] = "GREATEST(" . $balanceExpr . ", 0) > 0";
        } else if ($balanceMode === "overpaid") {
            $where[] = "GREATEST(0 - " . $balanceExpr . ", 0) > 0";
        }
        $whereSql = implode(" AND ", $where);

        $sql = "SELECT
                b.ID,
                b.BOOKING_CODE,
                b.STATUS,
                b.CHECK_IN_DATE,
                b.CHECK_OUT_DATE,
                b.CUSTOMER_NAME,
                b.BOOKING_SOURCE,
                b.PAYMENT_STATUS,
                COALESCE(c.MOBILE_NUMBER, '') AS MOBILE_NUMBER,
                COALESCE(br.ROOM_NUMBERS, '') AS ROOM_NUMBERS,
                " . $totalExpr . " AS EXPECTED_AMOUNT,
                COALESCE(fp.RECEIVED_TOTAL,0) AS RECEIVED_AMOUNT,
                COALESCE(fp.REFUND_TOTAL,0) AS REFUND_AMOUNT,
                " . $paidExpr . " AS NET_PAID_AMOUNT,
                GREATEST(" . $balanceExpr . ", 0) AS BALANCE_AMOUNT,
                GREATEST(0 - " . $balanceExpr . ", 0) AS OVERPAID_AMOUNT,
                COALESCE(fc.POSTED_TOTAL,0) AS POSTED_REVENUE,
                COALESCE(inv.INVOICE_TOTAL,0) AS INVOICED_REVENUE
            FROM HOTEL_BOOKINGS b
            LEFT JOIN CUSTOMERS c ON c.ID = b.CUSTOMER_ID
            LEFT JOIN (
                SELECT hbr.BOOKING_ID,
                       GROUP_CONCAT(DISTINCT COALESCE(hr.ROOM_NUMBER, hbr.ROOM_NUMBER, hbr.ROOM_ID) ORDER BY COALESCE(hr.ROOM_NUMBER, hbr.ROOM_NUMBER, hbr.ROOM_ID) SEPARATOR ', ') AS ROOM_NUMBERS,
                       SUM(CASE WHEN hbr.STATUS != 'Cancelled' THEN hbr.TOTAL_AMOUNT ELSE 0 END) AS ROOM_TOTAL
                FROM HOTEL_BOOKING_ROOMS hbr
                LEFT JOIN HOTEL_ROOMS hr ON hr.ID = hbr.ROOM_ID
                GROUP BY hbr.BOOKING_ID
            ) br ON br.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID, SUM(TOTAL_AMOUNT) AS POSTED_TOTAL
                FROM HOTEL_FOLIO_CHARGES
                WHERE IS_VOID = 0
                GROUP BY BOOKING_ID
            ) fc ON fc.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT ABS(LEAD_ID) AS BOOKING_ID, SUM(CASE WHEN COALESCE(GRAND_TOTAL,0) > 0 THEN GRAND_TOTAL ELSE TOTAL_AMOUNT END) AS INVOICE_TOTAL
                FROM INV_VOUCHER_MASTER
                WHERE VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 AND LEAD_ID < 0
                GROUP BY LEAD_ID
            ) inv ON inv.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID,
                       SUM(CASE WHEN AMOUNT > 0 THEN AMOUNT ELSE 0 END) AS RECEIVED_TOTAL,
                       SUM(CASE WHEN AMOUNT < 0 THEN ABS(AMOUNT) ELSE 0 END) AS REFUND_TOTAL,
                       SUM(AMOUNT) AS NET_TOTAL
                FROM HOTEL_FOLIO_PAYMENTS
                WHERE IS_VOID = 0
                GROUP BY BOOKING_ID
            ) fp ON fp.BOOKING_ID = b.ID
            WHERE " . $whereSql . "
            ORDER BY BALANCE_AMOUNT DESC, b.CHECK_IN_DATE ASC, b.ID DESC";

        $db = new DbCompanyLoader($this->database);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            $rows = array();
        }

        $summary = $response["SUMMARY"];
        foreach ($rows as $idx => $row) {
            $expected = isset($row["EXPECTED_AMOUNT"]) ? floatval($row["EXPECTED_AMOUNT"]) : 0;
            $paid = isset($row["NET_PAID_AMOUNT"]) ? floatval($row["NET_PAID_AMOUNT"]) : 0;
            $balance = isset($row["BALANCE_AMOUNT"]) ? floatval($row["BALANCE_AMOUNT"]) : 0;
            $overpaid = isset($row["OVERPAID_AMOUNT"]) ? floatval($row["OVERPAID_AMOUNT"]) : 0;
            $paymentStatus = "Unpaid";
            if ($overpaid > 0) {
                $paymentStatus = "Overpaid";
            } else if ($balance <= 0 && $expected > 0) {
                $paymentStatus = "Paid";
            } else if ($paid > 0) {
                $paymentStatus = "Partial";
            }
            $rows[$idx]["REPORT_PAYMENT_STATUS"] = $paymentStatus;

            $summary["booking_count"] += 1;
            $summary["expected_total"] += $expected;
            $summary["paid_total"] += $paid;
            $summary["due_total"] += $balance;
            $summary["overpaid_total"] += $overpaid;
            if ($balance > 0) {
                $summary["due_count"] += 1;
            }
            if ($paymentStatus === "Partial") {
                $summary["partial_count"] += 1;
            } else if ($paymentStatus === "Unpaid") {
                $summary["unpaid_count"] += 1;
            } else if ($paymentStatus === "Overpaid") {
                $summary["overpaid_count"] += 1;
            }
        }

        $response["SUCCESS"] = 1;
        $response["RS"] = $rows;
        $response["SUMMARY"] = $summary;
        echo json_encode($response);
    }

    public function room_revenue_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "RS" => array(),
            "CATEGORY_SUMMARY" => array(),
            "SUMMARY" => array(
                "room_count" => 0,
                "date_count" => 0,
                "booking_count" => 0,
                "sold_room_nights" => 0,
                "occupied_room_nights" => 0,
                "reserved_room_nights" => 0,
                "room_revenue" => 0,
                "adr" => 0,
                "revpar" => 0,
                "sold_percent" => 0
            )
        );

        if (!$isAuth) {
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_ROOM_REVENUE_REPORT, "read")) return;

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        if (!is_array($arr)) {
            $arr = array();
        }

        $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : date('Y-m-d');
        $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : $fromDate;
        $roomType = isset($arr["room_type"]) ? trim($arr["room_type"]) : "";
        $category = isset($arr["category"]) ? trim($arr["category"]) : "";

        if ($fromDate === "" || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = date('Y-m-d');
        }
        if ($toDate === "" || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = $fromDate;
        }
        if (strtotime($toDate) < strtotime($fromDate)) {
            $tmpDate = $fromDate;
            $fromDate = $toDate;
            $toDate = $tmpDate;
        }

        $fromTs = strtotime($fromDate);
        $toTs = strtotime($toDate);
        $maxToTs = strtotime("+365 days", $fromTs);
        if ($toTs > $maxToTs) {
            $toTs = $maxToTs;
            $toDate = date("Y-m-d", $toTs);
        }
        $dateCount = intval(($toTs - $fromTs) / 86400) + 1;
        if ($dateCount <= 0) {
            $dateCount = 1;
        }

        $db = new DbCompanyLoader($this->database);
        $roomWhere = array("IS_ACTIVE = 1");
        $roomParams = array();
        if ($roomType !== "") {
            $roomWhere[] = "TYPE = ?";
            $roomParams[] = $roomType;
        }
        if ($category !== "") {
            $roomWhere[] = "CATEGORY = ?";
            $roomParams[] = $category;
        }

        $roomSql = "SELECT ID, ROOM_NUMBER, TYPE, CATEGORY, BASE_RATE, STATUS FROM HOTEL_ROOMS WHERE " . implode(" AND ", $roomWhere) . " ORDER BY ROOM_NUMBER";
        $roomStmt = $db->prepare($roomSql);
        $roomStmt->execute($roomParams);
        $rooms = $roomStmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rooms) {
            $rooms = array();
        }

        $roomMap = array();
        $roomIds = array();
        foreach ($rooms as $room) {
            $roomId = isset($room["ID"]) ? intval($room["ID"]) : 0;
            if ($roomId <= 0) {
                continue;
            }
            $roomIds[] = $roomId;
            $roomMap[$roomId] = array(
                "ROOM_ID" => $roomId,
                "ROOM_NUMBER" => isset($room["ROOM_NUMBER"]) ? $room["ROOM_NUMBER"] : "",
                "ROOM_TYPE" => isset($room["TYPE"]) ? $room["TYPE"] : "",
                "CATEGORY" => isset($room["CATEGORY"]) ? $room["CATEGORY"] : "",
                "BASE_RATE" => isset($room["BASE_RATE"]) ? floatval($room["BASE_RATE"]) : 0,
                "CURRENT_STATUS" => isset($room["STATUS"]) ? $room["STATUS"] : "",
                "BOOKING_IDS" => array(),
                "BOOKING_COUNT" => 0,
                "SOLD_ROOM_NIGHTS" => 0,
                "OCCUPIED_ROOM_NIGHTS" => 0,
                "RESERVED_ROOM_NIGHTS" => 0,
                "ROOM_REVENUE" => 0,
                "ADR" => 0,
                "REVPAR" => 0,
                "SOLD_PERCENT" => 0
            );
        }

        $bookingRows = array();
        if (count($roomIds) > 0) {
            $placeholders = implode(",", array_fill(0, count($roomIds), "?"));
            $bookingParams = array_merge($roomIds, array($toDate, $fromDate, "Cancelled", "Cancelled", "NoShow"));
            $bookingSql = "SELECT
                    br.ID,
                    br.BOOKING_ID,
                    br.ROOM_ID,
                    br.CHECK_IN_DATE,
                    br.CHECK_OUT_DATE,
                    br.STATUS,
                    br.TOTAL_AMOUNT,
                    br.STAY_NIGHTS,
                    b.STATUS AS BOOKING_STATUS
                FROM HOTEL_BOOKING_ROOMS br
                LEFT JOIN HOTEL_BOOKINGS b ON b.ID = br.BOOKING_ID
                WHERE br.ROOM_ID IN (" . $placeholders . ")
                  AND br.CHECK_IN_DATE <= ?
                  AND br.CHECK_OUT_DATE >= ?
                  AND br.STATUS != ?
                  AND (b.STATUS IS NULL OR b.STATUS NOT IN (?, ?))
                ORDER BY br.CHECK_IN_DATE ASC, br.ID ASC";
            $bookingStmt = $db->prepare($bookingSql);
            $bookingStmt->execute($bookingParams);
            $bookingRows = $bookingStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$bookingRows) {
                $bookingRows = array();
            }
        }

        foreach ($bookingRows as $bookingRow) {
            $roomId = isset($bookingRow["ROOM_ID"]) ? intval($bookingRow["ROOM_ID"]) : 0;
            if ($roomId <= 0 || !isset($roomMap[$roomId])) {
                continue;
            }
            $checkIn = isset($bookingRow["CHECK_IN_DATE"]) ? substr((string) $bookingRow["CHECK_IN_DATE"], 0, 10) : "";
            $checkOut = isset($bookingRow["CHECK_OUT_DATE"]) ? substr((string) $bookingRow["CHECK_OUT_DATE"], 0, 10) : "";
            if ($checkIn === "" || $checkOut === "") {
                continue;
            }
            $checkInTs = strtotime($checkIn);
            $checkOutTs = strtotime($checkOut);
            if ($checkInTs === false || $checkOutTs === false) {
                continue;
            }

            $stayNights = isset($bookingRow["STAY_NIGHTS"]) ? intval($bookingRow["STAY_NIGHTS"]) : 0;
            if ($stayNights <= 0) {
                $stayNights = intval(($checkOutTs - $checkInTs) / 86400);
                if ($stayNights <= 0) {
                    $stayNights = 1;
                }
            }

            $overlapStartTs = $checkInTs > $fromTs ? $checkInTs : $fromTs;
            $overlapEndTs = $checkOutTs < strtotime("+1 day", $toTs) ? $checkOutTs : strtotime("+1 day", $toTs);
            $sameDayStay = ($checkIn === $checkOut);
            if ($sameDayStay && $checkInTs >= $fromTs && $checkInTs <= $toTs) {
                $overlapNights = 1;
            } else {
                $overlapNights = intval(($overlapEndTs - $overlapStartTs) / 86400);
            }
            if ($overlapNights <= 0) {
                continue;
            }

            $amount = isset($bookingRow["TOTAL_AMOUNT"]) ? floatval($bookingRow["TOTAL_AMOUNT"]) : 0;
            $dailyAmount = $stayNights > 0 ? ($amount / $stayNights) : $amount;
            $revenue = $dailyAmount * $overlapNights;

            $bookingId = isset($bookingRow["BOOKING_ID"]) ? intval($bookingRow["BOOKING_ID"]) : 0;
            if ($bookingId > 0) {
                $roomMap[$roomId]["BOOKING_IDS"][$bookingId] = 1;
            }

            $roomStatus = isset($bookingRow["STATUS"]) ? trim($bookingRow["STATUS"]) : "";
            $bookingStatus = isset($bookingRow["BOOKING_STATUS"]) ? trim($bookingRow["BOOKING_STATUS"]) : "";
            $effectiveStatus = $roomStatus !== "" ? $roomStatus : $bookingStatus;

            $roomMap[$roomId]["SOLD_ROOM_NIGHTS"] += $overlapNights;
            $roomMap[$roomId]["ROOM_REVENUE"] += $revenue;
            if (in_array($effectiveStatus, array("Occupied", "CheckedIn", "CheckedOut"))) {
                $roomMap[$roomId]["OCCUPIED_ROOM_NIGHTS"] += $overlapNights;
            } else {
                $roomMap[$roomId]["RESERVED_ROOM_NIGHTS"] += $overlapNights;
            }
        }

        $rows = array();
        $summary = $response["SUMMARY"];
        $summary["room_count"] = count($roomMap);
        $summary["date_count"] = $dateCount;
        $categoryMap = array();

        foreach ($roomMap as $roomId => $row) {
            $row["BOOKING_COUNT"] = count($row["BOOKING_IDS"]);
            unset($row["BOOKING_IDS"]);
            $row["ROOM_REVENUE"] = round($row["ROOM_REVENUE"], 2);
            $row["ADR"] = $row["SOLD_ROOM_NIGHTS"] > 0 ? round($row["ROOM_REVENUE"] / $row["SOLD_ROOM_NIGHTS"], 2) : 0;
            $row["REVPAR"] = $dateCount > 0 ? round($row["ROOM_REVENUE"] / $dateCount, 2) : 0;
            $row["SOLD_PERCENT"] = $dateCount > 0 ? round(($row["SOLD_ROOM_NIGHTS"] / $dateCount) * 100, 2) : 0;

            $rows[] = $row;
            $summary["booking_count"] += $row["BOOKING_COUNT"];
            $summary["sold_room_nights"] += $row["SOLD_ROOM_NIGHTS"];
            $summary["occupied_room_nights"] += $row["OCCUPIED_ROOM_NIGHTS"];
            $summary["reserved_room_nights"] += $row["RESERVED_ROOM_NIGHTS"];
            $summary["room_revenue"] += $row["ROOM_REVENUE"];

            $catName = trim($row["CATEGORY"]) !== "" ? $row["CATEGORY"] : "Uncategorized";
            if (!isset($categoryMap[$catName])) {
                $categoryMap[$catName] = array(
                    "CATEGORY" => $catName,
                    "ROOM_COUNT" => 0,
                    "BOOKING_COUNT" => 0,
                    "SOLD_ROOM_NIGHTS" => 0,
                    "ROOM_REVENUE" => 0,
                    "ADR" => 0,
                    "REVPAR" => 0,
                    "SOLD_PERCENT" => 0
                );
            }
            $categoryMap[$catName]["ROOM_COUNT"] += 1;
            $categoryMap[$catName]["BOOKING_COUNT"] += $row["BOOKING_COUNT"];
            $categoryMap[$catName]["SOLD_ROOM_NIGHTS"] += $row["SOLD_ROOM_NIGHTS"];
            $categoryMap[$catName]["ROOM_REVENUE"] += $row["ROOM_REVENUE"];
        }

        usort($rows, function($a, $b) {
            if ($a["ROOM_REVENUE"] == $b["ROOM_REVENUE"]) {
                return strnatcasecmp($a["ROOM_NUMBER"], $b["ROOM_NUMBER"]);
            }
            return ($a["ROOM_REVENUE"] < $b["ROOM_REVENUE"]) ? 1 : -1;
        });

        $categoryRows = array();
        foreach ($categoryMap as $catName => $catRow) {
            $catRow["ROOM_REVENUE"] = round($catRow["ROOM_REVENUE"], 2);
            $catRow["ADR"] = $catRow["SOLD_ROOM_NIGHTS"] > 0 ? round($catRow["ROOM_REVENUE"] / $catRow["SOLD_ROOM_NIGHTS"], 2) : 0;
            $catRoomNights = $catRow["ROOM_COUNT"] * $dateCount;
            $catRow["REVPAR"] = $catRoomNights > 0 ? round($catRow["ROOM_REVENUE"] / $catRoomNights, 2) : 0;
            $catRow["SOLD_PERCENT"] = $catRoomNights > 0 ? round(($catRow["SOLD_ROOM_NIGHTS"] / $catRoomNights) * 100, 2) : 0;
            $categoryRows[] = $catRow;
        }
        usort($categoryRows, function($a, $b) {
            if ($a["ROOM_REVENUE"] == $b["ROOM_REVENUE"]) {
                return strnatcasecmp($a["CATEGORY"], $b["CATEGORY"]);
            }
            return ($a["ROOM_REVENUE"] < $b["ROOM_REVENUE"]) ? 1 : -1;
        });

        $summary["room_revenue"] = round($summary["room_revenue"], 2);
        $summary["adr"] = $summary["sold_room_nights"] > 0 ? round($summary["room_revenue"] / $summary["sold_room_nights"], 2) : 0;
        $totalRoomNights = $summary["room_count"] * $dateCount;
        $summary["revpar"] = $totalRoomNights > 0 ? round($summary["room_revenue"] / $totalRoomNights, 2) : 0;
        $summary["sold_percent"] = $totalRoomNights > 0 ? round(($summary["sold_room_nights"] / $totalRoomNights) * 100, 2) : 0;

        $response["SUCCESS"] = 1;
        $response["RS"] = $rows;
        $response["CATEGORY_SUMMARY"] = $categoryRows;
        $response["SUMMARY"] = $summary;
        echo json_encode($response);
    }

    public function guest_ledger_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "RS" => array(),
            "SUMMARY" => array(
                "guest_count" => 0,
                "booking_count" => 0,
                "checkedout_count" => 0,
                "inhouse_count" => 0,
                "cancelled_count" => 0,
                "booking_value" => 0,
                "received_total" => 0,
                "refund_total" => 0,
                "net_paid_total" => 0,
                "due_total" => 0,
                "overpaid_total" => 0
            )
        );

        if (!$isAuth) {
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_GUEST_LEDGER_REPORT, "read")) return;

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        if (!is_array($arr)) {
            $arr = array();
        }

        $fromDate = isset($arr["from_date"]) ? trim($arr["from_date"]) : "";
        $toDate = isset($arr["to_date"]) ? trim($arr["to_date"]) : "";
        $search = isset($arr["search_text"]) ? trim($arr["search_text"]) : "";
        $balanceMode = isset($arr["balance_mode"]) ? trim($arr["balance_mode"]) : "all";

        if ($fromDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = "";
        }
        if ($toDate !== "" && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = "";
        }
        if (!in_array($balanceMode, array("all", "due", "paid", "overpaid"))) {
            $balanceMode = "all";
        }

        $where = array("b.IS_ACTIVE != 0");
        $params = array();
        if ($fromDate !== "" && $toDate !== "") {
            $where[] = "b.CHECK_IN_DATE BETWEEN ? AND ?";
            $params[] = $fromDate;
            $params[] = $toDate;
        } else if ($fromDate !== "") {
            $where[] = "b.CHECK_IN_DATE >= ?";
            $params[] = $fromDate;
        } else if ($toDate !== "") {
            $where[] = "b.CHECK_IN_DATE <= ?";
            $params[] = $toDate;
        }
        if ($search !== "") {
            $where[] = "(COALESCE(c.FULL_NAME, b.CUSTOMER_NAME, '') LIKE ? OR COALESCE(c.MOBILE_NUMBER, '') LIKE ? OR COALESCE(c.EMAIL, '') LIKE ?)";
            $like = "%" . $search . "%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(" AND ", $where);
        $totalExpr = "GREATEST(COALESCE(b.TOTAL_AMOUNT,0), COALESCE(rt.ROOM_TOTAL,0), COALESCE(fc.POSTED_TOTAL,0))";

        $sql = "SELECT
                COALESCE(NULLIF(b.CUSTOMER_ID,0), 0) AS CUSTOMER_ID,
                COALESCE(c.FULL_NAME, b.CUSTOMER_NAME, 'Walk-in Guest') AS CUSTOMER_NAME,
                COALESCE(c.MOBILE_NUMBER, '') AS MOBILE_NUMBER,
                COALESCE(c.EMAIL, '') AS EMAIL,
                COALESCE(c.CITY, '') AS CITY,
                COALESCE(c.COMPANY_NAME, '') AS COMPANY_NAME,
                COALESCE(c.GSTIN, '') AS GSTIN,
                COALESCE(c.VIP, 0) AS VIP,
                COALESCE(c.BLACKLISTED, 0) AS BLACKLISTED,
                COALESCE(c.LEDGER_ID, 0) AS LEDGER_ID,
                COUNT(DISTINCT b.ID) AS BOOKING_COUNT,
                SUM(CASE WHEN b.STATUS = 'CheckedOut' THEN 1 ELSE 0 END) AS CHECKEDOUT_COUNT,
                SUM(CASE WHEN b.STATUS IN ('CheckedIn','Occupied') THEN 1 ELSE 0 END) AS INHOUSE_COUNT,
                SUM(CASE WHEN b.STATUS IN ('Cancelled','NoShow') OR b.IS_ACTIVE = -1 THEN 1 ELSE 0 END) AS CANCELLED_COUNT,
                MIN(b.CHECK_IN_DATE) AS FIRST_VISIT,
                MAX(b.CHECK_IN_DATE) AS LAST_VISIT_DATE,
                SUM(" . $totalExpr . ") AS BOOKING_VALUE,
                SUM(COALESCE(fp.RECEIVED_TOTAL,0)) AS RECEIVED_TOTAL,
                SUM(COALESCE(fp.REFUND_TOTAL,0)) AS REFUND_TOTAL,
                SUM(COALESCE(fp.NET_TOTAL,0)) AS NET_PAID_TOTAL,
                SUM(GREATEST(" . $totalExpr . " - COALESCE(fp.NET_TOTAL,0), 0)) AS DUE_TOTAL,
                SUM(GREATEST(COALESCE(fp.NET_TOTAL,0) - " . $totalExpr . ", 0)) AS OVERPAID_TOTAL,
                SUM(COALESCE(inv.INVOICE_TOTAL,0)) AS INVOICED_TOTAL
            FROM HOTEL_BOOKINGS b
            LEFT JOIN CUSTOMERS c ON c.ID = b.CUSTOMER_ID
            LEFT JOIN (
                SELECT BOOKING_ID, SUM(TOTAL_AMOUNT) AS ROOM_TOTAL
                FROM HOTEL_BOOKING_ROOMS
                WHERE STATUS != 'Cancelled'
                GROUP BY BOOKING_ID
            ) rt ON rt.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID, SUM(TOTAL_AMOUNT) AS POSTED_TOTAL
                FROM HOTEL_FOLIO_CHARGES
                WHERE IS_VOID = 0
                GROUP BY BOOKING_ID
            ) fc ON fc.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT ABS(LEAD_ID) AS BOOKING_ID, SUM(CASE WHEN COALESCE(GRAND_TOTAL,0) > 0 THEN GRAND_TOTAL ELSE TOTAL_AMOUNT END) AS INVOICE_TOTAL
                FROM INV_VOUCHER_MASTER
                WHERE VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 AND LEAD_ID < 0
                GROUP BY LEAD_ID
            ) inv ON inv.BOOKING_ID = b.ID
            LEFT JOIN (
                SELECT BOOKING_ID,
                       SUM(CASE WHEN AMOUNT > 0 THEN AMOUNT ELSE 0 END) AS RECEIVED_TOTAL,
                       SUM(CASE WHEN AMOUNT < 0 THEN ABS(AMOUNT) ELSE 0 END) AS REFUND_TOTAL,
                       SUM(AMOUNT) AS NET_TOTAL
                FROM HOTEL_FOLIO_PAYMENTS
                WHERE IS_VOID = 0
                GROUP BY BOOKING_ID
            ) fp ON fp.BOOKING_ID = b.ID
            WHERE " . $whereSql . "
            GROUP BY COALESCE(NULLIF(b.CUSTOMER_ID,0), 0), COALESCE(c.FULL_NAME, b.CUSTOMER_NAME, 'Walk-in Guest'), COALESCE(c.MOBILE_NUMBER, '')
            ORDER BY BOOKING_VALUE DESC, BOOKING_COUNT DESC";

        $db = new DbCompanyLoader($this->database);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            $rows = array();
        }

        $filteredRows = array();
        $summary = $response["SUMMARY"];
        foreach ($rows as $idx => $row) {
            $bookingValue = isset($row["BOOKING_VALUE"]) ? floatval($row["BOOKING_VALUE"]) : 0;
            $netPaid = isset($row["NET_PAID_TOTAL"]) ? floatval($row["NET_PAID_TOTAL"]) : 0;
            $due = isset($row["DUE_TOTAL"]) ? floatval($row["DUE_TOTAL"]) : 0;
            $overpaid = isset($row["OVERPAID_TOTAL"]) ? floatval($row["OVERPAID_TOTAL"]) : 0;
            if ($balanceMode === "due" && $due <= 0) {
                continue;
            }
            if ($balanceMode === "paid" && !($due <= 0 && $bookingValue > 0)) {
                continue;
            }
            if ($balanceMode === "overpaid" && $overpaid <= 0) {
                continue;
            }

            $paymentStatus = "Unpaid";
            if ($overpaid > 0) {
                $paymentStatus = "Overpaid";
            } else if ($due <= 0 && $bookingValue > 0) {
                $paymentStatus = "Paid";
            } else if ($netPaid > 0) {
                $paymentStatus = "Partial";
            }
            $row["REPORT_PAYMENT_STATUS"] = $paymentStatus;
            $row["AVG_BOOKING_VALUE"] = intval($row["BOOKING_COUNT"]) > 0 ? round($bookingValue / intval($row["BOOKING_COUNT"]), 2) : 0;
            $filteredRows[] = $row;

            $summary["guest_count"] += 1;
            $summary["booking_count"] += isset($row["BOOKING_COUNT"]) ? intval($row["BOOKING_COUNT"]) : 0;
            $summary["checkedout_count"] += isset($row["CHECKEDOUT_COUNT"]) ? intval($row["CHECKEDOUT_COUNT"]) : 0;
            $summary["inhouse_count"] += isset($row["INHOUSE_COUNT"]) ? intval($row["INHOUSE_COUNT"]) : 0;
            $summary["cancelled_count"] += isset($row["CANCELLED_COUNT"]) ? intval($row["CANCELLED_COUNT"]) : 0;
            $summary["booking_value"] += $bookingValue;
            $summary["received_total"] += isset($row["RECEIVED_TOTAL"]) ? floatval($row["RECEIVED_TOTAL"]) : 0;
            $summary["refund_total"] += isset($row["REFUND_TOTAL"]) ? floatval($row["REFUND_TOTAL"]) : 0;
            $summary["net_paid_total"] += $netPaid;
            $summary["due_total"] += $due;
            $summary["overpaid_total"] += $overpaid;
        }

        $response["SUCCESS"] = 1;
        $response["RS"] = $filteredRows;
        $response["SUMMARY"] = $summary;
        echo json_encode($response);
    }

    public function housekeeping_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "RS" => array(),
            "STATUS_SUMMARY" => array(),
            "SUMMARY" => array(
                "room_count" => 0,
                "available_count" => 0,
                "dirty_count" => 0,
                "occupied_count" => 0,
                "reserved_count" => 0,
                "checkedout_count" => 0,
                "needs_cleaning_count" => 0,
                "never_cleaned_count" => 0,
                "maintenance_due_count" => 0
            )
        );

        if (!$isAuth) {
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_HOUSEKEEPING_REPORT, "read")) return;

        $jsonData = file_get_contents("php://input");
        $arr = json_decode($jsonData, true);
        if (!is_array($arr)) {
            $arr = array();
        }

        $status = isset($arr["status"]) ? trim($arr["status"]) : "";
        $floor = isset($arr["floor"]) ? trim($arr["floor"]) : "";
        $needsOnly = isset($arr["needs_only"]) ? intval($arr["needs_only"]) : 0;
        $allowedStatuses = array("", "Available", "Dirty", "Occupied", "CheckedIn", "CheckedOut", "Reserved", "Booked");
        if (!in_array($status, $allowedStatuses)) {
            $status = "";
        }

        $where = array("r.IS_ACTIVE = 1");
        $params = array();
        if ($status !== "") {
            $where[] = "r.STATUS = ?";
            $params[] = $status;
        }
        if ($floor !== "") {
            $where[] = "r.FLOOR = ?";
            $params[] = $floor;
        }
        if ($needsOnly > 0) {
            $where[] = "r.STATUS IN ('Dirty','CheckedOut')";
        }

        $whereSql = implode(" AND ", $where);
        $sql = "SELECT
                r.ID,
                r.ROOM_NUMBER,
                r.ROOM_NAME,
                r.TYPE,
                r.CATEGORY,
                r.FLOOR,
                r.STATUS,
                r.NOTES,
                r.LAST_CLEANED_AT,
                r.LAST_MAINTENANCE_AT,
                TIMESTAMPDIFF(HOUR, r.LAST_CLEANED_AT, NOW()) AS HOURS_SINCE_CLEANED,
                CASE WHEN r.LAST_CLEANED_AT IS NULL OR r.LAST_CLEANED_AT = '' THEN 1 ELSE 0 END AS NEVER_CLEANED,
                CASE WHEN r.LAST_MAINTENANCE_AT IS NULL OR r.LAST_MAINTENANCE_AT = '' THEN 1 ELSE 0 END AS MAINTENANCE_DUE,
                COALESCE(cb.BOOKING_ID, 0) AS BOOKING_ID,
                COALESCE(cb.BOOKING_CODE, '') AS BOOKING_CODE,
                COALESCE(cb.CUSTOMER_NAME, '') AS CUSTOMER_NAME,
                COALESCE(cb.CHECK_IN_DATE, '') AS CHECK_IN_DATE,
                COALESCE(cb.CHECK_OUT_DATE, '') AS CHECK_OUT_DATE,
                COALESCE(cb.HOUSEKEEPING_NOTES, '') AS HOUSEKEEPING_NOTES
            FROM HOTEL_ROOMS r
            LEFT JOIN (
                SELECT
                    br.ROOM_ID,
                    br.BOOKING_ID,
                    b.BOOKING_CODE,
                    b.CUSTOMER_NAME,
                    br.CHECK_IN_DATE,
                    br.CHECK_OUT_DATE,
                    br.HOUSEKEEPING_NOTES
                FROM HOTEL_BOOKING_ROOMS br
                INNER JOIN HOTEL_BOOKINGS b ON b.ID = br.BOOKING_ID
                INNER JOIN (
                    SELECT ROOM_ID, MAX(ID) AS MAX_ID
                    FROM HOTEL_BOOKING_ROOMS
                    WHERE STATUS IN ('Reserved','Booked','CheckedIn','Occupied','CheckedOut')
                    GROUP BY ROOM_ID
                ) latest ON latest.MAX_ID = br.ID
                WHERE b.STATUS NOT IN ('Cancelled','NoShow')
            ) cb ON cb.ROOM_ID = r.ID
            WHERE " . $whereSql . "
            ORDER BY FIELD(r.STATUS, 'Dirty', 'CheckedOut', 'Occupied', 'CheckedIn', 'Reserved', 'Booked', 'Available'), r.FLOOR ASC, r.ROOM_NUMBER ASC";

        $db = new DbCompanyLoader($this->database);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            $rows = array();
        }

        $summary = $response["SUMMARY"];
        $statusMap = array();
        foreach ($rows as $idx => $row) {
            $roomStatus = isset($row["STATUS"]) ? trim($row["STATUS"]) : "";
            if ($roomStatus === "") {
                $roomStatus = "Unknown";
            }
            $needsCleaning = in_array($roomStatus, array("Dirty", "CheckedOut")) ? 1 : 0;
            $rows[$idx]["NEEDS_CLEANING"] = $needsCleaning;
            $rows[$idx]["HOUSEKEEPING_PRIORITY"] = $roomStatus === "Dirty" ? "High" : ($roomStatus === "CheckedOut" ? "Medium" : "Normal");

            $summary["room_count"] += 1;
            if ($roomStatus === "Available") {
                $summary["available_count"] += 1;
            } else if ($roomStatus === "Dirty") {
                $summary["dirty_count"] += 1;
            } else if (in_array($roomStatus, array("Occupied", "CheckedIn"))) {
                $summary["occupied_count"] += 1;
            } else if (in_array($roomStatus, array("Reserved", "Booked"))) {
                $summary["reserved_count"] += 1;
            } else if ($roomStatus === "CheckedOut") {
                $summary["checkedout_count"] += 1;
            }
            if ($needsCleaning) {
                $summary["needs_cleaning_count"] += 1;
            }
            if (isset($row["NEVER_CLEANED"]) && intval($row["NEVER_CLEANED"]) > 0) {
                $summary["never_cleaned_count"] += 1;
            }
            if (isset($row["MAINTENANCE_DUE"]) && intval($row["MAINTENANCE_DUE"]) > 0) {
                $summary["maintenance_due_count"] += 1;
            }

            if (!isset($statusMap[$roomStatus])) {
                $statusMap[$roomStatus] = array("STATUS" => $roomStatus, "ROOM_COUNT" => 0);
            }
            $statusMap[$roomStatus]["ROOM_COUNT"] += 1;
        }

        $response["SUCCESS"] = 1;
        $response["RS"] = $rows;
        $response["STATUS_SUMMARY"] = array_values($statusMap);
        $response["SUMMARY"] = $summary;
        echo json_encode($response);
    }

    public function getById($id = 0) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "RS" => null);

//        if ($isAuth && !$this->requireHotelPermission(UserSettings::HOTEL_ADVANCE_BOOKINGS, "read")) return;

        if ($isAuth && $id > 0) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], "VIEW_HOTEL_BOOKING_ROOMS")->where(["ID" => $id])->fetchRow();
            if ($row) {
                $response["SUCCESS"] = 1;
                $response["RS"] = $row;
            }
        }
        echo json_encode($response);
    }

    /**
     * Creates a new booking or updates an existing one.
     */
    public function save() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if (!$isAuth) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "UNAUTHORIZED"));
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_ADVANCE_BOOKINGS, "create_or_update")) return;

        $response = array(
            "SUCCESS" => 0,
            "MESSAGE" => "Failed",
            "SUB_MESSAGE" => "An unknown error occurred."
        );

        // PHP 5.6 compatible input retrieval
        $arr = json_decode(file_get_contents("php://input"), true);
        if (!is_array($arr) || empty($arr)) {
            $arr = filter_input_array(INPUT_POST);
        }
        if (!is_array($arr)) {
            $arr = array();
        }

        $id = isset($arr["ID"]) ? (int) $arr["ID"] : 0;
        $historicalEntry = isset($arr['HISTORICAL_ENTRY']) && (string) $arr['HISTORICAL_ENTRY'] === '1';
        if ($historicalEntry) {
            if (!$this->requireHotelPermission(UserSettings::HOTEL_ADVANCE_BOOKINGS, "create"))
                return;
            $checkIn = isset($arr['CHECK_IN_DATE']) ? trim($arr['CHECK_IN_DATE']) : '';
            $checkOut = isset($arr['CHECK_OUT_DATE']) ? trim($arr['CHECK_OUT_DATE']) : '';
            $inDate = DateTime::createFromFormat('!Y-m-d', $checkIn);
            $outDate = DateTime::createFromFormat('!Y-m-d', $checkOut);
            if ($id !== 0 || !$inDate || !$outDate || $inDate->format('Y-m-d') !== $checkIn || $outDate->format('Y-m-d') !== $checkOut || $checkOut <= $checkIn || empty($this->normalizeRoomIds(isset($arr['ROOM_ID']) ? $arr['ROOM_ID'] : ''))) {
                $response['MESSAGE'] = 'VALIDATION_ERROR';
                $response['SUB_MESSAGE'] = 'Old record entry requires a new booking, a room, and valid check-in/check-out dates. Check-out must follow check-in.';
                echo json_encode($response);
                return;
            }
            $arr['CHECK_IN_DATE'] = $checkIn;
            $arr['CHECK_OUT_DATE'] = $checkOut;
            $arr['STAY_NIGHTS'] = (int) $inDate->diff($outDate)->days;
            $arr['STATUS'] = 'CheckedOut';
            $arr['CHECKED_IN_BY'] = $this->userId;
            $arr['CHECKED_OUT_BY'] = $this->userId;
        }
        $requestedStatus = isset($arr["STATUS"]) ? trim($arr["STATUS"]) : "";
        if ($requestedStatus === "Cancelled") {
            $response["MESSAGE"] = "USE_CANCEL_RESERVATION";
            $response["SUB_MESSAGE"] = "Please use Cancel Reservation so cancel reason and audit details are saved.";
            echo json_encode($response);
            return;
        }

        if (empty($arr['CUSTOMER_ID'])) {
            $response["SUB_MESSAGE"] = "A customer must be selected for the booking.";
            echo json_encode($response);
            return;
        }

        if ($id === 0 && empty($arr['BOOKING_CODE'])) {
            $arr['BOOKING_CODE'] = 'BK' . time();
        }

        $arr['UPDATED_AT'] = time();
        if ($id === 0) {
            $arr['CREATED_BY'] = $this->userId;
            $arr['CREATED_AT'] = time();
        }

        if (!empty($arr['ROOM_ID'])) {
            $roomIds = $this->normalizeRoomIds($arr['ROOM_ID']);
            $checkIn = isset($arr["CHECK_IN_DATE"]) ? trim($arr["CHECK_IN_DATE"]) : "";
            $checkOut = isset($arr["CHECK_OUT_DATE"]) ? trim($arr["CHECK_OUT_DATE"]) : "";
            $conflict = $historicalEntry ? null : $this->findRoomBookingConflict($roomIds, $checkIn, $checkOut, $id);
            if ($conflict) {
                $roomNumber = isset($conflict["ROOM_NUMBER"]) && $conflict["ROOM_NUMBER"] !== "" ? $conflict["ROOM_NUMBER"] : $this->getRoomNumberById(isset($conflict["ROOM_ID"]) ? $conflict["ROOM_ID"] : 0);
                if (isset($conflict["MESSAGE"])) {
                    $response["SUB_MESSAGE"] = $conflict["MESSAGE"];
                } else {
                    $response["SUB_MESSAGE"] = "Room " . ($roomNumber !== "" ? $roomNumber : $conflict["ROOM_ID"]) . " is already booked from " . $conflict["CHECK_IN_DATE"] . " to " . $conflict["CHECK_OUT_DATE"] . ". Please choose another room or date.";
                }
                $response["MESSAGE"] = "ROOM_ALREADY_BOOKED";
                $response["CONFLICT"] = $conflict;
                echo json_encode($response);
                return;
            }
            $arr['ROOM_ID'] = implode(',', $roomIds);
        }

        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("HOTEL_BOOKINGS");

        // Map alternate field names to HOTEL_BOOKINGS columns
        if (isset($arr['REMARKS']) && !isset($arr['SPECIAL_REQUESTS'])) {
            $arr['SPECIAL_REQUESTS'] = $arr['REMARKS'];
        }
        if (isset($arr['PAYMENT_MODE'])) {
            $modeMap = array('CASH' => 'Cash', 'CARD' => 'Card', 'UPI' => 'UPI', 'ONLINE' => 'Online', 'WALLET' => 'Wallet', 'MULTIPLE' => 'Multiple');
            $upperMode = strtoupper(trim((string) $arr['PAYMENT_MODE']));
            $arr['PAYMENT_MODE'] = isset($modeMap[$upperMode]) ? $modeMap[$upperMode] : 'Cash';
        }

        // Whitelist valid columns in HOTEL_BOOKINGS table to prevent unknown column errors
        $validBookingColumns = array(
            'ID', 'UUID', 'ROOM_ID', 'RATE_PLAN_ID', 'BOOKING_CODE', 'PROPERTY_ID',
            'CUSTOMER_ID', 'CHILDREN', 'CUSTOMER_NAME', 'BOOKING_TYPE', 'BOOKING_SOURCE',
            'SOURCE_REFERENCE', 'CHECK_IN_DATE', 'CHECK_OUT_DATE', 'STATUS', 'TOTAL_ROOMS',
            'TOTAL_PAX', 'EXTRA_BEDS', 'ROOM_PREFERENCE', 'SPECIAL_REQUESTS', 'BASE_AMOUNT',
            'DISCOUNT_TYPE', 'DISCOUNT_VALUE', 'TAXABLE_AMOUNT', 'CGST', 'SGST', 'IGST',
            'TOTAL_TAX', 'ROUND_OFF', 'TOTAL_AMOUNT', 'ADVANCE_PAID', 'BALANCE_AMOUNT',
            'PAYMENT_STATUS', 'PAYMENT_MODE', 'PAYMENT_REFERENCE', 'LOYALTY_POINTS_EARNED',
            'COUPON_CODE', 'COUPON_DISCOUNT', 'BILLING_NAME', 'BILLING_ADDRESS', 'GSTIN',
            'INVOICE_NUMBER', 'INVOICE_DATE', 'BILL_GENERATED', 'CHECKED_IN_BY',
            'CHECKED_OUT_BY', 'CANCELLED_BY', 'CANCEL_REASON', 'SALE_VOUCHER_ID',
            'CREATED_BY', 'CREATED_AT', 'UPDATED_AT', 'IS_ACTIVE'
        );
        $bookingData = array();
        foreach ($arr as $k => $v) {
            if (in_array($k, $validBookingColumns, true)) {
                $bookingData[$k] = $v;
            }
        }

        if ($id > 0) {
            $requestedAdvance = null;
            if (isset($arr["ADVANCE_PAID"]) && trim((string) $arr["ADVANCE_PAID"]) !== "") {
                $requestedAdvance = floatval($arr["ADVANCE_PAID"]);
            } else if (isset($arr["ADVANCE_PAYMENT"]) && trim((string) $arr["ADVANCE_PAYMENT"]) !== "") {
                $requestedAdvance = floatval($arr["ADVANCE_PAYMENT"]);
            }

            $advanceDelta = 0;
            if ($requestedAdvance !== null) {
                $currentPaid = $this->getHotelFolioPaidAmount($id);
                if (round($requestedAdvance, 2) < round($currentPaid, 2)) {
                    $response["MESSAGE"] = "ADVANCE_REDUCTION_NOT_ALLOWED";
                    $response["SUB_MESSAGE"] = "Advance already posted to ledger. Use void/refund flow instead of reducing advance amount.";
                    echo json_encode($response);
                    return;
                }
                $advanceDelta = round($requestedAdvance - $currentPaid, 2);
            }

            unset($bookingData["ADVANCE_PAID"]);
            unset($bookingData["ADVANCE_PAYMENT"]);
            unset($bookingData["BALANCE_AMOUNT"]);
            unset($bookingData["PAYMENT_STATUS"]);

            $dbSave->set_columns($bookingData);
            if ($dbSave->update(array("ID" => $id))) {
                if ($advanceDelta > 0) {
                    $this->recordHotelAdvancePayment($id, intval($arr["CUSTOMER_ID"]), $advanceDelta, $arr, "Additional advance collected at booking update");
                } else {
                    $this->refreshBookingBalance($id);
                }
                $response = array("SUCCESS" => 1, "MESSAGE" => "Updated", "SUB_MESSAGE" => "Booking updated successfully.");
            }
        } else {
            unset($bookingData["ID"]);
            $dbSave->set_columns($bookingData);
            $newId = $dbSave->insert();
            if ($newId) {
                // If ROOM_ID(s) were selected in the wizard, automatically create the room stay records
                if (!empty($arr['ROOM_ID'])) {
                    $roomIds = explode(',', $arr['ROOM_ID']);
                    $totalRooms = count($roomIds);

                    foreach ($roomIds as $index => $roomId) {
                        $roomId = (int) trim($roomId);
                        if ($roomId <= 0)
                            continue;

                        $roomBookingData = array(
                            "BOOKING_ID" => $newId,
                            "ROOM_ID" => $roomId,
                            "CUSTOMER_ID" => (int) $arr["CUSTOMER_ID"],
                            "CUSTOMER_NAME" => isset($arr["CUSTOMER_NAME"]) ? $arr["CUSTOMER_NAME"] : "Guest",
                            "CHECK_IN_DATE" => $arr["CHECK_IN_DATE"],
                            "CHECK_OUT_DATE" => $arr["CHECK_OUT_DATE"],
                            "STAY_NIGHTS" => isset($arr["STAY_NIGHTS"]) ? (int) $arr["STAY_NIGHTS"] : 1,
                            // If multiple rooms, we store individual totals in the stay record if possible
                            // For now, we pro-rate or just store the total calculated in the wizard for the first room 
                            // and 0 for others, but better to just store the proportional base amount.
                            "BASE_RATE" => isset($arr["BASE_AMOUNT"]) ? (float) $arr["BASE_AMOUNT"] / $totalRooms : 0,
                            "TAXABLE_AMOUNT" => isset($arr["TAXABLE_AMOUNT"]) ? (float) $arr["TAXABLE_AMOUNT"] / $totalRooms : 0,
                            "TOTAL_TAX" => isset($arr["TOTAL_TAX"]) ? (float) $arr["TOTAL_TAX"] / $totalRooms : 0,
                            "TOTAL_AMOUNT" => isset($arr["TOTAL_AMOUNT"]) ? (float) $arr["TOTAL_AMOUNT"] / $totalRooms : 0,
                            "PAX" => isset($arr["PAX"]) ? ceil((int) $arr["PAX"] / $totalRooms) : 2,
                            "CHILDREN" => isset($arr["CHILDREN"]) ? ceil((int) $arr["CHILDREN"] / $totalRooms) : 0,
                            "EXTRA_BEDS" => isset($arr["EXTRA_BEDS"]) ? (int) $arr["EXTRA_BEDS"] : 0,
                            "STATUS" => $this->getBookingRoomStatusFromBookingStatus(isset($arr["STATUS"]) ? $arr["STATUS"] : "Reserved"),
                            "CREATED_AT" => time(),
                            "UPDATED_AT" => time(),
                        );

                        $dbRoom = new DbCompanySave($this->database);
                        $roomBookingId = $dbRoom->set_table("HOTEL_BOOKING_ROOMS")->set_columns($roomBookingData)->insert();
                        if ($roomBookingId && !$historicalEntry) {
                            $roomStatus = $this->getRoomStatusFromBookingStatus(isset($arr["STATUS"]) ? $arr["STATUS"] : "Reserved", $roomBookingData["STATUS"]);
                            $dbRoomStatus = new DbCompanySave($this->database);
                            $dbRoomStatus->set_table("HOTEL_ROOMS")
                                    ->set_columns(array("STATUS" => $roomStatus, "UPDATED_AT" => time()))
                                    ->update(array("ID" => $roomId));
                        }
                    }
                }

                // Update primary customer to link them to the booking
                $dbCust = new DbCompanySave($this->database);
                $dbCust->set_table("CUSTOMERS")
                        ->set_columns(["BOOKING_ID" => $newId])
                        ->update(["ID" => intval($arr["CUSTOMER_ID"])]);

                $advancePaid = isset($arr["ADVANCE_PAID"]) ? floatval($arr["ADVANCE_PAID"]) : 0;
                if ($advancePaid <= 0 && isset($arr["ADVANCE_PAYMENT"])) {
                    $advancePaid = floatval($arr["ADVANCE_PAYMENT"]);
                }
                if ($advancePaid > 0) {
                    $this->recordHotelAdvancePayment($newId, intval($arr["CUSTOMER_ID"]), $advancePaid, $arr, "Advance collected at advance booking");
                }

                $response = array("SUCCESS" => $newId, "MESSAGE" => "Created", "SUB_MESSAGE" => "Booking created successfully.");
            }
        }

        if ($id === 0 && !$historicalEntry && isset($newId) && intval($newId) > 0) {
            $this->sendHotelWhatsAppAlert($newId, "BOOKING_CREATED");
        }
        echo json_encode($response);
    }

    /**
     * Searches for customers by name or mobile number.
     * @param string $searchKey The search term.
     */
    public function searchcustomers($searchKey = '') {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if (!$isAuth) {
            echo json_encode(array());
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_CUSTOMERS, "read")) return;

        $response = array();
        $searchKey = trim($searchKey);

        if (strlen($searchKey) > 1) {
            $likeValue = "%" . $searchKey . "%";
            $db = new DbCompanyLoader($this->database);
            $response = $db->select(array("ID", "FULL_NAME", "MOBILE_NUMBER"), "CUSTOMERS")
                    ->filter("FULL_NAME LIKE ? OR MOBILE_NUMBER LIKE ?", array($likeValue, $likeValue))
                    ->limit(10)
                    ->fetchAll();
        }

        // Ensure we always echo a valid JSON array
        echo json_encode($response ? $response : array());
    }

    public function bookedDetails($roomId) {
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
            $response["MESSAGE"] = "UNAUTHORIZED";
            $response["SUB_MESSAGE"] = "Authentication failed.";
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_DASHBOARD, "read")) return;

        $roomId = intval($roomId);

        if (!$roomId) {
            $response["MESSAGE"] = "ROOM_ID_REQUIRED";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);

        $activeStatuses = array("Occupied", "Reserved");

        $row = $db->select(array("*"), "VIEW_HOTEL_BOOKING_ROOMS")
                ->filter("ROOM_ID = ? AND (HBR_STATUS IN (?, ?) OR (HBR_STATUS = ? AND BOOKING_STATUS IN (?, ?, ?, ?, ?)))", array(
                    $roomId,
                    $activeStatuses[0],
                    $activeStatuses[1],
                    "",
                    "Reserved",
                    "Booked",
                    "CheckedIn",
                    "Occupied",
                    "Pending"
                ))
                ->order("FIELD(HBR_STATUS, 'Occupied', 'Reserved'), ID", "DESC")
                ->fetchRow();

        if (!$row) {
            $row = $db->select(array("*"), "VIEW_HOTEL_BOOKING_ROOMS")
                    ->filter("ROOM_ID = ? AND HBR_STATUS != ?", array($roomId, "Cancelled"))
                    ->order("ID", "DESC")
                    ->fetchRow();
        }

        if ($row) {
            $bookingId = isset($row["BOOKING_ID"]) ? intval($row["BOOKING_ID"]) : 0;
            if ($bookingId > 0) {
                $dbHistory = new DbCompanyLoader($this->database);
                $roomHistory = $dbHistory->select(array(
                            "ID",
                            "BOOKING_ID",
                            "ROOM_ID",
                            "ROOM_NUMBER",
                            "ROOM_TYPE",
                            "CHECK_IN_DATE",
                            "CHECK_OUT_DATE",
                            "ACTUAL_CHECK_OUT_DATE",
                            "CHECK_IN_TIME",
                            "CHECK_OUT_TIME",
                            "STAY_NIGHTS",
                            "STATUS",
                            "BASE_RATE",
                            "TOTAL_AMOUNT",
                            "NOTES",
                            "HOUSEKEEPING_NOTES",
                            "CREATED_AT",
                            "UPDATED_AT"
                                ), "HOTEL_BOOKING_ROOMS")
                        ->where(array("BOOKING_ID" => $bookingId))
                        ->order("ID", "ASC")
                        ->fetchAll();

                if (!$roomHistory) {
                    $roomHistory = array();
                }

                $row["ROOM_HISTORY"] = $roomHistory;
            } else {
                $row["ROOM_HISTORY"] = array();
            }

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $row;
        } else {
            $response["MESSAGE"] = "NO_BOOKING_FOUND";
        }

        echo json_encode($response);
    }

    public function ChangeStatus() {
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
//            if (!$this->requireHotelPermission(UserSettings::HOTEL_CHECKIN_CHECKOUT, "update")) return;
            $booking_id = filter_input(INPUT_POST, 'BOOKING_ID');
            $room_id = filter_input(INPUT_POST, 'ROOM_ID');
            $action = filter_input(INPUT_POST, 'ACTION'); // CHECKIN or CHECKOUT
            $pendingStayId = filter_input(INPUT_POST, 'PENDING_BOOKING_ROOM_ID', FILTER_VALIDATE_INT);
            $earlyCheckoutPolicy = filter_input(INPUT_POST, 'EARLY_CHECKOUT_POLICY');
            $earlyCheckoutManualAmount = filter_input(INPUT_POST, 'EARLY_CHECKOUT_MANUAL_AMOUNT');

            if ($booking_id && $room_id) {
                if ($action === 'CANCEL' || $action === 'CANCELLED') {
                    $response["MESSAGE"] = "USE_CANCEL_RESERVATION";
                    $response["SUB_MESSAGE"] = "Please use Cancel Reservation so cancel reason and audit details are saved.";
                    echo json_encode($response);
                    return;
                }

                $room_data = array();
                $booking_data = array();

                $saleVoucherId = 0;
                if ($action === 'CHECKOUT') {
                    $dbLoader = new DbCompanyLoader($this->database);
                    $roomCriteria = array("BOOKING_ID" => $booking_id, "ROOM_ID" => $room_id);
                    if ($pendingStayId) {
                        if (!$this->requireHotelPermission(UserSettings::HOTEL_CHECKIN_CHECKOUT, "update") ||
                                !$this->requireHotelPermission(UserSettings::HOTEL_INVOICE, "read"))
                            return;
                        $roomCriteria["ID"] = $pendingStayId;
                    }
                    $bookingRoom = $dbLoader->select(array("*"), "HOTEL_BOOKING_ROOMS")
                            ->where($roomCriteria)
                            ->fetchRow();

                    if ($pendingStayId) {
                        $parent = $dbLoader->select(array("STATUS"), "HOTEL_BOOKINGS")
                                        ->where(array("ID" => $booking_id))->fetchRow();
                        $stayStatus = $bookingRoom ? trim($bookingRoom["STATUS"]) : "";
                        $parentStatus = $parent ? trim($parent["STATUS"]) : "";
                        $occupied = in_array($stayStatus === "" ? $parentStatus : $stayStatus, array("Occupied", "CheckedIn"));
                        if (!$bookingRoom || !$parent || !$occupied ||
                                in_array($parentStatus, array("Cancelled", "NoShow", "CheckedOut")) ||
                                substr($bookingRoom["CHECK_OUT_DATE"], 0, 10) >= date("Y-m-d")) {
                            $response["SUB_MESSAGE"] = "This stay is no longer a pending occupied booking.";
                            echo json_encode($response);
                            return;
                        }
                        $otherStays = $dbLoader->select(array("COUNT(*) AS TOTAL"), "HOTEL_BOOKING_ROOMS")
                                        ->filter("BOOKING_ID = ? AND ID != ? AND COALESCE(TRIM(STATUS), '') NOT IN ('CheckedOut', 'Cancelled', 'NoShow')", array($booking_id, $pendingStayId))->fetchRow();
                        if (!$otherStays || intval($otherStays["TOTAL"]) > 0) {
                            $response["SUB_MESSAGE"] = "Review the other open room stays before finalizing this booking.";
                            echo json_encode($response);
                            return;
                        }
                    } else if ($bookingRoom) {
                        $checkoutRoomData = $this->buildActualCheckoutRoomUpdate($bookingRoom, false, $earlyCheckoutPolicy, $earlyCheckoutManualAmount);
                        $dbCheckoutRoom = new DbCompanySave($this->database);
                        $dbCheckoutRoom->set_table("HOTEL_BOOKING_ROOMS")
                                ->set_columns($checkoutRoomData)
                                ->update(array("ID" => $bookingRoom["ID"]));
                    }

                    // Check Out Workflow - Enforce Zero Balance
                    $this->refreshBookingBalance($booking_id);
                    $bookingDetails = $dbLoader->select(["BALANCE_AMOUNT", "TOTAL_AMOUNT", "ADVANCE_PAID"], "HOTEL_BOOKINGS")
                            ->where(["ID" => $booking_id])
                            ->fetchRow();

                    if ($pendingStayId && (!$bookingDetails ||
                            round(floatval($bookingDetails["ADVANCE_PAID"]) - floatval($bookingDetails["TOTAL_AMOUNT"]), 2) > 0)) {
                        $response["SUB_MESSAGE"] = "Review the folio and record any refund before generating the final invoice.";
                        echo json_encode($response);
                        return;
                    }

                    if ($bookingDetails && floatval($bookingDetails['BALANCE_AMOUNT']) > 0) {
                        $response["MESSAGE"] = "PENDING_BALANCE";
                        $response["SUB_MESSAGE"] = "Cannot checkout: Guest has a pending balance of ₹" . number_format(floatval($bookingDetails['BALANCE_AMOUNT']), 2) . ". Please collect payment first.";
                        echo json_encode($response);
                        return;
                    }

                    $room_data["STATUS"] = "Dirty"; // Trigger Housekeeping
                    $booking_data["STATUS"] = "CheckedOut";
                    if (!$pendingStayId) {
                        $booking_data["CHECK_OUT_DATE"] = date("Y-m-d");
                    }
                    $booking_data["CHECKED_OUT_BY"] = $this->userId;

                    // Generate Accounting Sales Invoice
                    $saleVoucherId = $this->convertFolioToSalesVoucher($booking_id);
                    if ($pendingStayId && !$saleVoucherId) {
                        $response["SUB_MESSAGE"] = "Could not generate the final invoice. Check the folio charges and customer ledger.";
                        echo json_encode($response);
                        return;
                    }
                    if ($saleVoucherId) {
                        $booking_data["SALE_VOUCHER_ID"] = $saleVoucherId;
                        $booking_data["BILL_GENERATED"] = 1;
                        $booking_data["INVOICE_DATE"] = date("Y-m-d");
                    }
                } else {
                    // Check In Workflow (Default)
                    $room_data["STATUS"] = "Occupied";
                    $booking_data["STATUS"] = "CheckedIn";
                    $booking_data["CHECKED_IN_BY"] = $this->userId;
                }

                $room_data["UPDATED_AT"] = time();
                $booking_data["UPDATED_AT"] = time();

                $db_saver = new DbCompanySave($this->database);
                // Closing an overdue record must not change housekeeping for the room's current stay.
                $room_update = $action === 'CHECKOUT' && $pendingStayId ? 0 : $db_saver->set_table("HOTEL_ROOMS")
                                ->set_columns($room_data)
                                ->update(array("ID" => $room_id));

                $db_saver1 = new DbCompanySave($this->database);
                $booking_update = $db_saver1->set_table("HOTEL_BOOKINGS")
                        ->set_columns($booking_data)
                        ->update(array("ID" => $booking_id));

                // Keep HOTEL_BOOKING_ROOMS in sync so availability/housekeeping queries are accurate
                if ($action !== 'CHECKOUT') {
                    $db_saver2 = new DbCompanySave($this->database);
                    $db_saver2->set_table("HOTEL_BOOKING_ROOMS")
                            ->set_columns(array("STATUS" => $this->getBookingRoomStatusFromBookingStatus($booking_data["STATUS"]), "UPDATED_AT" => time()))
                            ->update(array("BOOKING_ID" => $booking_id, "ROOM_ID" => $room_id));
                } else if (isset($bookingRoom) && $bookingRoom) {
                    $db_saver2 = new DbCompanySave($this->database);
                    $db_saver2->set_table("HOTEL_BOOKING_ROOMS")
                            ->set_columns(array(
                                "STATUS" => "CheckedOut",
                                "CHECK_OUT_TIME" => date("H:i:s"),
                                "CHECKED_OUT_BY" => $this->userId,
                                "LAST_UPDATED_BY" => $this->userId,
                                "UPDATED_AT" => time()
                            ))
                            ->update(array("ID" => $bookingRoom["ID"]));
                }

                if ($room_update >= 0 && $booking_update >= 0) {
                    if ($action !== 'CHECKOUT') {
                        $this->materializeRoomBookingCharge($booking_id);
                    }
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "STATUS_UPDATED_SUCCESSFULLY";
                    $response["RS"] = array(
                        "BOOKING_ID" => $booking_id,
                        "ROOM_ID" => $room_id,
                        "NEW_STATUS" => $booking_data["STATUS"],
                        "SALE_VOUCHER_ID" => $saleVoucherId ?: 0
                    );
                } else {
                    $response["MASSAGE"] = "Failed to update status";
                }
            } else {
                $response["MASSAGE"] = "BOOKING_ID and ROOM_ID are required";
            }
        } else {
            $response["MASSAGE"] = "Authentication failed";
        }

        if (intval(isset($response["SUCCESS"]) ? $response["SUCCESS"] : 0) > 0) {
            $this->sendHotelWhatsAppAlert($booking_id, $action === "CHECKOUT" ? "CHECKED_OUT" : "CHECKED_IN");
        }
        echo json_encode($response);
    }

    private function refreshBookingBalance($bookingId) {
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

        // MySQL schema changes would commit an in-progress check-in transaction.
        if (!$db->pdo()->inTransaction()) {
            try {
                if (!class_exists("TableMigrator")) {
                    require_once dirname(__DIR__) . "/core/TableMigrator.php";
                }
                $migrator = new TableMigrator($this->database);
                $migrator->modifyColumn("HOTEL_BOOKINGS", "PAYMENT_STATUS", "ENUM('Unpaid','Partial','Paid','Overpaid') DEFAULT 'Unpaid'");
            } catch (Exception $e) {
            }
        }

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

    private function getSaleItemForFolioCharge($charge) {
        $chargeType = isset($charge["CHARGE_TYPE"]) ? $charge["CHARGE_TYPE"] : "";
        $itemId = isset($charge["ITEM_ID"]) ? intval($charge["ITEM_ID"]) : 0;
        $pricingId = isset($charge["PRICING_ID"]) ? intval($charge["PRICING_ID"]) : 0;

        if ($chargeType === "ROOM_RENT" && $itemId <= 0 && $pricingId <= 0) {
            return $this->getRoomBookingServiceItem(isset($charge["TAX_PERCENT"]) ? floatval($charge["TAX_PERCENT"]) : 12);
        }

        $db = new DbCompanyLoader($this->database);
        if ($pricingId > 0) {
            $item = $db->select(array("*"), "VIEW_INVENTORY_MASTER")->where(array("ID" => $pricingId))->fetchRow();
            if ($item) {
                return $item;
            }
        }
        if ($itemId > 0) {
            $item = $db->select(array("*"), "VIEW_INVENTORY_MASTER")->where(array("INV_ID" => $itemId, "IS_ACTIVE" => 1))->fetchRow();
            if ($item) {
                return $item;
            }
            $item = $db->select(array("*"), "VIEW_INVENTORY_MASTER")->where(array("ID" => $itemId, "IS_ACTIVE" => 1))->fetchRow();
            if ($item) {
                return $item;
            }
        }

        return null;
    }

    private function normalizeRoomRentFolioItems($bookingId) {
        $roomItem = $this->getRoomBookingServiceItem(12);
        if (!$roomItem) {
            return;
        }

        $itemId = isset($roomItem["INV_ID"]) ? intval($roomItem["INV_ID"]) : intval($roomItem["ITEM_ID"]);
        $pricingId = isset($roomItem["ID"]) ? intval($roomItem["ID"]) : 0;
        $godownId = isset($roomItem["GODOWN_ID"]) ? intval($roomItem["GODOWN_ID"]) : 1;

        $db = new DbCompanyLoader($this->database);
        $charges = $db->select(array("ID"), "HOTEL_FOLIO_CHARGES")
                ->filter("BOOKING_ID = ? AND CHARGE_TYPE = ? AND IS_VOID = ? AND (COALESCE(ITEM_ID,0) = 0 OR COALESCE(PRICING_ID,0) = 0)", array($bookingId, "ROOM_RENT", 0))
                ->fetchAll();
        if (!$charges || count($charges) == 0) {
            return;
        }

        $dbSave = new DbCompanySave($this->database);
        foreach ($charges as $charge) {
            $dbSave->set_table("HOTEL_FOLIO_CHARGES")
                    ->set_columns(array(
                        "ITEM_ID" => $itemId,
                        "PRICING_ID" => $pricingId,
                        "GODOWN_ID" => $godownId,
                        "UPDATE_ON" => time(),
                        "UPDATE_BY" => $this->userId
                    ))
                    ->update(array("ID" => intval($charge["ID"])));
        }
    }

    private function materializeRoomBookingCharge($bookingId) {
        $db = new DbCompanyLoader($this->database);

        $rooms = $db->select(array("*"), "HOTEL_BOOKING_ROOMS")
                ->filter("BOOKING_ID = ? AND STATUS != ?", array($bookingId, "Cancelled"))
                ->fetchAll();

        if (!$rooms || count($rooms) == 0) {
            return;
        }

        $dbSave = new DbCompanySave($this->database);
        foreach ($rooms as $room) {
            $total = isset($room["TOTAL_AMOUNT"]) ? floatval($room["TOTAL_AMOUNT"]) : 0;
            if ($total <= 0) {
                continue;
            }

            $roomId = isset($room["ROOM_ID"]) ? intval($room["ROOM_ID"]) : 0;
            if ($roomId <= 0) {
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

            $taxAmount = isset($room["TOTAL_TAX"]) ? floatval($room["TOTAL_TAX"]) : 0;
            $unitPrice = max($total - $taxAmount, 0);
            $taxPercent = ($unitPrice > 0 && $taxAmount > 0) ? (($taxAmount / $unitPrice) * 100) : (isset($room["TAX_PERCENT"]) ? floatval($room["TAX_PERCENT"]) : 0);

            $roomNumber = isset($room["ROOM_NUMBER"]) ? $room["ROOM_NUMBER"] : "";
            $nights = isset($room["STAY_NIGHTS"]) ? intval($room["STAY_NIGHTS"]) : 0;
            $description = "Room booking amount - Room " . $roomNumber;
            if ($nights > 1) {
                $description .= " (" . $nights . " nights)";
            }

            $chargeData = array(
                "BOOKING_ID" => $bookingId,
                "ROOM_ID" => $roomId,
                "CHARGE_DATE" => Dates::get_first_millis(isset($room["CHECK_IN_DATE"]) ? $room["CHECK_IN_DATE"] : date("Y-m-d")),
                "CHARGE_TYPE" => "ROOM_RENT",
                "DESCRIPTION" => $description,
                "QTY" => 1,
                "UNIT_PRICE" => $unitPrice,
                "TAX_PERCENT" => $taxPercent,
                "TAX_AMOUNT" => $taxAmount,
                "TOTAL_AMOUNT" => $total
            );
            $this->addRoomBookingItemToChargeData($chargeData, $taxPercent);

            if ($existing) {
                $chargeData["UPDATE_ON"] = time();
                $chargeData["UPDATE_BY"] = $this->userId;
                $dbSave->set_table("HOTEL_FOLIO_CHARGES")
                        ->set_columns($chargeData)
                        ->update(array("ID" => intval($existing["ID"])));
                continue;
            }

            $chargeData["CREATED_BY"] = $this->userId;
            $chargeData["CREATE_ON"] = time();
            $dbSave->set_table("HOTEL_FOLIO_CHARGES")->set_columns($chargeData)->insert();
        }

        $this->refreshBookingBalance($bookingId);
    }

    /**
     * Converts a checked-out Hotel Folio into a GST Sales Invoice
     */
    private function convertFolioToSalesVoucher($bookingId) {
        $dbLoader = new DbCompanyLoader($this->database);

        $booking = $dbLoader->select(["b.*", "c.LEDGER_ID", "c.FULL_NAME", "c.MOBILE_NUMBER"], "HOTEL_BOOKINGS b")
                ->innerJoin("CUSTOMERS c", "b.CUSTOMER_ID", "c.ID")
                ->where(["b.ID" => $bookingId])
                ->fetchRow();

        if (!$booking || empty($booking['LEDGER_ID']))
            return false;

        $checkSale = $dbLoader->select(["ID"], "INV_VOUCHER_MASTER")
                ->where(["VCH_TYPE" => "SALE", "LEAD_ID" => -(int) $bookingId])
                ->fetchRow();
        if ($checkSale)
            return intval($checkSale["ID"]);

        $this->materializeRoomBookingCharge($bookingId);
        $this->normalizeRoomRentFolioItems($bookingId);

        $charges = $dbLoader->select(["*"], "HOTEL_FOLIO_CHARGES")
                ->where(["BOOKING_ID" => $bookingId, "IS_VOID" => 0])
                ->fetchAll();

        if (count($charges) == 0)
            return false;

        $slData = $dbLoader->select(["MAX(SL_NO) AS SL_NO"], "INV_VOUCHER_MASTER")
                ->where(["VCH_TYPE" => "SALE"])
                ->fetchRow();
        $slNo = intval($slData["SL_NO"]) + 1;
        $vy = Session::getFy();
        $vchNo = $vy . "/" . $slNo;

        $vchType = $dbLoader->select(["*"], "INV_VOUCHER_TYPES")
                ->where(["VOUCHER_NAME" => "SALE"])
                ->fetchRow();

        $ledgerDetails = $dbLoader->select(["STATE_CODE", "GSTN", "LEDGER_NAME", "PHONE_NO"], "VIEW_LEDGER_LIST")
                ->where(["ID" => $booking['LEDGER_ID']])
                ->fetchRow();

        $buyerState = $ledgerDetails ? $ledgerDetails["STATE_CODE"] : "";
        $sellerState = system_settings::getSetting(system_settings::STATE_CODE);
        $isIgst = (strlen($buyerState) == 2 && strlen($sellerState) == 2 && $buyerState !== $sellerState);

        $masterData = [
            "FYEAR" => $vy,
            "VCH_TYPE" => "SALE",
            "VCH_GROUP" => $vchType ? $vchType["ID"] : 11,
            "CATEGORY" => "SALE",
            "SL_NO" => $slNo,
            "VCH_NO" => $vchNo,
            "LONGDATE" => time(),
            "LEDGER_NAME" => $booking["FULL_NAME"],
            "LEDGER_ID" => $booking["LEDGER_ID"],
            "BUYER_GSTN" => $ledgerDetails ? $ledgerDetails["GSTN"] : '',
            "BUYER_NAME" => $ledgerDetails ? $ledgerDetails["LEDGER_NAME"] : $booking["FULL_NAME"],
            "BUYER_PHONE_NO" => $ledgerDetails ? $ledgerDetails["PHONE_NO"] : $booking["MOBILE_NUMBER"],
            "LEAD_ID" => -(int) $bookingId,
            "CLIENT_ID" => 0,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ];

        $dbSave = new DbCompanySave($this->database);
        $masterId = $dbSave->set_table("INV_VOUCHER_MASTER")->set_columns($masterData)->insert();
        if (!$masterId)
            return false;

        foreach ($charges as $charge) {
            $taxable = floatval($charge['TOTAL_AMOUNT']) - floatval($charge['TAX_AMOUNT']);
            $taxAmount = floatval($charge['TAX_AMOUNT']);
            $folioItem = $this->getSaleItemForFolioCharge($charge);
            $saleItemName = $folioItem && isset($folioItem["ITEM_NAME"]) ? $folioItem["ITEM_NAME"] : $charge['DESCRIPTION'];

            $itemData = [
                "MODULE_TYPE" => "SALE",
                "MODULE_ID" => $masterId,
                "MASTER_ID" => $masterId,
                "VCH_NO" => $vchNo,
                "LONGDATE" => time(),
                "LEDGER_ID" => $booking["LEDGER_ID"],
                "LEDGER_ID_AC" => 23,
                "PARTICULARS" => "SALE : " . $vchNo,
                "ITEM_NAME" => $saleItemName,
                "DESCRIPTION" => $charge['DESCRIPTION'],
                "QNTY_BILLED" => $charge['QTY'] ?: 1,
                "TOTAL_AMOUNT_EXCL_TAX" => $taxable,
                "COST_TOTAL_EXCL_TAX" => $taxable,
                "TOTAL_TAX" => $taxAmount,
                "TAX_AMOUNT" => $taxAmount,
                "TOTAL_AMOUNT" => floatval($charge['TOTAL_AMOUNT']),
                "MRP_TOTAL" => floatval($charge['TOTAL_AMOUNT']),
                "BILLED_AMOUNT" => floatval($charge['TOTAL_AMOUNT']),
                "BILLED_AMOUNT_INCL_TAX" => floatval($charge['TOTAL_AMOUNT']),
                "BILLED_AMOUNT_EXCL_TAX" => $taxable,
                "ITEM_TOTAL" => floatval($charge['TOTAL_AMOUNT']),
                "COST_TOTAL" => $taxable,
                "COST_TOTAL_INCL_TAX" => floatval($charge['TOTAL_AMOUNT']),
                "DEBIT" => 0,
                "CREDIT" => $taxable,
                "CRDR" => "Cr",
                "BALANCE" => -$taxable,
                "IO_TYPE" => "O",
                "IS_ACTIVE" => 1
            ];

            if ($folioItem) {
                $itemData["ITEM_ID"] = isset($folioItem["INV_ID"]) ? intval($folioItem["INV_ID"]) : (isset($folioItem["ITEM_ID"]) ? intval($folioItem["ITEM_ID"]) : 0);
                $itemData["PRICING_ID"] = isset($folioItem["ID"]) ? intval($folioItem["ID"]) : 0;
                $itemData["ITEM_CODE"] = isset($folioItem["ITEM_CODE"]) ? $folioItem["ITEM_CODE"] : "";
                $itemData["HSN_CODE"] = isset($folioItem["HSN_CODE"]) ? $folioItem["HSN_CODE"] : "";
                $itemData["UNIT"] = isset($folioItem["UNIT"]) ? $folioItem["UNIT"] : "";
                $itemData["ALT_UNIT"] = isset($folioItem["ALT_UNIT"]) ? $folioItem["ALT_UNIT"] : "";
                $itemData["UNIT_CONVERSION"] = isset($folioItem["UNIT_CONVERSION"]) ? $folioItem["UNIT_CONVERSION"] : 1;
                $itemData["GODOWN_ID"] = isset($folioItem["GODOWN_ID"]) ? intval($folioItem["GODOWN_ID"]) : 1;
            }

            if ($isIgst) {
                $itemData["TOTAL_IGST_VALUE"] = $taxAmount;
                $itemData["IGST_AMOUNT"] = $taxAmount;
                $itemData["TAX_CLASS"] = "IGST";
            } else {
                $itemData["TOTAL_CGST_VALUE"] = $taxAmount / 2;
                $itemData["TOTAL_SGST_VALUE"] = $taxAmount / 2;
                $itemData["CGST_AMOUNT"] = $taxAmount / 2;
                $itemData["SGST_AMOUNT"] = $taxAmount / 2;
                $itemData["TAX_CLASS"] = "GST";
            }

            $dbSave->set_table("INV_VOUCHER_ITEM")->set_columns($itemData)->insert();

            $dbSave->set_table("HOTEL_FOLIO_CHARGES")
                    ->set_columns(["SALE_VOUCHER_ID" => $masterId])
                    ->update(["ID" => $charge['ID']]);
        }

        require_once "app/req/sale_save.php";
        $saleReq = new sale_save();
        $reflection = new ReflectionClass($saleReq);

        $dbProp = $reflection->getProperty('database');
        $dbProp->setAccessible(true);
        $dbProp->setValue($saleReq, $this->database);

        $taxProp = $reflection->getProperty('tax_type');
        $taxProp->setAccessible(true);
        $taxProp->setValue($saleReq, $isIgst ? 'IGST' : 'GST');

        $saleReq->summary_update_sale($masterId);
        $saleReq->summary_ledgers_sales($masterId);

        return $masterId;
    }

    public function Delete_reservation() {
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
//            if (!$this->requireHotelPermission(UserSettings::HOTEL_CANCELLATION_NOSHOW, "delete")) return;
            $booking_id = filter_input(INPUT_POST, 'BOOKING_ID');
            $cancel_reason = filter_input(INPUT_POST, 'CANCEL_REASON');

            if ($booking_id) {
                if (trim($cancel_reason) === "") {
                    $response["MASSAGE"] = "CANCEL_REASON_REQUIRED";
                    $response["SUB_MESSAGE"] = "Cancel reason is required.";
                    echo json_encode($response);
                    return;
                }

                $dbLoader = new DbCompanyLoader($this->database);
                $bookingRow = $dbLoader->select(array("STATUS", "CANCEL_REASON", "CANCELLED_BY", "UPDATED_AT"), "HOTEL_BOOKINGS")
                        ->where(array("ID" => $booking_id))
                        ->fetchRow();
                $oldBookingStatus = ($bookingRow && isset($bookingRow["STATUS"])) ? $bookingRow["STATUS"] : "";
                if ($oldBookingStatus === "Cancelled") {
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "ALREADY_CANCELLED";
                    $response["SUB_MESSAGE"] = "Reservation is already cancelled.";
                    $response["RS"] = array("BOOKING_ID" => $booking_id, "RELEASED_ROOMS" => 0);
                    echo json_encode($response);
                    return;
                }

                $bookingRooms = $dbLoader->select(array("ID", "ROOM_ID", "STATUS"), "HOTEL_BOOKING_ROOMS")
                        ->where(array("BOOKING_ID" => $booking_id))
                        ->fetchAll();
                $cancelledAt = date('Y-m-d H:i:s');
                $cancelledBy = (string) $this->userId;

                $booking_data = array();
                $booking_data["STATUS"] = "Cancelled";
                $booking_data["CANCEL_REASON"] = $this->buildCancelAuditReason($cancel_reason, $cancelledAt, $cancelledBy, $oldBookingStatus, 0);
                $booking_data["CANCELLED_BY"] = $cancelledBy;
                $booking_data["UPDATED_AT"] = time();
                $booking_data["IS_ACTIVE"] = -1;

                $db_saver1 = new DbCompanySave($this->database);
                $booking_update = $db_saver1->set_table("HOTEL_BOOKINGS")
                        ->set_columns($booking_data)
                        ->update(array("ID" => $booking_id));

                if ($booking_update >= 0) {
                    $dbRoomBooking = new DbCompanySave($this->database);
                    $dbRoomBooking->set_table("HOTEL_BOOKING_ROOMS")
                            ->set_columns(array("STATUS" => "Cancelled", "UPDATED_AT" => time()))
                            ->update(array("BOOKING_ID" => $booking_id));

                    $releasedRooms = 0;
                    if ($bookingRooms && count($bookingRooms) > 0) {
                        foreach ($bookingRooms as $bookingRoom) {
                            $roomId = isset($bookingRoom["ROOM_ID"]) ? intval($bookingRoom["ROOM_ID"]) : 0;
                            if ($roomId <= 0) {
                                continue;
                            }

                            $oldStatus = isset($bookingRoom["STATUS"]) ? $bookingRoom["STATUS"] : "";
                            $newRoomStatus = $this->recalculateRoomStatus($roomId, $booking_id, $oldStatus);
                            if ($newRoomStatus !== "") {
                                $releasedRooms++;
                            }
                        }
                    }

                    $finalCancelReason = $this->buildCancelAuditReason($cancel_reason, $cancelledAt, $cancelledBy, $oldBookingStatus, $releasedRooms);
                    $dbAuditSave = new DbCompanySave($this->database);
                    $dbAuditSave->set_table("HOTEL_BOOKINGS")
                            ->set_columns(array(
                                "CANCEL_REASON" => $finalCancelReason,
                                "CANCELLED_BY" => $cancelledBy,
                                "UPDATED_AT" => time()
                            ))
                            ->update(array("ID" => $booking_id));

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "STATUS_UPDATED_SUCCESSFULLY";
                    $response["SUB_MESSAGE"] = "Reservation cancelled and linked rooms released.";
                    $response["RS"] = array(
                        "BOOKING_ID" => $booking_id,
                        "RELEASED_ROOMS" => $releasedRooms
                    );
                } else {
                    $response["MASSAGE"] = "Failed to update status";
                }
            } else {
                $response["MASSAGE"] = "BOOKING_ID are required";
            }
        } else {
            $response["MASSAGE"] = "Authentication failed";
        }

        if (intval(isset($response["SUCCESS"]) ? $response["SUCCESS"] : 0) > 0 && isset($booking_id) && intval($booking_id) > 0) {
            $this->sendHotelWhatsAppAlert($booking_id, "CANCELLED");
        }
        echo json_encode($response);
    }

    public function MarkNoShow() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["MESSAGE"] = "Failed";
        $response["RS"] = array();

        if (!$isAuth) {
            $response["MASSAGE"] = "USER_NOT_LOGGED_IN";
            $response["MESSAGE"] = "Authentication failed.";
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_CANCELLATION_NOSHOW, "create")) return;

        $bookingId = intval(filter_input(INPUT_POST, 'BOOKING_ID'));
        $reason = trim((string) filter_input(INPUT_POST, 'NO_SHOW_REASON'));
        $chargePolicy = strtolower(trim((string) filter_input(INPUT_POST, 'NO_SHOW_POLICY')));
        $manualChargeAmount = floatval(filter_input(INPUT_POST, 'NO_SHOW_AMOUNT'));

        if ($bookingId <= 0) {
            $response["MESSAGE"] = "BOOKING_ID_REQUIRED";
            $response["SUB_MESSAGE"] = "Booking reference is required.";
            echo json_encode($response);
            return;
        }

        if ($reason === "") {
            $response["MESSAGE"] = "NO_SHOW_REASON_REQUIRED";
            $response["SUB_MESSAGE"] = "No-show reason is required.";
            echo json_encode($response);
            return;
        }

        if (!in_array($chargePolicy, array("no_charge", "keep_advance", "one_night", "manual"))) {
            $chargePolicy = "no_charge";
        }
        if ($chargePolicy === "manual" && $manualChargeAmount <= 0) {
            $response["MESSAGE"] = "NO_SHOW_AMOUNT_REQUIRED";
            $response["SUB_MESSAGE"] = "Manual no-show charge must be greater than zero.";
            echo json_encode($response);
            return;
        }

        $dbLoader = new DbCompanyLoader($this->database);
        $bookingRow = $dbLoader->select(array("ID", "STATUS", "CHECK_IN_DATE", "CANCEL_REASON"), "HOTEL_BOOKINGS")
                ->where(array("ID" => $bookingId))
                ->fetchRow();

        if (!$bookingRow) {
            $response["MESSAGE"] = "BOOKING_NOT_FOUND";
            $response["SUB_MESSAGE"] = "Booking was not found.";
            echo json_encode($response);
            return;
        }

        $oldBookingStatus = isset($bookingRow["STATUS"]) ? trim($bookingRow["STATUS"]) : "";
        if (in_array($oldBookingStatus, array("CheckedIn", "Occupied", "CheckedOut", "Cancelled", "NoShow"))) {
            $response["MESSAGE"] = "NO_SHOW_NOT_ALLOWED";
            $response["SUB_MESSAGE"] = "No-show can be marked only before check-in.";
            echo json_encode($response);
            return;
        }

        $checkInDate = isset($bookingRow["CHECK_IN_DATE"]) ? substr((string) $bookingRow["CHECK_IN_DATE"], 0, 10) : "";
        if ($checkInDate !== "" && $checkInDate > date("Y-m-d")) {
            $response["MESSAGE"] = "FUTURE_BOOKING";
            $response["SUB_MESSAGE"] = "No-show can be marked only on or after arrival date.";
            echo json_encode($response);
            return;
        }

        $bookingRooms = $dbLoader->select(array("ID", "ROOM_ID", "STATUS"), "HOTEL_BOOKING_ROOMS")
                ->where(array("BOOKING_ID" => $bookingId))
                ->fetchAll();
        $noShowChargeAmount = $this->calculateNoShowChargeAmount($bookingId, $chargePolicy, $manualChargeAmount);
        $noShowChargeId = $this->postNoShowCharge($bookingId, $noShowChargeAmount, $chargePolicy, $reason);

        $markedAt = date('Y-m-d H:i:s');
        $markedBy = (string) $this->userId;
        $auditReason = $this->buildNoShowAuditReason($reason, $markedAt, $markedBy, $oldBookingStatus, 0);

        $dbSave = new DbCompanySave($this->database);
        $bookingUpdate = $dbSave->set_table("HOTEL_BOOKINGS")
                ->set_columns(array(
                    "STATUS" => "NoShow",
                    "CANCEL_REASON" => $auditReason,
                    "CANCELLED_BY" => $markedBy,
                    "UPDATED_AT" => time()
                ))
                ->update(array("ID" => $bookingId));

        if ($bookingUpdate === false) {
            $response["MESSAGE"] = "NO_SHOW_UPDATE_FAILED";
            $response["SUB_MESSAGE"] = "Could not mark booking as no-show.";
            echo json_encode($response);
            return;
        }

        $dbRoomBooking = new DbCompanySave($this->database);
        $dbRoomBooking->set_table("HOTEL_BOOKING_ROOMS")
                ->set_columns(array("STATUS" => "Cancelled", "UPDATED_AT" => time()))
                ->update(array("BOOKING_ID" => $bookingId));

        $releasedRooms = 0;
        if ($bookingRooms && count($bookingRooms) > 0) {
            foreach ($bookingRooms as $bookingRoom) {
                $roomId = isset($bookingRoom["ROOM_ID"]) ? intval($bookingRoom["ROOM_ID"]) : 0;
                if ($roomId <= 0) {
                    continue;
                }
                $oldStatus = isset($bookingRoom["STATUS"]) ? $bookingRoom["STATUS"] : "";
                $newRoomStatus = $this->recalculateRoomStatus($roomId, $bookingId, $oldStatus);
                if ($newRoomStatus !== "") {
                    $releasedRooms++;
                }
            }
        }

        $finalReason = $this->buildNoShowAuditReason($reason, $markedAt, $markedBy, $oldBookingStatus, $releasedRooms);
        $dbAuditSave = new DbCompanySave($this->database);
        $dbAuditSave->set_table("HOTEL_BOOKINGS")
                ->set_columns(array(
                    "CANCEL_REASON" => $finalReason,
                    "UPDATED_AT" => time()
                ))
                ->update(array("ID" => $bookingId));
        $this->refreshBookingBalance($bookingId);

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "NO_SHOW_MARKED";
        $response["MESSAGE"] = "No-show marked and linked rooms released.";
        $response["SUB_MESSAGE"] = $noShowChargeAmount > 0 ? "No-show marked. Charge posted: " . number_format($noShowChargeAmount, 2) : "No-show marked and linked rooms released.";
        $response["RS"] = array(
            "BOOKING_ID" => $bookingId,
            "RELEASED_ROOMS" => $releasedRooms,
            "NO_SHOW_POLICY" => $chargePolicy,
            "NO_SHOW_CHARGE_ID" => $noShowChargeId,
            "NO_SHOW_CHARGE_AMOUNT" => $noShowChargeAmount
        );
        $this->sendHotelWhatsAppAlert($bookingId, "NO_SHOW");
        echo json_encode($response);
    }

    public function get_booking_id($id) {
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
//            if (!$this->requireHotelPermission(UserSettings::HOTEL_ADVANCE_BOOKINGS, "read")) return;
            $db = new DbCompanyLoader($this->database);
            $row = $db->select(["*"], "VIEW_HOTEL_BOOKING_ROOMS")
                    ->where(["ID" => $id])
                    ->fetchRow();

            if (!$row) {
                $response["RS"] = "Booking ID $id not found.";
            } else {
                $dbRooms = new DbCompanyLoader($this->database);
                $rooms = $dbRooms->select(array(
                            "br.*",
                            "hr.ROOM_NUMBER AS MASTER_ROOM_NUMBER",
                            "hr.TYPE AS MASTER_ROOM_TYPE",
                            "hr.CATEGORY AS MASTER_ROOM_CATEGORY",
                            "hr.FLOOR AS MASTER_ROOM_FLOOR",
                            "hr.BASE_RATE AS MASTER_BASE_RATE"
                                ), "HOTEL_BOOKING_ROOMS br")
                        ->leftJoin("HOTEL_ROOMS hr", "br.ROOM_ID", "hr.ID")
                        ->where(array("br.BOOKING_ID" => $id))
                        ->fetchAll();
                if (!$rooms) {
                    $rooms = array();
                }
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $row["ROOMS"] = $rooms;
                $response["RS"] = $row;
            }
        }

        echo json_encode($response);
    }

    public function booking_extend_stay() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array(
            "SUCCESS" => 0,
            "MASSAGE" => "TXN_FAILED",
            "MESSAGE" => "Failed to extend stay.",
            "RS" => array()
        );

        if (!$isAuth) {
            $response["MASSAGE"] = "AUTH_FAILED";
            $response["MESSAGE"] = "Authentication failed.";
            echo json_encode($response);
            return;
        }

        $data = filter_input_array(INPUT_POST);

        $bookingId = isset($data['BOOKING_ID']) ? (int) $data['BOOKING_ID'] : 0;
        $checkOutStr = isset($data['CHECK_OUT_DATE']) ? trim($data['CHECK_OUT_DATE']) : '';

        if ($bookingId <= 0 || $checkOutStr === '') {
            $response["MASSAGE"] = "BOOKING_ID_AND_CHECK_OUT_DATE_REQUIRED";
            $response["MESSAGE"] = "Booking ID and checkout date are required.";
            echo json_encode($response);
            return;
        }

        /* -------- FETCH BOOKING -------- */
        $db = new DbCompanyLoader($this->database);
        $booking = $db->select(["*"], "VIEW_HOTEL_BOOKING_ROOMS")
                ->where(["ID" => $bookingId])
                ->fetchRow();

        if (!$booking) {
            $response["MASSAGE"] = "BOOKING_NOT_FOUND";
            $response["MESSAGE"] = "Booking record not found.";
            echo json_encode($response);
            return;
        }

        /* -------- DATE HANDLING -------- */
        $checkInDateOnly = substr((string) $booking["CHECK_IN_DATE"], 0, 10);
        $checkOutDateOnly = substr((string) $checkOutStr, 0, 10);

        $checkInTs = strtotime($checkInDateOnly);
        $checkOutTs = strtotime($checkOutDateOnly);

        if ($checkInTs === false || $checkOutTs === false) {
            $response["MASSAGE"] = "INVALID_DATE_FORMAT";
            $response["MESSAGE"] = "Invalid date format.";
            echo json_encode($response);
            return;
        }

        if ($checkOutTs <= $checkInTs) {
            $response["MASSAGE"] = "CHECK_OUT_MUST_BE_AFTER_CHECK_IN";
            $response["MESSAGE"] = "Checkout date must be after check-in date.";
            echo json_encode($response);
            return;
        }

        /* -------- CONFLICT CHECK -------- */
        $oldCheckOutDateOnly = substr((string) $booking["CHECK_OUT_DATE"], 0, 10);
        if ($checkOutDateOnly > $oldCheckOutDateOnly && !empty($booking["ROOM_ID"])) {
            $conflict = $this->findRoomBookingConflict(
                    array((int) $booking["ROOM_ID"]), $oldCheckOutDateOnly, $checkOutDateOnly, (int) $booking["BOOKING_ID"]
            );
            if ($conflict) {
                $conflictRoom = !empty($conflict["ROOM_NUMBER"]) ? "Room " . $conflict["ROOM_NUMBER"] : "This room";
                $response["SUCCESS"] = 0;
                $response["MASSAGE"] = "ROOM_BOOKING_CONFLICT";
                $response["MESSAGE"] = "{$conflictRoom} is already booked from {$conflict['CHECK_IN_DATE']} to {$conflict['CHECK_OUT_DATE']} for booking {$conflict['BOOKING_CODE']}. Cannot extend stay.";
                $response["SUB_MESSAGE"] = "Please move the guest to another room or adjust dates.";
                echo json_encode($response);
                return;
            }
        }

        /* -------- CALCULATE NIGHTS -------- */
        $nights = (int) round(($checkOutTs - $checkInTs) / 86400);

        if ($nights <= 0) {
            $response["MASSAGE"] = "INVALID_STAY_NIGHTS";
            $response["MESSAGE"] = "Invalid stay duration.";
            echo json_encode($response);
            return;
        }

        /* -------- BILL DATA -------- */
        $rate = isset($booking["BASE_RATE"]) ? (float) $booking["BASE_RATE"] : 0;
        $extraBeds = isset($booking["BOOKING_EXTRA_BEDS"]) ? (int) $booking["BOOKING_EXTRA_BEDS"] : 0;
        $extraRate = ($extraBeds > 0 && isset($booking["BOOKING_EXTRA_BED_CHARGE"])) ? (float) $booking["BOOKING_EXTRA_BED_CHARGE"] : 0;
        $discount = isset($booking["BOOKING_DISCOUNT_VALUE"]) ? (float) $booking["BOOKING_DISCOUNT_VALUE"] : 0;
        $taxPercent = 0;
        if (isset($booking["TAX_PERCENT"]) && floatval($booking["TAX_PERCENT"]) > 0) {
            $taxPercent = (float) $booking["TAX_PERCENT"];
        } else if (isset($booking["TAXABLE_AMOUNT"]) && floatval($booking["TAXABLE_AMOUNT"]) > 0 && isset($booking["TOTAL_TAX"]) && floatval($booking["TOTAL_TAX"]) >= 0) {
            $taxPercent = (floatval($booking["TOTAL_TAX"]) / floatval($booking["TAXABLE_AMOUNT"])) * 100;
        } else {
            $taxPercent = ($this->getHotelGstRate($rate + ($extraBeds * $extraRate)) * 100);
        }

        /* ✅ ADVANCE PAYMENT */
        $advancePaid = isset($booking["ADVANCE_PAID"]) ? (float) $booking["ADVANCE_PAID"] : 0;

        /* -------- CALCULATIONS -------- */
        $baseAmount = $rate * $nights;
        $extraBedTotal = $extraRate * $extraBeds * $nights;

        $taxable = ($baseAmount + $extraBedTotal) - $discount;
        if ($taxable < 0) {
            $taxable = 0;
        }

        $tax = round(($taxable * $taxPercent) / 100, 2);
        $total = round($taxable + $tax, 2);

        /* ✅ BALANCE AFTER ADVANCE */
        $balance = $total - $advancePaid;
        if ($balance < 0) {
            $balance = 0;
        }

        /* -------- UPDATE DATA -------- */
        $timePart = (strlen((string) $booking["CHECK_OUT_DATE"]) > 10) ? substr((string) $booking["CHECK_OUT_DATE"], 10) : "";
        $newCheckOutFull = date("Y-m-d", $checkOutTs) . $timePart;

        $roomUpdateData = array(
            "CHECK_OUT_DATE" => $newCheckOutFull,
            "STAY_NIGHTS" => $nights,
            "TAXABLE_AMOUNT" => $taxable,
            "TOTAL_TAX" => $tax,
            "TOTAL_AMOUNT" => $total,
            "LAST_UPDATED_BY" => $this->userId,
            "UPDATED_AT" => time()
        );

        $bookingUpdateData = array(
            "CHECK_OUT_DATE" => $newCheckOutFull,
            "UPDATED_AT" => time()
        );

        /* -------- SAVE -------- */
        $db_saver = new DbCompanySave($this->database);
        $roomUpdate = $db_saver->set_table("HOTEL_BOOKING_ROOMS")
                ->set_columns($roomUpdateData)
                ->update(array("ID" => $bookingId));

        $db_saver1 = new DbCompanySave($this->database);
        $bookingUpdate = $db_saver1->set_table("HOTEL_BOOKINGS")
                ->set_columns($bookingUpdateData)
                ->update(array("ID" => $booking["BOOKING_ID"]));

        if ($roomUpdate === false || $bookingUpdate === false) {
            echo json_encode(array("SUCCESS" => 0, "MASSAGE" => "UPDATE_FAILED", "MESSAGE" => "Failed to update stay record in database."));
            return;
        }

        $this->materializeRoomBookingCharge($booking["BOOKING_ID"]);
        $updatedBooking = $db->select(array("TOTAL_AMOUNT", "ADVANCE_PAID", "BALANCE_AMOUNT"), "HOTEL_BOOKINGS")
                ->where(array("ID" => $booking["BOOKING_ID"]))
                ->fetchRow();
        if ($updatedBooking) {
            $total = floatval($updatedBooking["TOTAL_AMOUNT"]);
            $advancePaid = floatval($updatedBooking["ADVANCE_PAID"]);
            $balance = floatval($updatedBooking["BALANCE_AMOUNT"]);
        }

        /* -------- RESPONSE -------- */
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "STAY_EXTENDED_SUCCESSFULLY";
        $response["MESSAGE"] = "Stay extended successfully.";
        $response["RS"] = array(
            "BOOKING_ID" => $bookingId,
            "NEW_CHECK_OUT" => date("Y-m-d", $checkOutTs),
            "STAY_NIGHTS" => $nights,
            "TOTAL_AMOUNT" => round($total, 2),
            "ADVANCE_PAID" => round($advancePaid, 2),
            "BALANCE_AMOUNT" => round($balance, 2)
        );
        echo json_encode($response);
    }

    public function updatepayment() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MESSAGE" => "Failed", "SUB_MESSAGE" => "Sync Error");

        if (!$isAuth) {
            echo json_encode($response);
            return;
        }
//        if (!$this->requireHotelPermission(UserSettings::HOTEL_CHECKIN_CHECKOUT, "update")) return;

        $data = filter_input_array(INPUT_POST);

        $bookingId = isset($data['ID']) ? (int) $data['ID'] : 0;
        $status = isset($data['STATUS']) ? $data['STATUS'] : ''; // Booking Status
        $paymentStatus = isset($data['PAYMENT_STATUS']) ? $data['PAYMENT_STATUS'] : '';

        if ($bookingId <= 0) {
            echo json_encode($response);
            return;
        }
        if ($status === 'Cancelled') {
            $response["MESSAGE"] = "USE_CANCEL_RESERVATION";
            $response["SUB_MESSAGE"] = "Please use Cancel Reservation so cancel reason and audit details are saved.";
            echo json_encode($response);
            return;
        }

        // 1. Fetch current booking to find Room ID
        // 1. Fetch current booking to check balance and find Room ID
        $db = new DbCompanyLoader($this->database);
        $bookingStatus = $db->select(["BALANCE_AMOUNT"], "HOTEL_BOOKINGS")
                ->where(["ID" => $bookingId])
                ->fetchRow();

        if ($status === 'CheckedOut' && $bookingStatus && floatval($bookingStatus['BALANCE_AMOUNT']) > 0) {
            $response["MESSAGE"] = "PENDING_BALANCE";
            $response["SUB_MESSAGE"] = "Cannot checkout: Guest has a pending balance of ₹" . number_format(floatval($bookingStatus['BALANCE_AMOUNT']), 2) . ". Please collect payment first.";
            echo json_encode($response);
            return;
        }

        $bookingRooms = $db->select(array("ID", "ROOM_ID", "STATUS"), "HOTEL_BOOKING_ROOMS")
                ->where(array("BOOKING_ID" => $bookingId))
                ->fetchAll();

        $dbSave = new DbCompanySave($this->database);

        // 2. Update Booking
        $bookingData = array(
            "STATUS" => $status,
            "PAYMENT_STATUS" => $paymentStatus,
            "UPDATED_AT" => time()
        );
        $res1 = $dbSave->set_table("HOTEL_BOOKINGS")
                ->set_columns($bookingData)
                ->update(array("ID" => $bookingId));

        if ($bookingRooms && count($bookingRooms) > 0 && $status !== '') {
            foreach ($bookingRooms as $bookingRoom) {
                $roomId = isset($bookingRoom["ROOM_ID"]) ? intval($bookingRoom["ROOM_ID"]) : 0;
                $bookingRoomId = isset($bookingRoom["ID"]) ? intval($bookingRoom["ID"]) : 0;
                $oldStatus = isset($bookingRoom["STATUS"]) ? $bookingRoom["STATUS"] : "";
                if ($roomId <= 0 || $bookingRoomId <= 0) {
                    continue;
                }

                $roomBookingData = array("STATUS" => $this->getBookingRoomStatusFromBookingStatus($status), "UPDATED_AT" => time());
                if ($status === 'CheckedOut') {
                    $roomBookingData["CHECK_OUT_DATE"] = date("Y-m-d");
                    $roomBookingData["CHECK_OUT_TIME"] = date("H:i:s");
                    $roomBookingData["CHECKED_OUT_BY"] = $this->userId;
                    $roomBookingData["LAST_UPDATED_BY"] = $this->userId;
                }

                $dbSave->set_table("HOTEL_BOOKING_ROOMS")
                        ->set_columns($roomBookingData)
                        ->update(array("ID" => $bookingRoomId));

                if ($status === 'CheckedOut' || $status === 'Cancelled') {
                    $this->recalculateRoomStatus($roomId, $bookingId, $oldStatus);
                } else {
                    $dbSave->set_table("HOTEL_ROOMS")
                            ->set_columns(array(
                                "STATUS" => $this->getRoomStatusFromBookingStatus($status, $status),
                                "UPDATED_AT" => time()
                            ))
                            ->update(array("ID" => $roomId));
                }
            }
        }

        // 3. Generate Sale Invoice after checkout sync
        if ($status === 'CheckedOut') {
            $this->convertFolioToSalesVoucher($bookingId);
        }

        if ($res1 !== false) {
            $response = array("SUCCESS" => 1, "MESSAGE" => "Updated", "SUB_MESSAGE" => "Checkout completed. Room marked as DIRTY.");
        }

        echo json_encode($response);
    }

    public function get_user_id($id) {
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
//            if (!$this->requireHotelPermission(UserSettings::HOTEL_ADVANCE_BOOKINGS, "read")) return;
            $db = new DbCompanyLoader($this->database);
            $row = $db->select(["*"], "HOTEL_BOOKINGS")
                    ->where(["ID" => $id])
                    ->fetchRow();

            if (!$row) {
                $response["RS"] = "Booking ID $id not found.";
            } else {
                $dbRooms = new DbCompanyLoader($this->database);
                $rooms = $dbRooms->select(array(
                            "br.*",
                            "hr.ROOM_NUMBER AS MASTER_ROOM_NUMBER",
                            "hr.TYPE AS MASTER_ROOM_TYPE",
                            "hr.CATEGORY AS MASTER_ROOM_CATEGORY",
                            "hr.FLOOR AS MASTER_ROOM_FLOOR",
                            "hr.BASE_RATE AS MASTER_BASE_RATE"
                                ), "HOTEL_BOOKING_ROOMS br")
                        ->leftJoin("HOTEL_ROOMS hr", "br.ROOM_ID", "hr.ID")
                        ->where(array("br.BOOKING_ID" => $id))
                        ->fetchAll();
                if (!$rooms) {
                    $rooms = array();
                }

                $cancelReasonRaw = isset($row["CANCEL_REASON"]) ? $row["CANCEL_REASON"] : "";
                $row["CANCEL_REASON_RAW"] = $cancelReasonRaw;
                $row["CANCEL_REASON_TEXT"] = $this->cleanCancelReason($cancelReasonRaw);
                $row["CANCELLED_AT_DISPLAY"] = $this->getCancelAuditValue($cancelReasonRaw, "Cancelled At");
                $row["CANCELLED_BY_DISPLAY"] = $this->getCancelAuditValue($cancelReasonRaw, "Cancelled By");
                $row["CANCEL_OLD_STATUS_DISPLAY"] = $this->getCancelAuditValue($cancelReasonRaw, "Old Status");
                $row["CANCEL_RELEASED_ROOMS_DISPLAY"] = $this->getCancelAuditValue($cancelReasonRaw, "Released Rooms");

                if ($row["CANCELLED_AT_DISPLAY"] === "" && isset($row["UPDATED_AT"])) {
                    $row["CANCELLED_AT_DISPLAY"] = $this->formatHotelDateTime($row["UPDATED_AT"]);
                }
                if ($row["CANCELLED_BY_DISPLAY"] === "" && isset($row["CANCELLED_BY"])) {
                    $row["CANCELLED_BY_DISPLAY"] = $row["CANCELLED_BY"];
                }

                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $row["ROOMS"] = $rooms;
                $response["RS"] = $row;
            }
        }

        echo json_encode($response);
    }

}
