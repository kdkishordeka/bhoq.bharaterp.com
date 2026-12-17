<?php

require_once __DIR__ . '/../core/GstDocumentMigrations.php';
require_once __DIR__ . '/../core/SaleLineQuantities.php';

class sale_save extends Controller {

    private $database = null;
    private $channel = "";
    private $create_by = 1;
    private $modify_by = 0;
    private $userId = 1;
    private $companyId = 0;
    private $tax_type = "GST";
    private $module = voucherNames::SALE;

    public function index() {
        
    }

    public function get_product_id_by_id($id) {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $id])->fetchRow();
            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function sanitize_loyalty_request_fields($data) {
        if (!is_array($data)) {
            return array();
        }

        $keys = [
            "REQUESTED_POINTS",
            "REDEEM_POINT",
            "LOYALTY_POINTS_REDEEM",
            "AVAILABLE_POINTS",
            "APPROVED_POINTS",
            "REDEEM_VALUE",
            "MAX_REDEEMABLE_POINTS",
            "REMAINING_POINTS"
        ];

        foreach ($keys as $key) {
            if (isset($data[$key])) {
                unset($data[$key]);
            }
        }

        return $data;
    }

    private function sync_loyalty_on_final_sale($masterId, $requestedRedeemPoints = 0) {
        $result = array("SUCCESS" => 1, "MASSAGE" => "LOYALTY_SKIPPED", "RS" => array());
        if (intval($masterId) <= 0 || intval($this->companyId) <= 0) {
            return $result;
        }

        $db = new DbCompanyLoader($this->database);
        $saveDb = new DbCompanySave($this->database);
        $master = $db->select(array(
                    "ID", "LEDGER_ID", "LONGDATE", "VCH_NO", "VCH_TYPE", "GRAND_TOTAL",
                    "TOTAL_DISC_AMOUNT", "ADJUSTMENT", "CALCULATE_POINT", "REEDEM_POINT"
                        ), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("ID" => intval($masterId)))
                ->fetchRow();

        if (!$master || intval($master["LEDGER_ID"]) <= 0) {
            return $result;
        }

        $settings = array(
            "IS_ENABLED" => 0,
            "EARN_ON_SALE" => 1,
            "REDEEM_ON_SALE" => 1,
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
        $settingsRow = $db->select(array(
                    "IS_ENABLED", "EARN_ON_SALE", "REDEEM_ON_SALE", "AMOUNT_PER_POINT", "POINT_VALUE",
                    "MIN_BILL_FOR_EARNING", "MIN_BILL_FOR_REDEMPTION", "MIN_POINTS_FOR_REDEMPTION",
                    "MAX_REDEEM_PERCENT", "EXPIRY_DAYS", "ROUNDING_RULE", "EXCLUDE_DISCOUNTED_BILLS",
                    "SILVER_POINTS_THRESHOLD", "GOLD_POINTS_THRESHOLD", "PLATINUM_POINTS_THRESHOLD",
                    "SILVER_LIFETIME_THRESHOLD", "GOLD_LIFETIME_THRESHOLD", "PLATINUM_LIFETIME_THRESHOLD"
                        ), tableName::LOYALTY_SETTINGS)
                ->filter(" COMPANY_ID = ? AND IS_ACTIVE = ? ", array(intval($this->companyId), 1))
                ->fetchRow();
        if (is_array($settingsRow)) {
            $settings = array_merge($settings, $settingsRow);
        }

        $ledger = $db->select(array(
                    "ID", "POINTS", "LOYALTY_POINTS", "LIFETIME_POINTS_EARNED",
                    "LIFETIME_POINTS_REDEEMED", "CURRENT_TIER"
                        ), tableName::LEDGER_MASTER)
                ->where(array("ID" => intval($master["LEDGER_ID"])))
                ->fetchRow();
        if (!$ledger) {
            return $result;
        }

        $customer = $db->select(array(
                    "ID", "LEDGER_ID", "LOYALTY_POINTS", "LIFETIME_POINTS_EARNED",
                    "LIFETIME_POINTS_REDEEMED", "CURRENT_TIER"
                        ), tableName::CUSTOMERS)
                ->filter(" LEDGER_ID = ? AND IS_ACTIVE = ? ", array(intval($master["LEDGER_ID"]), 1))
                ->fetchRow();

        $pointsBalance = 0;
        if (isset($ledger["LOYALTY_POINTS"])) {
            $pointsBalance = intval($ledger["LOYALTY_POINTS"]);
        } else if (isset($ledger["POINTS"])) {
            $pointsBalance = intval($ledger["POINTS"]);
        } else if (is_array($customer) && isset($customer["LOYALTY_POINTS"])) {
            $pointsBalance = intval($customer["LOYALTY_POINTS"]);
        }
        $lifetimeEarned = isset($ledger["LIFETIME_POINTS_EARNED"]) ? intval($ledger["LIFETIME_POINTS_EARNED"]) : 0;
        $lifetimeRedeemed = isset($ledger["LIFETIME_POINTS_REDEEMED"]) ? intval($ledger["LIFETIME_POINTS_REDEEMED"]) : 0;

        $existingRows = $db->select(array("ID", "TXN_TYPE", "POINTS"), tableName::LOYALTY_TRANSACTIONS)
                ->filter(" COMPANY_ID = ? AND MASTER_ID = ? AND REFERENCE_TYPE = ? AND IS_ACTIVE = ? ", array(intval($this->companyId), intval($masterId), "SALE_INVOICE", 1))
                ->order("ID", "ASC")
                ->fetchAll();

        $hadExistingRedeem = false;
        foreach ($existingRows as $row) {
            $txnPoints = abs(intval($row["POINTS"]));
            if ($row["TXN_TYPE"] === "EARN") {
                $pointsBalance = max(0, $pointsBalance - $txnPoints);
                $lifetimeEarned = max(0, $lifetimeEarned - $txnPoints);
            }
            if ($row["TXN_TYPE"] === "REDEEM") {
                $hadExistingRedeem = true;
                $pointsBalance += $txnPoints;
                $lifetimeRedeemed = max(0, $lifetimeRedeemed - $txnPoints);
            }

            $deactivated = $saveDb->set_table(tableName::LOYALTY_TRANSACTIONS)
                    ->set_columns(array(
                        "IS_ACTIVE" => 0,
                        "STATUS" => "REVERSED",
                        "UPDATE_ON" => Dates::get_current_millis(),
                        "UPDATE_BY" => $this->userId
                    ))
                    ->update(["ID" => $row["ID"]]);

            if (intval($deactivated) !== 1) {
                $result["SUCCESS"] = 0;
                return $result;
            }
        }

        $tier = "NEW";
        if ($pointsBalance >= intval($settings["PLATINUM_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["PLATINUM_LIFETIME_THRESHOLD"])) {
            $tier = "PLATINUM";
        } else if ($pointsBalance >= intval($settings["GOLD_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["GOLD_LIFETIME_THRESHOLD"])) {
            $tier = "GOLD";
        } else if ($pointsBalance >= intval($settings["SILVER_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["SILVER_LIFETIME_THRESHOLD"])) {
            $tier = "SILVER";
        }
        $now = Dates::get_current_millis();
        $ledgerOk = $saveDb->set_table(tableName::LEDGER_MASTER)
                ->set_columns(array(
                    "POINTS" => intval($pointsBalance),
                    "LOYALTY_POINTS" => intval($pointsBalance),
                    "LIFETIME_POINTS_EARNED" => intval($lifetimeEarned),
                    "LIFETIME_POINTS_REDEEMED" => intval($lifetimeRedeemed),
                    "CURRENT_TIER" => $tier,
                    "LAST_LOYALTY_ACTIVITY_ON" => $now,
                    "UPDATE_ON" => $now,
                    "UPDATE_BY" => $this->userId
                ))
                ->update(array("ID" => intval($ledger["ID"])));
        if (intval($ledgerOk) !== 1) {
            $result["SUCCESS"] = 0;
            return $result;
        }
        if (is_array($customer) && intval($customer["ID"]) > 0) {
            $customerOk = $saveDb->set_table(tableName::CUSTOMERS)
                    ->set_columns(array(
                        "LOYALTY_POINTS" => intval($pointsBalance),
                        "LIFETIME_POINTS_EARNED" => intval($lifetimeEarned),
                        "LIFETIME_POINTS_REDEEMED" => intval($lifetimeRedeemed),
                        "CURRENT_TIER" => $tier,
                        "LAST_LOYALTY_ACTIVITY_ON" => $now,
                        "UPDATED_AT" => $now
                    ))
                    ->update(array("ID" => intval($customer["ID"])));
            if (intval($customerOk) !== 1) {
                $result["SUCCESS"] = 0;
                return $result;
            }
        }

        $redeemPoints = 0;
        $redeemValue = 0;
        if (intval($settings["IS_ENABLED"]) === 1 && intval($settings["REDEEM_ON_SALE"]) === 1 && intval($requestedRedeemPoints) > 0 && floatval($settings["POINT_VALUE"]) > 0) {
            $billAmount = floatval($master["GRAND_TOTAL"]);
            $minimumBill = floatval($settings["MIN_BILL_FOR_REDEMPTION"]);
            $minimumPoints = intval($settings["MIN_POINTS_FOR_REDEMPTION"]);
            if ($billAmount >= $minimumBill && $pointsBalance >= $minimumPoints) {
                $maxValueByPercent = floatval($settings["MAX_REDEEM_PERCENT"]) > 0 ? ($billAmount * floatval($settings["MAX_REDEEM_PERCENT"]) / 100) : $billAmount;
                $maxPointsByPercent = intval(floor($maxValueByPercent / floatval($settings["POINT_VALUE"])));
                $maxRedeemablePoints = $maxPointsByPercent > 0 ? min($pointsBalance, $maxPointsByPercent) : $pointsBalance;
                $redeemPoints = min(intval($requestedRedeemPoints), $maxRedeemablePoints);
                $redeemValue = round($redeemPoints * floatval($settings["POINT_VALUE"]), 2);
            }
        }

        $masterUpdate = array(
            "REEDEM_POINT" => intval($redeemPoints),
            "CALCULATE_POINT" => 0,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        );
        if ($hadExistingRedeem || $redeemPoints > 0) {
            $masterUpdate["ADJUSTMENT"] = round(floatval($redeemValue), 2);
        }

        $updatedMaster = $saveDb->set_table(tableName::T_INV_VOUCHER_MASTER)
                ->set_columns($masterUpdate)
                ->update(["ID" => intval($masterId)]);
        if (intval($updatedMaster) !== 1) {
            $result["SUCCESS"] = 0;
            return $result;
        }

        $this->summary_update_sale($masterId);
        $this->summary_ledgers_sales($masterId);

        $master = $db->select(array(
                    "ID", "LEDGER_ID", "LONGDATE", "VCH_NO", "VCH_TYPE", "GRAND_TOTAL",
                    "TOTAL_DISC_AMOUNT", "ADJUSTMENT", "CALCULATE_POINT", "REEDEM_POINT"
                        ), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("ID" => intval($masterId)))
                ->fetchRow();

        if (!$master) {
            $result["SUCCESS"] = 0;
            return $result;
        }

        if ($redeemPoints > 0) {
            $openingBalance = $pointsBalance;
            $pointsBalance = max(0, $pointsBalance - $redeemPoints);
            $lifetimeRedeemed += $redeemPoints;
            $tier = "NEW";
            if ($pointsBalance >= intval($settings["PLATINUM_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["PLATINUM_LIFETIME_THRESHOLD"])) {
                $tier = "PLATINUM";
            } else if ($pointsBalance >= intval($settings["GOLD_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["GOLD_LIFETIME_THRESHOLD"])) {
                $tier = "GOLD";
            } else if ($pointsBalance >= intval($settings["SILVER_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["SILVER_LIFETIME_THRESHOLD"])) {
                $tier = "SILVER";
            }
            $now = Dates::get_current_millis();
            $ledgerOk = $saveDb->set_table(tableName::LEDGER_MASTER)
                    ->set_columns(array(
                        "POINTS" => intval($pointsBalance),
                        "LOYALTY_POINTS" => intval($pointsBalance),
                        "LIFETIME_POINTS_EARNED" => intval($lifetimeEarned),
                        "LIFETIME_POINTS_REDEEMED" => intval($lifetimeRedeemed),
                        "CURRENT_TIER" => $tier,
                        "LAST_LOYALTY_ACTIVITY_ON" => $now,
                        "UPDATE_ON" => $now,
                        "UPDATE_BY" => $this->userId
                    ))
                    ->update(array("ID" => intval($ledger["ID"])));
            if (intval($ledgerOk) !== 1) {
                $result["SUCCESS"] = 0;
                return $result;
            }
            if (is_array($customer) && intval($customer["ID"]) > 0) {
                $customerOk = $saveDb->set_table(tableName::CUSTOMERS)
                        ->set_columns(array(
                            "LOYALTY_POINTS" => intval($pointsBalance),
                            "LIFETIME_POINTS_EARNED" => intval($lifetimeEarned),
                            "LIFETIME_POINTS_REDEEMED" => intval($lifetimeRedeemed),
                            "CURRENT_TIER" => $tier,
                            "LAST_LOYALTY_ACTIVITY_ON" => $now,
                            "UPDATED_AT" => $now
                        ))
                        ->update(array("ID" => intval($customer["ID"])));
                if (intval($customerOk) !== 1) {
                    $result["SUCCESS"] = 0;
                    return $result;
                }
            }

            $txnNow = Dates::get_current_millis();
            $redeemTxnId = $saveDb->set_table(tableName::LOYALTY_TRANSACTIONS)
                    ->set_columns(array(
                        "COMPANY_ID" => intval($this->companyId),
                        "CUSTOMER_LEDGER_ID" => intval($master["LEDGER_ID"]),
                        "CUSTOMER_ID" => is_array($customer) ? intval($customer["ID"]) : 0,
                        "MASTER_ID" => intval($master["ID"]),
                        "VCH_NO" => $master["VCH_NO"],
                        "VCH_TYPE" => $master["VCH_TYPE"],
                        "TXN_TYPE" => "REDEEM",
                        "POINTS" => intval($redeemPoints),
                        "POINT_RATE" => round(floatval($settings["POINT_VALUE"]), 2),
                        "AMOUNT_VALUE" => round(floatval($redeemValue), 2),
                        "OPENING_BALANCE" => intval($openingBalance),
                        "CLOSING_BALANCE" => intval($pointsBalance),
                        "REFERENCE_ID" => intval($master["ID"]),
                        "REFERENCE_TYPE" => "SALE_INVOICE",
                        "EXPIRY_ON" => 0,
                        "LONGDATE" => intval($master["LONGDATE"]),
                        "REMARKS" => "Points redeemed against sale invoice",
                        "STATUS" => "ACTIVE",
                        "CREATE_ON" => $txnNow,
                        "CREATE_BY" => $this->userId,
                        "UPDATE_ON" => $txnNow,
                        "UPDATE_BY" => $this->userId,
                        "IS_ACTIVE" => 1
                    ))
                    ->insert();
            if (intval($redeemTxnId) <= 0) {
                $result["SUCCESS"] = 0;
                return $result;
            }
        }

        $earnPoints = 0;
        if (intval($settings["IS_ENABLED"]) === 1 && intval($settings["EARN_ON_SALE"]) === 1) {
            $eligibleAmount = floatval($master["GRAND_TOTAL"]);
            $hasDiscount = floatval($master["TOTAL_DISC_AMOUNT"]) > 0;
            if ($eligibleAmount >= floatval($settings["MIN_BILL_FOR_EARNING"]) && !(intval($settings["EXCLUDE_DISCOUNTED_BILLS"]) === 1 && $hasDiscount) && floatval($settings["AMOUNT_PER_POINT"]) > 0) {
                $rawEarnPoints = $eligibleAmount / floatval($settings["AMOUNT_PER_POINT"]);
                if (strtoupper($settings["ROUNDING_RULE"]) === "CEIL") {
                    $earnPoints = intval(ceil($rawEarnPoints));
                } else if (strtoupper($settings["ROUNDING_RULE"]) === "ROUND") {
                    $earnPoints = intval(round($rawEarnPoints));
                } else {
                    $earnPoints = intval(floor($rawEarnPoints));
                }
            }
        }

        if ($earnPoints > 0) {
            $updatedEarn = $saveDb->set_table(tableName::T_INV_VOUCHER_MASTER)
                    ->set_columns(array(
                        "CALCULATE_POINT" => intval($earnPoints),
                        "UPDATE_ON" => time(),
                        "UPDATE_BY" => $this->userId
                    ))
                    ->update(array("ID" => intval($masterId)));

            if (intval($updatedEarn) !== 1) {
                $result["SUCCESS"] = 0;
                return $result;
            }

            $openingBalance = $pointsBalance;
            $pointsBalance += $earnPoints;
            $lifetimeEarned += $earnPoints;
            $tier = "NEW";
            if ($pointsBalance >= intval($settings["PLATINUM_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["PLATINUM_LIFETIME_THRESHOLD"])) {
                $tier = "PLATINUM";
            } else if ($pointsBalance >= intval($settings["GOLD_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["GOLD_LIFETIME_THRESHOLD"])) {
                $tier = "GOLD";
            } else if ($pointsBalance >= intval($settings["SILVER_POINTS_THRESHOLD"]) || $lifetimeEarned >= intval($settings["SILVER_LIFETIME_THRESHOLD"])) {
                $tier = "SILVER";
            }
            $now = Dates::get_current_millis();
            $ledgerOk = $saveDb->set_table(tableName::LEDGER_MASTER)
                    ->set_columns(array(
                        "POINTS" => intval($pointsBalance),
                        "LOYALTY_POINTS" => intval($pointsBalance),
                        "LIFETIME_POINTS_EARNED" => intval($lifetimeEarned),
                        "LIFETIME_POINTS_REDEEMED" => intval($lifetimeRedeemed),
                        "CURRENT_TIER" => $tier,
                        "LAST_LOYALTY_ACTIVITY_ON" => $now,
                        "UPDATE_ON" => $now,
                        "UPDATE_BY" => $this->userId
                    ))
                    ->update(array("ID" => intval($ledger["ID"])));
            if (intval($ledgerOk) !== 1) {
                $result["SUCCESS"] = 0;
                return $result;
            }
            if (is_array($customer) && intval($customer["ID"]) > 0) {
                $customerOk = $saveDb->set_table(tableName::CUSTOMERS)
                        ->set_columns(array(
                            "LOYALTY_POINTS" => intval($pointsBalance),
                            "LIFETIME_POINTS_EARNED" => intval($lifetimeEarned),
                            "LIFETIME_POINTS_REDEEMED" => intval($lifetimeRedeemed),
                            "CURRENT_TIER" => $tier,
                            "LAST_LOYALTY_ACTIVITY_ON" => $now,
                            "UPDATED_AT" => $now
                        ))
                        ->update(array("ID" => intval($customer["ID"])));
                if (intval($customerOk) !== 1) {
                    $result["SUCCESS"] = 0;
                    return $result;
                }
            }

            $expiryOn = intval($settings["EXPIRY_DAYS"]) > 0 ? (intval($master["LONGDATE"]) + (intval($settings["EXPIRY_DAYS"]) * Dates::$one_day_millis)) : 0;
            $txnNow = Dates::get_current_millis();
            $earnTxnId = $saveDb->set_table(tableName::LOYALTY_TRANSACTIONS)
                    ->set_columns(array(
                        "COMPANY_ID" => intval($this->companyId),
                        "CUSTOMER_LEDGER_ID" => intval($master["LEDGER_ID"]),
                        "CUSTOMER_ID" => is_array($customer) ? intval($customer["ID"]) : 0,
                        "MASTER_ID" => intval($master["ID"]),
                        "VCH_NO" => $master["VCH_NO"],
                        "VCH_TYPE" => $master["VCH_TYPE"],
                        "TXN_TYPE" => "EARN",
                        "POINTS" => intval($earnPoints),
                        "POINT_RATE" => round(floatval($settings["AMOUNT_PER_POINT"]), 2),
                        "AMOUNT_VALUE" => round(floatval($master["GRAND_TOTAL"]), 2),
                        "OPENING_BALANCE" => intval($openingBalance),
                        "CLOSING_BALANCE" => intval($pointsBalance),
                        "REFERENCE_ID" => intval($master["ID"]),
                        "REFERENCE_TYPE" => "SALE_INVOICE",
                        "EXPIRY_ON" => intval($expiryOn),
                        "LONGDATE" => intval($master["LONGDATE"]),
                        "REMARKS" => "Points earned on sale invoice",
                        "STATUS" => "ACTIVE",
                        "CREATE_ON" => $txnNow,
                        "CREATE_BY" => $this->userId,
                        "UPDATE_ON" => $txnNow,
                        "UPDATE_BY" => $this->userId,
                        "IS_ACTIVE" => 1
                    ))
                    ->insert();
            if (intval($earnTxnId) <= 0) {
                $result["SUCCESS"] = 0;
                return $result;
            }
        }

        $result["MASSAGE"] = "LOYALTY_SYNCED";
        $result["RS"] = array(
            "MASTER_ID" => intval($masterId),
            "REEDEM_POINT" => intval($redeemPoints),
            "CALCULATE_POINT" => intval($earnPoints),
            "ADJUSTMENT" => round(floatval($redeemValue), 2)
        );
        return $result;
    }

    private function sync_coupon_usage_on_final_sale($masterId) {
        $result = array("SUCCESS" => 1, "MASSAGE" => "COUPON_USAGE_SKIPPED", "RS" => array());
        if (intval($masterId) <= 0) {
            return $result;
        }

        $db = new DbCompanyLoader($this->database);
        $saveDb = new DbCompanySave($this->database);
        $master = $db->select(array(
                    "ID", "LEDGER_ID", "COUPON_ID", "COUPON_CODE", "COUPON_DISCOUNT"
                        ), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("ID" => intval($masterId)))
                ->fetchRow();

        if (!$master) {
            $result["SUCCESS"] = 0;
            $result["MASSAGE"] = "INVOICE_NOT_FOUND";
            return $result;
        }

        $existingRows = $db->select(array("ID"), tableName::T_COUPON_USAGE)
                ->filter(" INVOICE_ID = ? ", array(intval($masterId)))
                ->order("ID", "ASC")
                ->fetchAll();

        if (intval($master["COUPON_ID"]) <= 0 || floatval($master["COUPON_DISCOUNT"]) <= 0 || trim($master["COUPON_CODE"]) === "") {
            foreach ($existingRows as $row) {
                $saveDb->set_table(tableName::T_COUPON_USAGE)
                        ->set_columns(array("STATUS" => 0))
                        ->update(array("ID" => intval($row["ID"])));
            }
            $result["MASSAGE"] = "COUPON_USAGE_REMOVED";
            return $result;
        }

        $usageData = array(
            "COUPON_ID" => intval($master["COUPON_ID"]),
            "CLIENT_ID" => intval($master["LEDGER_ID"]),
            "INVOICE_ID" => intval($master["ID"]),
            "USAGE_DATE" => Dates::get_current_millis(),
            "DISCOUNT_APPLIED" => round(floatval($master["COUPON_DISCOUNT"]), 2),
            "STATUS" => 1
        );

        if (count($existingRows) > 0) {
            $primaryId = intval($existingRows[0]["ID"]);
            $updated = $saveDb->set_table(tableName::T_COUPON_USAGE)
                    ->set_columns($usageData)
                    ->update(array("ID" => $primaryId));
            if (intval($updated) !== 1) {
                $result["SUCCESS"] = 0;
                $result["MASSAGE"] = "COUPON_USAGE_UPDATE_FAILED";
                return $result;
            }

            for ($i = 1; $i < count($existingRows); $i++) {
                $saveDb->set_table(tableName::T_COUPON_USAGE)
                        ->set_columns(array("STATUS" => 0))
                        ->update(array("ID" => intval($existingRows[$i]["ID"])));
            }
            $usageId = $primaryId;
        } else {
            $usageId = $saveDb->set_table(tableName::T_COUPON_USAGE)
                    ->set_columns($usageData)
                    ->insert();
            if (intval($usageId) <= 0) {
                $result["SUCCESS"] = 0;
                $result["MASSAGE"] = "COUPON_USAGE_INSERT_FAILED";
                return $result;
            }
        }

        $usageData["ID"] = intval($usageId);
        $result["MASSAGE"] = "COUPON_USAGE_SYNCED";
        $result["RS"] = $usageData;
        return $result;
    }

    private function prepare_gift_card_payment($masterId, $paymentData) {
        $result = array("SUCCESS" => 1, "MASSAGE" => "GIFT_CARD_SKIPPED", "COLUMNS" => array(), "RS" => array());
        if (intval($masterId) <= 0 || !is_array($paymentData)) {
            return $result;
        }

        $giftAmount = isset($paymentData["RECEIPT_TO_GIFT_CARD"]) ? round(floatval($paymentData["RECEIPT_TO_GIFT_CARD"]), 2) : 0;
        $giftCode = isset($paymentData["GIFT_CARD_CODE"]) ? strtoupper(trim($paymentData["GIFT_CARD_CODE"])) : "";

        $db = new DbCompanyLoader($this->database);
        $saveDb = new DbCompanySave($this->database);
        $master = $db->select(array("ID", "GIFT_CARD_ID", "GIFT_CARD_CODE", "RECEIPT_TO_GIFT_CARD"), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("ID" => intval($masterId)))
                ->fetchRow();

        if (!$master) {
            $result["SUCCESS"] = 0;
            $result["MASSAGE"] = "INVOICE_NOT_FOUND";
            return $result;
        }

        $oldCardId = intval($master["GIFT_CARD_ID"]);
        $oldAmount = round(floatval($master["RECEIPT_TO_GIFT_CARD"]), 2);

        if ($giftAmount <= 0 && $giftCode === "") {
            if ($oldCardId > 0 && $oldAmount > 0) {
                $oldCard = $db->select(array(" * "), tableName::T_GIFT_CARDS)
                        ->where(array("ID" => $oldCardId))
                        ->fetchRow();
                if ($oldCard) {
                    $openingBalance = round(floatval($oldCard["BALANCE_AMOUNT"]), 2);
                    $restoredBalance = round(floatval($oldCard["BALANCE_AMOUNT"]) + $oldAmount, 2);
                    $saveDb->set_table(tableName::T_GIFT_CARDS)
                            ->set_columns(array(
                                "BALANCE_AMOUNT" => $restoredBalance,
                                "STATUS" => "ACTIVE",
                                "UPDATE_ON" => Dates::get_current_millis(),
                                "UPDATE_BY" => $this->userId
                            ))
                            ->update(array("ID" => $oldCardId));
                    $this->record_gift_card_transaction(array(
                        "GIFT_CARD_ID" => $oldCardId,
                        "CARD_CODE" => $oldCard["CARD_CODE"],
                        "INVOICE_ID" => intval($masterId),
                        "TXN_TYPE" => "RESTORE",
                        "AMOUNT" => $oldAmount,
                        "OPENING_BALANCE" => $openingBalance,
                        "CLOSING_BALANCE" => $restoredBalance,
                        "REMARKS" => "Gift card payment removed from sale"
                    ));
                }
            }
            $result["COLUMNS"] = array(
                "GIFT_CARD_ID" => 0,
                "GIFT_CARD_CODE" => "",
                "RECEIPT_TO_GIFT_CARD" => 0
            );
            $result["MASSAGE"] = "GIFT_CARD_REMOVED";
            return $result;
        }

        if ($giftAmount <= 0 || $giftCode === "") {
            $result["SUCCESS"] = 0;
            $result["MASSAGE"] = "GIFT_CARD_CODE_AND_AMOUNT_REQUIRED";
            return $result;
        }

        $card = $db->select(array(" * "), tableName::T_GIFT_CARDS)
                ->filter(" UPPER(CARD_CODE) = ? AND IS_ACTIVE = ? ", array($giftCode, 1))
                ->fetchRow();
        if (!$card) {
            $result["SUCCESS"] = 0;
            $result["MASSAGE"] = "GIFT_CARD_NOT_FOUND";
            return $result;
        }
        if (intval($card["EXPIRY_DATE"]) > 0 && Dates::get_current_millis() > intval($card["EXPIRY_DATE"])) {
            $result["SUCCESS"] = 0;
            $result["MASSAGE"] = "GIFT_CARD_EXPIRED";
            return $result;
        }
        if (strtoupper($card["STATUS"]) !== "ACTIVE" && intval($card["ID"]) !== $oldCardId) {
            $result["SUCCESS"] = 0;
            $result["MASSAGE"] = "GIFT_CARD_NOT_ACTIVE";
            return $result;
        }

        $effectiveBalance = round(floatval($card["BALANCE_AMOUNT"]), 2);
        if (intval($card["ID"]) === $oldCardId) {
            $effectiveBalance += $oldAmount;
        }
        if ($giftAmount > $effectiveBalance) {
            $result["SUCCESS"] = 0;
            $result["MASSAGE"] = "GIFT_CARD_BALANCE_LOW";
            $result["RS"] = array("BALANCE_AMOUNT" => round($effectiveBalance, 2));
            return $result;
        }

        if ($oldCardId > 0 && $oldAmount > 0 && intval($card["ID"]) !== $oldCardId) {
            $oldCard = $db->select(array(" * "), tableName::T_GIFT_CARDS)
                    ->where(array("ID" => $oldCardId))
                    ->fetchRow();
            if ($oldCard) {
                $oldOpeningBalance = round(floatval($oldCard["BALANCE_AMOUNT"]), 2);
                $oldClosingBalance = round(floatval($oldCard["BALANCE_AMOUNT"]) + $oldAmount, 2);
                $saveDb->set_table(tableName::T_GIFT_CARDS)
                        ->set_columns(array(
                            "BALANCE_AMOUNT" => $oldClosingBalance,
                            "STATUS" => "ACTIVE",
                            "UPDATE_ON" => Dates::get_current_millis(),
                            "UPDATE_BY" => $this->userId
                        ))
                        ->update(array("ID" => $oldCardId));
                $this->record_gift_card_transaction(array(
                    "GIFT_CARD_ID" => $oldCardId,
                    "CARD_CODE" => $oldCard["CARD_CODE"],
                    "INVOICE_ID" => intval($masterId),
                    "TXN_TYPE" => "RESTORE",
                    "AMOUNT" => $oldAmount,
                    "OPENING_BALANCE" => $oldOpeningBalance,
                    "CLOSING_BALANCE" => $oldClosingBalance,
                    "REMARKS" => "Gift card payment switched to another card"
                ));
            }
        }

        $movementAmount = intval($card["ID"]) === $oldCardId ? round($giftAmount - $oldAmount, 2) : $giftAmount;
        $movementType = $movementAmount >= 0 ? "REDEEM" : "RESTORE";
        $movementOpeningBalance = round(floatval($card["BALANCE_AMOUNT"]), 2);
        $newBalance = round($effectiveBalance - $giftAmount, 2);
        $updated = $saveDb->set_table(tableName::T_GIFT_CARDS)
                ->set_columns(array(
                    "BALANCE_AMOUNT" => $newBalance,
                    "STATUS" => $newBalance <= 0 ? "REDEEMED" : "ACTIVE",
                    "UPDATE_ON" => Dates::get_current_millis(),
                    "UPDATE_BY" => $this->userId
                ))
                ->update(array("ID" => intval($card["ID"])));

        if (intval($updated) !== 1) {
            $result["SUCCESS"] = 0;
            $result["MASSAGE"] = "GIFT_CARD_UPDATE_FAILED";
            return $result;
        }

        if (round(abs($movementAmount), 2) > 0) {
            $this->record_gift_card_transaction(array(
                "GIFT_CARD_ID" => intval($card["ID"]),
                "CARD_CODE" => $card["CARD_CODE"],
                "INVOICE_ID" => intval($masterId),
                "TXN_TYPE" => $movementType,
                "AMOUNT" => round(abs($movementAmount), 2),
                "OPENING_BALANCE" => $movementOpeningBalance,
                "CLOSING_BALANCE" => $newBalance,
                "REMARKS" => $movementType === "REDEEM" ? "Gift card redeemed against sale" : "Gift card redemption reduced on sale"
            ));
        }

        $result["MASSAGE"] = "GIFT_CARD_APPLIED";
        $result["COLUMNS"] = array(
            "GIFT_CARD_ID" => intval($card["ID"]),
            "GIFT_CARD_CODE" => strtoupper(trim($card["CARD_CODE"])),
            "RECEIPT_TO_GIFT_CARD" => $giftAmount
        );
        $result["RS"] = array(
            "GIFT_CARD_ID" => intval($card["ID"]),
            "GIFT_CARD_CODE" => strtoupper(trim($card["CARD_CODE"])),
            "RECEIPT_TO_GIFT_CARD" => $giftAmount,
            "BALANCE_AMOUNT" => $newBalance
        );
        return $result;
    }

    private function record_gift_card_transaction($data) {
        $saveDb = new DbCompanySave($this->database);
        $now = Dates::get_current_millis();
        return $saveDb->set_table(tableName::T_GIFT_CARD_TRANSACTIONS)
                        ->set_columns(array(
                            "GIFT_CARD_ID" => isset($data["GIFT_CARD_ID"]) ? intval($data["GIFT_CARD_ID"]) : 0,
                            "CARD_CODE" => isset($data["CARD_CODE"]) ? strtoupper(trim($data["CARD_CODE"])) : "",
                            "INVOICE_ID" => isset($data["INVOICE_ID"]) ? intval($data["INVOICE_ID"]) : 0,
                            "TXN_TYPE" => isset($data["TXN_TYPE"]) ? strtoupper(trim($data["TXN_TYPE"])) : "",
                            "AMOUNT" => isset($data["AMOUNT"]) ? round(floatval($data["AMOUNT"]), 2) : 0,
                            "OPENING_BALANCE" => isset($data["OPENING_BALANCE"]) ? round(floatval($data["OPENING_BALANCE"]), 2) : 0,
                            "CLOSING_BALANCE" => isset($data["CLOSING_BALANCE"]) ? round(floatval($data["CLOSING_BALANCE"]), 2) : 0,
                            "REMARKS" => isset($data["REMARKS"]) ? trim($data["REMARKS"]) : "",
                            "TXN_DATE" => $now,
                            "CREATE_ON" => $now,
                            "CREATE_BY" => $this->userId,
                            "IS_ACTIVE" => 1
                        ))
                        ->insert();
    }

    private function runSaleTransaction(callable $callback, array $failure) {
        try {
            $pdo = DbManager::pdo($this->database);
            return RmsTransaction::runResponse($pdo, function ($pdo) use ($callback) {
                DbCompanySave::setStrictWritePdo($pdo);
                try {
                    return $callback($pdo);
                } finally {
                    DbCompanySave::setStrictWritePdo(null);
                }
            });
        } catch (Exception $exception) {
            return $this->saleTransactionFailure($exception, $failure);
        } catch (Throwable $exception) {
            return $this->saleTransactionFailure($exception, $failure);
        }
    }

    private function saleTransactionFailure($exception, array $failure) {
        $messages = ['INVALID_SALE_QUANTITY', 'INVALID_SALE_QUANTITY_PRECISION', 'INVALID_SALE_QUANTITY_UNIT',
            'INSUFFICIENT_STOCK_IN_GODOWN', 'GODOWN_REQUIRED', 'SALE_NOT_FOUND', 'SALE_LINE_NOT_FOUND',
            'SALE_FREE_QTY_EDITOR_REQUIRED', 'SALE_HAS_LINKED_RETURNS'];
        if (in_array($exception->getMessage(), $messages, true)) {
            $failure['MASSAGE'] = $exception->getMessage();
        } else {
            error_log('Sale transaction failed: ' . $exception->getMessage());
        }
        return $failure;
    }

    private function lockSaleMaster(PDO $pdo, $masterId) {
        $stmt = $pdo->prepare('SELECT * FROM ' . tableName::T_INV_VOUCHER_MASTER
                . ' WHERE ID = ? AND VCH_TYPE = ? AND IS_ACTIVE = 1 FOR UPDATE');
        $stmt->execute([$masterId, $this->module]);
        $master = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$master) {
            throw new InvalidArgumentException('SALE_NOT_FOUND');
        }
        return $master;
    }

    private function findSaleLine(PDO $pdo, array $data) {
        $sql = 'SELECT * FROM ' . tableName::T_INV_VOUCHER
                . ' WHERE MASTER_ID = ? AND MODULE_TYPE = ? AND ITEM_ID = ? AND IS_ACTIVE = 1';
        $params = [$data['MASTER_ID'], $this->module, $data['ITEM_ID']];
        $hasLineId = (int) (isset($data['ID']) ? $data['ID'] : 0) > 0;
        if ($hasLineId) {
            $sql .= ' AND ID = ?';
            $params[] = $data['ID'];
        }
        if (!empty($data['PRICING_ID']) && (!$hasLineId || !empty($data['FREE_QTY_AWARE']))) {
            $sql .= ' AND PRICING_ID = ?';
            $params[] = $data['PRICING_ID'];
        }
        $stmt = $pdo->prepare($sql . ' ORDER BY ID DESC LIMIT 1 FOR UPDATE');
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private function ensureSaleHasNoLinkedReturns(PDO $pdo, $masterId, $lineId = null) {
        $sql = 'SELECT ID FROM ' . tableName::T_INV_VOUCHER_MASTER
                . ' WHERE PARENT_ID = ? AND REF_TYPE = ? AND IS_ACTIVE = 1';
        $params = [$masterId, 'SALE LINE RETURN'];
        if ($lineId !== null) {
            $sql .= ' AND REF_ID = ?';
            $params[] = $lineId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        if ($stmt->fetchColumn()) {
            throw new InvalidArgumentException('SALE_HAS_LINKED_RETURNS');
        }
    }

    private function prepareSaleLine(PDO $pdo, array $data, array $previous, $godownId, $legacyPricingId = null) {
        $supportsFree = !empty($data['FREE_QTY_AWARE']);
        if (!$supportsFree && ((float) (isset($previous['QNTY_UNBILLED']) ? $previous['QNTY_UNBILLED'] : 0) != 0 || (float) (isset($data['QNTY_UNBILLED']) ? $data['QNTY_UNBILLED'] : 0) != 0)) {
            throw new InvalidArgumentException('SALE_FREE_QTY_EDITOR_REQUIRED');
        }

        $stock = new StockManager($this->database, $this->userId);
        $data['GODOWN_ID'] = $godownId;
        if ($previous) {
            $data['PRICING_ID'] = $previous['PRICING_ID'];
            $data['GODOWN_ID'] = $previous['GODOWN_ID'];
            $data['BATCH_NO'] = $previous['BATCH_NO'];
        } elseif ($supportsFree) {
            $stmt = $pdo->prepare('SELECT ID, BATCH_NO FROM ' . tableName::T_INVENTORY_STOCK_PRICE
                    . ' WHERE ID = ? AND INV_ID = ? AND GODOWN_ID = ? AND IS_ACTIVE = 1');
            $stmt->execute([(isset($data['PRICING_ID']) ? $data['PRICING_ID'] : 0), $data['ITEM_ID'], $godownId]);
            $pricing = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pricing || (string) (isset($data['BATCH_NO']) ? $data['BATCH_NO'] : '') !== (string) $pricing['BATCH_NO']) {
                throw new InvalidArgumentException('SALE_LINE_NOT_FOUND');
            }
        } elseif ($legacyPricingId !== null) {
            $data['PRICING_ID'] = $legacyPricingId;
        } else {
            $pricing = $stock->resolveOrCreateStockPrice($data['ITEM_ID'], $godownId, (isset($data['BATCH_NO']) ? $data['BATCH_NO'] : ''), $pdo);
            $data['PRICING_ID'] = $pricing['ID'];
        }

        $allowNegative = true;
        if ($supportsFree) {
            $stmt = $pdo->prepare('SELECT UNIT, ALT_UNIT, UNIT_CONVERSION, UNIT_DECIMAL_SCALE, MAINTAIN_STOCK FROM '
                    . tableName::T_INVENTORY_MASTER . ' WHERE ID = ? AND IS_ACTIVE = 1');
            $stmt->execute([$data['ITEM_ID']]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$product) {
                throw new InvalidArgumentException('SALE_LINE_NOT_FOUND');
            }
            $data = SaleLineQuantities::normalize($data, $product);
            if (in_array(strtoupper((string) $product['MAINTAIN_STOCK']), ['1', 'Y', 'YES'], true) && settings::isGodownEnabled()) {
                $stmt = $pdo->prepare('SELECT * FROM ' . tableName::T_INVENTORY_GODOWN
                        . ' WHERE ID = ? AND IS_ACTIVE = 1');
                $stmt->execute([$data['GODOWN_ID']]);
                $godown = $stmt->fetch(PDO::FETCH_ASSOC);
                $allowNegative = !empty($godown['ALLOW_NEGATIVE_STOCK']);
            }
        }

        $stockChange = SaleLineQuantities::issued($data) - SaleLineQuantities::issued($previous);
        if ($stockChange > 0) {
            $stock->deductStock($data['PRICING_ID'], $stockChange, $pdo, $allowNegative);
        } elseif ($stockChange < 0 && !$stock->revertStockDeduction($data['PRICING_ID'], -$stockChange, $pdo)) {
            throw new RuntimeException('SALE_LINE_NOT_FOUND');
        }
        unset($data['ID'], $data['FREE_QTY_AWARE'], $data['FREE_QTY']);
        return $data;
    }

    public function sale() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->create_by = $auth->getUid();
        $this->userId = $auth->getUid();

        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);
        $data = $this->sanitize_loyalty_request_fields($data);

        if (!isset($data["MARKUP_PERCENTAGE"])) {
            $data["MARKUP_PERCENTAGE"] = 0;
        }
        if (!isset($data["MARGIN_PERCENTAGE"])) {
            $data["MARGIN_PERCENTAGE"] = 0;
        }

        $ledgerName = $data["LEDGER_NAME"];
        $Fy = $data["FYEAR"];
        $lead_id = isset($data["LEAD_ID"]) ? $data["LEAD_ID"] : 0;
        $client_id = isset($data["CLIENT_ID"]) ? $data["LEAD_ID"] : 0;
        //     unset($data["LEDGER_NAME"]);
        unset($data["LEAD_ID"]);
        unset($data["CLIENT_ID"]);


        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $response["ITEM"] = array();

        if ($isAuth) {
            if ($data !== null) {
                $masterId = $data['MASTER_ID'];
                if ($this->gstVoucherEditBlocked($auth, $masterId)) {
                    return;
                }
                $response = $this->runSaleTransaction(function (PDO $pdo) use ($auth, $data, $masterId, $ledgerName, $lead_id, $client_id, $response) {
                    $saleMaster = $masterId > 0 ? $this->lockSaleMaster($pdo, $masterId) : [];
                    $requestedGodown = (int) (isset($data['GODOWN_ID']) ? $data['GODOWN_ID'] : 0);
                    if ($requestedGodown <= 0) {
                        $requestedGodown = (int) (isset($saleMaster['GODOWN_ID']) ? $saleMaster['GODOWN_ID'] : 0);
                    }
                    if ($requestedGodown <= 0 && settings::isGodownEnabled()) {
                        $requestedGodown = Session::getActiveGodownId();
                    }
                    $godownId = settings::validateGodownId($requestedGodown);
                    if ($godownId <= 0) {
                        throw new InvalidArgumentException('GODOWN_REQUIRED');
                    }
                    $data['ITEM_ID'] = isset($data['ITEM_ID']) ? $data['ITEM_ID'] : (isset($data['INV_ID']) ? $data['INV_ID'] : 0);
                    $hasLineId = (int) (isset($data['ID']) ? $data['ID'] : 0) > 0;
                    $legacyPricingId = null;
                    if ($masterId > 0 && !$hasLineId && empty($data['FREE_QTY_AWARE'])) {
                        $stock = new StockManager($this->database, $this->userId);
                        $pricing = $stock->resolveOrCreateStockPrice($data['ITEM_ID'], $godownId, (isset($data['BATCH_NO']) ? $data['BATCH_NO'] : ''), $pdo);
                        $legacyPricingId = $data['PRICING_ID'] = $pricing['ID'];
                    }
                    $previous = $masterId > 0 ? $this->findSaleLine($pdo, $data) : [];
                    if ($masterId > 0 && $hasLineId && !$previous) {
                        throw new InvalidArgumentException('SALE_LINE_NOT_FOUND');
                    }
                    if ($previous) {
                        $this->ensureSaleHasNoLinkedReturns($pdo, $masterId, $previous['ID']);
                    }
                    $data = $this->prepareSaleLine($pdo, $data, $previous, $godownId, $legacyPricingId);
                    if ($masterId == 0) {
                        //AccessGuard::requireModule(Module::SALES);
                        //AccessGuard::requireLimit(Entitlement::LIMIT_SALES_INVOICE_MONTHLY);

                        $db_loaderxxx = new DbCompanyLoader($this->database);
                        $datxxxa = $db_loaderxxx->select([" MAX(SL_NO) AS SL_NO "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["FYEAR" => $auth->getFy(), "VCH_TYPE" => $this->module])
                                ->fetchRow();

                        $db1sdsadx = new DbCompanyLoader($this->database);
                        $vchType = $db1sdsadx->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                                ->filter(" CATEGORY_NAME = ? ", [voucherGroup::SALE])
                                ->fetchRow();

                        $master = array();
                        $master["FYEAR"] = $auth->getFy();
                        $master["VCH_TYPE"] = "SALE";
                        $master["VCH_GROUP"] = voucherGroup::SALE;
                        $master["SL_NO"] = $datxxxa["SL_NO"] + 1;
                        $master["CATEGORY"] = "SALE";
                        $master["VCH_NO"] = $master["FYEAR"] . "/" . $master["SL_NO"];
                        $master["LONGDATE"] = $data["LONGDATE"];
                        $master["LEDGER_NAME"] = $ledgerName;
                        $master["LEDGER_ID"] = $data["LEDGER_ID"];
                        $master["UPDATE_ON"] = time();
                        $master["CREATE_ON"] = time();
                        $master["CREATE_BY"] = $this->create_by;
                        $master["UPDATE_BY"] = $this->create_by;
                        $master["GODOWN_ID"] = $godownId;
                        $master["LEAD_ID"] = $lead_id;
                        $master["CLIENT_ID"] = $client_id;
                        if (isset($data["IS_INCLUSIVE_OF_TAX"])) {
                            $master["IS_INCLUSIVE_OF_TAX"] = $data["IS_INCLUSIVE_OF_TAX"];
                        }


                        $db_ledger_details = new DbCompanyLoader($this->database);
                        $ledger_details = $db_ledger_details->select([" * "], "VIEW_LEDGER_LIST")
                                ->where(["ID" => $master["LEDGER_ID"]])
                                ->fetchRow();

                        $buyerState = (string) (isset($ledger_details["STATE_CODE"]) ? $ledger_details["STATE_CODE"] : "");
                        $sellerState = (string) system_settings::getSetting(system_settings::STATE_CODE);
                        if (strlen($buyerState) == 2 && strlen($sellerState) == 2 && $buyerState !== $sellerState) {
                            $this->tax_type = "IGST";
                            $data["IGST_AMOUNT"] = $data["TAX_AMOUNT"];
                        } else {
                            $this->tax_type = "GST";
                            $data["CGST_AMOUNT"] = $data["TAX_AMOUNT"] / 2;
                            $data["SGST_AMOUNT"] = $data["TAX_AMOUNT"] / 2;
                        }

                        $master["BUYER_GSTN"] = $ledger_details["GSTN"];
                        $master["BUYER_NAME"] = $ledger_details["LEDGER_NAME"];
                        $master["BUYER_PHONE_NO"] = $ledger_details["PHONE_NO"];


                        $db = new DbCompanySave($this->database);
                        $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();

                        if ($success > 0) {
                            $db_loader = new DbCompanyLoader($this->database);
                            $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                    ->where(["ID" => $success])
                                    ->fetchRow();

                            $data["MODULE_TYPE"] = $this->module;
                            $data["MODULE_ID"] = $datars["ID"];
                            $data["LEDGER_ID_AC"] = 23;
                            $data["LEDGER_ID"] = $data["LEDGER_ID"];
                            $data["PARTICULARS"] = "SALE : " . $datars["VCH_NO"];
                            $data["DEBIT"] = 0;
                            $data["CREDIT"] = $data["COST_TOTAL_EXCL_TAX"];
                            $data["CRDR"] = "Cr";
                            $data["BALANCE"] = -$data["COST_TOTAL_EXCL_TAX"];
                            $data["MASTER_ID"] = $success;
                            $data["VCH_NO"] = $datars["VCH_NO"];
                            $data["IO_TYPE"] = "O";
                            $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                            $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
                            $data["IS_ACTIVE"] = 1;

                            $dbxx = new DbCompanySave($this->database);
                            $itemid = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                            if (!$itemid) {
                                return $response;
                            }

                            $this->summary_update_sale($success);
                            $this->summary_ledgers_sales($success);

                            $db_loaderxxxxxx = new DbCompanyLoader($this->database);
                            $datarsxxxxx = $db_loaderxxxxxx->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                            ->where(["ID" => $success])->fetchRow();

                            $db_loaderitem = new DbCompanyLoader($this->database);
                            $dataItem = $db_loaderitem->select([" * "], tableName::T_INV_VOUCHER)
                                            ->where(["ID" => $itemid])->fetchRow();

                            $response["SUCCESS"] = $success;
                            $response["MASSAGE"] = "TXN_SUCCESS";
                            $response["RS"] = $datarsxxxxx;
                            $response["ITEM"] = $dataItem;
                            //Entitlement::recordUsage(Entitlement::LIMIT_SALES_INVOICE_MONTHLY);
                        }
                    } else {
                        $data["LEDGER_ID"] = $data["LEDGER_ID"];
                        $data["MODULE_TYPE"] = $this->module;
                        $data["MODULE_ID"] = $masterId;
                        $data["LEDGER_ID_AC"] = 23;
                        $data["PARTICULARS"] = "SALE : " . $data["VCH_NO"];
                        $data["DEBIT"] = 0;
                        $data["CREDIT"] = $data["COST_TOTAL_EXCL_TAX"];
                        $data["CRDR"] = "Cr";
                        $data["BALANCE"] = -$data["COST_TOTAL_EXCL_TAX"];
                        $data["VCH_NO"] = $data["VCH_NO"];
                        $data["IO_TYPE"] = "O";
                        $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                        $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
                        $data["IS_ACTIVE"] = 1;

                        $itemid = (isset($previous['ID']) ? $previous['ID'] : 0);
                        $dbxx = new DbCompanySave($this->database);
                        $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data);
                        if ($itemid > 0) {
                            $success = $dbxx->update(['ID' => $itemid]);
                        } else {
                            $success = $dbxx->insert();
                            $itemid = $success;
                        }
                        if (!$success) {
                            return $response;
                        }

                        $this->summary_update_sale($data["MASTER_ID"]);
                        $this->summary_ledgers_sales($data["MASTER_ID"]);

                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                        ->where(["ID" => $data["MASTER_ID"]])->fetchRow();


                        $db_loaderitem = new DbCompanyLoader($this->database);
                        $dataItem = $db_loaderitem->select([" * "], tableName::T_INV_VOUCHER)
                                        ->where(["ID" => $itemid])->fetchRow();


                        $response["SUCCESS"] = $success;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                        $response["ITEM"] = $dataItem;
                    }
                    return $response;
                }, $response);
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function duplicate($id, $dbConfig = null, $suppressOutput = false) {
        if ($dbConfig !== null) {
            $this->database = $dbConfig;
        }
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        if ($isAuth) {
            $this->database = $auth->getDatabase();
            $this->channel = $auth->getChannel();
            $this->create_by = $auth->getUid();
            $this->userId = $auth->getUid();
        } else if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $this->companyId = Session::getCompanyId();
            $this->userId = Session::getAppUserId();
            $this->create_by = $this->userId;
            $isAuth = true;
        } else if (!empty($this->database)) {
            $isAuth = true;
        }

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth && !empty($this->database)) {
            $response = $this->runSaleTransaction(function (PDO $pdo) use ($id, $response) {
                $loader = new DbCompanyLoader($this->database);
                $master = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

                if (!empty($master)) {
                    $loader_item = new DbCompanyLoader($this->database);
                    $items = $loader_item->
                            select(["*"], tableName::T_INV_VOUCHER)
                            ->where(["MASTER_ID" => $id, "IS_ACTIVE" => 1])
                            ->fetchAll();

                    if (empty($items)) {
                        $items = $loader_item->
                                select(["*"], tableName::T_INV_VOUCHER)
                                ->where(["MASTER_ID" => $id])
                                ->fetchAll();
                    }

                    // Get next SL_NO
                    $slData = $loader->select(["MAX(SL_NO) AS SL_NO"], tableName::T_INV_VOUCHER_MASTER)
                                    ->where(["VCH_TYPE" => "SALE"])->fetchRow();
                    $newSlNo = intval(isset($slData["SL_NO"]) ? $slData["SL_NO"] : 0) + 1;

                    // Duplicate master
                    unset($master["ID"]);
                    $master["SL_NO"] = $newSlNo;
                    $master["VCH_NO"] = (isset($master["FYEAR"]) ? $master["FYEAR"] : date('Y')) . "/" . $newSlNo;
                    $master["CREATE_ON"] = time();
                    $master["CREATE_BY"] = $this->create_by;
                    $master["UPDATE_ON"] = time();
                    $master["UPDATE_BY"] = $this->create_by;
                    $master["ACID_PARTY"] = 0;
                    $master["ACID_ACCOUNT"] = 0;
                    $master["DISCOUNT_LEDGER"] = 0;
                    $master["ACID_TAX"] = 0;
                    $master["EXTRA_CHARGE_LEDGER"] = 0;
                    $master["ACID_ADJUSTMENT"] = 0;
                    $master["ACID_ROFF"] = 0;
                    $master["RECEIPT_CASH_VCH_ID"] = 0;
                    $master["ACID_CASH_RCPT_CR"] = 0;
                    $master["RECEIPT_BANK_VCH_ID"] = 0;
                    $master["ACID_BANK_RCPT_CR"] = 0;
                    $master["RECEIPT_GIFT_CARD_VCH_ID"] = 0;
                    $master["ACID_GIFT_CARD_RCPT_CR"] = 0;
                    $master["OUTSTANDING_BALANCE"] = 0;
                    $master["RECEIPT_TO_CASH"] = 0;
                    $master["RECEIPT_TO_BANK"] = 0;
                    $master["RECEIPT_TO_GIFT_CARD"] = 0;
                    $master["RECEIPT_TOTAL"] = 0;
                    $master["GIFT_CARD_ID"] = 0;
                    $master["GIFT_CARD_CODE"] = "";
                    unset($master["UUID"]);

                    $save = new DbCompanySave($this->database);
                    $newMasterId = $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();

                    if ($newMasterId > 0) {
                        // Duplicate items
                        if (is_array($items)) {
                            $stock = new StockManager($this->database, $this->userId);
                            foreach ($items as $item) {
                                if (!empty($item['PRICING_ID']) && !empty($item['IS_ACTIVE'])) {
                                    $stock->deductStock($item['PRICING_ID'], SaleLineQuantities::issued($item), $pdo);
                                }

                                unset($item["ID"]);
                                $item["MASTER_ID"] = $newMasterId;
                                $item["MODULE_ID"] = $newMasterId;
                                $item["CREATE_ON"] = time();
                                $item["CREATE_BY"] = $this->create_by;
                                $item["UPDATE_ON"] = time();
                                $item["UPDATE_BY"] = $this->create_by;
                                unset($item["UUID"]);
                                if (!$save->set_table(tableName::T_INV_VOUCHER)->set_columns($item)->insert()) {
                                    return $response;
                                }
                            }
                        }

                        if (method_exists($this, 'summary_update_sale')) {
                            $this->summary_update_sale($newMasterId);
                        }
                        if (method_exists($this, 'summary_ledgers_sales')) {
                            $this->summary_ledgers_sales($newMasterId);
                        }

                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                        ->where(["ID" => $newMasterId])->fetchRow();

                        $response["SUCCESS"] = $newMasterId;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                    }
                }
                return $response;
            }, $response);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        if (!$suppressOutput) {
            if (php_sapi_name() !== 'cli' && !headers_sent()) {
                Session::apiHeader();
            }
            echo json_encode($response);
        }
        return $response;
    }

    public function summary_update_sale($id, $billingDateMillis = null) {
        $db1sdsad = new DbCompanyLoader($this->database);
        $result = $db1sdsad->select([
                    "COUNT(ID) AS ITEM_COUNT",
                    "IFNULL(SUM(MRP_TOTAL), 0) AS SUM_MRP",
                    "IFNULL(SUM(BILLED_AMOUNT), 0) AS SUM_BILLED_AMOUNT",
                    "IFNULL(SUM(BILLED_AMOUNT_INCL_TAX), 0) AS SUM_BILLED_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(BILLED_AMOUNT_EXCL_TAX), 0) AS SUM_BILLED_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(TREAD_DISC_AMOUNT), 0) AS SUM_TREAD_DISCOUNT",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_INCL_TAX), 0) AS SUM_TREAD_DISCOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_EXCL_TAX), 0) AS SUM_TREAD_DISCOUNT_EXCL_TAX",
                    "IFNULL(SUM(TOTAL_CASH_DISC), 0) AS CASH_DISC_AMOUNT",
                    "IFNULL(SUM(TOTAL_CASH_DISC_INCL_TAX), 0) AS CASH_DISC_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_CASH_DISC_EXCL_TAX), 0) AS CASH_DISC_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT), 0) AS TOTAL_DISC_AMOUNT",
                    "IFNULL(SUM(ITEM_TOTAL), 0) AS SUM_ITEM_TOTAL",
                    "IFNULL(SUM(TOTAL_AMOUNT_EXCL_TAX), 0) AS TAXABLE_VALUE",
                    "IFNULL(SUM(TOTAL_TAX), 0) AS TAX_AMOUNT",
                    "IFNULL(SUM(TOTAL_STATE_CESS_VALUE), 0) AS TOTAL_STATE_CESS_VALUE",
                    "IFNULL(SUM(TOTAL_CESS_AMOUNT), 0) AS TOTAL_CESS_VALUE",
                    "IFNULL(SUM(TOTAL_AMOUNT), 0) AS TOTAL_AMOUNT",
                    "IFNULL(SUM(COST_TOTAL), 0) AS SUM_COST_TOTAL",
                    "IFNULL(SUM(COST_TOTAL_INCL_TAX), 0) AS SUM_COST_TOTAL_INCL_TAX",
                    "IFNULL(SUM(COST_TOTAL_EXCL_TAX), 0) AS SUM_COST_TOTAL_EXCL_TAX",
                    "IFNULL(AVG(MARGIN_PERCENTAGE), 0) AS MASTER_MARGIN_PERCENTAGE",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT_INCL_TAX), 0) AS TOTAL_DISC_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT_EXCL_TAX), 0) AS TOTAL_DISC_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(PROFIT_AMOUNT), 0) AS SUM_PROFIT_AMOUNT",
                        ], tableName::T_INV_VOUCHER)
                ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1 ", [$id, $this->module])
                ->fetchRow();

        $costBase = $result["SUM_COST_TOTAL_EXCL_TAX"];
        $profit = $result["SUM_PROFIT_AMOUNT"];
        $result["MASTER_MARKUP_PERCENTAGE"] = ($costBase > 0) ? round(($profit / $costBase) * 100, 2) : 0;
        $result["SUM_PROFIT_AMOUNT"] = $profit;
        if ($this->tax_type == "IGST") {
            $result["TOTAL_IGST_VALUE"] = $result["TAX_AMOUNT"];
            $result["TOTAL_CESS_VALUE"] = $result["TOTAL_CESS_VALUE"];
            $result["TOTAL_STATE_CESS_VALUE"] = $result["TOTAL_STATE_CESS_VALUE"];
        } else {
            $result["TOTAL_CGST_VALUE"] = $result["TAX_AMOUNT"] / 2;
            $result["TOTAL_SGST_VALUE"] = $result["TAX_AMOUNT"] / 2;
            $result["TOTAL_CESS_VALUE"] = $result["TOTAL_CESS_VALUE"];
            $result["TOTAL_STATE_CESS_VALUE"] = $result["TOTAL_STATE_CESS_VALUE"];
        }

        $db = new DbCompanySave($this->database);
        $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($result)->update(["ID" => $id]);

        $db_loaderxxxxx = new DbCompanyLoader($this->database);
        $dataxxxx = $db_loaderxxxxx->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $id])
                ->fetchRow();

        $db_ledger_details = new DbCompanyLoader($this->database);
        $ledger_details = $db_ledger_details->select([" * "], "VIEW_LEDGER_LIST")
                ->where(["ID" => $dataxxxx["LEDGER_ID"]])
                ->fetchRow();


        $buyerState = (string) (isset($ledger_details["STATE_CODE"]) ? $ledger_details["STATE_CODE"] : "");
        $sellerState = (string) system_settings::getSetting(system_settings::STATE_CODE);
        $okx = [];
        if (strlen($buyerState) == 2 && strlen($sellerState) == 2 && $buyerState !== $sellerState) {
            $okx["TAX_NAME"] = "IGST";
        } else {
            $okx["TAX_NAME"] = "GST";
        }

        $discountPlan = $this->build_discount_plan_result($id);

        $okx["TOTAL_AMOUNT"] = $dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"];
        $okx["DISCOUNT_PLAN_ID"] = intval($discountPlan["PLAN_ID"]);
        $okx["DISCOUNT_PLAN_NAME"] = $discountPlan["PLAN_NAME"];
        $okx["DISCOUNT_PLAN_DISCOUNT"] = round(floatval($discountPlan["DISCOUNT_AMOUNT"]), 2);
        $grandTotalRaw = ($dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"] + $dataxxxx["EXTRA_CHARGE"]) - $dataxxxx["ADJUSTMENT"] - $dataxxxx["COUPON_DISCOUNT"] - $okx["DISCOUNT_PLAN_DISCOUNT"];
        $okx["GRAND_TOTAL"] = round($grandTotalRaw);
        $okx["ROUND_OFF"] = $grandTotalRaw - round($grandTotalRaw);

        $okx["CREDIT_TERM"] = 15;
        $okx["DUE_DATE"] = ($billingDateMillis !== null ? $billingDateMillis : Dates::get_current_millis()) + (Dates::$one_day_millis * $okx["CREDIT_TERM"]);

        $dbxxxx = new DbCompanySave($this->database);
        $dbxxxx->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($okx)->update(["ID" => $id]);
    }

    public function summary_ledgers_sales($id) {

        $db1sdsad = new DbCompanyLoader($this->database);
        $invMaster = $db1sdsad->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter(" ID = ? ", [$id])
                ->fetchRow();

        $db1sdsadx = new DbCompanyLoader($this->database);
        $vchType = $db1sdsadx->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                ->filter(" CATEGORY_NAME = ? ", [$invMaster["VCH_TYPE"]])
                ->fetchRow();


        $data = array();
        $data["MODULE_TYPE"] = $this->module;
        $data["MODULE_ID"] = $id;
        $data["LONGDATE"] = $invMaster["LONGDATE"];
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["VCH_INV_ID"] = $id;
        $data["VCH_AC_ID"] = 0;
        $data["VOUCHER_GROUP"] = voucherGroup::SALE;
        $data["VCH_TYPE"] = voucherNames::SALE;
        $data["VCH_NO"] = $invMaster["VCH_NO"];
        $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["GRAND_TOTAL"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["GRAND_TOTAL"];
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = 1;
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;
        $data["REF_BALANCE_TOTAL"] = $invMaster["GRAND_TOTAL"];
        $data["REF_TYPE"] = "New Ref";
        $data["REF_DUE_DATE"] = $invMaster["DUE_DATE"];


        if ($invMaster["ACID_PARTY"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_PARTY" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $invMaster["ACID_PARTY"]]);
        }


        //Sale Accounts
        $data["LEDGER_ID_AC"] = DefaultLedgers::SALE_ACCOUNT;
        $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["TAXABLE_VALUE"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["TAXABLE_VALUE"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


        if ($invMaster["ACID_ACCOUNT"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_ACCOUNT" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_ACCOUNT"]]);
        }


        $billDiscountAmount = floatval($invMaster["CASH_DISC_AMOUNT"]) + floatval($invMaster["COUPON_DISCOUNT"]) + floatval($invMaster["DISCOUNT_PLAN_DISCOUNT"]);
        if ($billDiscountAmount > 0 || intval($invMaster["DISCOUNT_LEDGER"]) > 0) {

            //Bill Discount
            $data["LEDGER_ID_AC"] = $vchType["DISCOUNT_LEDGER_ID"];
            $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $billDiscountAmount;
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$billDiscountAmount;
            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


            if ($invMaster["DISCOUNT_LEDGER"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["DISCOUNT_LEDGER" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["DISCOUNT_LEDGER"]]);
            }
        }

        //GST Account
        $data["LEDGER_ID_AC"] = $vchType["GST_LEDGER_ID"];
        $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["TAX_AMOUNT"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["TAX_AMOUNT"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


        if ($invMaster["ACID_TAX"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_TAX" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_TAX"]]);
        }


        if ($invMaster["EXTRA_CHARGE"] > 0) {

            //Extra Charged
            $data["LEDGER_ID_AC"] = $vchType["EXTRA_CHARGE_LEDGER_ID"];
            $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "Extra Charged on sale voucher : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["EXTRA_CHARGE"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["EXTRA_CHARGE"];
            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


            if ($invMaster["EXTRA_CHARGE_LEDGER"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["EXTRA_CHARGE_LEDGER" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["EXTRA_CHARGE_LEDGER"]]);
            }
        }

        if ($invMaster["ADJUSTMENT"] > 0) {
            //Adjustment
            $data["LEDGER_ID_AC"] = $vchType["ADJUSTMENT_LEDGER_ID"];
            $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["ADJUSTMENT"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["ADJUSTMENT"];
            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


            if ($invMaster["ACID_ADJUSTMENT"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_ADJUSTMENT" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_ADJUSTMENT"]]);
            }
        }

        if ($invMaster["ROUND_OFF"] != 0) {
            $data["LEDGER_ID_AC"] = $vchType["ROUND_OFF_LEDGER_ID"];
            $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];

            if ($invMaster["ROUND_OFF"] > 0) {
                // Positive ROUND_OFF → DEBIT
                $data["DEBIT"] = $invMaster["ROUND_OFF"];
                $data["CREDIT"] = 0;
                $data["CRDR"] = "Dr";
                $data["BALANCE"] = $invMaster["ROUND_OFF"];
            } else {
                // Negative ROUND_OFF → CREDIT
                $data["DEBIT"] = 0;
                $data["CREDIT"] = abs($invMaster["ROUND_OFF"]);
                $data["CRDR"] = "Cr";
                $data["BALANCE"] = $invMaster["ROUND_OFF"]; // already negative
            }

            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;

            if ($invMaster["ACID_ROFF"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_ROFF" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_ROFF"]]);
            }
        }



        //RECEIPT_CASH_VCH_ID
        $data["LEDGER_ID_AC"] = $vchType["CASH_LEDGER_ID"];
        $data["PARTICULARS"] = "CASH RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "RECIEPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["RECEIPT_TO_CASH"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["RECEIPT_TO_CASH"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


        if ($invMaster["RECEIPT_CASH_VCH_ID"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["RECEIPT_CASH_VCH_ID" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["RECEIPT_CASH_VCH_ID"]]);
        }

        //RECEIPT_CASH_VCH_ID FROM PARTY
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["PARTICULARS"] = "CASH RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "RECIEPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["RECEIPT_TO_CASH"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["RECEIPT_TO_CASH"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


        if ($invMaster["ACID_CASH_RCPT_CR"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_CASH_RCPT_CR" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_CASH_RCPT_CR"]]);
        }

        //RECEIPT_BANK_VCH_ID
        $data["LEDGER_ID_AC"] = $vchType["BANK_LEDGER_ID"];
        $data["PARTICULARS"] = "SALE";
        $data["PARTICULARS"] = "BANK RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["RECEIPT_TO_BANK"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["RECEIPT_TO_BANK"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


        if ($invMaster["RECEIPT_BANK_VCH_ID"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["RECEIPT_BANK_VCH_ID" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["RECEIPT_BANK_VCH_ID"]]);
        }

        //RECEIPT_BANK_VCH_ID FROM PARTY
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["PARTICULARS"] = "SALE";
        $data["PARTICULARS"] = "BANK RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["RECEIPT_TO_BANK"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["RECEIPT_TO_BANK"];
        $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;


        if ($invMaster["ACID_BANK_RCPT_CR"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_BANK_RCPT_CR" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_BANK_RCPT_CR"]]);
        }

        if (intval($vchType["GIFT_CARD_LEDGER_ID"]) > 0) {
            $data["LEDGER_ID_AC"] = $vchType["GIFT_CARD_LEDGER_ID"];
            $data["PARTICULARS"] = "GIFT CARD REDEEM AGAINST : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "GIFT CARD REDEEM AGAINST : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $invMaster["RECEIPT_TO_GIFT_CARD"];
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Dr";
            $data["BALANCE"] = $invMaster["RECEIPT_TO_GIFT_CARD"];
            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;

            if ($invMaster["RECEIPT_GIFT_CARD_VCH_ID"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["RECEIPT_GIFT_CARD_VCH_ID" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["RECEIPT_GIFT_CARD_VCH_ID"]]);
            }

            $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
            $data["PARTICULARS"] = "GIFT CARD REDEEM AGAINST : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "GIFT CARD REDEEM AGAINST : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["RECEIPT_TO_GIFT_CARD"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["RECEIPT_TO_GIFT_CARD"];
            $data["IS_ACTIVE"] = $data["DEBIT"] - $data["CREDIT"] == 0 ? 0 : 1;

            if ($invMaster["ACID_GIFT_CARD_RCPT_CR"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_GIFT_CARD_RCPT_CR" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_GIFT_CARD_RCPT_CR"]]);
            }
        } else {
            if (intval($invMaster["RECEIPT_GIFT_CARD_VCH_ID"]) > 0) {
                $dbxx = new DbCompanySave($this->database);
                $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns(["IS_ACTIVE" => 0])->update_temp(["ID" => $invMaster["RECEIPT_GIFT_CARD_VCH_ID"]]);
            }
            if (intval($invMaster["ACID_GIFT_CARD_RCPT_CR"]) > 0) {
                $dbxx = new DbCompanySave($this->database);
                $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns(["IS_ACTIVE" => 0])->update_temp(["ID" => $invMaster["ACID_GIFT_CARD_RCPT_CR"]]);
            }
        }
    }

    public function counter() {
        // Set API headers
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->userId = $auth->getUid();

        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);
        $data = $this->sanitize_loyalty_request_fields($data);

        if (!isset($data["MARKUP_PERCENTAGE"])) {
            $data["MARKUP_PERCENTAGE"] = 0;
        }
        if (!isset($data["MARGIN_PERCENTAGE"])) {
            $data["MARGIN_PERCENTAGE"] = 0;
        }

        unset($data["ITEM_NAME"]);
        unset($data["ITEM_CODE"]);

        $ledgerName = $data["LEDGER_NAME"];
        $fy = $data["FYEAR"];
        unset($data["FYEAR"]);
        unset($data["LEDGER_NAME"]);


        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {

            if ($data !== null) {
                $masterId = $data['MASTER_ID'];
                if ($this->gstVoucherEditBlocked($auth, $masterId)) {
                    return;
                }
                if ($masterId == 0) {
                    $db_loaderxxx = new DbCompanyLoader($this->database);
                    $datxxxa = $db_loaderxxx->select([" MAX(SL_NO) AS SL_NO "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["VCH_TYPE" => "SALE"])
                            ->fetchRow();

                    $master = array();

                    if ($this->channel == "Web") {
                        $master["CREATE_BY"] = $this->userId;
                        $master["UPDATE_BY"] = $this->userId;
                        $master["FYEAR"] = Session::getFy();
                    } else {
                        $master["CREATE_BY"] = $data["CREATE_BY"];
                        $master["UPDATE_BY"] = $data["UPDATE_BY"];
                        $master["FYEAR"] = $fy;
                    }

                    $master["VCH_TYPE"] = "SALE";
                    $master["SL_NO"] = $datxxxa["SL_NO"] + 1;
                    $master["CATEGORY"] = "COUNTER";
                    $master["VCH_NO"] = $master["FYEAR"] . "/" . $master["SL_NO"];
                    $master["LONGDATE"] = $data["LONGDATE"];
                    $master["LEDGER_NAME"] = $ledgerName;
                    $master["LEDGER_ID"] = $data["LEDGER_ID"];
                    $master["UPDATE_ON"] = time();
                    $master["CREATE_ON"] = time();


                    $master["GODOWN_ID"] = settings::resolveGodownId(isset($data["GODOWN_ID"]) ? $data["GODOWN_ID"] : 0);


                    $db = new DbCompanySave($this->database);
                    $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();

                    if ($success > 0) {
                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["ID" => $success])
                                ->fetchRow();

                        $db_stock = new DbCompanyLoader($this->database);
                        $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                                ->where(["ID" => $data["PRICING_ID"]])
                                ->fetchRow();

                        $stock = array();
                        $stock["OUTWARD_STOCK"] = $data_stock["OUTWARD_STOCK"] + $data["QNTY_BILLED"];
                        $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] - $data["QNTY_BILLED"];
                        $stock["OUTWARD_VALUE"] = $stock["OUTWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                        $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                        $dbskt = new DbCompanySave($this->database);
                        $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                        $data["LEDGER_ID_AC"] = $data["LEDGER_ID"];
                        $data["MASTER_ID"] = $success;
                        $data["VCH_NO"] = $master["VCH_NO"];
                        $data["IO_TYPE"] = "O";
                        $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                        $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();

                        $dbxx = new DbCompanySave($this->database);
                        $success111 = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                        $this->summary_update_sale($success);
                        $this->summary_ledgers_sales($success);

                        $response["SUCCESS"] = $success;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                    }
                } else {
                    $data["LEDGER_ID_AC"] = $data["LEDGER_ID"];
                    $data["VCH_NO"] = $data["VCH_NO"];
                    $data["IO_TYPE"] = "O";
                    $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                    $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();


                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $datarsdasd = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"]])->order("ID", "DESC")->fetchRow();

                    if ($datarsdasd["ID"] > 0) {
                        if ($datarsdasd["IS_ACTIVE"] == 0) {
                            $dbxx = new DbCompanySave($this->database);
                            $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                        } else {
                            $dbxx = new DbCompanySave($this->database);
                            $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $datarsdasd["ID"]]);
                        }
                    } else {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                    }

                    $db_stock = new DbCompanyLoader($this->database);
                    $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                            ->where(["ID" => $data["PRICING_ID"]])
                            ->fetchRow();

                    $stock = array();
                    $stock["OUTWARD_STOCK"] = $data_stock["OUTWARD_STOCK"] + $data["QNTY_BILLED"];
                    $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] - $data["QNTY_BILLED"];
                    $stock["OUTWARD_VALUE"] = $stock["OUTWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                    $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                    $dbskt = new DbCompanySave($this->database);
                    $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                    $db_loader = new DbCompanyLoader($this->database);
                    $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                    ->where(["ID" => $data["MASTER_ID"]])->fetchRow();

                    $this->summary_update_sale($data["MASTER_ID"]);
                    $this->summary_ledgers_sales($data["MASTER_ID"]);

                    $response["SUCCESS"] = $success;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $datars;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function loadVoucherItem($id) {
        // Set API headers
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        Session::siteHeader();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {

            $db_loader = new DbCompanyLoader($this->database);
            $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER)
                    ->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])
                    ->fetchAll();


            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $datars;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }




        echo json_encode($response);
    }

    public function sale_update_hsn() {
        Session::apiHeader();
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Send the sale line as a POST request.']);
            return;
        }
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            http_response_code(401);
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Sign in again to update this sale.']);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $id = isset($data['ID']) ? filter_var($data['ID'], FILTER_VALIDATE_INT) : false;
        $masterId = isset($data['MASTER_ID']) ? filter_var($data['MASTER_ID'], FILTER_VALIDATE_INT) : false;
        $pricingId = isset($data['PRICING_ID']) ? filter_var($data['PRICING_ID'], FILTER_VALIDATE_INT) : false;
        $code = isset($data['HSN_CODE']) && is_string($data['HSN_CODE']) ? trim($data['HSN_CODE']) : null;
        $previousCode = isset($data['PREVIOUS_HSN_CODE']) ? $data['PREVIOUS_HSN_CODE'] : null;
        if ($id <= 0 || $masterId <= 0 || $pricingId === false || $pricingId < 0 || !$this->validSaleLineHsn($code) || !is_string($previousCode)) {
            http_response_code(422);
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Select a saved sale line and enter 4, 6 or 8 digits for its HSN or SAC.']);
            return;
        }

        if ($this->gstVoucherEditBlocked($auth, $masterId)) {
            return;
        }
        try {
            $pdo = DbManager::pdo($auth->getDatabase());
            $statement = $pdo->prepare('UPDATE ' . tableName::T_INV_VOUCHER . ' i JOIN ' . tableName::T_INV_VOUCHER_MASTER . ' m
                ON m.ID = i.MASTER_ID AND m.VCH_TYPE = ? AND m.IS_ACTIVE = 1
                SET i.HSN_CODE = ?, i.UPDATE_ON = ?, i.UPDATE_BY = ?
                WHERE i.ID = ? AND i.MASTER_ID = ? AND COALESCE(i.PRICING_ID, 0) = ? AND i.MODULE_TYPE = ? AND i.IS_ACTIVE = 1
                AND COALESCE(i.HSN_CODE, \'\') = ?');
            $statement->execute([$this->module, $code, time(), $auth->getUid(), $id, $masterId, $pricingId, $this->module, $previousCode]);
            if ($statement->rowCount() === 1) {
                echo json_encode(['SUCCESS' => 1, 'HSN_CODE' => $code]);
                return;
            }
        } catch (PDOException $error) {
            error_log('Sale line HSN update failed: ' . get_class($error));
            http_response_code(503);
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'The invoice line HSN could not be saved.']);
            return;
        }
        http_response_code(409);
        echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'This sale line changed or is unavailable. Reload the sale before editing it again.']);
    }

    private function validSaleLineHsn($code) {
        return is_string($code) && ($code === '' || preg_match('/^(?!00)(?:[0-9]{4}|[0-9]{6}|[0-9]{8})$/D', $code));
    }

    public function sale_update() {

        Session::siteHeader();
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);
        $data = $this->sanitize_loyalty_request_fields($data);
        $saleLineHsnEdit = isset($data['SALE_LINE_HSN_EDIT']) && $data['SALE_LINE_HSN_EDIT'] === '1';
        unset($data['SALE_LINE_HSN_EDIT']);

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();


        unset($data["ITEM_NAME"]);
        unset($data["ITEM_CODE"]);

        $ledgerName = $data["LEDGER_NAME"];
        unset($data["LEDGER_NAME"]);
        $fy = $data["FYEAR"];
        unset($data["FYEAR"]);

        $lead_id = isset($data["LEAD_ID"]) ? $data["LEAD_ID"] : 0;
        $client_id = isset($data["CLIENT_ID"]) ? $data["CLIENT_ID"] : 0;
        unset($data["LEAD_ID"]);
        unset($data["CLIENT_ID"]);

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            if ($data !== null) {
                $masterId = $data['MASTER_ID'];
                if ($this->gstVoucherEditBlocked($auth, $masterId)) {
                    return;
                }
                if ($masterId > 0) {
                    $response = $this->runSaleTransaction(function (PDO $pdo) use ($data, $response, $masterId, $saleLineHsnEdit) {
                        $this->lockSaleMaster($pdo, $masterId);
                        if ($saleLineHsnEdit && (empty($data['ID']) || empty($data['PRICING_ID']) ||
                            !$this->validSaleLineHsn(isset($data['HSN_CODE']) ? $data['HSN_CODE'] : null))) {
                            $response['MASSAGE'] = 'INVALID_SALE_LINE_HSN';
                            return $response;
                        }
                        $previous = $this->findSaleLine($pdo, $data);
                        if (!$previous || ($saleLineHsnEdit && (int) $data['PRICING_ID'] !== (int) $previous['PRICING_ID'])) {
                            throw new InvalidArgumentException('SALE_LINE_NOT_FOUND');
                        }
                        $this->ensureSaleHasNoLinkedReturns($pdo, $masterId, $previous['ID']);
                        $data = $this->prepareSaleLine($pdo, $data, $previous, $previous['GODOWN_ID']);
                        $data["LEDGER_ID_AC"] = 23;
                        $data["DEBIT"] = 0;
                        $data["CREDIT"] = $data["COST_TOTAL_EXCL_TAX"];
                        $data["CRDR"] = "Cr";
                        $data["BALANCE"] = -$data["COST_TOTAL_EXCL_TAX"];
                        $data["IO_TYPE"] = "O";
                        $data["ITEM_CURRENCY"] = "INR";
                        $data["CONVERSION_RATE"] = 1;
                        $data["IS_ACTIVE"] = 1;
                        if (!isset($data["CASH_DISC_AMOUNT"]) || $data["CASH_DISC_AMOUNT"] === null || $data["CASH_DISC_AMOUNT"] === "") {
                            $data["CASH_DISC_AMOUNT"] = 0;
                        }
                        if (!isset($data["CASH_DISC_PERCENTAGE"]) || $data["CASH_DISC_PERCENTAGE"] === null || $data["CASH_DISC_PERCENTAGE"] === "") {
                            $data["CASH_DISC_PERCENTAGE"] = 0;
                        }


                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)
                                ->set_columns($data)
                                ->update(['ID' => $previous['ID']]);
                        if ($success > 0) {
                            $this->summary_update_sale($data["MASTER_ID"]);
                            $this->summary_ledgers_sales($data["MASTER_ID"]);

                            $db_loader = new DbCompanyLoader($this->database);
                            $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                            ->where(["ID" => $data["MASTER_ID"]])->fetchRow();

                            $response["SUCCESS"] = $success;
                            $response["MASSAGE"] = "TXN_SUCCESS";
                            $response["RS"] = $datars;
                            $dbItem = new DbCompanyLoader($this->database);
                            $response['ITEM'] = $dbItem->select(['*'], tableName::T_INV_VOUCHER)
                                    ->where(['ID' => $previous['ID']])->fetchRow();
                        }
                        return $response;
                    }, $response);
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }


        echo json_encode($response);
    }

    public function remove_invoice($id) {
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            if ($id > 0) {
                if ($this->gstVoucherEditBlocked($auth, $id)) {
                    return;
                }

                $response = $this->runSaleTransaction(function (PDO $pdo) use ($id, $response) {
                    $this->lockSaleMaster($pdo, $id);
                    $this->ensureSaleHasNoLinkedReturns($pdo, $id);
                    $datax = array();
                    $datax["UPDATE_ON"] = time();
                    $datax["UPDATE_BY"] = $this->userId;
                    $datax["IS_ACTIVE"] = 0;

                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $itemlist = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])->fetchAll();


                    $dbxx1 = new DbCompanySave($this->database);
                    $success11 = $dbxx1->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($datax)->update(["ID" => $id]);
                    if (!$success11) {
                        return $response;
                    }
                    $stock = new StockManager($this->database, $this->userId);
                    foreach ($itemlist as $data) {

                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($datax)->update(["ID" => $data["ID"]]);
                        if (!$success || !$stock->revertStockDeduction($data['PRICING_ID'], SaleLineQuantities::issued($data), $pdo)) {
                            return $response;
                        }
                    }
                    $this->summary_ledgers_sales_delete($id);

                    $db_loader = new DbCompanyLoader($this->database);
                    $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                    ->where(["ID" => $id])->fetchRow();

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $datars;
                    return $response;
                }, $response);
            }
        }

        echo json_encode($response);
    }

    public function sale_item_delete() {

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->userId = $auth->getUid();

        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);

        unset($data["NAME"]);
        unset($data["CODE"]);
        unset($data["LEDGER_NAME"]);
        unset($data["FYEAR"]);
        unset($data["LEAD_ID"]);
        unset($data["CLIENT_ID"]);



        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {

            if ($data !== null) {

                $masterId = $data['MASTER_ID'];
                if ($this->gstVoucherEditBlocked($auth, $masterId)) {
                    return;
                }

                if ($masterId > 0) {
                    $response = $this->runSaleTransaction(function (PDO $pdo) use ($masterId, $data, $response) {
                        $this->lockSaleMaster($pdo, $masterId);
                        $line = $this->findSaleLine($pdo, $data);
                        if ($line) {
                            $this->ensureSaleHasNoLinkedReturns($pdo, $masterId, $line['ID']);
                            $dbxx = new DbCompanySave($this->database);
                            $success = $dbxx->set_table(tableName::T_INV_VOUCHER)
                                    ->set_columns(['IS_ACTIVE' => 0, 'UPDATE_ON' => time(), 'UPDATE_BY' => $this->userId])
                                    ->update(['ID' => $line['ID']]);
                            $stock = new StockManager($this->database, $this->userId);
                            if (!$success || !$stock->revertStockDeduction($line['PRICING_ID'], SaleLineQuantities::issued($line), $pdo)) {
                                return $response;
                            }

                            $this->summary_update_sale($data["MASTER_ID"]);
                            $this->summary_ledgers_sales($data["MASTER_ID"]);

                            $db_loader = new DbCompanyLoader($this->database);
                            $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                            ->where(["ID" => $data["MASTER_ID"]])->fetchRow();

                            $response["SUCCESS"] = $success;
                            $response["MASSAGE"] = "TXN_SUCCESS";
                            $response["RS"] = $datars;
                        }
                        return $response;
                    }, $response);
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function receipt_on_sale($id) {
        Session::apiHeader();


        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->userId = $auth->getUid();
        $this->companyId = $auth->getId();
        $data = filter_input_array(INPUT_POST);

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $cash = isset($data["RECEIPT_TO_CASH"]) ? $data["RECEIPT_TO_CASH"] : 0;
        $bank = isset($data["RECEIPT_TO_BANK"]) ? $data["RECEIPT_TO_BANK"] : 0;
        $client_id = isset($data["CLIENT_ID"]) ? $data["CLIENT_ID"] : 0;
        $change_coin = isset($data["CHANGE_COIN"]) ? $data["CHANGE_COIN"] : 0;
        $requestedRedeemPoints = isset($data["REQUESTED_POINTS"]) ? intval($data["REQUESTED_POINTS"]) : 0;
        $total = floatval($cash) + floatval($bank);

        $datax = array();
        $datax["RECEIPT_TO_CASH"] = $cash;
        $datax["RECEIPT_TO_BANK"] = $bank;
        $datax["RECEIPT_TOTAL"] = $total;
        $datax["CLIENT_ID"] = $client_id;
        $datax["CHANGE_COIN"] = $change_coin;

        if (isset($data["BUYER_NAME"])) {
            $datax["BUYER_NAME"] = $data["BUYER_NAME"];
        }
        if (isset($data["BUYER_PHONE_NO"])) {
            $datax["BUYER_PHONE_NO"] = $data["BUYER_PHONE_NO"];
        }

        if ($isAuth) {


            $db_loader11 = new DbCompanyLoader($this->database);
            $datars = $db_loader11->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])->fetchRow();

            $datax["OUTSTANDING_BALANCE"] = $datars["GRAND_TOTAL"] - $datax["RECEIPT_TOTAL"];

            $db = new DbCompanySave($this->database);
            $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($datax)->update(["ID" => $id]);
            if ($success > 0) {

                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $id])
                        ->fetchRow();

                if ($master["LEDGER_ID"] == 1) {
                    // $this->summary_update_sale($id);
                    // $this->summary_ledgers_sales($id);
                } else {
                    $this->summary_update_sale($id);
                    $this->summary_ledgers_sales($id);
                }

                $loyalty = $this->sync_loyalty_on_final_sale($id, $requestedRedeemPoints);
                $couponUsage = $this->sync_coupon_usage_on_final_sale($id);
                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $id])
                        ->fetchRow();


                $response["SUCCESS"] = $success;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $master;
                $response["LOYALTY"] = $loyalty;
                $response["COUPON_USAGE"] = $couponUsage;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function post_razorpay_receipt($database, $masterId, $amount, $userId = 0) {
        $this->database = $database;
        $this->userId = intval($userId);
        $this->module = voucherNames::SALE;

        $result = [
            "SUCCESS" => 0,
            "MASSAGE" => "TXN_FAILED",
            "RS" => []
        ];

        $masterId = intval($masterId);
        $amount = round(floatval($amount), 2);
        if ($masterId <= 0 || $amount <= 0) {
            $result["MASSAGE"] = "INVALID_RECEIPT_INPUT";
            return $result;
        }

        $dbLoader = new DbCompanyLoader($this->database);
        $master = $dbLoader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $masterId, "IS_ACTIVE" => 1])
                ->fetchRow();

        if (!$master) {
            $result["MASSAGE"] = "INVOICE_NOT_FOUND";
            return $result;
        }

        $cash = round(floatval(isset($master["RECEIPT_TO_CASH"]) ? $master["RECEIPT_TO_CASH"] : 0), 2);
        $bank = round(floatval(isset($master["RECEIPT_TO_BANK"]) ? $master["RECEIPT_TO_BANK"] : 0), 2) + $amount;
        $giftCard = round(floatval(isset($master["RECEIPT_TO_GIFT_CARD"]) ? $master["RECEIPT_TO_GIFT_CARD"] : 0), 2);
        $receiptTotal = round($cash + $bank + $giftCard, 2);
        $grandTotal = round(floatval(isset($master["GRAND_TOTAL"]) ? $master["GRAND_TOTAL"] : 0), 2);

        $data = [
            "RECEIPT_TO_CASH" => $cash,
            "RECEIPT_TO_BANK" => $bank,
            "RECEIPT_TOTAL" => $receiptTotal,
            "OUTSTANDING_BALANCE" => round($grandTotal - $receiptTotal, 2),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ];

        if (isset($master["CLIENT_ID"])) {
            $data["CLIENT_ID"] = intval($master["CLIENT_ID"]);
        }

        $dbSave = new DbCompanySave($this->database);
        $success = $dbSave->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($data)->update(["ID" => $masterId]);
        if ($success > 0) {
            $updatedMaster = (new DbCompanyLoader($this->database))
                    ->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => $masterId])
                    ->fetchRow();

            if ($updatedMaster && intval($updatedMaster["LEDGER_ID"]) !== 1) {
                $this->summary_update_sale($masterId);
                $this->summary_ledgers_sales($masterId);
            }

            $result["SUCCESS"] = 1;
            $result["MASSAGE"] = "TXN_SUCCESS";
            $result["RS"] = (new DbCompanyLoader($this->database))
                    ->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => $masterId])
                    ->fetchRow();
        }

        return $result;
    }

    public function summary_ledgers_sales_delete($id) {

        //  Session::apiHeader();
        $db1sdsad = new DbCompanyLoader($this->database);
        $invMaster = $db1sdsad->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter(" ID = ? ", [$id])
                ->fetchRow();

        $db1sdsadx = new DbCompanyLoader($this->database);
        $vchType = $db1sdsadx->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                ->filter(" CATEGORY_NAME = ? ", [$invMaster["VCH_TYPE"]])
                ->fetchRow();


        $data = array();
        $data["MODULE_TYPE"] = $vchType["VOUCHER_NAME"];
        $data["MODULE_ID"] = $id;
        $data["LONGDATE"] = $invMaster["LONGDATE"];
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["VCH_INV_ID"] = $id;
        $data["VCH_AC_ID"] = 0;
        $data["VOUCHER_GROUP"] = voucherGroup::SALE;
        $data["VCH_TYPE"] = voucherNames::SALE;
        $data["VCH_NO"] = $invMaster["VCH_NO"];
        $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["GRAND_TOTAL"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["GRAND_TOTAL"];
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = 1;
        $data["IS_ACTIVE"] = 0;


        if ($invMaster["ACID_PARTY"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_PARTY" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $invMaster["ACID_PARTY"]]);
        }



        //Sale Accounts
        $data["LEDGER_ID_AC"] = DefaultLedgers::SALE_ACCOUNT;
        $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["TAXABLE_VALUE"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["TAXABLE_VALUE"];


        if ($invMaster["ACID_ACCOUNT"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_ACCOUNT" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_ACCOUNT"]]);
        }


        $billDiscountAmount = floatval($invMaster["CASH_DISC_AMOUNT"]) + floatval($invMaster["COUPON_DISCOUNT"]) + floatval($invMaster["DISCOUNT_PLAN_DISCOUNT"]);
        if ($billDiscountAmount > 0 || intval($invMaster["DISCOUNT_LEDGER"]) > 0) {

            //Bill Discount
            $data["LEDGER_ID_AC"] = $vchType["DISCOUNT_LEDGER_ID"];
            $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $billDiscountAmount;
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$billDiscountAmount;


            if ($invMaster["DISCOUNT_LEDGER"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["DISCOUNT_LEDGER" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["DISCOUNT_LEDGER"]]);
            }
        }




        //GST Account
        $data["LEDGER_ID_AC"] = $vchType["GST_LEDGER_ID"];
        $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["TAX_AMOUNT"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["TAX_AMOUNT"];


        if ($invMaster["ACID_TAX"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_TAX" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_TAX"]]);
        }


        if ($invMaster["EXTRA_CHARGE"] > 0) {

            //Extra Charged
            $data["LEDGER_ID_AC"] = $vchType["EXTRA_CHARGE_LEDGER_ID"];
            $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "Extra Charged on sale voucher : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["EXTRA_CHARGE"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["EXTRA_CHARGE"];


            if ($invMaster["EXTRA_CHARGE_LEDGER"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["EXTRA_CHARGE_LEDGER" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["EXTRA_CHARGE_LEDGER"]]);
            }
        }

        if ($invMaster["ADJUSTMENT"] > 0) {
            //Adjustment
            $data["LEDGER_ID_AC"] = $vchType["ADJUSTMENT_LEDGER_ID"];
            $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["ADJUSTMENT"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["ADJUSTMENT"];


            if ($invMaster["ACID_ADJUSTMENT"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_ADJUSTMENT" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_ADJUSTMENT"]]);
            }
        }



        //RECEIPT_CASH_VCH_ID
        $data["LEDGER_ID_AC"] = $vchType["CASH_LEDGER_ID"];
        $data["PARTICULARS"] = "CASH RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "RECIEPT AGAINST : " + $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["RECEIPT_TO_CASH"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["RECEIPT_TO_CASH"];


        if ($invMaster["RECEIPT_CASH_VCH_ID"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["RECEIPT_CASH_VCH_ID" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["RECEIPT_CASH_VCH_ID"]]);
        }

        //RECEIPT_CASH_VCH_ID FROM PARTY
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["PARTICULARS"] = "CASH RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "RECIEPT AGAINST : " + $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["RECEIPT_TO_CASH"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["RECEIPT_TO_CASH"];


        if ($invMaster["ACID_CASH_RCPT_CR"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_CASH_RCPT_CR" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_CASH_RCPT_CR"]]);
        }

        //RECEIPT_BANK_VCH_ID
        $data["LEDGER_ID_AC"] = $vchType["BANK_LEDGER_ID"];
        $data["PARTICULARS"] = "SALE";
        $data["PARTICULARS"] = "BANK RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["RECEIPT_TO_BANK"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
        $data["BALANCE"] = $invMaster["RECEIPT_TO_BANK"];


        if ($invMaster["RECEIPT_BANK_VCH_ID"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["RECEIPT_BANK_VCH_ID" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["RECEIPT_BANK_VCH_ID"]]);
        }

        //RECEIPT_BANK_VCH_ID FROM PARTY
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["PARTICULARS"] = "SALE";
        $data["PARTICULARS"] = "BANK RECEIPT AGAINST : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["RECEIPT_TO_BANK"];
        $data["CRDR"] = "Cr";
        $data["BALANCE"] = -$invMaster["RECEIPT_TO_BANK"];


        if ($invMaster["ACID_BANK_RCPT_CR"] == 0) {
            $dbok = new DbCompanySave($this->database);
            $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

            $dbup = new DbCompanySave($this->database);
            $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_BANK_RCPT_CR" => $success])->update(["ID" => $id]);
        } else {
            $dbxx = new DbCompanySave($this->database);
            $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_BANK_RCPT_CR"]]);
        }

        if (intval($vchType["GIFT_CARD_LEDGER_ID"]) > 0) {
            $data["LEDGER_ID_AC"] = $vchType["GIFT_CARD_LEDGER_ID"];
            $data["PARTICULARS"] = "GIFT CARD REDEEM AGAINST : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "GIFT CARD REDEEM AGAINST : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $invMaster["RECEIPT_TO_GIFT_CARD"];
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Dr";
            $data["BALANCE"] = $invMaster["RECEIPT_TO_GIFT_CARD"];

            if ($invMaster["RECEIPT_GIFT_CARD_VCH_ID"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["RECEIPT_GIFT_CARD_VCH_ID" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["RECEIPT_GIFT_CARD_VCH_ID"]]);
            }

            $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
            $data["PARTICULARS"] = "GIFT CARD REDEEM AGAINST : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "GIFT CARD REDEEM AGAINST : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["RECEIPT_TO_GIFT_CARD"];
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["RECEIPT_TO_GIFT_CARD"];

            if ($invMaster["ACID_GIFT_CARD_RCPT_CR"] == 0) {
                $dbok = new DbCompanySave($this->database);
                $success = $dbok->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                $dbup = new DbCompanySave($this->database);
                $result = $dbup->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["ACID_GIFT_CARD_RCPT_CR" => $success])->update(["ID" => $id]);
            } else {
                $dbxx = new DbCompanySave($this->database);
                $result = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update_temp(["ID" => $invMaster["ACID_GIFT_CARD_RCPT_CR"]]);
            }
        } else {
            if (intval($invMaster["RECEIPT_GIFT_CARD_VCH_ID"]) > 0) {
                $dbxx = new DbCompanySave($this->database);
                $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns(["IS_ACTIVE" => 0])->update_temp(["ID" => $invMaster["RECEIPT_GIFT_CARD_VCH_ID"]]);
            }
            if (intval($invMaster["ACID_GIFT_CARD_RCPT_CR"]) > 0) {
                $dbxx = new DbCompanySave($this->database);
                $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns(["IS_ACTIVE" => 0])->update_temp(["ID" => $invMaster["ACID_GIFT_CARD_RCPT_CR"]]);
            }
        }
    }

    public function update_discount_p() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $data = filter_input_array(INPUT_POST);
            $id = isset($data["ID"]) ? (int) $data["ID"] : 0;
            if ($this->gstVoucherEditBlocked($auth, $id)) {
                return;
            }
            $percentage = isset($data["CASH_DISC_PERCENTAGE"]) ? floatval($data["CASH_DISC_PERCENTAGE"]) : 0.0;
            $percentage_divider = $percentage / 100;

            unset($data["ID"]);

            if ($id > 0) {
                $response = $this->runSaleTransaction(function (PDO $pdo) use ($id, $percentage, $percentage_divider, $response) {
                    $this->lockSaleMaster($pdo, $id);
                    $this->ensureSaleHasNoLinkedReturns($pdo, $id);
                    $db_m = new DbCompanyLoader($this->database);
                    $master = $db_m->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])
                            ->fetchRow();

                    $datax = array();
                    $datax["UPDATE_ON"] = time();
                    $datax["UPDATE_BY"] = $this->userId;

                    $db_loader = new DbCompanyLoader($this->database);
                    $itemlist = $db_loader->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where([
                                        "MASTER_ID" => $id,
                                        "MODULE_TYPE" => $this->module,
                                        "IS_ACTIVE" => 1
                                    ])->fetchAll();

                    foreach ($itemlist as $item) {
                        $qty = (float) $item["QNTY_BILLED"];
                        if ($item["QNTY_UNIT"] == $item["UNIT"]) {
                            $qty = (float) $item["QNTY"];
                        }

                        $price = (float) $item["PRICE"];
                        $priceIncl = (float) $item["PRICE_INCL_TAX"];
                        $priceExcl = (float) $item["PRICE_EXCL_TAX"];

                        $taxPerc = (float) $item["TAX_PERCENTAGE"];
                        $vatPerc = (float) $item["VAT_TAX_PERCENTAGE"];
                        $cessPerc = (float) $item["CESS_PERCENTAGE"];

                        $treadPerc = (float) $item["TREAD_DISC_PERCENTAGE"];

                        // --- Trade discount (per unit, EXCL TAX) ---
                        // These three should already be correct from original save, but recalc to be safe:
                        $treadDiscPerUnitExcl = round($priceExcl * ($treadPerc / 100), 6);               // TREAD_DISC_AMOUNT
                        $treadPriceExcl = round($priceExcl - $treadDiscPerUnitExcl, 6);            // TREAD_DISCOUNTED_PRICE_EXCL_TAX
                        $treadTaxPerUnit = round($treadPriceExcl * ($taxPerc / 100), 6);
                        $treadVatPerUnit = round($treadPriceExcl * ($vatPerc / 100), 6);
                        $treadCessPerUnit = round($treadPriceExcl * ($cessPerc / 100), 6);
                        $treadPriceIncl = round(
                                $treadPriceExcl + $treadTaxPerUnit + $treadVatPerUnit + $treadCessPerUnit, 6
                        ); // TREAD_DISCOUNTED_PRICE_INCL_TAX
                        // --- Cash discount (per unit, on trade-discounted price EXCL TAX) ---
                        $cashDiscPerUnitExcl = round($percentage_divider * $treadPriceExcl, 6);  // CASH_DISC_AMOUNT
                        $discPriceExcl = round($treadPriceExcl - $cashDiscPerUnitExcl, 6); // DISCOUNTED_PRICE / DISC_PRICE_EXCL_TAX
                        // --- Tax on discounted price (per unit) ---
                        $taxPerUnit = round($discPriceExcl * ($taxPerc / 100), 6);
                        $vatPerUnit = round($discPriceExcl * ($vatPerc / 100), 6);
                        $cessPerUnit = round($discPriceExcl * ($cessPerc / 100), 6);

                        $discPriceIncl = round(
                                $discPriceExcl + $taxPerUnit + $vatPerUnit + $cessPerUnit, 6
                        ); // DISC_PRICE_INCL_TAX
                        // --- Totals (based on quantity) ---
                        $itemTotalIncl = isset($item["ITEM_TOTAL_INCL_TAX"]) ? (float) $item["ITEM_TOTAL_INCL_TAX"] : round($priceIncl * $qty, 6);
                        $itemTotalExcl = isset($item["ITEM_TOTAL_EXCL_TAX"]) ? (float) $item["ITEM_TOTAL_EXCL_TAX"] : round($priceExcl * $qty, 6);

                        // Original invoice totals (before discounts)
                        $billedAmountIncl = round($priceIncl * $qty, 6);
                        $billedAmountExcl = round($priceExcl * $qty, 6);

                        // After trade discount (intermediate totals)
                        $totalTreadPriceIncl = round($treadPriceIncl * $qty, 6); // TOTAL_TREAD_DISC_INCL_TAX (value after trade disc)
                        $totalTreadPriceExcl = round($treadPriceExcl * $qty, 6); // TOTAL_TREAD_DISC_EXCL_TAX (value after trade disc)
                        // Final totals after cash discount
                        $totalDiscPriceIncl = round($discPriceIncl * $qty, 6); // TOTAL_CASH_DISC_INCL_TAX (value after cash disc)
                        $totalDiscPriceExcl = round($discPriceExcl * $qty, 6); // TOTAL_CASH_DISC_EXCL_TAX (value after cash disc)
                        // Discount amounts (NOT values)
                        $totalTreadDiscAmountExcl = round($treadDiscPerUnitExcl * $qty, 6);     // TOTAL_TREAD_DISC
                        $totalCashDiscAmountExcl = round($cashDiscPerUnitExcl * $qty, 6);      // TOTAL_CASH_DISC
                        $totalDiscAmountExcl = round($totalTreadDiscAmountExcl + $totalCashDiscAmountExcl, 6); // TOTAL_DISC_AMOUNT
                        // Discount amounts incl. tax (original - final)
                        $totalDiscAmountIncl = round($itemTotalIncl - $totalDiscPriceIncl, 6);  // TOTAL_DISC_AMOUNT_INCL_TAX
                        $totalDiscAmountExclCheck = round($itemTotalExcl - $totalDiscPriceExcl, 6);

                        // --- Fill dataitem to update row ---
                        $dataitem = array();
                        $dataitem["CASH_DISC_PERCENTAGE"] = $percentage;

                        // Per-unit prices after discounts
                        $dataitem["DISCOUNTED_PRICE"] = $discPriceExcl;
                        $dataitem["DISC_PRICE_EXCL_TAX"] = $discPriceExcl;
                        $dataitem["DISC_PRICE_INCL_TAX"] = $discPriceIncl;

                        // Per-unit discount amounts
                        $dataitem["TREAD_DISC_AMOUNT"] = $treadDiscPerUnitExcl;
                        $dataitem["CASH_DISC_AMOUNT"] = $cashDiscPerUnitExcl;

                        // Per-unit taxes
                        $dataitem["TAX_AMOUNT"] = $taxPerUnit;
                        $dataitem["VAT_AMOUNT"] = $vatPerUnit;
                        $dataitem["CESS_AMOUNT"] = $cessPerUnit;

                        // Billed amounts (original price)
                        $dataitem["BILLED_AMOUNT"] = round($price * $qty, 6);
                        $dataitem["BILLED_AMOUNT_INCL_TAX"] = $billedAmountIncl;
                        $dataitem["BILLED_AMOUNT_EXCL_TAX"] = $billedAmountExcl;

                        // Shipped amounts (after all discounts)
                        $dataitem["SHIPPED_AMOUNT"] = $totalDiscPriceExcl;
                        $dataitem["SHIPPED_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
                        $dataitem["SHIPPED_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;

                        // Total discount amounts (excl)
                        $dataitem["TOTAL_TREAD_DISC"] = $totalTreadDiscAmountExcl;
                        $dataitem["TOTAL_CASH_DISC"] = $totalCashDiscAmountExcl;
                        $dataitem["TOTAL_DISC_AMOUNT"] = $totalDiscAmountExcl;

                        // Intermediate totals after TRADE discount (matches JS)
                        $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = $totalTreadPriceIncl;
                        $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = $totalTreadPriceExcl;

                        // Final totals after CASH discount (matches JS)
                        $dataitem["TOTAL_CASH_DISC_INCL_TAX"] = $totalDiscPriceIncl;
                        $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] = $totalDiscPriceExcl;

                        // Total taxes
                        $totalTaxAmount = round($taxPerUnit * $qty, 6);
                        $totalVatAmount = round($vatPerUnit * $qty, 6);
                        $totalCessAmount = round($cessPerUnit * $qty, 6);

                        $dataitem["TOTAL_TAX_AMOUNT"] = $totalTaxAmount;
                        $dataitem["TOTAL_VAT_AMOUNT"] = $totalVatAmount;
                        $dataitem["TOTAL_CESS_AMOUNT"] = $totalCessAmount;
                        $dataitem["TOTAL_GST_AMOUNT"] = $totalTaxAmount;
                        $dataitem["TOTAL_TAX"] = round($totalTaxAmount + $totalVatAmount + $totalCessAmount, 6);

                        // Final totals
                        $dataitem["TOTAL_AMOUNT"] = $totalDiscPriceIncl;
                        $dataitem["TOTAL_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
                        $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;

                        // Total discount amounts inclusive/exclusive (for reporting)
                        $dataitem["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $totalDiscAmountExclCheck;  // or $totalDiscAmountExcl
                        $dataitem["TOTAL_DISC_AMOUNT_INCL_TAX"] = $totalDiscAmountIncl;

                        // Profit (based on discounted price excl. tax)
                        $costExcl = (float) $item["COST_EXCL_TAX"];
                        $costTotal = (isset($item['QNTY_UNBILLED']) ? $item['QNTY_UNBILLED'] : 0) > 0 ? (float) $item['COST_TOTAL_EXCL_TAX'] : $costExcl * $qty;
                        $dataitem["PROFIT_AMOUNT"] = round($discPriceExcl * $qty - $costTotal, 6);

                        // Update timestamps
                        $dataitem["UPDATE_ON"] = time();
                        $dataitem["UPDATE_BY"] = $this->userId;

                        // Save line
                        $db_save = new DbCompanySave($this->database);
                        $success = $db_save->set_table(tableName::T_INV_VOUCHER)
                                ->set_columns($dataitem)
                                ->update(["ID" => $item["ID"]]);
                    }

                    // Update Voucher Master Data
                    $datax["CASH_DISC_PERCENTAGE"] = $percentage;
                    $datax["CASH_DISC_PERCENTAGE"] = $percentage;
                    $db_master_update = new DbCompanySave($this->database);
                    $success = $db_master_update->set_table(tableName::T_INV_VOUCHER_MASTER)
                            ->set_columns($datax)
                            ->update(["ID" => $id]);

                    // Recalculate master & ledgers
                    $this->summary_update_sale($id);
                    $this->summary_ledgers_sales($id);

                    if ($success > 0) {
                        $db_loader = new DbCompanyLoader($this->database);
                        $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["ID" => $id])
                                ->fetchRow();

                        $response["SUCCESS"] = 1;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $master;
                    }
                    return $response;
                }, $response);
            }
        }
        echo json_encode($response);
    }

    public function update_discount_amount() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->userId = $auth->getUid();

        $response = [
            "SUCCESS" => 0,
            "MASSAGE" => "TXN_FAILED",
            "RS" => []
        ];

        if ($isAuth) {
            $data = filter_input_array(INPUT_POST);
            $id = isset($data["ID"]) ? (int) $data["ID"] : 0;
            if ($this->gstVoucherEditBlocked($auth, $id)) {
                return;
            }
            $totalDiscountAmount = isset($data["CASH_DISC_AMOUNT"]) ? floatval($data["CASH_DISC_AMOUNT"]) : 0.0; // TOTAL fixed cash discount (EXCL TAX)
            $CASH_DISC_PERCENTAGE = isset($data["CASH_DISC_PERCENTAGE"]) ? floatval($data["CASH_DISC_PERCENTAGE"]) : 0.0;
            unset($data["ID"]);

            if ($id > 0) {
                $response = $this->runSaleTransaction(function (PDO $pdo) use ($id, $totalDiscountAmount, $CASH_DISC_PERCENTAGE, $response) {
                    $this->lockSaleMaster($pdo, $id);
                    $this->ensureSaleHasNoLinkedReturns($pdo, $id);
                    $db = new DbCompanyLoader($this->database);
                    $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])
                            ->fetchRow();

                    // Load all active items of this invoice
                    $db_loader = new DbCompanyLoader($this->database);
                    $itemlist = $db_loader->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where([
                                        "MASTER_ID" => $id,
                                        "MODULE_TYPE" => $this->module,
                                        "IS_ACTIVE" => 1
                                    ])->fetchAll();

                    if (!empty($itemlist)) {
                        $totalBaseValue = 0.0;
                        $baseMap = [];

                        foreach ($itemlist as $item) {
                            $qty = (float) $item["QNTY_BILLED"];
                            if ($item["QNTY_UNIT"] == $item["UNIT"]) {
                                $qty = (float) $item["QNTY"];
                            }

                            $priceExcl = (float) $item["PRICE_EXCL_TAX"];
                            $treadPerc = (float) $item["TREAD_DISC_PERCENTAGE"];

                            $treadDiscPerUnitExcl = round($priceExcl * ($treadPerc / 100), 6);
                            $treadPriceExcl = round($priceExcl - $treadDiscPerUnitExcl, 6);

                            $baseValue = round($treadPriceExcl * $qty, 6);

                            $baseMap[$item["ID"]] = [
                                "qty" => $qty,
                                "treadPriceExcl" => $treadPriceExcl,
                                "treadDiscUnit" => $treadDiscPerUnitExcl,
                            ];
                            $totalBaseValue += $baseValue;
                        }

                        foreach ($itemlist as $item) {
                            $itemId = $item["ID"];

                            $qty = $baseMap[$itemId]["qty"];
                            $treadPriceExcl = $baseMap[$itemId]["treadPriceExcl"];
                            $treadDiscPerUnitExcl = $baseMap[$itemId]["treadDiscUnit"];

                            $price = (float) $item["PRICE"];
                            $priceIncl = (float) $item["PRICE_INCL_TAX"];
                            $priceExcl = (float) $item["PRICE_EXCL_TAX"];

                            $taxPerc = (float) $item["TAX_PERCENTAGE"];
                            $vatPerc = (float) $item["VAT_TAX_PERCENTAGE"];
                            $cessPerc = (float) $item["CESS_PERCENTAGE"];
                            $costExcl = (float) $item["COST_EXCL_TAX"];

                            // --- Trade taxes (for totals) ---
                            $treadTaxPerUnit = round($treadPriceExcl * ($taxPerc / 100), 6);
                            $treadVatPerUnit = round($treadPriceExcl * ($vatPerc / 100), 6);
                            $treadCessPerUnit = round($treadPriceExcl * ($cessPerc / 100), 6);
                            $treadPriceIncl = round(
                                    $treadPriceExcl + $treadTaxPerUnit + $treadVatPerUnit + $treadCessPerUnit, 6
                            );

                            // --- Proportional allocation of TOTAL cash discount (EXCL TAX) ---
                            $itemBaseTotal = round($treadPriceExcl * $qty, 6);
                            $allocatedDiscTotalEx = ($totalBaseValue > 0.0) ? ($itemBaseTotal / $totalBaseValue) * $totalDiscountAmount : 0.0;
                            $allocatedDiscTotalEx = round($allocatedDiscTotalEx, 6);

                            // per-unit CASH discount EXCL TAX
                            $cashDiscPerUnitExcl = ($qty > 0.0) ? round($allocatedDiscTotalEx / $qty, 6) : 0.0;

                            // cash discount % relative to trade price (for info)
                            $cashDiscPercentage = ($treadPriceExcl > 0.0) ? round(($cashDiscPerUnitExcl / $treadPriceExcl) * 100, 6) : 0.0;

                            // --- Final discounted price per unit (EXCL TAX) ---
                            $discPriceExcl = round($treadPriceExcl - $cashDiscPerUnitExcl, 6);

                            // --- Tax on discounted price (per unit) ---
                            $taxPerUnit = round($discPriceExcl * ($taxPerc / 100), 6);
                            $vatPerUnit = round($discPriceExcl * ($vatPerc / 100), 6);
                            $cessPerUnit = round($discPriceExcl * ($cessPerc / 100), 6);

                            $discPriceIncl = round(
                                    $discPriceExcl + $taxPerUnit + $vatPerUnit + $cessPerUnit, 6
                            );

                            // --- Item totals (original invoice amounts) ---
                            $billedAmountIncl = round($priceIncl * $qty, 6);
                            $billedAmountExcl = round($priceExcl * $qty, 6);

                            // --- After TRADE discount (stage totals) ---
                            $totalTreadPriceIncl = round($treadPriceIncl * $qty, 6);
                            $totalTreadPriceExcl = round($treadPriceExcl * $qty, 6);

                            // --- Final totals after CASH discount ---
                            $totalDiscPriceIncl = round($discPriceIncl * $qty, 6);
                            $totalDiscPriceExcl = round($discPriceExcl * $qty, 6);

                            // --- Discount amounts excl tax (per totals) ---
                            $totalTreadDiscAmountExcl = round($treadDiscPerUnitExcl * $qty, 6);
                            $totalCashDiscAmountExcl = round($cashDiscPerUnitExcl * $qty, 6);
                            $totalDiscAmountExcl = round(
                                    $totalTreadDiscAmountExcl + $totalCashDiscAmountExcl, 6
                            );

                            // --- Discount amounts incl tax (original - final totals) ---
                            $itemTotalIncl = $billedAmountIncl;
                            $itemTotalExcl = $billedAmountExcl;

                            $totalDiscAmountIncl = round($itemTotalIncl - $totalDiscPriceIncl, 6);
                            $totalDiscAmountExclCheck = round($itemTotalExcl - $totalDiscPriceExcl, 6);

                            // --- Total taxes (after discount) ---
                            $totalTaxAmount = round($taxPerUnit * $qty, 6);
                            $totalVatAmount = round($vatPerUnit * $qty, 6);
                            $totalCessAmount = round($cessPerUnit * $qty, 6);

                            // --- Fill dataitem (same structure as update_discount_p) ---
                            $dataitem = [];

                            // Percent (per line; we also store master-level % separately)
                            $dataitem["CASH_DISC_PERCENTAGE"] = $cashDiscPercentage;

                            // Per-unit prices after discounts
                            $dataitem["DISCOUNTED_PRICE"] = $discPriceExcl;
                            $dataitem["DISC_PRICE_EXCL_TAX"] = $discPriceExcl;
                            $dataitem["DISC_PRICE_INCL_TAX"] = $discPriceIncl;

                            // Per-unit discount amounts
                            $dataitem["TREAD_DISC_AMOUNT"] = $treadDiscPerUnitExcl;
                            $dataitem["CASH_DISC_AMOUNT"] = $cashDiscPerUnitExcl;

                            // Per-unit taxes
                            $dataitem["TAX_AMOUNT"] = $taxPerUnit;
                            $dataitem["VAT_AMOUNT"] = $vatPerUnit;
                            $dataitem["CESS_AMOUNT"] = $cessPerUnit;

                            // Billed amounts (original price)
                            $dataitem["BILLED_AMOUNT"] = round($price * $qty, 6);
                            $dataitem["BILLED_AMOUNT_INCL_TAX"] = $billedAmountIncl;
                            $dataitem["BILLED_AMOUNT_EXCL_TAX"] = $billedAmountExcl;

                            // Shipped amounts (after all discounts)
                            $dataitem["SHIPPED_AMOUNT"] = $totalDiscPriceExcl;
                            $dataitem["SHIPPED_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
                            $dataitem["SHIPPED_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;

                            // Total discount amounts (EXCL TAX)
                            $dataitem["TOTAL_TREAD_DISC"] = $totalTreadDiscAmountExcl;
                            $dataitem["TOTAL_CASH_DISC"] = $totalCashDiscAmountExcl;
                            $dataitem["TOTAL_DISC_AMOUNT"] = $totalDiscAmountExcl;

                            // Intermediate totals after TRADE discount
                            $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = $totalTreadPriceIncl;
                            $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = $totalTreadPriceExcl;

                            // Final totals after CASH discount
                            $dataitem["TOTAL_CASH_DISC_INCL_TAX"] = $totalDiscPriceIncl;
                            $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] = $totalDiscPriceExcl;

                            // Total taxes
                            $dataitem["TOTAL_TAX_AMOUNT"] = $totalTaxAmount;
                            $dataitem["TOTAL_VAT_AMOUNT"] = $totalVatAmount;
                            $dataitem["TOTAL_CESS_AMOUNT"] = $totalCessAmount;
                            $dataitem["TOTAL_GST_AMOUNT"] = $totalTaxAmount;
                            $dataitem["TOTAL_TAX"] = round(
                                    $totalTaxAmount + $totalVatAmount + $totalCessAmount, 6
                            );

                            // Final totals
                            $dataitem["TOTAL_AMOUNT"] = $totalDiscPriceIncl;
                            $dataitem["TOTAL_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
                            $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;

                            // Total discount amounts inclusive/exclusive
                            $dataitem["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $totalDiscAmountExclCheck;
                            $dataitem["TOTAL_DISC_AMOUNT_INCL_TAX"] = $totalDiscAmountIncl;

                            // Profit (based on discounted price excl. tax)
                            $costTotal = (isset($item['QNTY_UNBILLED']) ? $item['QNTY_UNBILLED'] : 0) > 0 ? (float) $item['COST_TOTAL_EXCL_TAX'] : $costExcl * $qty;
                            $dataitem["PROFIT_AMOUNT"] = round($discPriceExcl * $qty - $costTotal, 6);

                            // Audit
                            $dataitem["UPDATE_ON"] = time();
                            $dataitem["UPDATE_BY"] = $this->userId;

                            // Save
                            $db_save = new DbCompanySave($this->database);
                            $success = $db_save->set_table(tableName::T_INV_VOUCHER)
                                    ->set_columns($dataitem)
                                    ->update(["ID" => $itemId]);
                        }

                        // -------------------------------------------------
                        // 3) Update Master: store TOTAL amount + given %
                        // -------------------------------------------------
                        $masterUpdate = [
                            "CASH_DISC_PERCENTAGE" => $CASH_DISC_PERCENTAGE,
                            "CASH_DISC_AMOUNT" => $totalDiscountAmount,
                            "UPDATE_ON" => time(),
                            "UPDATE_BY" => $this->userId
                        ];
                        $db_master = new DbCompanySave($this->database);
                        $db_master->set_table(tableName::T_INV_VOUCHER_MASTER)
                                ->set_columns($masterUpdate)
                                ->update(["ID" => $id]);

                        // 4) Recalculate summaries and ledgers
                        $this->summary_update_sale($id);
                        $this->summary_ledgers_sales($id);

                        $updated = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["ID" => $id])
                                ->fetchRow();

                        $response["SUCCESS"] = 1;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $updated;
                    }
                    return $response;
                }, $response);
            }
        }

        echo json_encode($response);
    }

    private function build_discount_plan_result($invoiceId) {
        $result = array(
            "PLAN_ID" => 0,
            "PLAN_NAME" => "",
            "DISCOUNT_AMOUNT" => 0,
            "ELIGIBLE_AMOUNT" => 0
        );

        $invoiceId = intval($invoiceId);
        if ($invoiceId <= 0) {
            return $result;
        }

        $db = new DbCompanyLoader($this->database);
        $master = $db->select(["ID", "LEDGER_ID", "LONGDATE", "TOTAL_AMOUNT", "EXTRA_CHARGE"], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $invoiceId])
                ->fetchRow();
        if (!$master) {
            return $result;
        }

        $billAmount = round(floatval($master["TOTAL_AMOUNT"]) + floatval($master["EXTRA_CHARGE"]), 2);
        if ($billAmount <= 0) {
            return $result;
        }

        try {
            $plans = $db->select([" * "], tableName::T_DISCOUNT_PLANS)
                    ->filter(" IS_ACTIVE = ? AND STATUS = ? ", [1, "ACTIVE"])
                    ->order("PRIORITY", "DESC")
                    ->fetchAll();
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '42S02') {
                throw $exception;
            }
            return $result;
        }
        if (!is_array($plans) || count($plans) === 0) {
            return $result;
        }

        $invoiceDate = intval($master["LONGDATE"]) > 0 ? intval($master["LONGDATE"]) : Dates::get_current_millis();
        $items = $db->select(["ITEM_ID", "PRICING_ID", "TOTAL_AMOUNT"], tableName::T_INV_VOUCHER)
                ->filter(" MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ? ", [$invoiceId, $this->module, 1])
                ->fetchAll();

        $pricingLookup = array();
        foreach ($items as $itemRow) {
            $pricingId = intval($itemRow["PRICING_ID"]);
            if ($pricingId > 0 && !isset($pricingLookup[$pricingId])) {
                $pricingLookup[$pricingId] = $db->select(["ID", "INV_ID", "CATEGORY_ID", "BRAND_ID"], tableName::V_INVENTORY_MASTER)
                        ->where(["ID" => $pricingId])
                        ->fetchRow();
            }
        }

        $bestPlan = null;
        foreach ($plans as $plan) {
            if (intval($plan["CUSTOMER_LEDGER_ID"]) > 0 && intval($plan["CUSTOMER_LEDGER_ID"]) !== intval($master["LEDGER_ID"])) {
                continue;
            }
            if (intval($plan["VALID_FROM"]) > 0 && $invoiceDate < intval($plan["VALID_FROM"])) {
                continue;
            }
            if (intval($plan["VALID_TO"]) > 0 && $invoiceDate > intval($plan["VALID_TO"])) {
                continue;
            }
            if (floatval($plan["MIN_BILL_AMOUNT"]) > 0 && $billAmount < floatval($plan["MIN_BILL_AMOUNT"])) {
                continue;
            }

            $scope = strtoupper(trim($plan["APPLY_SCOPE"]));
            $targetId = intval($plan["TARGET_ID"]);
            $eligibleAmount = 0;

            if ($scope === "BILL") {
                $eligibleAmount = $billAmount;
            } else {
                foreach ($items as $itemRow) {
                    $matched = false;
                    $pricing = isset($pricingLookup[intval($itemRow["PRICING_ID"])]) ? $pricingLookup[intval($itemRow["PRICING_ID"])] : null;
                    if ($scope === "CATEGORY" && $pricing && intval($pricing["CATEGORY_ID"]) === $targetId) {
                        $matched = true;
                    } elseif ($scope === "BRAND" && $pricing && intval($pricing["BRAND_ID"]) === $targetId) {
                        $matched = true;
                    } elseif ($scope === "ITEM") {
                        $pricingItemId = $pricing ? intval($pricing["INV_ID"]) : 0;
                        if ($pricingItemId === $targetId || intval($itemRow["ITEM_ID"]) === $targetId) {
                            $matched = true;
                        }
                    }

                    if ($matched) {
                        $eligibleAmount += floatval($itemRow["TOTAL_AMOUNT"]);
                    }
                }
            }

            $eligibleAmount = round($eligibleAmount, 2);
            if ($eligibleAmount <= 0) {
                continue;
            }

            $discountAmount = 0;
            if (strtoupper(trim($plan["DISCOUNT_TYPE"])) === "FIXED") {
                $discountAmount = floatval($plan["DISCOUNT_VALUE"]);
            } else {
                $discountAmount = ($eligibleAmount * floatval($plan["DISCOUNT_VALUE"])) / 100;
            }

            $discountAmount = round($discountAmount, 2);
            if (floatval($plan["MAX_DISCOUNT_AMOUNT"]) > 0) {
                $discountAmount = min($discountAmount, floatval($plan["MAX_DISCOUNT_AMOUNT"]));
            }
            $discountAmount = min($discountAmount, $eligibleAmount);

            if ($discountAmount <= 0) {
                continue;
            }

            if ($bestPlan === null || intval($plan["PRIORITY"]) > intval($bestPlan["PRIORITY"]) || (intval($plan["PRIORITY"]) === intval($bestPlan["PRIORITY"]) && $discountAmount > floatval($bestPlan["DISCOUNT_AMOUNT"]))) {
                $bestPlan = array(
                    "ID" => intval($plan["ID"]),
                    "NAME" => trim($plan["NAME"]),
                    "PRIORITY" => intval($plan["PRIORITY"]),
                    "DISCOUNT_AMOUNT" => $discountAmount,
                    "ELIGIBLE_AMOUNT" => $eligibleAmount
                );
            }
        }

        if ($bestPlan) {
            $result["PLAN_ID"] = intval($bestPlan["ID"]);
            $result["PLAN_NAME"] = $bestPlan["NAME"];
            $result["DISCOUNT_AMOUNT"] = round(floatval($bestPlan["DISCOUNT_AMOUNT"]), 2);
            $result["ELIGIBLE_AMOUNT"] = round(floatval($bestPlan["ELIGIBLE_AMOUNT"]), 2);
        }

        return $result;
    }

    public function validate_coupon() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $data = filter_input_array(INPUT_POST);
        $couponCode = isset($data["COUPON_CODE"]) ? trim($data["COUPON_CODE"]) : "";
        $billAmount = isset($data["BILL_AMOUNT"]) ? floatval($data["BILL_AMOUNT"]) : 0;
        $clientId = isset($data["CLIENT_ID"]) ? intval($data["CLIENT_ID"]) : 0;
        $invoiceId = isset($data["INVOICE_ID"]) ? intval($data["INVOICE_ID"]) : 0;

        echo json_encode($this->build_coupon_result($couponCode, $billAmount, $clientId, $invoiceId));
    }

    public function apply_coupon() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $data = filter_input_array(INPUT_POST);
        $invoiceId = isset($data["ID"]) ? intval($data["ID"]) : 0;
        if ($this->gstVoucherEditBlocked($auth, $invoiceId)) {
            return;
        }
        $couponCode = isset($data["COUPON_CODE"]) ? trim($data["COUPON_CODE"]) : "";
        if ($invoiceId <= 0) {
            $response["MASSAGE"] = "INVOICE_REQUIRED";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $master = $db->select(array(" * "), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("ID" => $invoiceId))
                ->fetchRow();
        if (!$master) {
            $response["MASSAGE"] = "INVOICE_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $billAmount = floatval($master["TOTAL_AMOUNT"]) + floatval($master["EXTRA_CHARGE"]);
        $couponResult = $this->build_coupon_result($couponCode, $billAmount, intval($master["LEDGER_ID"]), $invoiceId);
        if (intval($couponResult["SUCCESS"]) <= 0) {
            echo json_encode($couponResult);
            return;
        }

        $coupon = $couponResult["RS"]["COUPON"];
        $columns = array(
            "COUPON_ID" => intval($coupon["ID"]),
            "COUPON_CODE" => strtoupper(trim($coupon["CODE"])),
            "COUPON_DISCOUNT" => round(floatval($couponResult["RS"]["DISCOUNT_AMOUNT"]), 2),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        );

        $save = new DbCompanySave($this->database);
        $updated = $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($columns)->update(array("ID" => $invoiceId));
        if ($updated > 0) {
            $this->summary_update_sale($invoiceId);
            $this->summary_ledgers_sales($invoiceId);
            $master = $db->select(array(" * "), tableName::T_INV_VOUCHER_MASTER)
                    ->where(array("ID" => $invoiceId))
                    ->fetchRow();
            $response["SUCCESS"] = $invoiceId;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $master;
            $response["COUPON"] = $couponResult["RS"];
        }

        echo json_encode($response);
    }

    public function remove_coupon() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $data = filter_input_array(INPUT_POST);
        $invoiceId = isset($data["ID"]) ? intval($data["ID"]) : 0;
        if ($this->gstVoucherEditBlocked($auth, $invoiceId)) {
            return;
        }
        if ($invoiceId <= 0) {
            $response["MASSAGE"] = "INVOICE_REQUIRED";
            echo json_encode($response);
            return;
        }

        $columns = array(
            "COUPON_ID" => 0,
            "COUPON_CODE" => "",
            "COUPON_DISCOUNT" => 0,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        );

        $save = new DbCompanySave($this->database);
        $updated = $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($columns)->update(array("ID" => $invoiceId));
        if ($updated > 0) {
            $this->summary_update_sale($invoiceId);
            $this->summary_ledgers_sales($invoiceId);
            $db = new DbCompanyLoader($this->database);
            $master = $db->select(array(" * "), tableName::T_INV_VOUCHER_MASTER)
                    ->where(array("ID" => $invoiceId))
                    ->fetchRow();
            $response["SUCCESS"] = $invoiceId;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $master;
        }

        echo json_encode($response);
    }

    private function build_coupon_result($couponCode, $billAmount, $clientId = 0, $invoiceId = 0) {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        $couponCode = strtoupper(trim((string) $couponCode));
        $billAmount = floatval($billAmount);

        if ($couponCode === "") {
            $response["MASSAGE"] = "COUPON_CODE_REQUIRED";
            return $response;
        }
        if ($billAmount <= 0) {
            $response["MASSAGE"] = "BILL_AMOUNT_REQUIRED";
            return $response;
        }

        $db = new DbCompanyLoader($this->database);
        $coupon = $db->select(array(" * "), tableName::T_COUPONS)
                ->filter(" UPPER(CODE) = ? AND IS_ACTIVE = ? ", array($couponCode, 1))
                ->fetchRow();

        if (!$coupon) {
            $response["MASSAGE"] = "COUPON_NOT_FOUND";
            return $response;
        }

        $now = Dates::get_current_millis();
        if (intval($coupon["START_DATE"]) > 0 && $now < intval($coupon["START_DATE"])) {
            $response["MASSAGE"] = "COUPON_NOT_STARTED";
            return $response;
        }
        if (intval($coupon["END_DATE"]) > 0 && $now > intval($coupon["END_DATE"])) {
            $response["MASSAGE"] = "COUPON_EXPIRED";
            return $response;
        }
        if (floatval($coupon["MIN_ORDER_AMOUNT"]) > 0 && $billAmount < floatval($coupon["MIN_ORDER_AMOUNT"])) {
            $response["MASSAGE"] = "MIN_ORDER_AMOUNT_NOT_MET";
            return $response;
        }

        $usageCount = $db->count("ID", tableName::T_COUPON_USAGE)
                ->filter(" COUPON_ID = ? AND STATUS = ? AND INVOICE_ID != ? ", array(intval($coupon["ID"]), 1, intval($invoiceId)))
                ->fetchRow();
        if (intval($coupon["USAGE_LIMIT"]) > 0 && intval($usageCount["TOTAL"]) >= intval($coupon["USAGE_LIMIT"])) {
            $response["MASSAGE"] = "COUPON_USAGE_LIMIT_REACHED";
            return $response;
        }

        if (intval($coupon["USAGE_PER_USER"]) > 0 && intval($clientId) > 0) {
            $userUsage = $db->count("ID", tableName::T_COUPON_USAGE)
                    ->filter(" COUPON_ID = ? AND CLIENT_ID = ? AND STATUS = ? AND INVOICE_ID != ? ", array(intval($coupon["ID"]), intval($clientId), 1, intval($invoiceId)))
                    ->fetchRow();
            if (intval($userUsage["TOTAL"]) >= intval($coupon["USAGE_PER_USER"])) {
                $response["MASSAGE"] = "COUPON_USER_LIMIT_REACHED";
                return $response;
            }
        }

        $discountType = strtoupper(trim($coupon["DISCOUNT_TYPE"]));
        $discountValue = floatval($coupon["DISCOUNT_VALUE"]);
        if ($discountType === "FIXED AMOUNT" || $discountType === "FLAT") {
            $discountType = "FIXED";
        }

        $discountAmount = $discountType === "FIXED" ? $discountValue : ($billAmount * $discountValue / 100);
        if (floatval($coupon["MAX_DISCOUNT_AMOUNT"]) > 0) {
            $discountAmount = min($discountAmount, floatval($coupon["MAX_DISCOUNT_AMOUNT"]));
        }
        $discountAmount = min($discountAmount, $billAmount);
        $discountAmount = round(max(0, $discountAmount), 2);

        if ($discountAmount <= 0) {
            $response["MASSAGE"] = "COUPON_DISCOUNT_ZERO";
            return $response;
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = array(
            "COUPON" => $coupon,
            "DISCOUNT_TYPE" => $discountType === "FIXED" ? "FIXED" : "PERCENTAGE",
            "DISCOUNT_AMOUNT" => $discountAmount,
            "BILL_AMOUNT" => round($billAmount, 2),
            "PAYABLE_AMOUNT" => round($billAmount - $discountAmount, 2),
            "INVOICE_ID" => intval($invoiceId)
        );

        return $response;
    }

    public function update_amount() {

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {

            $data = filter_input_array(INPUT_POST);
            $data = $this->sanitize_loyalty_request_fields($data);
            $id = $data["ID"];
            if ($this->gstVoucherEditBlocked($auth, $id)) {
                return;
            }
            unset($data["ID"]);

            $db_m = new DbCompanyLoader($this->database);
            $master = $db_m->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

            if ($id > 0) {

                $data["UPDATE_ON"] = time();
                $data["UPDATE_BY"] = $this->userId;
                $db_master_update = new DbCompanySave($this->database);
                $success = $db_master_update->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($data)->update(["ID" => $id]);

                if ($master["LEDGER_ID"] == 1) {
                    $this->summary_update_sale($id);
                    $this->summary_ledgers_sales($id);
                } else {
                    $this->summary_update_sale($id);
                    $this->summary_ledgers_sales($id);
                }

                if ($success > 0) {
                    $db_loader = new DbCompanyLoader($this->database);
                    $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])
                            ->fetchRow();

                    $response["SUCCESS"] = $success;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $master;
                }

                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        }
        echo json_encode($response);
    }

    public function load_item_by_barcode() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $item_code = trim((string) filter_input(INPUT_POST, "ITEM_BARCODE"));
            $godownInput = filter_input(INPUT_POST, "GODOWN_ID");
            $godownId = settings::resolveGodownId($godownInput);
            if ($godownId <= 0) {
                $godownId = class_exists('Session') ? Session::getActiveGodownId() : 1;
            }
            if ($godownId <= 0) {
                $godownId = 1;
            }

            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)
                      ->filter("ITEM_CODE = ? AND GODOWN_ID = ? AND IS_ACTIVE = ?", [$item_code, $godownId, 1])
                      ->fetchRow();

            if (!$row) {
                $masterItem = $db->select([" * "], tableName::V_INVENTORY_MASTER)
                                 ->filter("ITEM_CODE = ? AND IS_ACTIVE = ?", [$item_code, 1])
                                 ->fetchRow();
                if ($masterItem) {
                    try {
                        $stockMgr = new StockManager($this->database, $auth->getUid() ?: 1);
                        $batch = isset($masterItem["BATCH_NO"]) ? $masterItem["BATCH_NO"] : "";
                        $provRow = $stockMgr->resolveOrCreateStockPrice($masterItem["INV_ID"], $godownId, $batch);
                        if ($provRow && isset($provRow["ID"])) {
                            $masterItem["ID"] = $provRow["ID"];
                            $masterItem["PRICING_ID"] = $provRow["ID"];
                            $masterItem["GODOWN_ID"] = $godownId;
                            $masterItem["CLOSING_STOCK"] = isset($provRow["CLOSING_STOCK"]) ? $provRow["CLOSING_STOCK"] : 0;
                            $row = $masterItem;
                        }
                    } catch (\Throwable $ex) {
                        $masterItem["GODOWN_ID"] = $godownId;
                        $row = $masterItem;
                    }
                }
            }

            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function load_item_by_sortcode() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $item_code = trim((string) filter_input(INPUT_POST, "ITEM_SORTCODE"));
            $godownInput = filter_input(INPUT_POST, "GODOWN_ID");
            $godownId = settings::resolveGodownId($godownInput);
            if ($godownId <= 0) {
                $godownId = class_exists('Session') ? Session::getActiveGodownId() : 1;
            }
            if ($godownId <= 0) {
                $godownId = 1;
            }

            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)
                      ->filter("SHORT_CODE = ? AND GODOWN_ID = ? AND IS_ACTIVE = ?", [$item_code, $godownId, 1])
                      ->fetchRow();

            if (!$row) {
                $masterItem = $db->select([" * "], tableName::V_INVENTORY_MASTER)
                                 ->filter("SHORT_CODE = ? AND IS_ACTIVE = ?", [$item_code, 1])
                                 ->fetchRow();
                if ($masterItem) {
                    try {
                        $stockMgr = new StockManager($this->database, $auth->getUid() ?: 1);
                        $batch = isset($masterItem["BATCH_NO"]) ? $masterItem["BATCH_NO"] : "";
                        $provRow = $stockMgr->resolveOrCreateStockPrice($masterItem["INV_ID"], $godownId, $batch);
                        if ($provRow && isset($provRow["ID"])) {
                            $masterItem["ID"] = $provRow["ID"];
                            $masterItem["PRICING_ID"] = $provRow["ID"];
                            $masterItem["GODOWN_ID"] = $godownId;
                            $masterItem["CLOSING_STOCK"] = isset($provRow["CLOSING_STOCK"]) ? $provRow["CLOSING_STOCK"] : 0;
                            $row = $masterItem;
                        }
                    } catch (\Throwable $ex) {
                        $masterItem["GODOWN_ID"] = $godownId;
                        $row = $masterItem;
                    }
                }
            }

            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function change_date() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $data = filter_input_array(INPUT_POST);
        $p = $data["DATE"];
        $id = $data["ID"];

        if ($isAuth) {
            if ($this->gstVoucherEditBlocked($auth, $id)) {
                return;
            }

            $datax = array();
            $datax["LONGDATE"] = $p;
            $db = new DbCompanySave($this->database);
            $success = $db->set_table("INV_VOUCHER_MASTER")->set_columns($datax)->update(["ID" => $id]);
            $db1 = new DbCompanySave($this->database);
            $success1 = $db1->set_table(tableName::T_INV_VOUCHER)->set_columns($datax)->update(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module]);


            if ($success > 0) {

                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], "INV_VOUCHER_MASTER")
                        ->where(["ID" => $id])
                        ->fetchRow();

                $response["SUCCESS"] = $success;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $master;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function change_ledger() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $master_id = $arr["MASTER_ID"];
            if ($this->gstVoucherEditBlocked($auth, $master_id)) {
                return;
            }
            $ledger_id = $arr["LEDGER_ID"];
            $ledger_name = $arr["LEDGER_NAME"];
            $voucher_group = $arr["VOUCHER_GROUP"];

            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter(" ID = ? AND VCH_TYPE = ? ", [$master_id, voucherNames::SALE])
                    ->fetchRow();


            $ac_array = [
                "LEDGER_ID_AC" => $ledger_id,
                "VOUCHER_GROUP" => $voucher_group,
                "DEBIT" => $row["GRAND_TOTAL"],
                "CREDIT" => 0.00,
                "CRDR" => "DR",
                "BALANCE" => $row["GRAND_TOTAL"],
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId,
            ];

            $db1 = new DbCompanySave($this->database);
            $db1->set_table(tableName::T_INV_VOUCHER)
                    ->set_columns($ac_array)
                    ->update(["ID" => $row["ACID_PARTY"]]);
            $master_array = [
                "LEDGER_ID" => $ledger_id,
                "LEDGER_NAME" => $ledger_name,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId
            ];

            $db2 = new DbCompanySave($this->database);
            $db2->set_table(tableName::T_INV_VOUCHER_MASTER)
                    ->set_columns($master_array)
                    ->update(["ID" => $master_id]);

            $db3 = new DbCompanySave($this->database);
            $db3->set_table(tableName::T_INV_VOUCHER)
                    ->set_columns(["LEDGER_ID" => $ledger_id, "UPDATE_ON" => time(), "UPDATE_BY" => $this->userId])
                    ->update(["MASTER_ID" => $master_id, "MODULE_TYPE" => $this->module]);
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function update_data($id) {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $arr = filter_input_array(INPUT_POST);
        if (empty($arr)) {
            $arr = $_POST;
        }
        $arr = $this->sanitize_loyalty_request_fields($arr);

        if ($isAuth) {
            if ($this->gstVoucherEditBlocked($auth, $id)) {
                return;
            }
            try {
                if (class_exists('TableMigrator') && class_exists('TableColumns')) {
                    $tableMigrator = new TableMigrator($this->database);
                    $tableMigrator->syncColumns(tableName::T_INV_VOUCHER_MASTER, TableColumns::invVoucherMasterColumns);
                }
            } catch (Exception $e) {
                // Ignore migration errors
            }

            if (class_exists('TableColumns') && !empty(TableColumns::invVoucherMasterColumns)) {
                $validColumns = array_keys(TableColumns::invVoucherMasterColumns);
                $filteredArr = array();
                if (is_array($arr)) {
                    foreach ($arr as $key => $val) {
                        if (in_array($key, $validColumns)) {
                            $filteredArr[$key] = $val;
                        }
                    }
                }
                $arr = $filteredArr;
            }

            if (!empty($arr)) {
                $db2 = new DbCompanySave($this->database);
                $success = $db2->set_table(tableName::T_INV_VOUCHER_MASTER)
                        ->set_columns($arr)
                        ->update(["ID" => $id]);

                if ($success > 0 || $success === 0) {
                    $db_loader = new DbCompanyLoader($this->database);
                    $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $id])
                            ->fetchRow();

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $master;
                }
            } else {
                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                        ->where(["ID" => $id])
                        ->fetchRow();

                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $master;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function change_voucher_no($id) {
        $response = [
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "RS" => []
        ];

        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $this->database = $auth->getDatabase();
        if ($this->gstVoucherEditBlocked($auth, $id)) {
            return;
        }
        $data = filter_input_array(INPUT_POST);

        if (empty($data["VOUCHER_NO"])) {
            $response["MESSAGE"] = "VOUCHER_NO_REQUIRED";
            echo json_encode($response);
            return;
        }

        $voucher_no = $data["VOUCHER_NO"];
        $db_m = new DbCompanyLoader($this->database);

        $existing = $db_m->select(["*"], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $id])
                ->fetchRow();

        if (!$existing) {
            $response["MESSAGE"] = "VOUCHER_NOT_FOUND";
            echo json_encode($response);
            return;
        }
//
//        $duplicateCheck = $db_m
//                ->select(["ID"], tableName::T_INV_VOUCHER_MASTER)
//->filter("VCH_TYPE = ? AND VCH_NO = ? AND MODULE_TYPE = ? AND ID <> ?", ["SALE", $voucher_no, "SALE", $id])
//                ->fetchRow();
//        
//        
//        file_put_contents("voucher_debug.log", json_encode([
//    'VCH_NO' => $voucher_no,
//    'VCH_TYPE' => "SALE",
//    'MODULE_TYPE' => "SALE",
//    'ID' => $id
//]) . "\n", FILE_APPEND);
//
//
//        if ($duplicateCheck) {
//            $response["MESSAGE"] = "VOUCHER_NO_ALREADY_EXISTS";
//            echo json_encode($response);
//            return;
//        }

        $updateData = ["VCH_NO" => $voucher_no];

        $db = new DbCompanySave($this->database);
        $success1 = $db->set_table("INV_VOUCHER_MASTER")
                ->set_columns($updateData)
                ->update(["ID" => $id]);

        $db2 = new DbCompanySave($this->database);
        $success2 = $db2->set_table(tableName::T_INV_VOUCHER)
                ->set_columns($updateData)
                ->update(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module]);




        if ($success1 || $success2) {



            $this->summary_update_sale($id);
            $this->summary_ledgers_sales($id);

            $updated = $db_m->select(["*"], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => $id])
                    ->fetchRow();

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $updated;
        }

        echo json_encode($response);
    }

    public function proforma_to_sale($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->create_by = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();


        if ($isAuth) {


            $this->database = $auth->getDatabase();
            $this->create_by = $auth->getUid();

            $loader = new DbCompanyLoader($this->database);
            $master = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();


            $loader_item = new DbCompanyLoader($this->database);
            $items = $loader_item->
                    select(["*"], tableName::T_INV_VOUCHER)
                    ->where(["MASTER_ID" => $id, "MODULE_TYPE" => "PROFORMA", "IS_ACTIVE" => 1])
                    ->fetchAll();

            // Get next SL_NO
            $loader1 = new DbCompanyLoader($this->database);
            $slData = $loader1->select(["MAX(SL_NO) AS SL_NO"], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["VCH_TYPE" => voucherNames::SALE])->fetchRow();
            $newSlNo = $slData["SL_NO"] + 1;

            // Duplicate master
            unset($master["ID"]);
            if (empty($master["FYEAR"])) {
                $master["FYEAR"] = date('Y') . '-' . substr(date('Y') + 1, -2);
                if (date('m') < 4) {
                    $master["FYEAR"] = (date('Y') - 1) . '-' . substr(date('Y'), -2);
                }
            }
            $master["SL_NO"] = $newSlNo;
            $master["VCH_NO"] = $master["FYEAR"] . "/" . $newSlNo;
            $master["CREATE_ON"] = time();
            $master["LONGDATE"] = time();
            $master["CATEGORY"] = voucherNames::SALE;
            $master["VCH_GROUP"] = voucherGroup::SALE;
            $master["VCH_TYPE"] = voucherNames::SALE;
            $master["CREATE_BY"] = $this->create_by;
            $master["UPDATE_ON"] = time();
            $master["UPDATE_BY"] = $this->create_by;
            $master["ACID_PARTY"] = 0;
            $master["ACID_ACCOUNT"] = 0;
            $master["DISCOUNT_LEDGER"] = 0;
            $master["ACID_TAX"] = 0;
            $master["EXTRA_CHARGE_LEDGER"] = 0;
            $master["ACID_ADJUSTMENT"] = 0;
            $master["ACID_ROFF"] = 0;
            $master["CONVERT_FROM"] = "proforma";
            $master["CONVERT_ID"] = $id;
            $master["RECEIPT_CASH_VCH_ID"] = 0;
            $master["ACID_CASH_RCPT_CR"] = 0;
            $master["RECEIPT_BANK_VCH_ID"] = 0;
            $master["ACID_BANK_RCPT_CR"] = 0;
            $master["RECEIPT_GIFT_CARD_VCH_ID"] = 0;
            $master["ACID_GIFT_CARD_RCPT_CR"] = 0;
            $master["OUTSTANDING_BALANCE"] = 0;
            $master["RECEIPT_TO_CASH"] = 0;
            $master["RECEIPT_TO_BANK"] = 0;
            $master["RECEIPT_TO_GIFT_CARD"] = 0;
            $master["RECEIPT_TOTAL"] = 0;
            $master["GIFT_CARD_ID"] = 0;
            $master["GIFT_CARD_CODE"] = "";

            $save = new DbCompanySave($this->database);
            $newMasterId = $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();



            $old_master = array();
            $old_master["VCH_STATUS"] = "Converted";
            $old_master["CONVERT_TO"] = "sale";
            $old_master["CONVERT_TO_ID"] = $newMasterId;
            $old_master["STATUS_CHANGE_ON"] = time();

            $dbxxxxxx = new DbCompanySave($this->database);
            $success11 = $dbxxxxxx->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($old_master)->update(["ID" => $id]);


            // Duplicate items
            foreach ($items as $item) {

                unset($item["ID"]);
                unset($item["UUID"]);
                $item["MASTER_ID"] = $newMasterId;
                $item["IO_TYPE"] = "O";
                $item["MODULE_ID"] = $newMasterId;
                $item["MODULE_TYPE"] = $this->module;
                $item["LONGDATE"] = $master["LONGDATE"];
                $item["VCH_NO"] = $master["VCH_NO"];
                $item["VCH_TYPE"] = voucherNames::SALE;
                $item["VOUCHER_GROUP"] = voucherGroup::SALE;
                $item["CREATE_ON"] = time();
                $item["CREATE_BY"] = $this->create_by;
                $item["UPDATE_ON"] = time();
                $item["UPDATE_BY"] = $this->create_by;



                $db_stock = new DbCompanyLoader($this->database);
                $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                        ->where(["ID" => $item["PRICING_ID"], "GODOWN_ID" => $item["GODOWN_ID"]])
                        ->fetchRow();

                $stock = array();
                $stock["OUTWARD_STOCK"] = $data_stock["OUTWARD_STOCK"] + $item["QNTY_BILLED"];
                $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] - $item["QNTY_BILLED"];
                $stock["OUTWARD_VALUE"] = $stock["OUTWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                $dbskt = new DbCompanySave($this->database);
                $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                //     if($successxxx > 0){
                $save1 = new DbCompanySave($this->database);
                $ok = $save1->set_table("INV_VOUCHER_ITEM")->set_columns($item)->insert();

                //      echo $ok;
                //    }
            }


            $this->summary_update_sale($newMasterId);
            $this->summary_ledgers_sales($newMasterId);




            $db_loader = new DbCompanyLoader($this->database);
            $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $newMasterId])->fetchRow();

            $response["SUCCESS"] = $newMasterId;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $datars;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function quotation_to_sale($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->create_by = $auth->getUid();



        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();


        if ($isAuth) {


            $this->database = $auth->getDatabase();
            $this->create_by = $auth->getUid();

            $loader = new DbCompanyLoader($this->database);
            $master = $loader->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();


            $loader_item = new DbCompanyLoader($this->database);
            $items = $loader_item->
                    select(["*"], tableName::T_INV_VOUCHER)
                    ->where(["MASTER_ID" => $id, "MODULE_TYPE" => "QUOTATION", "IS_ACTIVE" => 1])
                    ->fetchAll();

            // Get next SL_NO
            $loader1 = new DbCompanyLoader($this->database);
            $slData = $loader1->select(["MAX(SL_NO) AS SL_NO"], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["VCH_TYPE" => voucherNames::SALE])->fetchRow();
            $newSlNo = $slData["SL_NO"] + 1;

            // Duplicate master
            unset($master["ID"]);
            $master["SL_NO"] = $newSlNo;
            $master["SL_NO"] = $newSlNo;
            $master["VCH_NO"] = $master["FYEAR"] . "/" . $newSlNo;
            $master["CREATE_ON"] = time();
            $master["LONGDATE"] = time();
            $master["CATEGORY"] = voucherNames::SALE;
            $master["VCH_GROUP"] = voucherGroup::SALE;
            $master["VCH_TYPE"] = voucherNames::SALE;
            $master["CREATE_BY"] = $this->create_by;
            $master["UPDATE_ON"] = time();
            $master["UPDATE_BY"] = $this->create_by;
            $master["ACID_PARTY"] = 0;
            $master["ACID_ACCOUNT"] = 0;
            $master["DISCOUNT_LEDGER"] = 0;
            $master["ACID_TAX"] = 0;
            $master["EXTRA_CHARGE_LEDGER"] = 0;
            $master["ACID_ADJUSTMENT"] = 0;
            $master["ACID_ROFF"] = 0;
            $master["CONVERT_FROM"] = "quotation";
            $master["CONVERT_ID"] = $id;
            $master["RECEIPT_CASH_VCH_ID"] = 0;
            $master["ACID_CASH_RCPT_CR"] = 0;
            $master["RECEIPT_BANK_VCH_ID"] = 0;
            $master["ACID_BANK_RCPT_CR"] = 0;
            $master["RECEIPT_GIFT_CARD_VCH_ID"] = 0;
            $master["ACID_GIFT_CARD_RCPT_CR"] = 0;
            $master["OUTSTANDING_BALANCE"] = 0;
            $master["RECEIPT_TO_CASH"] = 0;
            $master["RECEIPT_TO_BANK"] = 0;
            $master["RECEIPT_TO_GIFT_CARD"] = 0;
            $master["RECEIPT_TOTAL"] = 0;
            $master["GIFT_CARD_ID"] = 0;
            $master["GIFT_CARD_CODE"] = "";

            $save = new DbCompanySave($this->database);
            $newMasterId = $save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();



            $old_master = array();
            $old_master["VCH_STATUS"] = "Converted";
            $old_master["CONVERT_TO"] = "sale";
            $old_master["CONVERT_TO_ID"] = $newMasterId;
            $old_master["STATUS_CHANGE_ON"] = time();

            $dbxxxxxx = new DbCompanySave($this->database);
            $success11 = $dbxxxxxx->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($old_master)->update(["ID" => $id]);


            // Duplicate items
            foreach ($items as $item) {



                unset($item["ID"]);
                unset($item["UUID"]);
                $item["MASTER_ID"] = $newMasterId;
                $item["MODULE_ID"] = $newMasterId;
                $item["MODULE_TYPE"] = $this->module;
                $item["LONGDATE"] = $master["LONGDATE"];
                $item["VCH_NO"] = $master["VCH_NO"];
                $item["VCH_TYPE"] = voucherNames::SALE;
                $item["VOUCHER_GROUP"] = voucherGroup::SALE;
                $item["CREATE_ON"] = time();
                $item["CREATE_ON"] = time();
                $item["CREATE_ON"] = time();
                $item["CREATE_BY"] = $this->create_by;
                $item["UPDATE_ON"] = time();
                $item["UPDATE_BY"] = $this->create_by;



                $db_stock = new DbCompanyLoader($this->database);
                $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                        ->where(["ID" => $item["PRICING_ID"], "GODOWN_ID" => $item["GODOWN_ID"]])
                        ->fetchRow();

                $stock = array();
                $stock["OUTWARD_STOCK"] = $data_stock["OUTWARD_STOCK"] + $item["QNTY_BILLED"];
                $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] - $item["QNTY_BILLED"];
                $stock["OUTWARD_VALUE"] = $stock["OUTWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                $dbskt = new DbCompanySave($this->database);
                $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                //     if($successxxx > 0){
                $save1 = new DbCompanySave($this->database);
                $ok = $save1->set_table("INV_VOUCHER_ITEM")->set_columns($item)->insert();

                //      echo $ok;
                //    }
            }


            $this->summary_update_sale($newMasterId);
            $this->summary_ledgers_sales($newMasterId);




            $db_loader = new DbCompanyLoader($this->database);
            $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["ID" => $newMasterId])->fetchRow();

            $response["SUCCESS"] = $newMasterId;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $datars;
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function pos_payment_submit() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $this->companyId = $auth->getId();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $requestedRedeemPoints = isset($arr["REQUESTED_POINTS"]) ? intval($arr["REQUESTED_POINTS"]) : 0;
            $arr = $this->sanitize_loyalty_request_fields($arr);
            $id = $arr["ID"];
            unset($arr["ID"]);

            if ($id > 0) {
                $giftCard = $this->prepare_gift_card_payment($id, $arr);
                if (intval($giftCard["SUCCESS"]) !== 1) {
                    echo json_encode($giftCard);
                    return;
                }
                $arr = array_merge($arr, $giftCard["COLUMNS"]);
                $arr["RECEIPT_TOTAL"] = round(floatval(isset($arr["RECEIPT_TO_CASH"]) ? $arr["RECEIPT_TO_CASH"] : 0) + floatval(isset($arr["RECEIPT_TO_BANK"]) ? $arr["RECEIPT_TO_BANK"] : 0) + floatval(isset($arr["RECEIPT_TO_GIFT_CARD"]) ? $arr["RECEIPT_TO_GIFT_CARD"] : 0), 2);

                $db = new DbCompanySave($this->database);
                $save = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($arr)->update(["ID" => $id]);
                if ($save > 0) {
                    $this->summary_update_sale($id);
                    $this->summary_ledgers_sales($id);
                    $loyalty = $this->sync_loyalty_on_final_sale($id, $requestedRedeemPoints);
                    $couponUsage = $this->sync_coupon_usage_on_final_sale($id);
                    $db1 = new DbCompanyLoader($this->database);
                    $master = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $master;
                    $response["LOYALTY"] = $loyalty;
                    $response["COUPON_USAGE"] = $couponUsage;
                    $response["GIFT_CARD"] = $giftCard;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function ensure_recurring_schema() {
        try {
            $migrator = new TableMigrator($this->database);
            $table = tableName::T_INV_VOUCHER_MASTER;
            $columns = TableColumns::recurringVoucherColumns;
            $migrator->syncColumns($table, $columns);

            $logTable = tableName::RECURRING_INVOICE_LOGS;
            $logColumns = TableColumns::recurringInvoiceLogsColumns;
            if (!$migrator->tableExists($logTable)) {
                $migrator->createTable($logTable, $logColumns);
            } else {
                $migrator->syncColumns($logTable, $logColumns);
            }
        } catch (Exception $e) {
            // Ignore if schema already synced
        }
    }

    public function set_recurring() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if ($isAuth) {
            $this->ensure_recurring_schema();
            $arr = filter_input_array(INPUT_POST);
            $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;

            if ($id > 0) {
                $loader = new DbCompanyLoader($this->database);
                $targetInv = $loader->select(["ID", "IS_RECURRING", "ORIGINAL_SALE_ID", "VCH_TYPE", "VCH_NO"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

                $isRecurring = isset($arr["IS_RECURRING"]) ? intval($arr["IS_RECURRING"]) : 1;
                $frequency = isset($arr["RECURRING_FREQUENCY"]) ? trim($arr["RECURRING_FREQUENCY"]) : "MONTHLY";
                $customDays = isset($arr["RECURRING_CUSTOM_DAYS"]) ? intval($arr["RECURRING_CUSTOM_DAYS"]) : 0;
                $startDate = !empty($arr["RECURRING_START_DATE"]) ? trim($arr["RECURRING_START_DATE"]) : date('Y-m-d');
                $endDate = !empty($arr["RECURRING_END_DATE"]) ? trim($arr["RECURRING_END_DATE"]) : null;
                $nextRunDate = !empty($arr["RECURRING_NEXT_RUN_DATE"]) ? trim($arr["RECURRING_NEXT_RUN_DATE"]) : $startDate;
                $autoEmail = isset($arr["RECURRING_AUTO_EMAIL"]) ? intval($arr["RECURRING_AUTO_EMAIL"]) : 1;
                $status = isset($arr["RECURRING_STATUS"]) ? trim($arr["RECURRING_STATUS"]) : ($isRecurring == 1 ? "ACTIVE" : "PAUSED");

                if ($isRecurring == 0 && $status == 'ACTIVE') {
                    $status = 'PAUSED';
                }

                if (!RecurringInvoiceEngine::validSchedule($startDate, $nextRunDate, $endDate, $frequency, $customDays)) {
                    echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'INVALID_RECURRING_SCHEDULE']);
                    return;
                }

                $updateData = [
                    "IS_RECURRING" => $isRecurring,
                    "RECURRING_FREQUENCY" => $frequency,
                    "RECURRING_CUSTOM_DAYS" => $customDays,
                    "RECURRING_START_DATE" => $startDate,
                    "RECURRING_END_DATE" => $endDate,
                    "RECURRING_NEXT_RUN_DATE" => $nextRunDate,
                    "RECURRING_STATUS" => $status,
                    "RECURRING_AUTO_EMAIL" => $autoEmail,
                ];

                if (!$targetInv) {
                    echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'TEMPLATE_NOT_FOUND']);
                    return;
                }

                try {
                    if ($targetInv['VCH_TYPE'] === 'SUBSCRIPTION'
                            || ($targetInv['ORIGINAL_SALE_ID'] && strpos($targetInv['VCH_NO'], 'TMPL/') === 0)) {
                        $templateId = $id;
                        $db = new DbCompanySave($this->database);
                        if (!$db->set_table(tableName::INV_VOUCHER_MASTER)->set_columns($updateData)->update(['ID' => $id])) {
                            throw new RuntimeException('Template update failed.');
                        }
                    } else {
                        $engine = new RecurringInvoiceEngine($this->database, $auth->getCompanyUuid());
                        $templateId = $engine->createSaleTemplate($id, $updateData, $auth->getUid());
                    }
                } catch (Exception $error) {
                    error_log('Recurring template save failed: ' . $error->getMessage());
                    echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'TEMPLATE_SAVE_FAILED']);
                    return;
                }

                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["TEMPLATE_ID"] = $templateId;
                $response["RS"] = $updateData;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_recurring_config($id = 0) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if ($isAuth) {
            $this->ensure_recurring_schema();
            $id = intval($id);
            if ($id <= 0 && isset($_GET['id'])) {
                $id = intval($_GET['id']);
            }

            if ($id > 0) {
                $loader = new DbCompanyLoader($this->database);
                $row = $loader->select(["ID", "VCH_NO", "LEDGER_NAME", "IS_RECURRING", "ORIGINAL_SALE_ID", "RECURRING_FREQUENCY", "RECURRING_CUSTOM_DAYS", "RECURRING_START_DATE", "RECURRING_END_DATE", "RECURRING_NEXT_RUN_DATE", "RECURRING_LAST_RUN_DATE", "RECURRING_STATUS", "RECURRING_AUTO_EMAIL"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

                if ($row && intval($row["IS_RECURRING"]) !== 1) {
                    // Check if a template invoice exists for this original sale invoice
                    $tmplRow = $loader->select(["ID", "VCH_NO", "LEDGER_NAME", "IS_RECURRING", "ORIGINAL_SALE_ID", "RECURRING_FREQUENCY", "RECURRING_CUSTOM_DAYS", "RECURRING_START_DATE", "RECURRING_END_DATE", "RECURRING_NEXT_RUN_DATE", "RECURRING_LAST_RUN_DATE", "RECURRING_STATUS", "RECURRING_AUTO_EMAIL"], tableName::T_INV_VOUCHER_MASTER)->where(["ORIGINAL_SALE_ID" => $id, "IS_RECURRING" => 1, "IS_ACTIVE" => 1])->fetchRow();
                    if ($tmplRow) {
                        $row = $tmplRow;
                    }
                }

                if ($row) {
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $row;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function toggle_recurring_status() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if ($isAuth) {
            $this->ensure_recurring_schema();
            $arr = filter_input_array(INPUT_POST);
            $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
            $status = isset($arr["STATUS"]) ? trim($arr["STATUS"]) : "PAUSED";

            if ($id > 0) {
                $db = new DbCompanySave($this->database);
                $save = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["RECURRING_STATUS" => $status])->update(["ID" => $id]);
                if ($save >= 0) {
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["STATUS"] = $status;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sync_cronjob_org() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if ($isAuth) {
            require_once __DIR__ . '/../core/CronJobOrgApi.php';
            $apiKey = CronJobOrgApi::getCompanyKey($auth->getDatabase(), $auth->getCompanyUuid());
            if ($apiKey === '') {
                echo json_encode(["SUCCESS" => 0, "MASSAGE" => "CRON_API_KEY_REQUIRED"]);
                return;
            }
            $company = $auth->getCompany();
            $companyUuid = $auth->getCompanyUuid();
            if (!$companyUuid || empty($company['IS_DATABASE'])) {
                echo json_encode(["SUCCESS" => 0, "MASSAGE" => "BATCH_CRON_REQUIRES_COMPANY_DATABASE"]);
                return;
            }
            $token = RecurringInvoiceEngine::cronSecret("batch:" . $companyUuid);
            if (!is_string($token) || $token === "") {
                echo json_encode(["SUCCESS" => 0, "MASSAGE" => "CRON_SECRET_REQUIRED"]);
                return;
            }

            $webhookUrl = rtrim(site_link, '/') . '/index.php?q=recurring_invoice_cron/run&company=' . rawurlencode($companyUuid);
            $cronApi = new CronJobOrgApi($apiKey);
            $syncResult = $cronApi->autoSetupCron("dulonERP Recurring Invoices Execution", $webhookUrl,
                ["X-Recurring-Cron-Secret" => $token]);
            $response = [
                "SUCCESS" => $syncResult["SUCCESS"],
                "MASSAGE" => isset($syncResult["MASSAGE"]) ? $syncResult["MASSAGE"] : ($syncResult["SUCCESS"] ? "TXN_SUCCESS" : "CRON_SYNC_FAILED"),
                "JOB_ID" => isset($syncResult["JOB_ID"]) ? $syncResult["JOB_ID"] : null,
                "ACTION" => isset($syncResult["ACTION"]) ? $syncResult["ACTION"] : null,
                "WEBHOOK_URL" => $webhookUrl
            ];
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function generate_recurring_invoice() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(['SUCCESS' => -1, 'MASSAGE' => 'TXN_UNAUTHORIZED']);
            return;
        }

        $id = (int) (isset($_POST['ID']) ? $_POST['ID'] : 0);
        $uuid = trim(isset($_POST['UUID']) ? $_POST['UUID'] : '');
        if ($id <= 0 && $uuid === '') {
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'TEMPLATE_ID_REQUIRED']);
            return;
        }

        $this->database = $auth->getDatabase();
        $loader = new DbCompanyLoader($this->database);
        $identity = $id > 0 ? ['ID' => $id] : ['UUID' => $uuid];
        $template = $loader->select(['ID'], tableName::INV_VOUCHER_MASTER)
                ->where($identity + ['VCH_TYPE' => 'SUBSCRIPTION'])->fetchRow();
        if (!$template) {
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'TEMPLATE_NOT_FOUND']);
            return;
        }

        $engine = new RecurringInvoiceEngine($this->database, $auth->getCompanyUuid());
        echo json_encode($engine->processSingleInvoice($template['ID'], isset($_POST['SCHEDULED_DATE']) ? $_POST['SCHEDULED_DATE'] : null, $auth->getUid()));
    }

    public function generate_recurring_invoice_cronjob($uuid, $inv_uuid) {
        Session::apiHeader();
        if (!RecurringInvoiceEngine::authorizeCron(isset($_SERVER['HTTP_X_RECURRING_CRON_SECRET']) ? $_SERVER['HTTP_X_RECURRING_CRON_SECRET'] : '', 'subscription:' . $uuid . ':' . $inv_uuid)) {
            http_response_code(401);
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'UNAUTHORIZED']);
            return;
        }

        $auth = new OpenAuth();
        if (!$auth->cronJob($uuid)) {
            http_response_code(401);
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'TXN_UNAUTHORIZED']);
            return;
        }

        $database = $auth->getDatabase();
        $loader = new DbCompanyLoader($database);
        $template = $loader->select(['ID'], tableName::INV_VOUCHER_MASTER)
                ->where(['UUID' => $inv_uuid, 'VCH_TYPE' => 'SUBSCRIPTION'])->fetchRow();
        if (!$template) {
            http_response_code(404);
            echo json_encode(['SUCCESS' => 0, 'MASSAGE' => 'TEMPLATE_NOT_FOUND']);
            return;
        }

        $engine = new RecurringInvoiceEngine($database, $uuid);
        $result = $engine->processSingleInvoice($template['ID']);
        $engine->dispatchWhatsApp($template['ID']);
        if ($result['MASSAGE'] === 'RECURRING_RUN_FAILED') {
            http_response_code(500);
        }
        echo json_encode($result);
    }

    public function postRecurringInvoice($id, array $database, PDO $pdo, $billingDateMillis) {
        if (!$pdo->inTransaction() || DbManager::pdo($database) !== $pdo) {
            throw new LogicException('Sales posting requires the recurring invoice transaction.');
        }

        $this->database = $database;
        DbCompanySave::setStrictWritePdo($pdo);
        try {
            $this->summary_update_sale($id, $billingDateMillis);
            $this->summary_ledgers_sales($id);
        } finally {
            DbCompanySave::setStrictWritePdo(null);
        }
    }

    private function gstVoucherEditBlocked(OpenAuth $auth, $saleId) {
        if ((int)$saleId <= 0 || (!GstDocumentWritePolicy::legacyRestricted($auth->getId(), 'IRN', 'production') &&
            !GstDocumentWritePolicy::legacyRestricted($auth->getId(), 'EWB', 'production'))) {
            return false;
        }
        try {
            $pdo = DbManager::pdo($auth->getDatabase());
            if (!GstDocumentMigrations::isCurrent($pdo)) {
                throw new DomainException('The GST register must be upgraded before editing this sale.');
            }
            $store = new GstDocumentStore($pdo, $auth->getId());
            $store->lockSale($saleId);
            if (!$store->saleIsProtected($saleId)) {
                return false;
            }
            $message = 'This sale has a registered or unresolved GST document. Review it in the GST Document Register.';
        } catch (DomainException $error) {
            $message = $error->getMessage();
        } catch (Exception $error) {
            error_log('GST sale edit guard failed: ' . get_class($error));
            $message = 'The GST status of this sale could not be checked. Reload it before editing.';
        }
        echo json_encode(['SUCCESS' => 0, 'MESSAGE' => $message, 'MASSAGE' => $message, 'RS' => []]);
        return true;
    }

    public function generate_ewaybill($id) {
        if (!class_exists('ewaybill')) {
            require_once __DIR__ . '/ewaybill.php';
        }
        $ewb = new ewaybill();
        return $ewb->generateEwayBill($id);
    }
}
