<?php

class loyalty extends Controller {

    private $database = null;
    private $userId = 0;
    private $companyId = 0;

    public function index() {
        
    }

    private function init_auth() {
        Session::apiHeader();
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->companyId = $auth->getId();
        $this->userId = $auth->getuId();
        $this->database = $auth->getDatabase();

        return $isAuth;
    }

    private function get_default_settings() {
        return array(
            "IS_ENABLED" => 0,
            "EARN_ON_SALE" => 1,
            "REDEEM_ON_SALE" => 1,
            "REVERSE_ON_SALE_RETURN" => 1,
            "POINTS_PER_AMOUNT" => 0,
            "AMOUNT_PER_POINT" => 100,
            "POINT_VALUE" => 1,
            "MIN_BILL_FOR_EARNING" => 0,
            "MIN_BILL_FOR_REDEMPTION" => 0,
            "MIN_POINTS_FOR_REDEMPTION" => 0,
            "MAX_REDEEM_PERCENT" => 0,
            "EXPIRY_DAYS" => 0,
            "ROUNDING_RULE" => "FLOOR",
            "EXCLUDE_DISCOUNTED_BILLS" => 0,
            "SILVER_POINTS_THRESHOLD" => 200,
            "GOLD_POINTS_THRESHOLD" => 500,
            "PLATINUM_POINTS_THRESHOLD" => 1000,
            "SILVER_LIFETIME_THRESHOLD" => 1000,
            "GOLD_LIFETIME_THRESHOLD" => 2500,
            "PLATINUM_LIFETIME_THRESHOLD" => 5000
        );
    }

    private function get_settings_row($db) {
        $settings = $db->select(array(
                    "ID", "IS_ENABLED", "EARN_ON_SALE", "REDEEM_ON_SALE", "REVERSE_ON_SALE_RETURN",
                    "POINTS_PER_AMOUNT", "AMOUNT_PER_POINT", "POINT_VALUE",
                    "MIN_BILL_FOR_EARNING", "MIN_BILL_FOR_REDEMPTION", "MIN_POINTS_FOR_REDEMPTION",
                    "MAX_REDEEM_PERCENT", "EXPIRY_DAYS", "ROUNDING_RULE", "EXCLUDE_DISCOUNTED_BILLS",
                    "SILVER_POINTS_THRESHOLD", "GOLD_POINTS_THRESHOLD", "PLATINUM_POINTS_THRESHOLD",
                    "SILVER_LIFETIME_THRESHOLD", "GOLD_LIFETIME_THRESHOLD", "PLATINUM_LIFETIME_THRESHOLD"
                ), tableName::LOYALTY_SETTINGS)
                ->filter(" COMPANY_ID = ? AND IS_ACTIVE = ? ", array($this->companyId, 1))
                ->fetchRow();

        return array_merge($this->get_default_settings(), is_array($settings) ? $settings : array());
    }

