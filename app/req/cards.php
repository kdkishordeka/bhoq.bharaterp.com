<?php

class cards extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        
    }

    public function card_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(array(" * "), tableName::T_GIFT_CARDS)
                    ->filter(" IS_ACTIVE IN (?, ?) ", array(0, 1))
                    ->order("ID", "DESC")
                    ->fetchAll();

            $this->syncComputedStatuses($rows);

            if (is_array($rows) && count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function card_save() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED");

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        if (!is_array($arr)) {
            $response["MASSAGE"] = "INVALID_REQUEST";
            echo json_encode($response);
            return;
        }

        $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        $cardCode = isset($arr["CARD_CODE"]) ? strtoupper(trim($arr["CARD_CODE"])) : "";
        if ($cardCode === "") {
            $cardCode = $this->generateCardCode();
        }

        $initialAmount = isset($arr["INITIAL_AMOUNT"]) ? floatval($arr["INITIAL_AMOUNT"]) : 0;
        $balanceAmount = isset($arr["BALANCE_AMOUNT"]) ? floatval($arr["BALANCE_AMOUNT"]) : $initialAmount;
        if ($initialAmount <= 0) {
            $response["MASSAGE"] = "CARD_AMOUNT_REQUIRED";
            echo json_encode($response);
            return;
        }
        if ($balanceAmount < 0 || $balanceAmount > $initialAmount) {
            $response["MASSAGE"] = "INVALID_CARD_BALANCE";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $duplicate = $db->select(array("ID"), tableName::T_GIFT_CARDS)
                ->filter(" UPPER(CARD_CODE) = ? AND ID != ? AND IS_ACTIVE IN (?, ?) ", array($cardCode, $id, 0, 1))
                ->fetchRow();

        if ($duplicate && intval($duplicate["ID"]) > 0) {
            $response["MASSAGE"] = "CARD_CODE_ALREADY_EXISTS";
            echo json_encode($response);
            return;
        }

        $status = isset($arr["STATUS"]) ? strtoupper(trim($arr["STATUS"])) : "ACTIVE";
        if ($balanceAmount <= 0) {
            $status = "REDEEMED";
        }

        $columns = array(
            "CARD_CODE" => $cardCode,
            "CUSTOMER_NAME" => isset($arr["CUSTOMER_NAME"]) ? trim($arr["CUSTOMER_NAME"]) : "",
            "CUSTOMER_MOBILE" => isset($arr["CUSTOMER_MOBILE"]) ? trim($arr["CUSTOMER_MOBILE"]) : "",
            "LEDGER_ID" => isset($arr["LEDGER_ID"]) ? intval($arr["LEDGER_ID"]) : 0,
            "ISSUE_DATE" => $this->dateToMillis(isset($arr["ISSUE_DATE"]) ? $arr["ISSUE_DATE"] : ""),
            "EXPIRY_DATE" => $this->dateToMillis(isset($arr["EXPIRY_DATE"]) ? $arr["EXPIRY_DATE"] : ""),
            "INITIAL_AMOUNT" => round($initialAmount, 2),
            "BALANCE_AMOUNT" => round($balanceAmount, 2),
            "STATUS" => $status,
            "NOTE" => isset($arr["NOTE"]) ? trim($arr["NOTE"]) : "",
            "IS_ACTIVE" => isset($arr["IS_ACTIVE"]) ? intval($arr["IS_ACTIVE"]) : 1
        );

        $saveDb = new DbCompanySave($this->database);
        if ($id > 0) {
            $previous = $db->select(array("ID", "CARD_CODE", "BALANCE_AMOUNT"), tableName::T_GIFT_CARDS)
                    ->where(array("ID" => $id))
                    ->fetchRow();
            $columns["UPDATE_ON"] = Dates::get_current_millis();
            $columns["UPDATE_BY"] = $this->userId;
            $updated = $saveDb->set_table(tableName::T_GIFT_CARDS)->set_columns($columns)->update(array("ID" => $id));
            if ($updated > 0) {
                if ($previous && round(floatval($previous["BALANCE_AMOUNT"]), 2) !== round(floatval($columns["BALANCE_AMOUNT"]), 2)) {
                    $this->recordGiftCardTransaction(array(
                        "GIFT_CARD_ID" => $id,
                        "CARD_CODE" => $cardCode,
                        "TXN_TYPE" => "ADJUSTMENT",
                        "AMOUNT" => round(floatval($columns["BALANCE_AMOUNT"]) - floatval($previous["BALANCE_AMOUNT"]), 2),
                        "OPENING_BALANCE" => round(floatval($previous["BALANCE_AMOUNT"]), 2),
                        "CLOSING_BALANCE" => round(floatval($columns["BALANCE_AMOUNT"]), 2),
                        "REMARKS" => "Gift card balance adjusted from admin"
                    ));
                }
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $columns["CREATE_ON"] = Dates::get_current_millis();
            $columns["CREATE_BY"] = $this->userId;
            $save = $saveDb->set_table(tableName::T_GIFT_CARDS)->set_columns($columns)->insert();
            if ($save > 0) {
                $this->recordGiftCardTransaction(array(
                    "GIFT_CARD_ID" => $save,
                    "CARD_CODE" => $cardCode,
                    "TXN_TYPE" => "ISSUE",
                    "AMOUNT" => round($balanceAmount, 2),
                    "OPENING_BALANCE" => 0,
                    "CLOSING_BALANCE" => round($balanceAmount, 2),
                    "REMARKS" => "Gift card issued"
                ));
                $response["SUCCESS"] = $save;
                $response["MASSAGE"] = "TXN_INSERTED";
            }
        }

        echo json_encode($response);
    }

    public function card_transactions($cardId = 0) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array());
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select(array(" * "), tableName::T_GIFT_CARD_TRANSACTIONS)
                    ->filter(" GIFT_CARD_ID = ? AND IS_ACTIVE = ? ", array(intval($cardId), 1))
                    ->order("ID", "DESC")
                    ->fetchAll();
            if (is_array($rows) && count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function remove_card($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED");

        if ($isAuth) {
            $db = new DbCompanySave($this->database);
            $updated = $db->set_table(tableName::T_GIFT_CARDS)
                    ->set_columns(array(
                        "STATUS" => "INACTIVE",
                        "IS_ACTIVE" => 0,
                        "UPDATE_ON" => Dates::get_current_millis(),
                        "UPDATE_BY" => $this->userId
                    ))
                    ->update(array("ID" => intval($id)));
            if ($updated > 0) {
                $response["SUCCESS"] = intval($id);
                $response["MASSAGE"] = "TXN_UPDATED";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function card_transaction_report() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array(
            "TOTAL_CARDS" => 0,
            "OUTSTANDING_BALANCE" => 0,
            "TOTAL_ISSUED" => 0,
            "TOTAL_REDEEMED" => 0
        ));

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $transactions = $db->select(array(" * "), tableName::T_GIFT_CARD_TRANSACTIONS)
                    ->filter(" IS_ACTIVE = ? ", array(1))
                    ->order("ID", "DESC")
                    ->fetchAll();

            $rows = array();
            $totalIssued = 0;
            $totalRedeemed = 0;
            foreach ($transactions as $txn) {
                $card = $db->select(array("ID", "CUSTOMER_NAME", "CUSTOMER_MOBILE", "BALANCE_AMOUNT", "STATUS"), tableName::T_GIFT_CARDS)
                        ->where(array("ID" => intval($txn["GIFT_CARD_ID"])))
                        ->fetchRow();
                $invoice = array();
                if (intval($txn["INVOICE_ID"]) > 0) {
                    $invoice = $db->select(array("ID", "VCH_NO", "LEDGER_NAME"), tableName::T_INV_VOUCHER_MASTER)
                            ->where(array("ID" => intval($txn["INVOICE_ID"])))
                            ->fetchRow();
                }

                $txn["CUSTOMER_NAME"] = $card ? $card["CUSTOMER_NAME"] : "";
                $txn["CUSTOMER_MOBILE"] = $card ? $card["CUSTOMER_MOBILE"] : "";
                $txn["CARD_BALANCE"] = $card ? $card["BALANCE_AMOUNT"] : 0;
                $txn["CARD_STATUS"] = $card ? $card["STATUS"] : "";
                $txn["VCH_NO"] = $invoice ? $invoice["VCH_NO"] : "";
                $txn["LEDGER_NAME"] = $invoice ? $invoice["LEDGER_NAME"] : "";

                if (strtoupper($txn["TXN_TYPE"]) === "ISSUE") {
                    $totalIssued += floatval($txn["AMOUNT"]);
                }
                if (strtoupper($txn["TXN_TYPE"]) === "REDEEM") {
                    $totalRedeemed += floatval($txn["AMOUNT"]);
                }
                $rows[] = $txn;
            }

            $cards = $db->select(array("ID", "BALANCE_AMOUNT"), tableName::T_GIFT_CARDS)
                    ->filter(" IS_ACTIVE = ? ", array(1))
                    ->fetchAll();
            $outstanding = 0;
            foreach ($cards as $card) {
                $outstanding += floatval($card["BALANCE_AMOUNT"]);
            }

            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
            $response["SUMMARY"] = array(
                "TOTAL_CARDS" => count($cards),
                "OUTSTANDING_BALANCE" => round($outstanding, 2),
                "TOTAL_ISSUED" => round($totalIssued, 2),
                "TOTAL_REDEEMED" => round($totalRedeemed, 2)
            );
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function validate_card() {
        Session::apiHeader();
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

        $arr = filter_input_array(INPUT_POST);
        $cardCode = isset($arr["CARD_CODE"]) ? strtoupper(trim($arr["CARD_CODE"])) : "";
        $card = $this->getValidCard($cardCode);
        if ($card["SUCCESS"] > 0) {
            $response = $card;
        } else {
            $response["MASSAGE"] = $card["MASSAGE"];
        }

        echo json_encode($response);
    }

    private function getValidCard($cardCode) {
        $response = array("SUCCESS" => 0, "MASSAGE" => "CARD_NOT_FOUND", "RS" => array());
        if ($cardCode === "") {
            $response["MASSAGE"] = "CARD_CODE_REQUIRED";
            return $response;
        }

        $db = new DbCompanyLoader($this->database);
        $card = $db->select(array(" * "), tableName::T_GIFT_CARDS)
                ->filter(" UPPER(CARD_CODE) = ? AND IS_ACTIVE = ? ", array($cardCode, 1))
                ->fetchRow();
        if (!$card) {
            return $response;
        }

        $now = Dates::get_current_millis();
        if (intval($card["EXPIRY_DATE"]) > 0 && $now > intval($card["EXPIRY_DATE"])) {
            $response["MASSAGE"] = "CARD_EXPIRED";
            $response["RS"] = $card;
            return $response;
        }
        if (strtoupper($card["STATUS"]) !== "ACTIVE" || floatval($card["BALANCE_AMOUNT"]) <= 0) {
            $response["MASSAGE"] = "CARD_NOT_ACTIVE";
            $response["RS"] = $card;
            return $response;
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $card;
        return $response;
    }

    private function generateCardCode() {
        return "GFT" . date("ymd") . strtoupper(substr(md5(uniqid("", true)), 0, 5));
    }

    private function recordGiftCardTransaction($data) {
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

    private function syncComputedStatuses(&$rows) {
        if (!is_array($rows)) {
            return;
        }
        $now = Dates::get_current_millis();
        foreach ($rows as &$row) {
            if (intval($row["IS_ACTIVE"]) <= 0) {
                $row["STATUS"] = "INACTIVE";
            } else if (floatval($row["BALANCE_AMOUNT"]) <= 0) {
                $row["STATUS"] = "REDEEMED";
            } else if (intval($row["EXPIRY_DATE"]) > 0 && $now > intval($row["EXPIRY_DATE"])) {
                $row["STATUS"] = "EXPIRED";
            }
        }
    }

    private function dateToMillis($value) {
        $value = trim((string) $value);
        if ($value === "") {
            return 0;
        }
        if (is_numeric($value)) {
            return intval($value);
        }
        $time = strtotime($value);
        if ($time === false) {
            return 0;
        }
        return $time * 1000;
    }
}