    private function get_customer_context($arr, $db) {
        $ledgerId = 0;
        $customerId = 0;

        if (isset($arr["CUSTOMER_LEDGER_ID"])) {
            $ledgerId = intval($arr["CUSTOMER_LEDGER_ID"]);
        } elseif (isset($arr["LEDGER_ID"])) {
            $ledgerId = intval($arr["LEDGER_ID"]);
        }

        if (isset($arr["CUSTOMER_ID"])) {
            $customerId = intval($arr["CUSTOMER_ID"]);
        }

        $customer = array();
        if ($customerId > 0) {
            $customer = $db->select(array(
                        "ID", "LEDGER_ID", "FULL_NAME", "LOYALTY_POINTS", "LIFETIME_POINTS_EARNED",
                        "LIFETIME_POINTS_REDEEMED", "CURRENT_TIER", "LAST_LOYALTY_ACTIVITY_ON"
                    ), tableName::CUSTOMERS)
                    ->where(array("ID" => $customerId))
                    ->fetchRow();

            if ($customer && $ledgerId <= 0) {
                $ledgerId = intval($customer["LEDGER_ID"]);
            }
        }

        $ledger = array();
        if ($ledgerId > 0) {
            $ledger = $db->select(array(
                        "ID", "LEDGER_NAME", "MEMBER_NO", "MEMBER_TYPE", "POINTS", "LOYALTY_POINTS",
                        "LIFETIME_POINTS_EARNED", "LIFETIME_POINTS_REDEEMED", "CURRENT_TIER",
                        "LAST_LOYALTY_ACTIVITY_ON", "PHONE_NO", "EMAIL"
                    ), tableName::LEDGER_MASTER)
                    ->where(array("ID" => $ledgerId))
                    ->fetchRow();

            if (!$customer) {
                $customer = $db->select(array(
                            "ID", "LEDGER_ID", "FULL_NAME", "LOYALTY_POINTS", "LIFETIME_POINTS_EARNED",
                            "LIFETIME_POINTS_REDEEMED", "CURRENT_TIER", "LAST_LOYALTY_ACTIVITY_ON"
                        ), tableName::CUSTOMERS)
                        ->filter(" LEDGER_ID = ? AND IS_ACTIVE = ? ", array($ledgerId, 1))
                        ->fetchRow();

                if ($customer) {
                    $customerId = intval($customer["ID"]);
                }
            }
        }

        return array(
            "LEDGER_ID" => $ledgerId,
            "CUSTOMER_ID" => $customerId,
            "LEDGER" => $ledger,
            "CUSTOMER" => $customer
        );
    }

    private function get_current_points($context) {
        if (isset($context["LEDGER"]["LOYALTY_POINTS"])) {
            return intval($context["LEDGER"]["LOYALTY_POINTS"]);
        }
        if (isset($context["LEDGER"]["POINTS"])) {
            return intval($context["LEDGER"]["POINTS"]);
        }
        if (isset($context["CUSTOMER"]["LOYALTY_POINTS"])) {
            return intval($context["CUSTOMER"]["LOYALTY_POINTS"]);
        }
        return 0;
    }

    private function derive_tier($points, $lifetimeEarned) {
        $db = new DbCompanyLoader($this->database);
        $settings = $this->get_settings_row($db);
        if ($points >= intval($settings["PLATINUM_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["PLATINUM_LIFETIME_THRESHOLD"])) {
            return "PLATINUM";
        }
        if ($points >= intval($settings["GOLD_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["GOLD_LIFETIME_THRESHOLD"])) {
            return "GOLD";
        }
        if ($points >= intval($settings["SILVER_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["SILVER_LIFETIME_THRESHOLD"])) {
            return "SILVER";
        }
        return "NEW";
    }

    private function build_transaction_payload($context, $txnType, $points, $pointRate, $amountValue, $openingBalance, $closingBalance, $referenceId, $referenceType, $remarks, $expiryOn, $longdate, $vchNo = '', $vchType = '', $masterId = 0) {
        $normalizedLongdate = intval($longdate);
        if ($normalizedLongdate > 9999999999) {
            $normalizedLongdate = intval(floor($normalizedLongdate / 1000));
        }

        return array(
            "COMPANY_ID" => $this->companyId,
            "CUSTOMER_LEDGER_ID" => intval($context["LEDGER_ID"]),
            "CUSTOMER_ID" => intval($context["CUSTOMER_ID"]),
            "MASTER_ID" => intval($masterId),
            "VCH_NO" => $vchNo,
            "VCH_TYPE" => $vchType,
            "TXN_TYPE" => $txnType,
            "POINTS" => intval($points),
            "POINT_RATE" => round(floatval($pointRate), 2),
            "AMOUNT_VALUE" => round(floatval($amountValue), 2),
            "OPENING_BALANCE" => intval($openingBalance),
            "CLOSING_BALANCE" => intval($closingBalance),
            "REFERENCE_ID" => intval($referenceId),
            "REFERENCE_TYPE" => $referenceType,
            "EXPIRY_ON" => intval($expiryOn),
            "LONGDATE" => $normalizedLongdate,
            "REMARKS" => $remarks,
            "STATUS" => "ACTIVE",
            "CREATE_ON" => Dates::get_current_millis(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => Dates::get_current_millis(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );
    }

    private function sync_customer_snapshots($context, $deltaPoints, $txnType) {
        $openingBalance = $this->get_current_points($context);
        $closingBalance = $openingBalance + intval($deltaPoints);
        if ($closingBalance < 0) {
            return array(
                "SUCCESS" => 0,
                "MASSAGE" => "INSUFFICIENT_POINTS",
                "OPENING_BALANCE" => $openingBalance,
                "CLOSING_BALANCE" => $openingBalance
            );
        }

        $lifetimeEarned = isset($context["LEDGER"]["LIFETIME_POINTS_EARNED"]) ? intval($context["LEDGER"]["LIFETIME_POINTS_EARNED"]) : 0;
        $lifetimeRedeemed = isset($context["LEDGER"]["LIFETIME_POINTS_REDEEMED"]) ? intval($context["LEDGER"]["LIFETIME_POINTS_REDEEMED"]) : 0;

        if ($txnType === "EARN" && $deltaPoints > 0) {
            $lifetimeEarned += intval($deltaPoints);
        }
        if (in_array($txnType, array("REDEEM", "EXPIRE"), true) && $deltaPoints < 0) {
            $lifetimeRedeemed += abs(intval($deltaPoints));
        }

        $tier = $this->derive_tier($closingBalance, $lifetimeEarned);
        $snapshotData = array(
            "POINTS" => $closingBalance,
            "LOYALTY_POINTS" => $closingBalance,
            "LIFETIME_POINTS_EARNED" => $lifetimeEarned,
            "LIFETIME_POINTS_REDEEMED" => $lifetimeRedeemed,
            "CURRENT_TIER" => $tier,
            "LAST_LOYALTY_ACTIVITY_ON" => Dates::get_current_millis(),
            "UPDATE_ON" => Dates::get_current_millis(),
            "UPDATE_BY" => $this->userId
        );

        $saveDb = new DbCompanySave($this->database);
        if (intval($context["LEDGER_ID"]) > 0) {
            $saveDb->set_table(tableName::LEDGER_MASTER)
                    ->set_columns($snapshotData)
                    ->update(array("ID" => intval($context["LEDGER_ID"])));
        }

        if (intval($context["CUSTOMER_ID"]) > 0) {
            $customerSnapshot = array(
                "LOYALTY_POINTS" => $closingBalance,
                "LIFETIME_POINTS_EARNED" => $lifetimeEarned,
                "LIFETIME_POINTS_REDEEMED" => $lifetimeRedeemed,
                "CURRENT_TIER" => $tier,
                "LAST_LOYALTY_ACTIVITY_ON" => Dates::get_current_millis(),
                "UPDATED_AT" => Dates::get_current_millis()
            );

            $saveDb->set_table(tableName::CUSTOMERS)
                    ->set_columns($customerSnapshot)
                    ->update(array("ID" => intval($context["CUSTOMER_ID"])));
        }

        return array(
            "SUCCESS" => 1,
            "MASSAGE" => "TXN_SUCCESS",
            "OPENING_BALANCE" => $openingBalance,
            "CLOSING_BALANCE" => $closingBalance,
            "CURRENT_TIER" => $tier,
            "LIFETIME_POINTS_EARNED" => $lifetimeEarned,
            "LIFETIME_POINTS_REDEEMED" => $lifetimeRedeemed
        );
    }

    public function get_settings() {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        if (!$this->init_auth()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $response["RS"] = $this->get_settings_row($db);
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        echo json_encode($response);
    }

    public function save_settings() {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED");
        if (!$this->init_auth()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $defaults = $this->get_default_settings();
        $data = array(
            "COMPANY_ID" => $this->companyId,
            "IS_ENABLED" => isset($arr["IS_ENABLED"]) ? intval($arr["IS_ENABLED"]) : $defaults["IS_ENABLED"],
            "EARN_ON_SALE" => isset($arr["EARN_ON_SALE"]) ? intval($arr["EARN_ON_SALE"]) : $defaults["EARN_ON_SALE"],
            "REDEEM_ON_SALE" => isset($arr["REDEEM_ON_SALE"]) ? intval($arr["REDEEM_ON_SALE"]) : $defaults["REDEEM_ON_SALE"],
            "REVERSE_ON_SALE_RETURN" => isset($arr["REVERSE_ON_SALE_RETURN"]) ? intval($arr["REVERSE_ON_SALE_RETURN"]) : $defaults["REVERSE_ON_SALE_RETURN"],
            "POINTS_PER_AMOUNT" => isset($arr["POINTS_PER_AMOUNT"]) ? floatval($arr["POINTS_PER_AMOUNT"]) : $defaults["POINTS_PER_AMOUNT"],
            "AMOUNT_PER_POINT" => isset($arr["AMOUNT_PER_POINT"]) ? floatval($arr["AMOUNT_PER_POINT"]) : $defaults["AMOUNT_PER_POINT"],
            "POINT_VALUE" => isset($arr["POINT_VALUE"]) ? floatval($arr["POINT_VALUE"]) : $defaults["POINT_VALUE"],
            "MIN_BILL_FOR_EARNING" => isset($arr["MIN_BILL_FOR_EARNING"]) ? floatval($arr["MIN_BILL_FOR_EARNING"]) : $defaults["MIN_BILL_FOR_EARNING"],
            "MIN_BILL_FOR_REDEMPTION" => isset($arr["MIN_BILL_FOR_REDEMPTION"]) ? floatval($arr["MIN_BILL_FOR_REDEMPTION"]) : $defaults["MIN_BILL_FOR_REDEMPTION"],
            "MIN_POINTS_FOR_REDEMPTION" => isset($arr["MIN_POINTS_FOR_REDEMPTION"]) ? intval($arr["MIN_POINTS_FOR_REDEMPTION"]) : $defaults["MIN_POINTS_FOR_REDEMPTION"],
            "MAX_REDEEM_PERCENT" => isset($arr["MAX_REDEEM_PERCENT"]) ? floatval($arr["MAX_REDEEM_PERCENT"]) : $defaults["MAX_REDEEM_PERCENT"],
            "EXPIRY_DAYS" => isset($arr["EXPIRY_DAYS"]) ? intval($arr["EXPIRY_DAYS"]) : $defaults["EXPIRY_DAYS"],
            "ROUNDING_RULE" => isset($arr["ROUNDING_RULE"]) ? trim($arr["ROUNDING_RULE"]) : $defaults["ROUNDING_RULE"],
            "EXCLUDE_DISCOUNTED_BILLS" => isset($arr["EXCLUDE_DISCOUNTED_BILLS"]) ? intval($arr["EXCLUDE_DISCOUNTED_BILLS"]) : $defaults["EXCLUDE_DISCOUNTED_BILLS"],
            "SILVER_POINTS_THRESHOLD" => isset($arr["SILVER_POINTS_THRESHOLD"]) ? intval($arr["SILVER_POINTS_THRESHOLD"]) : $defaults["SILVER_POINTS_THRESHOLD"],
            "GOLD_POINTS_THRESHOLD" => isset($arr["GOLD_POINTS_THRESHOLD"]) ? intval($arr["GOLD_POINTS_THRESHOLD"]) : $defaults["GOLD_POINTS_THRESHOLD"],
            "PLATINUM_POINTS_THRESHOLD" => isset($arr["PLATINUM_POINTS_THRESHOLD"]) ? intval($arr["PLATINUM_POINTS_THRESHOLD"]) : $defaults["PLATINUM_POINTS_THRESHOLD"],
            "SILVER_LIFETIME_THRESHOLD" => isset($arr["SILVER_LIFETIME_THRESHOLD"]) ? intval($arr["SILVER_LIFETIME_THRESHOLD"]) : $defaults["SILVER_LIFETIME_THRESHOLD"],
            "GOLD_LIFETIME_THRESHOLD" => isset($arr["GOLD_LIFETIME_THRESHOLD"]) ? intval($arr["GOLD_LIFETIME_THRESHOLD"]) : $defaults["GOLD_LIFETIME_THRESHOLD"],
            "PLATINUM_LIFETIME_THRESHOLD" => isset($arr["PLATINUM_LIFETIME_THRESHOLD"]) ? intval($arr["PLATINUM_LIFETIME_THRESHOLD"]) : $defaults["PLATINUM_LIFETIME_THRESHOLD"],
            "UPDATE_ON" => Dates::get_current_millis(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );

        if ($data["AMOUNT_PER_POINT"] <= 0) {
            echo json_encode(array("SUCCESS" => 0, "MASSAGE" => "INVALID_AMOUNT_PER_POINT"));
            return;
        }
        if ($data["POINT_VALUE"] < 0) {
            echo json_encode(array("SUCCESS" => 0, "MASSAGE" => "INVALID_POINT_VALUE"));
            return;
        }
        if (!in_array($data["ROUNDING_RULE"], array("FLOOR", "ROUND", "CEIL"), true)) {
            echo json_encode(array("SUCCESS" => 0, "MASSAGE" => "INVALID_ROUNDING_RULE"));
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $saveDb = new DbCompanySave($this->database);
        $existing = $db->select(array("ID"), tableName::LOYALTY_SETTINGS)
                ->filter(" COMPANY_ID = ? ", array($this->companyId))
                ->fetchRow();

        if ($existing) {
            $saveDb->set_table(tableName::LOYALTY_SETTINGS)
                    ->set_columns($data)
                    ->update(array("COMPANY_ID" => $this->companyId));
        } else {
            $data["CREATE_ON"] = Dates::get_current_millis();
            $data["CREATE_BY"] = $this->userId;
            $saveDb->set_table(tableName::LOYALTY_SETTINGS)
                    ->set_columns($data)
                    ->insert();
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "SETTINGS_SAVED";
        echo json_encode($response);
    }

    public function get_customer_balance() {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        if (!$this->init_auth()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $db = new DbCompanyLoader($this->database);
        $context = $this->get_customer_context($arr, $db);

        if (intval($context["LEDGER_ID"]) <= 0) {
            $response["MASSAGE"] = "CUSTOMER_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $settings = $this->get_settings_row($db);
        $balance = $this->get_current_points($context);
        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = array(
            "CUSTOMER_LEDGER_ID" => intval($context["LEDGER_ID"]),
            "CUSTOMER_ID" => intval($context["CUSTOMER_ID"]),
            "CUSTOMER_NAME" => isset($context["LEDGER"]["LEDGER_NAME"]) ? $context["LEDGER"]["LEDGER_NAME"] : (isset($context["CUSTOMER"]["FULL_NAME"]) ? $context["CUSTOMER"]["FULL_NAME"] : ""),
            "LOYALTY_POINTS" => $balance,
            "CURRENT_TIER" => isset($context["LEDGER"]["CURRENT_TIER"]) ? $context["LEDGER"]["CURRENT_TIER"] : "NEW",
            "LIFETIME_POINTS_EARNED" => isset($context["LEDGER"]["LIFETIME_POINTS_EARNED"]) ? intval($context["LEDGER"]["LIFETIME_POINTS_EARNED"]) : 0,
            "LIFETIME_POINTS_REDEEMED" => isset($context["LEDGER"]["LIFETIME_POINTS_REDEEMED"]) ? intval($context["LEDGER"]["LIFETIME_POINTS_REDEEMED"]) : 0,
            "LAST_LOYALTY_ACTIVITY_ON" => isset($context["LEDGER"]["LAST_LOYALTY_ACTIVITY_ON"]) ? intval($context["LEDGER"]["LAST_LOYALTY_ACTIVITY_ON"]) : 0,
            "SETTINGS" => $settings
        );
        echo json_encode($response);
    }

    public function get_customer_passbook() {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        if (!$this->init_auth()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $db = new DbCompanyLoader($this->database);
        $context = $this->get_customer_context($arr, $db);

        if (intval($context["LEDGER_ID"]) <= 0) {
            $response["MASSAGE"] = "CUSTOMER_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $startDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
        $endDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : Dates::get_current_millis();

        $rows = $db->select(array(
                    "ID", "TXN_TYPE", "POINTS", "POINT_RATE", "AMOUNT_VALUE", "OPENING_BALANCE",
                    "CLOSING_BALANCE", "VCH_NO", "VCH_TYPE", "REFERENCE_ID", "REFERENCE_TYPE",
                    "LONGDATE", "EXPIRY_ON", "REMARKS", "STATUS"
                ), tableName::LOYALTY_TRANSACTIONS)
                ->filter(" COMPANY_ID = ? AND CUSTOMER_LEDGER_ID = ? AND IS_ACTIVE = ? ", array($this->companyId, intval($context["LEDGER_ID"]), 1))
                ->order("LONGDATE", "DESC")
                ->fetchAll();

        $filteredRows = array();
        foreach ($rows as $row) {
            $longdate = isset($row["LONGDATE"]) ? intval($row["LONGDATE"]) : 0;
            if ($longdate > 9999999999) {
                $longdate = intval(floor($longdate / 1000));
            }

            if ($longdate >= $startDate && $longdate <= $endDate) {
                $row["LONGDATE"] = $longdate;
                $filteredRows[] = $row;
            }
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $filteredRows;
        echo json_encode($response);
    }

    public function preview_redemption() {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        if (!$this->init_auth()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $billAmount = isset($arr["BILL_AMOUNT"]) ? floatval($arr["BILL_AMOUNT"]) : 0;
        $requestedPoints = isset($arr["REQUESTED_POINTS"]) ? intval($arr["REQUESTED_POINTS"]) : 0;

        $db = new DbCompanyLoader($this->database);
        $settings = $this->get_settings_row($db);
        $context = $this->get_customer_context($arr, $db);
        $availablePoints = $this->get_current_points($context);

        if (!$settings["IS_ENABLED"] || !$settings["REDEEM_ON_SALE"]) {
            $response["MASSAGE"] = "LOYALTY_REDEMPTION_DISABLED";
            echo json_encode($response);
            return;
        }
        if ($billAmount <= 0) {
            $response["MASSAGE"] = "INVALID_BILL_AMOUNT";
            echo json_encode($response);
            return;
        }
        if ($billAmount < floatval($settings["MIN_BILL_FOR_REDEMPTION"])) {
            $response["MASSAGE"] = "BILL_NOT_ELIGIBLE_FOR_REDEMPTION";
            echo json_encode($response);
            return;
        }
        if ($availablePoints < intval($settings["MIN_POINTS_FOR_REDEMPTION"])) {
            $response["MASSAGE"] = "MINIMUM_POINTS_NOT_AVAILABLE";
            echo json_encode($response);
            return;
        }

        $maxValueByPercent = floatval($settings["MAX_REDEEM_PERCENT"]) > 0 ? ($billAmount * floatval($settings["MAX_REDEEM_PERCENT"]) / 100) : $billAmount;
        $maxPointsByPercent = floatval($settings["POINT_VALUE"]) > 0 ? floor($maxValueByPercent / floatval($settings["POINT_VALUE"])) : 0;
        $maxRedeemablePoints = min($availablePoints, $maxPointsByPercent > 0 ? $maxPointsByPercent : $availablePoints);

        $approvedPoints = $requestedPoints > 0 ? min($requestedPoints, $maxRedeemablePoints) : $maxRedeemablePoints;
        $redeemValue = round($approvedPoints * floatval($settings["POINT_VALUE"]), 2);

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = array(
            "AVAILABLE_POINTS" => $availablePoints,
            "MAX_REDEEMABLE_POINTS" => intval($maxRedeemablePoints),
            "APPROVED_POINTS" => intval($approvedPoints),
            "REDEEM_VALUE" => $redeemValue,
            "REMAINING_POINTS" => $availablePoints - intval($approvedPoints),
            "POINT_VALUE" => floatval($settings["POINT_VALUE"]),
            "MAX_REDEEM_PERCENT" => floatval($settings["MAX_REDEEM_PERCENT"])
        );
        echo json_encode($response);
    }

    public function manual_adjust_points() {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED");
        if (!$this->init_auth()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $points = isset($arr["POINTS"]) ? intval($arr["POINTS"]) : 0;
        $remarks = isset($arr["REMARKS"]) ? trim($arr["REMARKS"]) : "Manual loyalty adjustment";

        if ($points === 0) {
            $response["MASSAGE"] = "INVALID_POINTS";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $context = $this->get_customer_context($arr, $db);
        if (intval($context["LEDGER_ID"]) <= 0) {
            $response["MASSAGE"] = "CUSTOMER_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $saveDb = new DbCompanySave($this->database);
        $snapshot = $this->sync_customer_snapshots($context, $points, "ADJUST");
        if (intval($snapshot["SUCCESS"]) !== 1) {
            $response["MASSAGE"] = $snapshot["MASSAGE"];
            echo json_encode($response);
            return;
        }

        $txnData = $this->build_transaction_payload(
            $context,
            "ADJUST",
            $points,
            0,
            0,
            $snapshot["OPENING_BALANCE"],
            $snapshot["CLOSING_BALANCE"],
            0,
            "MANUAL",
            $remarks,
            0,
            Dates::get_current_millis()
        );

        $txnId = $saveDb->set_table(tableName::LOYALTY_TRANSACTIONS)
                ->set_columns($txnData)
                ->insert();
        if (intval($txnId) <= 0) {
            echo json_encode($response);
            return;
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "POINTS_ADJUSTED";
        $response["TXN_ID"] = $txnId;
        $response["RS"] = $snapshot;

        echo json_encode($response);
    }

    public function expire_points() {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED");
        if (!$this->init_auth()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $db = new DbCompanyLoader($this->database);
        $settings = $this->get_settings_row($db);
        $context = $this->get_customer_context($arr, $db);

        if (intval($context["LEDGER_ID"]) <= 0) {
            $response["MASSAGE"] = "CUSTOMER_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $pointsToExpire = isset($arr["POINTS"]) ? intval($arr["POINTS"]) : 0;
        if ($pointsToExpire <= 0 && intval($settings["EXPIRY_DAYS"]) > 0) {
            $eligibleExpired = $db->select(array("COALESCE(SUM(POINTS), 0) AS EXPIRED_POINTS"), tableName::LOYALTY_TRANSACTIONS)
                    ->filter(" COMPANY_ID = ? AND CUSTOMER_LEDGER_ID = ? AND TXN_TYPE = ? AND EXPIRY_ON > 0 AND EXPIRY_ON <= ? AND IS_ACTIVE = ? ", array($this->companyId, intval($context["LEDGER_ID"]), "EARN", Dates::get_current_millis(), 1))
                    ->fetchRow();
            $pointsToExpire = intval(isset($eligibleExpired["EXPIRED_POINTS"]) ? $eligibleExpired["EXPIRED_POINTS"] : 0);
        }

        $currentBalance = $this->get_current_points($context);
        $pointsToExpire = min($currentBalance, $pointsToExpire);

        if ($pointsToExpire <= 0) {
            $response["MASSAGE"] = "NO_POINTS_TO_EXPIRE";
            echo json_encode($response);
            return;
        }

        $saveDb = new DbCompanySave($this->database);
        $snapshot = $this->sync_customer_snapshots($context, -$pointsToExpire, "EXPIRE");
        if (intval($snapshot["SUCCESS"]) !== 1) {
            $response["MASSAGE"] = $snapshot["MASSAGE"];
            echo json_encode($response);
            return;
        }

        $txnData = $this->build_transaction_payload(
            $context,
            "EXPIRE",
            -$pointsToExpire,
            0,
            0,
            $snapshot["OPENING_BALANCE"],
            $snapshot["CLOSING_BALANCE"],
            0,
            "EXPIRY",
            "Expired loyalty points",
            0,
            Dates::get_current_millis()
        );

        $txnId = $saveDb->set_table(tableName::LOYALTY_TRANSACTIONS)
                ->set_columns($txnData)
                ->insert();
        if (intval($txnId) <= 0) {
            echo json_encode($response);
            return;
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "POINTS_EXPIRED";
        $response["TXN_ID"] = $txnId;
        $response["RS"] = $snapshot;

        echo json_encode($response);
    }

    public function dashboard_summary() {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        if (!$this->init_auth()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $startDate = isset($arr["START_DATE"]) ? Dates::get_first_millis($arr["START_DATE"]) : 0;
        $endDate = isset($arr["END_DATE"]) ? Dates::get_last_millis($arr["END_DATE"]) : Dates::get_current_millis();

        $db = new DbCompanyLoader($this->database);
        $summary = $db->select(array(
                    "COUNT(ID) AS TOTAL_TXNS",
                    "COUNT(DISTINCT CUSTOMER_LEDGER_ID) AS UNIQUE_CUSTOMERS",
                    "SUM(CASE WHEN TXN_TYPE = 'EARN' THEN POINTS ELSE 0 END) AS TOTAL_POINTS_EARNED",
                    "SUM(CASE WHEN TXN_TYPE = 'REDEEM' THEN ABS(POINTS) ELSE 0 END) AS TOTAL_POINTS_REDEEMED",
                    "SUM(CASE WHEN TXN_TYPE = 'EXPIRE' THEN ABS(POINTS) ELSE 0 END) AS TOTAL_POINTS_EXPIRED",
                    "SUM(CASE WHEN TXN_TYPE = 'REDEEM' THEN AMOUNT_VALUE ELSE 0 END) AS TOTAL_REDEEM_VALUE"
                ), tableName::LOYALTY_TRANSACTIONS)
                ->filter(" COMPANY_ID = ? AND LONGDATE >= ? AND LONGDATE <= ? AND IS_ACTIVE = ? ", array($this->companyId, $startDate, $endDate, 1))
                ->fetchRow();

        $topCustomers = $db->select(array(
                    "LT.CUSTOMER_LEDGER_ID",
                    "LM.LEDGER_NAME AS CUSTOMER_NAME",
                    "SUM(CASE WHEN LT.TXN_TYPE = 'EARN' THEN LT.POINTS ELSE 0 END) AS POINTS_EARNED",
                    "SUM(CASE WHEN LT.TXN_TYPE = 'REDEEM' THEN ABS(LT.POINTS) ELSE 0 END) AS POINTS_REDEEMED",
                    "MAX(LM.LOYALTY_POINTS) AS CURRENT_POINTS"
                ), tableName::LOYALTY_TRANSACTIONS . " LT")
                ->leftJoin(tableName::LEDGER_MASTER . " LM", "LM.ID", "LT.CUSTOMER_LEDGER_ID")
                ->filter(" LT.COMPANY_ID = ? AND LT.LONGDATE >= ? AND LT.LONGDATE <= ? AND LT.IS_ACTIVE = ? ", array($this->companyId, $startDate, $endDate, 1))
                ->groupBy("LT.CUSTOMER_LEDGER_ID, LM.LEDGER_NAME")
                ->order("POINTS_EARNED", "DESC")
                ->limit(10)
                ->fetchAll();

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = array(
            "SUMMARY" => is_array($summary) ? $summary : array(),
            "TOP_CUSTOMERS" => $topCustomers
        );
        echo json_encode($response);
    }
}
