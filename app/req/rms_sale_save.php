<?php

class rms_sale_save extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $module = voucherNames::SALE;
    private $fy = "";
    private $activeOperation = null;
    private $operationStore = null;

    private function begin_operation($endpoint, $payload) {
        RmsRequestContext::begin($endpoint, $payload);
        $this->activeOperation = null;
        $this->operationStore = null;

        if (is_array($this->database)) {
            try {
                RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
            } catch (Throwable $exception) {
                return RmsResponse::failure("RMS_MIGRATION_REQUIRED");
            }
        }

        if (!is_array($this->database) || trim(strval(RmsRequestContext::operationUuid())) === "") {
            return null;
        }

        try {
            $companyId = class_exists("OpenAuth") ? intval(OpenAuth::getId()) : 0;
            $this->operationStore = new RmsOperationStore($this->database, $companyId, $this->userId);
            $ticket = $this->operationStore->begin(RmsRequestContext::operationUuid(), $endpoint, $payload);
            if (isset($ticket["STATE"]) && $ticket["STATE"] === "DISABLED") {
                return RmsResponse::failure("RMS_OPERATION_STORE_UNAVAILABLE");
            }
            if (isset($ticket["STATE"]) && in_array($ticket["STATE"], array("REPLAY", "CONFLICT", "IN_PROGRESS"), true)) {
                return isset($ticket["RESPONSE"]) && is_array($ticket["RESPONSE"]) ? $ticket["RESPONSE"] : RmsResponse::failure("OPERATION_NOT_AVAILABLE");
            }
            if (isset($ticket["STATE"]) && $ticket["STATE"] === "NEW") {
                $this->activeOperation = $ticket;
            }
        } catch (Throwable $exception) {
            error_log("RMS sale operation store unavailable: " . $exception->getMessage());
            $this->activeOperation = null;
            $this->operationStore = null;
            return RmsResponse::failure("RMS_OPERATION_STORE_UNAVAILABLE");
        }

        return null;
    }

    public function index() {
        
    }

    private function send_response($response) {
        $response = RmsResponse::normalize($response, RmsRequestContext::endpoint());
        if (is_array($this->activeOperation) && intval($this->activeOperation["ID"]) > 0 && $this->operationStore instanceof RmsOperationStore) {
            try {
                $status = intval($response["SUCCESS"]) > 0 ? "COMPLETE" : "FAILED";
                $this->operationStore->complete($this->activeOperation["ID"], $response, $status);
            } catch (Throwable $exception) {
                error_log("RMS sale operation result save failed: " . $exception->getMessage());
            }
            $this->activeOperation = null;
        }
        echo json_encode($response);
    }

    private function ensure_coupon_tables() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function coupon_now() {
        return class_exists("Dates") ? Dates::get_current_millis() : time();
    }

    public function kot_orders_convert_sale() {
        Session::apiHeader();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        try {
            $auth = new OpenAuth();
            $isAuth = $auth->authCompany();
            $this->database = $auth->getDatabase();
            $this->userId = $auth->getUid();
            $this->fy = $auth->getFy();

            if (!$isAuth) {
                $response["SUCCESS"] = -1;
                $response["MESSAGE"] = "UNAUTHORIZED";
                $this->send_response($response);
                return;
            }

            $arr = filter_input_array(INPUT_POST) ?: [];
            $operationResponse = $this->begin_operation("kot_orders_convert_sale", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
            if (empty($arr["order_ids"])) {
                $response["MESSAGE"] = "NO_ORDER_IDS";
                $this->send_response($response);
                return;
            }

            if (!is_array($arr["order_ids"])) {
                $response["MESSAGE"] = "INVALID_ORDER_IDS";
                $this->send_response($response);
                return;
            }
            $sanitized_ids = [];
            foreach ($arr["order_ids"] as $id) {
                $id = filter_var($id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
                if ($id === false) {
                    $response["MESSAGE"] = "INVALID_ORDER_IDS";
                    $this->send_response($response);
                    return;
                }
                $sanitized_ids[$id] = $id;
            }
            $sanitized_ids = array_values($sanitized_ids);

            $db = new DbCompanyLoader($this->database);
            $table_id = isset($arr["table_id"]) ? intval($arr["table_id"]) : 0;

            $validation = $this->validate_kot_orders_for_conversion($db, $sanitized_ids, $table_id);
            if (!$validation["SUCCESS"]) {
                $response["MESSAGE"] = $validation["MESSAGE"];
                $response["RS"] = $validation["RS"];
                $this->send_response($response);
                return;
            }

            $vch_setup = $db->select([" * "], "INV_VOUCHER_TYPES")
                    ->where(["ID" => voucherGroup::COUNTER_SALE])
                    ->fetchRow();
            if (!$vch_setup) {
                $vch_setup = $db->select([" * "], "INV_VOUCHER_TYPES")
                        ->where(["ID" => voucherGroup::SALE])
                        ->fetchRow();
            }
            $waiterId = $this->resolve_waiter_id_from_kot_orders($db, $sanitized_ids);
            $saleContext = $this->get_rms_order_context($db, $sanitized_ids);
            $mutation = $this->convert_kot_orders_atomic(
                    $db, $vch_setup, $waiterId, $table_id, $sanitized_ids, $saleContext
            );
            if (!$mutation["SUCCESS"]) {
                $response["MESSAGE"] = $mutation["MESSAGE"];
                $response["RS"] = $mutation["RS"];
                $this->send_response($response);
                return;
            }
            $response["SUCCESS"] = $mutation["SUCCESS"];
            $response["MESSAGE"] = "SUCCESS";
            $response["RS"] = $mutation["SALE_MASTER"];
        } catch (Throwable $e) {
            $context = RmsRequestContext::ensure("kot_orders_convert_sale");
            error_log("KOT order conversion error [" . $context["trace_id"] . "]: " . $e->getMessage());
            $response["MESSAGE"] = in_array($e->getMessage(), array(
                        "RMS_MIGRATION_REQUIRED",
                        "RECIPE_STOCK_DEDUCTION_FAILED",
                        "ORDER_STATUS_UPDATE_FAILED",
                        "DOCUMENT_SEQUENCE_CREATE_FAILED",
                        "DOCUMENT_SEQUENCE_NOT_FOUND",
                        "DOCUMENT_SEQUENCE_UPDATE_FAILED",
                        "RMS_OPERATION_RESULT_WRITE_FAILED"
                            ), true) ? $e->getMessage() : "DATABASE_ERROR";
        }
        $this->send_response($response);
        return;
    }

    public function kot_items_convert_sale() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $this->fy = $auth->getFy();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $this->ensure_sale_void_columns();
        $operationResponse = $this->begin_operation("kot_items_convert_sale", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $itemIds = isset($arr["item_ids"]) && is_array($arr["item_ids"]) ? $arr["item_ids"] : [];
        $itemQty = isset($arr["item_qty"]) && is_array($arr["item_qty"]) ? $arr["item_qty"] : [];
        $tableId = isset($arr["table_id"]) ? intval($arr["table_id"]) : 0;
        $personName = isset($arr["PERSON_NAME"]) ? trim($arr["PERSON_NAME"]) : "";
        $sanitizedIds = array_values(array_unique(array_filter(array_map('intval', $itemIds))));

        if (empty($sanitizedIds)) {
            $response["MESSAGE"] = "NO_ITEM_IDS";
            $this->send_response($response);
            return;
        }

        try {
            $db = new DbCompanyLoader($this->database);
            $placeholders = implode(',', array_fill(0, count($sanitizedIds), '?'));
            $sourceItems = $db->select([" * "], "INV_VOUCHER_ITEM_ORDER")
                    ->filter("ID IN ($placeholders) AND IS_ACTIVE = ?", array_merge($sanitizedIds, [1]))
                    ->fetchAll();

            if (count($sourceItems) !== count($sanitizedIds)) {
                $response["MESSAGE"] = "INVALID_KOT_ITEMS";
                $this->send_response($response);
                return;
            }

            $mastersById = [];
            foreach ($sourceItems as $sourceItem) {
                $masterId = intval($sourceItem["MASTER_ID"]);
                if (!isset($mastersById[$masterId])) {
                    $mastersById[$masterId] = $db->select([" * "], "INV_VOUCHER_MASTER_ORDER")->where(["ID" => $masterId, "IS_ACTIVE" => 1])->fetchRow();
                }
                $kotMaster = $mastersById[$masterId];
                if (!$kotMaster || trim($kotMaster["VCH_TYPE"]) !== "KOT" || trim($kotMaster["VCH_STATUS"]) !== "UNBILLED") {
                    $response["MESSAGE"] = "ITEM_ORDER_NOT_UNBILLED";
                    $this->send_response($response);
                    return;
                }
                if ($tableId > 0 && intval($kotMaster["TABLE_ID"]) !== $tableId) {
                    $response["MESSAGE"] = "ITEM_TABLE_MISMATCH";
                    $this->send_response($response);
                    return;
                }
            }

            $candidateSaleItems = [];
            foreach ($sourceItems as $sourceItem) {
                $sourceQty = $this->source_item_qty($sourceItem);
                $requestedQty = isset($itemQty[$sourceItem["ID"]]) ? floatval($itemQty[$sourceItem["ID"]]) : $sourceQty;
                $splitQty = round(min(max(0, $requestedQty), $sourceQty), 3);
                if ($splitQty > 0) {
                    $candidateSaleItems[] = $this->scale_item_for_qty($sourceItem, $splitQty, $sourceQty);
                }
            }
            if (empty($candidateSaleItems)) {
                $response["MESSAGE"] = "NO_VALID_SPLIT_QUANTITY";
                $this->send_response($response);
                return;
            }
            $recipeStock = $this->validate_recipe_stock_sale_items($candidateSaleItems);
            if (!$recipeStock["OK"]) {
                $response["MESSAGE"] = "INGREDIENT_STOCK_SHORT";
                $response["RS"] = $recipeStock["ITEMS"];
                $this->send_response($response);
                return;
            }

            $vchSetup = $db->select([" * "], "INV_VOUCHER_TYPES")
                    ->where(["ID" => voucherGroup::COUNTER_SALE])
                    ->fetchRow();
            if (!$vchSetup) {
                $vchSetup = $db->select([" * "], "INV_VOUCHER_TYPES")
                        ->where(["ID" => voucherGroup::SALE])
                        ->fetchRow();
            }
            $mutation = $this->convert_kot_items_atomic($db, $vchSetup, $sourceItems, $mastersById, $itemQty, $tableId, $personName);
            if (intval(isset($mutation["SUCCESS"]) ? $mutation["SUCCESS"] : 0) <= 0) {
                $response["MESSAGE"] = isset($mutation["MESSAGE"]) ? $mutation["MESSAGE"] : "DATABASE_ERROR";
                $response["RS"] = isset($mutation["RS"]) ? $mutation["RS"] : array();
                $this->send_response($response);
                return;
            }
            $saleMaster = isset($mutation["SALE_MASTER"]) ? $mutation["SALE_MASTER"] : (isset($mutation["RS"]) ? $mutation["RS"] : array());

            $response["SUCCESS"] = $saleMaster["ID"];
            $response["MESSAGE"] = "SUCCESS";
            $response["RS"] = $saleMaster;
        } catch (Exception $e) {
            error_log("KOT item split conversion error: " . $e->getMessage());
            $response["MESSAGE"] = in_array($e->getMessage(), array(
                        "RECIPE_STOCK_DEDUCTION_FAILED",
                        "SALE_PERSON_UPDATE_FAILED",
                        "DOCUMENT_SEQUENCE_CREATE_FAILED",
                        "DOCUMENT_SEQUENCE_NOT_FOUND",
                        "DOCUMENT_SEQUENCE_UPDATE_FAILED",
                        "RMS_OPERATION_RESULT_WRITE_FAILED"
                            ), true) ? $e->getMessage() : "DATABASE_ERROR";
        }
        $this->send_response($response);
    }

    public function payment_submit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_sale_void_columns();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : [];
        $operationResponse = $this->begin_operation("payment_submit", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $invoice_id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        if ($invoice_id <= 0) {
            $response["MESSAGE"] = "INVALID_INVOICE_ID";
            $this->send_response($response);
            return;
        }

        $cash = round(max(0, floatval(isset($arr["RECEIPT_TO_CASH"]) ? $arr["RECEIPT_TO_CASH"] : 0)), 2);
        $bank = round(max(0, floatval(isset($arr["RECEIPT_TO_BANK"]) ? $arr["RECEIPT_TO_BANK"] : 0)), 2);
        $gift_card = round(max(0, floatval(isset($arr["RECEIPT_TO_GIFT_CARD"]) ? $arr["RECEIPT_TO_GIFT_CARD"] : 0)), 2);
        $receipt_total = round($cash + $bank + $gift_card, 2);
        $discount_amount = round(max(0, floatval(isset($arr["CASH_DISC_AMOUNT"]) ? $arr["CASH_DISC_AMOUNT"] : 0)), 2);
        $discount_percentage = round(max(0, floatval(isset($arr["CASH_DISC_PERCENTAGE"]) ? $arr["CASH_DISC_PERCENTAGE"] : 0)), 6);
        $tip_amount = round(max(0, floatval(isset($arr["TIP_AMOUNT"]) ? $arr["TIP_AMOUNT"] : 0)), 2);
        $tip_payment_mode = $this->sanitize_tip_payment_mode(isset($arr["TIP_PAYMENT_MODE"]) ? $arr["TIP_PAYMENT_MODE"] : "CASH");
        $service_charge_amount = round(max(0, floatval(isset($arr["SERVICE_CHARGE_AMOUNT"]) ? $arr["SERVICE_CHARGE_AMOUNT"] : 0)), 2);
        $service_charge_percentage = round(max(0, floatval(isset($arr["SERVICE_CHARGE_PERCENTAGE"]) ? $arr["SERVICE_CHARGE_PERCENTAGE"] : 0)), 4);
        $settings = $this->rms_settings();
        $managerPin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";

        $db = new DbCompanyLoader($this->database);
        $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $invoice_id, "IS_ACTIVE" => 1])
                ->fetchRow();

        if (!$master) {
            $response["MESSAGE"] = "INVOICE_NOT_FOUND";
            $this->send_response($response);
            return;
        }
        // Coupon usage is written inside the payment transaction; prepare its legacy table before BEGIN.
        $this->ensure_coupon_tables();
        $maxDiscount = floatval(isset($settings["MAX_DISCOUNT_WITHOUT_MANAGER"]) ? $settings["MAX_DISCOUNT_WITHOUT_MANAGER"] : 0);
        $managerPinEnabled = intval(isset($settings["MANAGER_PIN_ENABLED"]) ? $settings["MANAGER_PIN_ENABLED"] : 0) > 0;
        if ($managerPinEnabled && ($discount_amount > 0 || $discount_percentage > 0) && ($discount_percentage > $maxDiscount || ($maxDiscount <= 0 && $discount_amount > 0)) && !$this->manager_pin_valid($db, $managerPin)) {
            $response["MESSAGE"] = "DISCOUNT_MANAGER_APPROVAL_REQUIRED";
            $this->send_response($response);
            return;
        }

        $save = 0;
        $couponUsage = array();
        $operationId = is_array($this->activeOperation) ? intval(isset($this->activeOperation["ID"]) ? $this->activeOperation["ID"] : 0) : 0;
        $operationStore = $this->operationStore;
        try {
            RmsTransaction::run($db->pdo(), function ($pdo) use (
                    &$save,
                    &$couponUsage,
                    &$master,
                    $invoice_id,
                    $arr,
                    $discount_amount,
                    $discount_percentage,
                    $cash,
                    $bank,
                    $gift_card,
                    $receipt_total,
                    $tip_amount,
                    $tip_payment_mode,
                    $service_charge_amount,
                    $service_charge_percentage,
                    $settings,
                    $operationId,
                    $operationStore
                    ) {
                // Legacy helpers construct their own DB adapters. Route those
                // adapters to the owning transaction connection for the full
                // payment mutation, including discounts, ledgers, coupons,
                // and table state.
                DbCompanyLoader::setTransactionPdo($pdo);
                DbCompanySave::setTransactionPdo($pdo);
                $lock = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
                $lock->execute(array($invoice_id));
                $lockedMaster = $lock->fetch(PDO::FETCH_ASSOC);
                if (!$lockedMaster) {
                    throw new RuntimeException("INVOICE_NOT_FOUND");
                }
                $existingReceiptTotal = round(floatval(isset($lockedMaster["RECEIPT_TOTAL"]) ? $lockedMaster["RECEIPT_TOTAL"] : 0), 2);
                $existingOutstanding = round(floatval(isset($lockedMaster["OUTSTANDING_BALANCE"]) ? $lockedMaster["OUTSTANDING_BALANCE"] : 0), 2);
                $status = strtoupper(trim(isset($lockedMaster["VCH_STATUS"]) ? $lockedMaster["VCH_STATUS"] : ""));
                if ($status === "PAID" || ($existingReceiptTotal > 0 && $existingOutstanding <= 0)) {
                    throw new RuntimeException("PAYMENT_ALREADY_SETTLED");
                }

                $savedDiscount = round(floatval(isset($lockedMaster["CASH_DISC_AMOUNT"]) ? $lockedMaster["CASH_DISC_AMOUNT"] : 0), 2);
                if ($discount_amount !== $savedDiscount) {
                    $discountedMaster = $this->apply_discount_to_invoice(
                            $invoice_id, $discount_amount, $discount_percentage, true
                    );
                    if (!$discountedMaster) {
                        throw new RuntimeException("DISCOUNT_MASTER_UPDATE_FAILED");
                    }
                    $lockedMaster = $discountedMaster;
                }
                $master = $lockedMaster;

                $grandTotal = round(floatval($lockedMaster["GRAND_TOTAL"]), 2);
                $storedServicePercent = max(0, min(100, floatval(isset($lockedMaster["SERVICE_CHARGE_PERCENTAGE"]) ? $lockedMaster["SERVICE_CHARGE_PERCENTAGE"] : 0)));
                $storedServiceAmount = max(0, round(floatval(isset($lockedMaster["SERVICE_CHARGE_AMOUNT"]) ? $lockedMaster["SERVICE_CHARGE_AMOUNT"] : 0), 2));
                $configuredServicePercent = max(0, min(100, floatval(isset($settings["SERVICE_CHARGE_PERCENT"]) ? $settings["SERVICE_CHARGE_PERCENT"] : 0)));
                if ($storedServicePercent > 0) {
                    $service_charge_percentage = round($storedServicePercent, 4);
                    $service_charge_amount = RmsCalculationService::percentageAmount($grandTotal, $service_charge_percentage, 2);
                } elseif ($storedServiceAmount > 0) {
                    $service_charge_percentage = 0;
                    $service_charge_amount = $storedServiceAmount;
                } else {
                    $service_charge_percentage = round($configuredServicePercent, 4);
                    $service_charge_amount = RmsCalculationService::percentageAmount($grandTotal, $service_charge_percentage, 2);
                }
                $settlementTotal = round($grandTotal + $service_charge_amount, 2);
                $onlinePaymentStatus = strtoupper(trim(isset($lockedMaster["ONLINE_PAYMENT_STATUS"]) ? $lockedMaster["ONLINE_PAYMENT_STATUS"] : ""));
                $onlinePaymentMode = strtoupper(trim(isset($lockedMaster["ONLINE_PAYMENT_MODE"]) ? $lockedMaster["ONLINE_PAYMENT_MODE"] : ""));
                $paymentCash = $cash;
                $paymentBank = $bank;
                $paymentGiftCard = $gift_card;
                $paymentReceiptTotal = $receipt_total;
                if ($onlinePaymentStatus === "PAID") {
                    if ($paymentReceiptTotal <= 0) {
                        $paymentCash = 0;
                        $paymentBank = 0;
                        $paymentGiftCard = 0;
                        if ($onlinePaymentMode === "CASH") {
                            $paymentCash = $settlementTotal;
                        } elseif ($onlinePaymentMode === "WALLET") {
                            $paymentGiftCard = $settlementTotal;
                        } else {
                            $paymentBank = $settlementTotal;
                        }
                        $paymentReceiptTotal = round($paymentCash + $paymentBank + $paymentGiftCard, 2);
                    }
                    if ($paymentReceiptTotal + 0.01 < $settlementTotal) {
                        throw new RuntimeException("ONLINE_PAID_SETTLEMENT_REQUIRED");
                    }
                }
                if (intval(isset($settings["ALLOW_PARTIAL_PAYMENT"]) ? $settings["ALLOW_PARTIAL_PAYMENT"] : 0) <= 0 && $paymentReceiptTotal + 0.01 < $settlementTotal) {
                    throw new RuntimeException("PARTIAL_PAYMENT_NOT_ALLOWED");
                }

                $columns = [];
                $columns["BUYER_NAME"] = isset($arr["BUYER_NAME"]) ? trim($arr["BUYER_NAME"]) : (isset($lockedMaster["BUYER_NAME"]) ? $lockedMaster["BUYER_NAME"] : "");
                $columns["BUYER_PHONE_NO"] = isset($arr["BUYER_PHONE_NO"]) ? trim($arr["BUYER_PHONE_NO"]) : (isset($lockedMaster["BUYER_PHONE_NO"]) ? $lockedMaster["BUYER_PHONE_NO"] : "");
                $columns["RECEIPT_TO_CASH"] = $paymentCash;
                $columns["RECEIPT_TO_BANK"] = $paymentBank;
                $columns["RECEIPT_TO_GIFT_CARD"] = $paymentGiftCard;
                $columns["GIFT_CARD_CODE"] = isset($arr["GIFT_CARD_CODE"]) ? trim($arr["GIFT_CARD_CODE"]) : (isset($lockedMaster["GIFT_CARD_CODE"]) ? $lockedMaster["GIFT_CARD_CODE"] : "");
                if ($columns["GIFT_CARD_CODE"] === "" && $paymentGiftCard > 0 && isset($lockedMaster["ONLINE_PAYMENT_REFERENCE"])) {
                    $columns["GIFT_CARD_CODE"] = trim($lockedMaster["ONLINE_PAYMENT_REFERENCE"]);
                }
                $columns["RECEIPT_TOTAL"] = $paymentReceiptTotal;
                $columns["TIP_AMOUNT"] = $tip_amount;
                $columns["TIP_PAYMENT_MODE"] = $tip_payment_mode;
                $columns["SERVICE_CHARGE_AMOUNT"] = $service_charge_amount;
                $columns["SERVICE_CHARGE_PERCENTAGE"] = $service_charge_percentage;
                $columns["PRICING_SCHEME_ID"] = intval(isset($lockedMaster["PRICING_SCHEME_ID"]) ? $lockedMaster["PRICING_SCHEME_ID"] : 0);
                $columns["PRICING_SCHEME_CODE"] = isset($lockedMaster["PRICING_SCHEME_CODE"]) ? trim($lockedMaster["PRICING_SCHEME_CODE"]) : "";
                $columns["CASH_FROM_CUSTOMER"] = $paymentReceiptTotal;
                $columns["CASH_TO_CUSTOMER"] = max(0, round($paymentReceiptTotal - $settlementTotal, 2));
                $columns["OUTSTANDING_BALANCE"] = max(0, round($settlementTotal - $paymentReceiptTotal, 2));
                if ($settlementTotal == 0 && $paymentReceiptTotal == 0) {
                    $columns["VCH_STATUS"] = "PAID";
                    $columns["STATUS_CHANGE_ON"] = time();
                }
                $columns["UPDATE_ON"] = time();
                $columns["UPDATE_BY"] = $this->userId;

                $db_save = new DbCompanySave($this->database);
                $save = $db_save->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($columns)->update(["ID" => $invoice_id]);
                if ($save <= 0) {
                    throw new RuntimeException("PAYMENT_UPDATE_FAILED");
                }

                $this->summary_ledgers_sales($invoice_id);
                $couponUsage = $this->sync_coupon_usage_on_final_sale($invoice_id, true);
                if (is_array($couponUsage) && intval(isset($couponUsage["SUCCESS"]) ? $couponUsage["SUCCESS"] : 1) <= 0) {
                    throw new RuntimeException("COUPON_USAGE_SYNC_FAILED");
                }
                $masterQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? LIMIT 1");
                $masterQuery->execute([$invoice_id]);
                $master = $masterQuery->fetch(PDO::FETCH_ASSOC);
                if (!$master) {
                    throw new RuntimeException("INVOICE_NOT_FOUND");
                }
                $this->update_table_after_payment($invoice_id, $master, $settings);
                if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                    $operationResult = RmsResponse::normalize(array(
                                "SUCCESS" => $invoice_id,
                                "MASSAGE" => "TXN_SUCCESS",
                                "MESSAGE" => "TXN_SUCCESS",
                                "RS" => $master,
                                "COUPON_USAGE" => $couponUsage
                                    ), "payment_submit");
                    if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                        throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                    }
                }
            });
            DbCompanyLoader::clearTransactionPdo();
            DbCompanySave::clearTransactionPdo();
        } catch (Throwable $e) {
            DbCompanyLoader::clearTransactionPdo();
            DbCompanySave::clearTransactionPdo();
            error_log("RMS payment transaction failed: " . $e->getMessage());
            $response["MESSAGE"] = $response["MASSAGE"] = in_array($e->getMessage(), array(
                        "INVOICE_NOT_FOUND",
                        "PAYMENT_ALREADY_SETTLED",
                        "ONLINE_PAID_SETTLEMENT_REQUIRED",
                        "PARTIAL_PAYMENT_NOT_ALLOWED",
                        "DISCOUNT_ITEM_UPDATE_FAILED",
                        "DISCOUNT_MASTER_UPDATE_FAILED",
                        "RMS_OPERATION_RESULT_WRITE_FAILED"
                            ), true) ? $e->getMessage() : "PAYMENT_UPDATE_FAILED";
            $this->send_response($response);
            return;
        }

        $response["SUCCESS"] = $invoice_id;
        $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $master;
        $response["COUPON_USAGE"] = $couponUsage;
        $this->send_response($response);
    }

    public function apply_pricing_scheme() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_sale_void_columns();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : [];
        $operationResponse = $this->begin_operation("apply_pricing_scheme", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $invoice_id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        if ($invoice_id <= 0) {
            $response["MESSAGE"] = "INVALID_INVOICE_ID";
            $this->send_response($response);
            return;
        }

        $scheme_id = isset($arr["PRICING_SCHEME_ID"]) ? intval($arr["PRICING_SCHEME_ID"]) : 0;
        $scheme_code = isset($arr["PRICING_SCHEME_CODE"]) ? trim($arr["PRICING_SCHEME_CODE"]) : "";
        $managerPin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";

        // The browser payload is display-only. Scheme/rule selection and all
        // monetary values are rebuilt from locked server-side rows below.
        $db = new DbCompanyLoader($this->database);
        $operationId = is_array($this->activeOperation) ? intval(isset($this->activeOperation["ID"]) ? $this->activeOperation["ID"] : 0) : 0;
        $operationStore = $this->operationStore;
        try {
            $result = RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($invoice_id, $scheme_id, $scheme_code, $managerPin, $operationId, $operationStore) {
                        $masterQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1 FOR UPDATE");
                        $masterQuery->execute([$invoice_id]);
                        $master = $masterQuery->fetch(PDO::FETCH_ASSOC);
                        if (!$master) {
                            throw new RuntimeException("INVOICE_NOT_FOUND");
                        }
                        $status = strtoupper(trim(isset($master["VCH_STATUS"]) ? $master["VCH_STATUS"] : ""));
                        if (in_array($status, ["VOID", "REFUNDED", "BILLED", "PAID"], true) || floatval(isset($master["RECEIPT_TOTAL"]) ? $master["RECEIPT_TOTAL"] : 0) > 0) {
                            throw new RuntimeException("INVOICE_NOT_EDITABLE");
                        }

                        $scheme = null;
                        $rules = [];
                        $settings = $this->rms_settings();
                        $maxWithoutManager = max(0, floatval(isset($settings["MAX_DISCOUNT_WITHOUT_MANAGER"]) ? $settings["MAX_DISCOUNT_WITHOUT_MANAGER"] : 0));
                        $managerEnabled = intval(isset($settings["MANAGER_PIN_ENABLED"]) ? $settings["MANAGER_PIN_ENABLED"] : 0) > 0;
                        $managerApproved = !$managerEnabled;
                        if ($scheme_id > 0) {
                            $schemeQuery = $pdo->prepare("SELECT * FROM " . tableName::RMS_PRICING_SCHEMES . " WHERE ID = ? AND IS_ACTIVE = 1 AND STATUS = 'ACTIVE' LIMIT 1 FOR UPDATE");
                            $schemeQuery->execute([$scheme_id]);
                            $scheme = $schemeQuery->fetch(PDO::FETCH_ASSOC);
                            if (!$scheme) {
                                throw new RuntimeException("SCHEME_NOT_ACTIVE");
                            }
                            if ($scheme_code !== "" && strtoupper($scheme_code) !== strtoupper(trim(isset($scheme["SCHEME_CODE"]) ? $scheme["SCHEME_CODE"] : ""))) {
                                throw new RuntimeException("SCHEME_CODE_MISMATCH");
                            }
                            $ruleQuery = $pdo->prepare("SELECT * FROM " . tableName::RMS_PRICING_SCHEME_RULES . " WHERE SCHEME_ID = ? AND IS_ACTIVE = 1 ORDER BY SORT_ORDER ASC, ID ASC");
                            $ruleQuery->execute([$scheme_id]);
                            $rules = $ruleQuery->fetchAll(PDO::FETCH_ASSOC);
                            $managerApproved = !$managerEnabled || $this->manager_pin_valid(new DbCompanyLoader($this->database), $managerPin);
                            $schemeMax = max(0, floatval(isset($scheme["MAX_DISCOUNT_PERCENT"]) ? $scheme["MAX_DISCOUNT_PERCENT"] : 0));
                            if ($managerEnabled && $schemeMax > $maxWithoutManager && !$managerApproved) {
                                throw new RuntimeException("DISCOUNT_MANAGER_APPROVAL_REQUIRED");
                            }
                        } elseif ($scheme_code !== "") {
                            throw new RuntimeException("SCHEME_CODE_MISMATCH");
                        }

                        $itemLock = $pdo->prepare("SELECT ID FROM " . tableName::T_INV_VOUCHER . " WHERE MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1 FOR UPDATE");
                        $itemLock->execute([$invoice_id, $this->module]);
                        if (!$itemLock->fetch(PDO::FETCH_ASSOC)) {
                            throw new RuntimeException("SALE_SUMMARY_ITEMS_NOT_FOUND");
                        }
                        $itemQuery = $pdo->prepare(
                                "SELECT v.*, inv.CATEGORY_ID AS RMS_CATEGORY_ID, inv.GROUP_ID AS RMS_SUBCATEGORY_ID, inv.BRAND_NAME AS RMS_BRAND_NAME
                         FROM " . tableName::T_INV_VOUCHER . " v
                         LEFT JOIN " . tableName::V_INVENTORY_MASTER . " inv ON inv.ID = v.PRICING_ID
                         WHERE v.MASTER_ID = ? AND v.MODULE_TYPE = ? AND v.IS_ACTIVE = 1
                         ORDER BY v.ID ASC"
                        );
                        $itemQuery->execute([$invoice_id, $this->module]);
                        $items = $itemQuery->fetchAll(PDO::FETCH_ASSOC);
                        if (!$items) {
                            throw new RuntimeException("SALE_SUMMARY_ITEMS_NOT_FOUND");
                        }

                        $update = $pdo->prepare(
                                "UPDATE " . tableName::T_INV_VOUCHER . " SET
                         TREAD_DISC_PERCENTAGE = ?, TREAD_DISC_AMOUNT = ?, TREAD_DISCOUNTED_PRICE = ?,
                         TREAD_DISCOUNTED_PRICE_EXCL_TAX = ?, TREAD_DISCOUNTED_PRICE_INCL_TAX = ?,
                         TOTAL_TREAD_DISC = ?, TOTAL_TREAD_DISC_INCL_TAX = ?, TOTAL_TREAD_DISC_EXCL_TAX = ?,
                         TAX_AMOUNT = ?, CGST_AMOUNT = ?, SGST_AMOUNT = ?, IGST_AMOUNT = ?,
                         VAT_AMOUNT = ?, CESS_AMOUNT = ?, TOTAL_GST_AMOUNT = ?, TOTAL_VAT_AMOUNT = ?, TOTAL_CESS_AMOUNT = ?,
                         TOTAL_TAX_AMOUNT = ?, TOTAL_CGST_VALUE = ?, TOTAL_SGST_VALUE = ?, TOTAL_IGST_VALUE = ?,
                         TOTAL_TAX = ?, TOTAL_AMOUNT = ?, TOTAL_AMOUNT_INCL_TAX = ?, TOTAL_AMOUNT_EXCL_TAX = ?,
                         ITEM_TOTAL = ?, ITEM_TOTAL_INCL_TAX = ?, ITEM_TOTAL_EXCL_TAX = ?,
                         TOTAL_DISC_AMOUNT = ?, TOTAL_DISC_AMOUNT_INCL_TAX = ?, TOTAL_DISC_AMOUNT_EXCL_TAX = ?,
                         PROFIT_AMOUNT = ?, UPDATE_ON = ?, UPDATE_BY = ?
                         WHERE ID = ? AND MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1"
                        );
                        $totalTradeDiscExcl = 0.0;
                        $totalTradeDiscIncl = 0.0;
                        foreach ($items as $item) {
                            $qty = max(0, floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : (isset($item["QNTY"]) ? $item["QNTY"] : 0)));
                            $priceExcl = max(0, floatval(isset($item["PRICE_EXCL_TAX"]) ? $item["PRICE_EXCL_TAX"] : 0));
                            $priceIncl = max(0, floatval(isset($item["PRICE_INCL_TAX"]) ? $item["PRICE_INCL_TAX"] : 0));
                            $tax = RmsCalculationService::pricingSchemeDiscount($item, $scheme ? $scheme : [], $rules);
                            if ($scheme_id > 0 && $managerEnabled && floatval($tax["DISCOUNT_PERCENTAGE"]) > $maxWithoutManager && !$managerApproved) {
                                throw new RuntimeException("DISCOUNT_MANAGER_APPROVAL_REQUIRED");
                            }
                            $discountedExcl = max(0, round($priceExcl - floatval($tax["UNIT_DISCOUNT_EXCL_TAX"]), 6));
                            $calculated = RmsCalculationService::itemTotals(
                                            0, $discountedExcl, $qty, floatval(isset($item["TAX_PERCENTAGE"]) ? $item["TAX_PERCENTAGE"] : 0), floatval(isset($item["GST_PERCENTAGE"]) ? $item["GST_PERCENTAGE"] : 0), floatval(isset($item["VAT_TAX_PERCENTAGE"]) ? $item["VAT_TAX_PERCENTAGE"] : 0), floatval(isset($item["CESS_PERCENTAGE"]) ? $item["CESS_PERCENTAGE"] : 0), "EXCLUSIVE", floatval(isset($item["MRP"]) ? $item["MRP"] : 0), floatval(isset($item["COST_INCL_TAX"]) ? $item["COST_INCL_TAX"] : 0), floatval(isset($item["COST_EXCL_TAX"]) ? $item["COST_EXCL_TAX"] : 0)
                            );
                            $unitDiscountExcl = floatval($tax["UNIT_DISCOUNT_EXCL_TAX"]);
                            $unitDiscountIncl = max(0, round($priceIncl - $calculated["PRICE_INCL_TAX"], 6));
                            $totalDiscExcl = round($unitDiscountExcl * $qty, 6);
                            $totalDiscIncl = round($unitDiscountIncl * $qty, 6);
                            $totalTradeDiscExcl += $totalDiscExcl;
                            $totalTradeDiscIncl += $totalDiscIncl;
                            $cashDiscExcl = floatval(isset($item["TOTAL_CASH_DISC_EXCL_TAX"]) ? $item["TOTAL_CASH_DISC_EXCL_TAX"] : 0);
                            $cashDiscIncl = floatval(isset($item["TOTAL_CASH_DISC_INCL_TAX"]) ? $item["TOTAL_CASH_DISC_INCL_TAX"] : 0);
                            $totalDiscAmountExcl = round($totalDiscExcl + $cashDiscExcl, 6);
                            $totalDiscAmountIncl = round($totalDiscIncl + $cashDiscIncl, 6);
                            $totalAmountIncl = $calculated["TOTAL_AMOUNT_INCL_TAX"];
                            $totalAmountExcl = $calculated["TOTAL_AMOUNT_EXCL_TAX"];
                            $totalTax = $calculated["TOTAL_TAX"];
                            $costExcl = floatval(isset($item["COST_EXCL_TAX"]) ? $item["COST_EXCL_TAX"] : 0);
                            $profit = round(($discountedExcl - $costExcl) * $qty, 6);
                            $update->execute([
                                floatval($tax["DISCOUNT_PERCENTAGE"]), $unitDiscountExcl, $discountedExcl,
                                $discountedExcl, $calculated["PRICE_INCL_TAX"], $totalDiscExcl, $totalDiscIncl, $totalDiscExcl,
                                $calculated["TAX_AMOUNT"], $calculated["CGST_AMOUNT"], $calculated["SGST_AMOUNT"], $calculated["IGST_AMOUNT"],
                                $calculated["VAT_AMOUNT"], $calculated["CESS_AMOUNT"], $calculated["TOTAL_GST_AMOUNT"], $calculated["TOTAL_VAT_AMOUNT"], $calculated["TOTAL_CESS_AMOUNT"],
                                $calculated["TOTAL_TAX_AMOUNT"], $calculated["TOTAL_CGST_VALUE"], $calculated["TOTAL_SGST_VALUE"], $calculated["TOTAL_IGST_VALUE"],
                                $totalTax, $totalAmountIncl, $totalAmountIncl, $totalAmountExcl, $totalAmountIncl, $totalAmountIncl, $totalAmountExcl,
                                $totalDiscAmountExcl, $totalDiscAmountIncl, $totalDiscAmountExcl, $profit, time(), $this->userId,
                                intval($item["ID"]), $invoice_id, $this->module
                            ]);
                            if ($update->rowCount() <= 0 && $unitDiscountExcl != floatval(isset($item["TREAD_DISC_AMOUNT"]) ? $item["TREAD_DISC_AMOUNT"] : 0)) {
                                throw new RuntimeException("DISCOUNT_ITEM_UPDATE_FAILED");
                            }
                        }

                        $masterUpdate = $pdo->prepare(
                                "UPDATE " . tableName::T_INV_VOUCHER_MASTER . " SET PRICING_SCHEME_ID = ?, PRICING_SCHEME_CODE = ?,
                         SUM_TREAD_DISCOUNT = ?, SUM_TREAD_DISCOUNT_INCL_TAX = ?, SUM_TREAD_DISCOUNT_EXCL_TAX = ?, UPDATE_ON = ?, UPDATE_BY = ?
                         WHERE ID = ? AND IS_ACTIVE = 1"
                        );
                        $masterUpdate->execute([
                            $scheme ? intval($scheme["ID"]) : 0,
                            $scheme ? trim(isset($scheme["SCHEME_CODE"]) ? $scheme["SCHEME_CODE"] : "") : "",
                            round($totalTradeDiscExcl, 2), round($totalTradeDiscIncl, 2), round($totalTradeDiscExcl, 2), time(), $this->userId, $invoice_id
                        ]);
                        if ($masterUpdate->rowCount() <= 0 && $scheme_id > 0) {
                            throw new RuntimeException("DISCOUNT_MASTER_UPDATE_FAILED");
                        }

                        DbCompanyLoader::setTransactionPdo($pdo);
                        DbCompanySave::setTransactionPdo($pdo);
                        try {
                            $this->summary_update_sale($invoice_id);
                            $this->summary_ledgers_sales($invoice_id);
                        } finally {
                            DbCompanyLoader::clearTransactionPdo();
                            DbCompanySave::clearTransactionPdo();
                        }
                        $updatedMasterQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? LIMIT 1");
                        $updatedMasterQuery->execute([$invoice_id]);
                        $updatedItemsQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER . " WHERE MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1 ORDER BY ID ASC");
                        $updatedItemsQuery->execute([$invoice_id, $this->module]);
                        $transactionResponse = [
                            "SUCCESS" => 1,
                            "MASSAGE" => "SCHEME_APPLIED_SUCCESS",
                            "MESSAGE" => "SCHEME_APPLIED_SUCCESS",
                            "RS" => [
                                "MASTER" => $updatedMasterQuery->fetch(PDO::FETCH_ASSOC),
                                "ITEMS" => $updatedItemsQuery->fetchAll(PDO::FETCH_ASSOC)
                            ]
                        ];
                        if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                            $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                            if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                                throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                            }
                        }
                        return $transactionResponse;
                    });
            $response = is_array($result) ? $result : $response;
        } catch (Throwable $e) {
            error_log("RMS pricing scheme transaction failed: " . $e->getMessage());
            $response["MESSAGE"] = in_array($e->getMessage(), [
                        "INVOICE_NOT_FOUND", "INVOICE_NOT_EDITABLE", "SCHEME_NOT_ACTIVE", "SCHEME_CODE_MISMATCH",
                        "DISCOUNT_MANAGER_APPROVAL_REQUIRED", "SALE_SUMMARY_ITEMS_NOT_FOUND", "DISCOUNT_ITEM_UPDATE_FAILED",
                        "DISCOUNT_MASTER_UPDATE_FAILED", "SALE_SUMMARY_NOT_FOUND", "SALE_SUMMARY_UPDATE_FAILED",
                        "SALE_SUMMARY_TOTAL_UPDATE_FAILED", "SALE_LEDGER_MASTER_NOT_FOUND", "SALE_LEDGER_TYPE_NOT_FOUND",
                        "RMS_OPERATION_RESULT_WRITE_FAILED"
                            ], true) ? $e->getMessage() : "SCHEME_APPLY_FAILED";
        }
        $this->send_response($response);
    }

    private function apply_item_level_pricing_scheme_discounts($id, $itemsDiscountArr) {
        $db = new DbCompanyLoader($this->database);
        $itemlist = $db->select([" * "], tableName::T_INV_VOUCHER)
                ->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])
                ->fetchAll();

        if (empty($itemlist)) {
            return;
        }

        $discMap = [];
        foreach ($itemsDiscountArr as $row) {
            if (isset($row["ID"])) {
                $discMap[intval($row["ID"])] = $row;
            }
        }

        $totalSumTradeDisc = 0.0;

        foreach ($itemlist as $item) {
            $itemId = intval($item["ID"]);
            $ruleData = isset($discMap[$itemId]) ? $discMap[$itemId] : null;

            $qty = (float) $item["QNTY_BILLED"];
            if ($item["QNTY_UNIT"] == $item["UNIT"]) {
                $qty = (float) $item["QNTY"];
            }

            $priceExcl = (float) $item["PRICE_EXCL_TAX"];
            $priceIncl = (float) $item["PRICE_INCL_TAX"];
            $taxPerc = (float) $item["TAX_PERCENTAGE"];
            $gstPerc = (float) $item["GST_PERCENTAGE"];
            $vatPerc = (float) $item["VAT_TAX_PERCENTAGE"];
            $cessPerc = (float) $item["CESS_PERCENTAGE"];

            $treadDiscPerUnitExcl = 0.0;
            $treadDiscPercentage = 0.0;

            if ($ruleData) {
                $treadDiscPerUnitExcl = round(max(0, floatval(isset($ruleData["TREAD_DISC_AMOUNT"]) ? $ruleData["TREAD_DISC_AMOUNT"] : 0)), 6);
                $treadDiscPercentage = round(max(0, floatval(isset($ruleData["TREAD_DISC_PERCENTAGE"]) ? $ruleData["TREAD_DISC_PERCENTAGE"] : 0)), 6);
            }

            $treadPriceExcl = round(max(0, $priceExcl - $treadDiscPerUnitExcl), 6);
            $taxBreakdown = RmsCalculationService::taxBreakdown($treadPriceExcl, $taxPerc, $vatPerc, $cessPerc, $gstPerc);
            $taxPerUnit = $taxBreakdown["TAX_AMOUNT"];
            $vatPerUnit = $taxBreakdown["VAT_AMOUNT"];
            $cessPerUnit = $taxBreakdown["CESS_AMOUNT"];
            $treadPriceIncl = $taxBreakdown["PRICE_INCL_TAX"];

            $totalTreadPriceIncl = round($treadPriceIncl * $qty, 6);
            $totalTreadPriceExcl = round($treadPriceExcl * $qty, 6);
            $totalTreadDiscAmountExcl = round($treadDiscPerUnitExcl * $qty, 6);

            $totalSumTradeDisc += $totalTreadDiscAmountExcl;

            $dataitem = [];
            $dataitem["TREAD_DISC_PERCENTAGE"] = $treadDiscPercentage;
            $dataitem["TREAD_DISC_AMOUNT"] = $treadDiscPerUnitExcl;
            $dataitem["TREAD_DISCOUNTED_PRICE"] = $treadPriceExcl;
            $dataitem["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] = $treadPriceExcl;
            $dataitem["TREAD_DISCOUNTED_PRICE_INCL_TAX"] = $treadPriceIncl;
            $dataitem["TOTAL_TREAD_DISC"] = $totalTreadDiscAmountExcl;
            $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = $totalTreadPriceIncl;
            $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = $totalTreadPriceExcl;
            $dataitem["TOTAL_AMOUNT"] = $totalTreadPriceIncl;
            $dataitem["TOTAL_AMOUNT_INCL_TAX"] = $totalTreadPriceIncl;
            $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = $totalTreadPriceExcl;
            $dataitem["UPDATE_ON"] = time();
            $dataitem["UPDATE_BY"] = $this->userId;

            $db_save = new DbCompanySave($this->database);
            $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($dataitem)->update(["ID" => $itemId]);
        }

        $this->summary_update_sale($id);
        $this->summary_ledgers_sales($id);
    }

    public function apply_coupon() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_sale_void_columns();
        $this->ensure_coupon_tables();
        $data = filter_input_array(INPUT_POST);
        $data = is_array($data) ? $data : array();
        $operationResponse = $this->begin_operation("apply_coupon", $data);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $invoiceId = isset($data["ID"]) ? intval($data["ID"]) : 0;
        $couponCode = isset($data["COUPON_CODE"]) ? trim($data["COUPON_CODE"]) : "";
        if ($invoiceId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVOICE_REQUIRED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $operationId = is_array($this->activeOperation) ? intval(isset($this->activeOperation["ID"]) ? $this->activeOperation["ID"] : 0) : 0;
        $operationStore = $this->operationStore;
        try {
            $result = RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($invoiceId, $couponCode, $operationId, $operationStore) {
                        $masterQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1 FOR UPDATE");
                        $masterQuery->execute([$invoiceId]);
                        $master = $masterQuery->fetch(PDO::FETCH_ASSOC);
                        if (!$master) {
                            throw new RuntimeException("INVOICE_NOT_FOUND");
                        }
                        $status = strtoupper(trim(isset($master["VCH_STATUS"]) ? $master["VCH_STATUS"] : ""));
                        if (in_array($status, ["VOID", "REFUNDED", "BILLED", "PAID"], true) || floatval(isset($master["RECEIPT_TOTAL"]) ? $master["RECEIPT_TOTAL"] : 0) > 0) {
                            throw new RuntimeException("INVOICE_NOT_EDITABLE");
                        }
                        $couponLock = $pdo->prepare("SELECT ID FROM " . tableName::T_COUPONS . " WHERE UPPER(CODE) = ? AND IS_ACTIVE = 1 LIMIT 1 FOR UPDATE");
                        $couponLock->execute([strtoupper(trim($couponCode))]);

                        DbCompanyLoader::setTransactionPdo($pdo);
                        DbCompanySave::setTransactionPdo($pdo);
                        try {
                            $billAmount = floatval($master["TOTAL_AMOUNT"]) + floatval($master["EXTRA_CHARGE"]);
                            $couponResult = $this->build_coupon_result($couponCode, $billAmount, intval($master["LEDGER_ID"]), $invoiceId);
                            if (intval($couponResult["SUCCESS"]) <= 0) {
                                throw new RuntimeException(isset($couponResult["MESSAGE"]) ? $couponResult["MESSAGE"] : "COUPON_APPLY_FAILED");
                            }
                            $coupon = $couponResult["RS"]["COUPON"];
                            $updated = (new DbCompanySave($this->database))
                                    ->set_table(tableName::T_INV_VOUCHER_MASTER)
                                    ->set_columns([
                                        "COUPON_ID" => intval($coupon["ID"]),
                                        "COUPON_CODE" => strtoupper(trim($coupon["CODE"])),
                                        "COUPON_DISCOUNT" => round(floatval($couponResult["RS"]["DISCOUNT_AMOUNT"]), 2),
                                        "UPDATE_ON" => time(),
                                        "UPDATE_BY" => $this->userId
                                    ])
                                    ->update(["ID" => $invoiceId]);
                            if ($updated <= 0) {
                                throw new RuntimeException("COUPON_UPDATE_FAILED");
                            }
                            $this->summary_update_sale($invoiceId);
                            $this->summary_ledgers_sales($invoiceId);
                            $updatedMasterQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? LIMIT 1");
                            $updatedMasterQuery->execute([$invoiceId]);
                            $transactionResponse = array(
                                "SUCCESS" => $invoiceId,
                                "MASSAGE" => "TXN_SUCCESS",
                                "MESSAGE" => "TXN_SUCCESS",
                                "RS" => $updatedMasterQuery->fetch(PDO::FETCH_ASSOC),
                                "COUPON" => $couponResult["RS"]
                            );
                            if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                                $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                                if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                                    throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                                }
                            }
                            return $transactionResponse;
                        } finally {
                            DbCompanyLoader::clearTransactionPdo();
                            DbCompanySave::clearTransactionPdo();
                        }
                    });
            $response = is_array($result) ? $result : $response;
        } catch (Throwable $e) {
            error_log("RMS coupon apply transaction failed: " . $e->getMessage());
            $response["MASSAGE"] = $response["MESSAGE"] = in_array($e->getMessage(), [
                        "INVOICE_NOT_FOUND", "INVOICE_NOT_EDITABLE", "COUPON_CODE_REQUIRED", "BILL_AMOUNT_REQUIRED",
                        "COUPON_NOT_FOUND", "COUPON_NOT_STARTED", "COUPON_EXPIRED", "MIN_ORDER_AMOUNT_NOT_MET",
                        "COUPON_USAGE_LIMIT_REACHED", "COUPON_USER_LIMIT_REACHED", "COUPON_UPDATE_FAILED",
                        "SALE_SUMMARY_ITEMS_NOT_FOUND", "SALE_SUMMARY_NOT_FOUND", "SALE_SUMMARY_UPDATE_FAILED",
                        "SALE_SUMMARY_TOTAL_UPDATE_FAILED", "SALE_LEDGER_MASTER_NOT_FOUND", "SALE_LEDGER_TYPE_NOT_FOUND",
                        "RMS_OPERATION_RESULT_WRITE_FAILED"
                            ], true) ? $e->getMessage() : "COUPON_APPLY_FAILED";
        }
        $this->send_response($response);
    }

    public function remove_coupon() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_sale_void_columns();
        $this->ensure_coupon_tables();
        $data = filter_input_array(INPUT_POST);
        $data = is_array($data) ? $data : array();
        $operationResponse = $this->begin_operation("remove_coupon", $data);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }
        $invoiceId = isset($data["ID"]) ? intval($data["ID"]) : 0;
        if ($invoiceId <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "INVOICE_REQUIRED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $operationId = is_array($this->activeOperation) ? intval(isset($this->activeOperation["ID"]) ? $this->activeOperation["ID"] : 0) : 0;
        $operationStore = $this->operationStore;
        try {
            $master = RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($invoiceId, $operationId, $operationStore) {
                        $masterQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1 FOR UPDATE");
                        $masterQuery->execute([$invoiceId]);
                        $lockedMaster = $masterQuery->fetch(PDO::FETCH_ASSOC);
                        if (!$lockedMaster) {
                            throw new RuntimeException("INVOICE_NOT_FOUND");
                        }
                        $status = strtoupper(trim(isset($lockedMaster["VCH_STATUS"]) ? $lockedMaster["VCH_STATUS"] : ""));
                        if (in_array($status, ["VOID", "REFUNDED", "BILLED", "PAID"], true) || floatval(isset($lockedMaster["RECEIPT_TOTAL"]) ? $lockedMaster["RECEIPT_TOTAL"] : 0) > 0) {
                            throw new RuntimeException("INVOICE_NOT_EDITABLE");
                        }

                        DbCompanyLoader::setTransactionPdo($pdo);
                        DbCompanySave::setTransactionPdo($pdo);
                        try {
                            $updated = (new DbCompanySave($this->database))
                                    ->set_table(tableName::T_INV_VOUCHER_MASTER)
                                    ->set_columns([
                                        "COUPON_ID" => 0,
                                        "COUPON_CODE" => "",
                                        "COUPON_DISCOUNT" => 0,
                                        "UPDATE_ON" => time(),
                                        "UPDATE_BY" => $this->userId
                                    ])
                                    ->update(["ID" => $invoiceId]);
                            if ($updated <= 0) {
                                throw new RuntimeException("COUPON_UPDATE_FAILED");
                            }
                            $this->summary_update_sale($invoiceId);
                            $this->summary_ledgers_sales($invoiceId);
                            $usage = $this->sync_coupon_usage_on_final_sale($invoiceId, true);
                            if (is_array($usage) && intval(isset($usage["SUCCESS"]) ? $usage["SUCCESS"] : 1) <= 0) {
                                throw new RuntimeException("COUPON_USAGE_UPDATE_FAILED");
                            }
                            $updatedMasterQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? LIMIT 1");
                            $updatedMasterQuery->execute([$invoiceId]);
                            $transactionResponse = array(
                                "SUCCESS" => $invoiceId,
                                "MASSAGE" => "TXN_SUCCESS",
                                "MESSAGE" => "TXN_SUCCESS",
                                "RS" => $updatedMasterQuery->fetch(PDO::FETCH_ASSOC)
                            );
                            if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                                $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                                if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                                    throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                                }
                            }
                            return $transactionResponse;
                        } finally {
                            DbCompanyLoader::clearTransactionPdo();
                            DbCompanySave::clearTransactionPdo();
                        }
                    });
            $response = is_array($master) ? $master : $response;
        } catch (Throwable $e) {
            error_log("RMS coupon removal transaction failed: " . $e->getMessage());
            $response["MASSAGE"] = $response["MESSAGE"] = in_array($e->getMessage(), [
                        "INVOICE_NOT_FOUND", "INVOICE_NOT_EDITABLE", "COUPON_UPDATE_FAILED", "COUPON_USAGE_UPDATE_FAILED",
                        "SALE_SUMMARY_ITEMS_NOT_FOUND", "SALE_SUMMARY_NOT_FOUND", "SALE_SUMMARY_UPDATE_FAILED",
                        "SALE_SUMMARY_TOTAL_UPDATE_FAILED", "SALE_LEDGER_MASTER_NOT_FOUND", "SALE_LEDGER_TYPE_NOT_FOUND",
                        "RMS_OPERATION_RESULT_WRITE_FAILED"
                            ], true) ? $e->getMessage() : "COUPON_REMOVE_FAILED";
        }
        $this->send_response($response);
    }

    public function void_invoice() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = $response["MASSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_sale_void_columns();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : array();
        $invoiceId = intval(isset($arr["ID"]) ? $arr["ID"] : 0);
        $uuid = isset($arr["UUID"]) ? trim($arr["UUID"]) : "";
        $pin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";
        $reason = isset($arr["VOID_REASON"]) ? trim($arr["VOID_REASON"]) : (isset($arr["CANCEL_REASON"]) ? trim($arr["CANCEL_REASON"]) : "");

        $db = new DbCompanyLoader($this->database);
        $manager = $pin === "" ? $this->admin_for_void_without_pin($db, $auth) : null;
        if ($manager) {
            $this->userId = intval($manager["ID"]);
        }
        if ($pin === "" && !$manager) {
            RmsRequestContext::begin("void_invoice", $arr);
        } else {
            $operationResponse = $this->begin_operation("void_invoice", $arr);
            if (is_array($operationResponse)) {
                $this->send_response($operationResponse);
                return;
            }
        }

        if ($invoiceId <= 0 && $uuid === "") {
            $response["MESSAGE"] = $response["MASSAGE"] = "INVALID_INVOICE";
            $this->send_response($response);
            return;
        }
        if ($reason === "") {
            $response["MESSAGE"] = $response["MASSAGE"] = "VOID_REASON_REQUIRED";
            $this->send_response($response);
            return;
        }
        if ($pin === "" && !$manager) {
            $response["MESSAGE"] = $response["MASSAGE"] = "MANAGER_PIN_REQUIRED";
            $this->send_response($response);
            return;
        }

        $rateFailure = null;
        if ($pin !== "") {
            $manager = $this->manager_for_void_pin($db, $pin, $rateFailure);
        }
        if (!$manager) {
            if ($rateFailure !== null) {
                $code = $rateFailure["ERROR_CODE"] === "PUBLIC_RATE_LIMITED" ? "MANAGER_PIN_RATE_LIMITED" : "MANAGER_PIN_RATE_LIMIT_UNAVAILABLE";
                $this->send_response(RmsResponse::failure($code, "", [
                            "RETRY_AFTER" => intval($rateFailure["RETRY_AFTER"])
                ]));
                return;
            }
            $response["MESSAGE"] = $response["MASSAGE"] = "INVALID_MANAGER_PIN";
            $this->send_response($response);
            return;
        }

        $identityFilter = "ID = ?";
        $identityParams = [$invoiceId, 1];
        if ($invoiceId > 0 && $uuid !== "") {
            $identityFilter = "ID = ? AND UUID = ?";
            $identityParams = [$invoiceId, $uuid, 1];
        } elseif ($invoiceId <= 0 && $uuid !== "") {
            $identityFilter = "UUID = ?";
            $identityParams = [$uuid, 1];
        }
        $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter($identityFilter . " AND IS_ACTIVE = ?", $identityParams)
                ->fetchRow();
        if (!$master) {
            $response["MESSAGE"] = $response["MASSAGE"] = "INVOICE_NOT_FOUND_OR_ALREADY_VOID";
            $this->send_response($response);
            return;
        }
        $masterStatus = strtoupper(trim(isset($master["VCH_STATUS"]) ? $master["VCH_STATUS"] : ""));
        if ($masterStatus === "VOID") {
            $response["MESSAGE"] = $response["MASSAGE"] = "INVOICE_ALREADY_VOID";
            $this->send_response($response);
            return;
        }
        if (in_array($masterStatus, ["REFUNDED", "PARTIALLY_REFUNDED"], true) || floatval(isset($master["RETURN_VCH_AMOUNT"]) ? $master["RETURN_VCH_AMOUNT"] : 0) > 0.01) {
            $response["MESSAGE"] = $response["MASSAGE"] = "INVOICE_HAS_REFUND";
            $this->send_response($response);
            return;
        }

        try {
            $result = $this->void_invoice_transaction($db, intval($master["ID"]), $reason, $manager);
            $response["SUCCESS"] = isset($result["SUCCESS"]) ? $result["SUCCESS"] : 0;
            $response["MESSAGE"] = $response["MASSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "VOID_FAILED";
            $response["RS"] = isset($result["RS"]) ? $result["RS"] : [];
        } catch (Throwable $e) {
            error_log("RMS invoice void failed: " . $e->getMessage());
            $response["MESSAGE"] = $response["MASSAGE"] = in_array($e->getMessage(), array(
                        "INVOICE_HAS_REFUND",
                        "RECIPE_STOCK_REVERSAL_FAILED",
                        "COUPON_USAGE_REVERSAL_FAILED",
                        "RMS_APPROVAL_WRITE_FAILED",
                        "RMS_OPERATION_RESULT_WRITE_FAILED"
                            ), true) ? $e->getMessage() : "VOID_FAILED";
        }
        $this->send_response($response);
    }

    /**
     * Full-invoice refund settlement. The original invoice remains available
     * for audit; the refund reference and amount are recorded on the source
     * master, with optional recipe-stock reversal chosen explicitly by the
     * approving manager.
     */
    public function refund_invoice() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_sale_void_columns();
        $this->ensure_coupon_tables();
        $this->ensure_recipe_stock_tables();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : [];
        $operationResponse = $this->begin_operation("refund_invoice", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }

        $invoiceId = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        $uuid = isset($arr["UUID"]) ? trim($arr["UUID"]) : "";
        $reason = isset($arr["REFUND_REASON"]) ? trim($arr["REFUND_REASON"]) : (isset($arr["VOID_REASON"]) ? trim($arr["VOID_REASON"]) : "");
        $reference = isset($arr["REFUND_REFERENCE"]) ? trim($arr["REFUND_REFERENCE"]) : "";
        $refundMode = strtoupper(trim(isset($arr["REFUND_MODE"]) ? $arr["REFUND_MODE"] : ""));
        $stockAction = strtoupper(trim(isset($arr["STOCK_ACTION"]) ? $arr["STOCK_ACTION"] : ""));
        $managerPin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";
        $requestedAmount = isset($arr["REFUND_AMOUNT"]) ? round(max(0, floatval($arr["REFUND_AMOUNT"])), 2) : 0;

        if ($invoiceId <= 0 && $uuid === "") {
            $response["MESSAGE"] = "INVALID_INVOICE";
            $this->send_response($response);
            return;
        }
        if ($reason === "") {
            $response["MESSAGE"] = "REFUND_REASON_REQUIRED";
            $this->send_response($response);
            return;
        }
        if ($reference === "") {
            $response["MESSAGE"] = "REFUND_REFERENCE_REQUIRED";
            $this->send_response($response);
            return;
        }
        if (!in_array($refundMode, ["CASH", "BANK", "UPI", "CARD", "WALLET", "OTHER"], true)) {
            $response["MESSAGE"] = "REFUND_MODE_INVALID";
            $this->send_response($response);
            return;
        }
        if (!in_array($stockAction, ["NONE", "REVERSE_RECIPE"], true)) {
            $response["MESSAGE"] = "REFUND_STOCK_ACTION_INVALID";
            $this->send_response($response);
            return;
        }
        if ($managerPin === "") {
            $response["MESSAGE"] = "MANAGER_PIN_REQUIRED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $manager = $this->manager_for_void_pin($db, $managerPin);
        if (!$manager) {
            $response["MESSAGE"] = "INVALID_MANAGER_PIN";
            $this->send_response($response);
            return;
        }

        $identityFilter = "ID = ?";
        $identityParams = [$invoiceId];
        if ($invoiceId > 0 && $uuid !== "") {
            $identityFilter = "ID = ? AND UUID = ?";
            $identityParams = [$invoiceId, $uuid];
        } elseif ($invoiceId <= 0 && $uuid !== "") {
            $identityFilter = "UUID = ?";
            $identityParams = [$uuid];
        }
        $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter($identityFilter . " AND IS_ACTIVE = 1", $identityParams)
                ->fetchRow();
        if (!$master) {
            $response["MESSAGE"] = "INVOICE_NOT_FOUND_OR_ALREADY_REFUNDED";
            $this->send_response($response);
            return;
        }

        try {
            $result = $this->refund_invoice_transaction(
                    $db, intval($master["ID"]), $reason, $reference, $refundMode, $stockAction, $requestedAmount, $manager
            );
            $response["SUCCESS"] = isset($result["SUCCESS"]) ? $result["SUCCESS"] : 0;
            $response["MESSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "REFUND_FAILED";
            $response["RS"] = isset($result["RS"]) ? $result["RS"] : [];
        } catch (Throwable $e) {
            error_log("RMS invoice refund failed: " . $e->getMessage());
            $response["MESSAGE"] = in_array($e->getMessage(), [
                        "INVOICE_NOT_FOUND_OR_ALREADY_REFUNDED",
                        "REFUND_PAYMENT_NOT_SETTLED",
                        "FULL_REFUND_REQUIRED",
                        "REFUND_STOCK_ACTION_REQUIRED",
                        "REFUND_REFERENCE_ALREADY_USED",
                        "INVALID_REFUND_STATUS",
                        "REFUND_FAILED",
                        "COUPON_USAGE_REVERSAL_FAILED",
                        "RECIPE_STOCK_REVERSAL_FAILED",
                        "RMS_APPROVAL_WRITE_FAILED",
                        "RETURN_ACCOUNTING_TRANSACTION_REQUIRED",
                        "RETURN_ACCOUNTING_POST_FAILED",
                        "RETURN_ACCOUNTING_LINES_MISSING",
                        "RETURN_ACCOUNTING_PARTY_LEDGER_MISSING",
                        "RETURN_ACCOUNTING_TOTAL_MISMATCH",
                        "RETURN_ACCOUNTING_TAX_LEDGER_MISSING",
                        "RETURN_ACCOUNTING_EXTRA_LEDGER_MISSING",
                        "RETURN_ACCOUNTING_ADJUSTMENT_LEDGER_MISSING",
                        "RETURN_ACCOUNTING_LINK_FAILED",
                        "RMS_OPERATION_RESULT_WRITE_FAILED"
                            ], true) ? $e->getMessage() : "REFUND_FAILED";
        }
        $this->send_response($response);
    }

    /**
     * Manager-approved item/quantity return. The source invoice remains
     * immutable as a financial document; the cumulative return amount and
     * partial status are recorded on the source for compatibility, while
     * line-level evidence is stored in RMS_REFUND_ITEMS.
     */
    public function return_invoice_items() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            $this->send_response($response);
            return;
        }

        $this->ensure_sale_void_columns();
        $arr = filter_input_array(INPUT_POST);
        $arr = is_array($arr) ? $arr : [];
        $operationResponse = $this->begin_operation("return_invoice_items", $arr);
        if (is_array($operationResponse)) {
            $this->send_response($operationResponse);
            return;
        }

        $invoiceId = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
        $uuid = isset($arr["UUID"]) ? trim($arr["UUID"]) : "";
        $reason = isset($arr["REFUND_REASON"]) ? trim($arr["REFUND_REASON"]) : (isset($arr["RETURN_REASON"]) ? trim($arr["RETURN_REASON"]) : "");
        $reference = isset($arr["REFUND_REFERENCE"]) ? trim($arr["REFUND_REFERENCE"]) : (isset($arr["RETURN_VOUCHER_NO"]) ? trim($arr["RETURN_VOUCHER_NO"]) : "");
        $refundMode = strtoupper(trim(isset($arr["REFUND_MODE"]) ? $arr["REFUND_MODE"] : ""));
        $stockAction = strtoupper(trim(isset($arr["STOCK_ACTION"]) ? $arr["STOCK_ACTION"] : ""));
        $managerPin = isset($arr["MANAGER_PIN"]) ? trim($arr["MANAGER_PIN"]) : "";
        $items = isset($arr["ITEMS"]) && is_array($arr["ITEMS"]) ? $arr["ITEMS"] : [];
        if (empty($items) && isset($arr["ITEMS_JSON"])) {
            $decodedItems = json_decode(strval($arr["ITEMS_JSON"]), true);
            $items = is_array($decodedItems) ? $decodedItems : [];
        }

        if ($invoiceId <= 0 && $uuid === "") {
            $response["MESSAGE"] = "INVALID_INVOICE";
            $this->send_response($response);
            return;
        }
        if ($reason === "") {
            $response["MESSAGE"] = "REFUND_REASON_REQUIRED";
            $this->send_response($response);
            return;
        }
        if ($reference === "") {
            $response["MESSAGE"] = "REFUND_REFERENCE_REQUIRED";
            $this->send_response($response);
            return;
        }
        if (!in_array($refundMode, ["CASH", "BANK", "UPI", "CARD", "WALLET", "OTHER"], true)) {
            $response["MESSAGE"] = "REFUND_MODE_INVALID";
            $this->send_response($response);
            return;
        }
        if (!in_array($stockAction, ["NONE", "REVERSE_RECIPE"], true)) {
            $response["MESSAGE"] = "REFUND_STOCK_ACTION_INVALID";
            $this->send_response($response);
            return;
        }
        if (empty($items)) {
            $response["MESSAGE"] = "RETURN_ITEMS_REQUIRED";
            $this->send_response($response);
            return;
        }
        if ($managerPin === "") {
            $response["MESSAGE"] = "MANAGER_PIN_REQUIRED";
            $this->send_response($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $manager = $this->manager_for_void_pin($db, $managerPin);
        if (!$manager) {
            $response["MESSAGE"] = "INVALID_MANAGER_PIN";
            $this->send_response($response);
            return;
        }

        $identityFilter = "ID = ?";
        $identityParams = [$invoiceId];
        if ($invoiceId > 0 && $uuid !== "") {
            $identityFilter = "ID = ? AND UUID = ?";
            $identityParams = [$invoiceId, $uuid];
        } elseif ($invoiceId <= 0 && $uuid !== "") {
            $identityFilter = "UUID = ?";
            $identityParams = [$uuid];
        }
        $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter($identityFilter . " AND IS_ACTIVE = 1", $identityParams)
                ->fetchRow();
        if (!$master) {
            $response["MESSAGE"] = "INVOICE_NOT_FOUND_OR_ALREADY_REFUNDED";
            $this->send_response($response);
            return;
        }

        try {
            $result = $this->return_invoice_items_transaction(
                    $db, intval($master["ID"]), $reason, $reference, $refundMode, $stockAction, $items, $manager
            );
            $response["SUCCESS"] = isset($result["SUCCESS"]) ? $result["SUCCESS"] : 0;
            $response["MESSAGE"] = isset($result["MESSAGE"]) ? $result["MESSAGE"] : "RETURN_FAILED";
            $response["RS"] = isset($result["RS"]) ? $result["RS"] : [];
        } catch (Throwable $e) {
            error_log("RMS item return failed: " . $e->getMessage());
            $response["MESSAGE"] = in_array($e->getMessage(), [
                        "INVOICE_NOT_FOUND_OR_ALREADY_REFUNDED",
                        "REFUND_PAYMENT_NOT_SETTLED",
                        "RETURN_ITEMS_REQUIRED",
                        "RETURN_ITEM_INVALID",
                        "RETURN_HISTORY_UNAVAILABLE",
                        "RETURN_QTY_EXCEEDED",
                        "RETURN_TOTAL_INVALID",
                        "REFUND_REFERENCE_ALREADY_USED",
                        "INVALID_REFUND_STATUS",
                        "RETURN_FAILED",
                        "RECIPE_STOCK_REVERSAL_FAILED",
                        "RMS_APPROVAL_WRITE_FAILED",
                        "RETURN_ACCOUNTING_TRANSACTION_REQUIRED",
                        "RETURN_ACCOUNTING_POST_FAILED",
                        "RETURN_ACCOUNTING_LINES_MISSING",
                        "RETURN_ACCOUNTING_PARTY_LEDGER_MISSING",
                        "RETURN_ACCOUNTING_TOTAL_MISMATCH",
                        "RETURN_ACCOUNTING_TAX_LEDGER_MISSING",
                        "RETURN_ACCOUNTING_EXTRA_LEDGER_MISSING",
                        "RETURN_ACCOUNTING_ADJUSTMENT_LEDGER_MISSING",
                        "RETURN_ACCOUNTING_LINK_FAILED",
                        "RMS_OPERATION_RESULT_WRITE_FAILED"
                            ], true) ? $e->getMessage() : "RETURN_FAILED";
        }
        $this->send_response($response);
    }

    private function return_invoice_items_transaction($db, $invoiceId, $reason, $reference, $refundMode, $stockAction, $requestedItems, $manager) {
        $userId = intval($this->userId);
        $managerId = intval(isset($manager["ID"]) ? $manager["ID"] : 0);
        $managerName = isset($manager["NAME"]) ? trim($manager["NAME"]) : "";
        $operationId = 0;
        $operationStore = null;
        if (RmsRequestContext::endpoint() === "return_invoice_items" && is_array($this->activeOperation) && intval($this->activeOperation["ID"]) > 0 && $this->operationStore instanceof RmsOperationStore) {
            $operationId = intval($this->activeOperation["ID"]);
            $operationStore = $this->operationStore;
        }
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($invoiceId, $reason, $reference, $refundMode, $stockAction, $requestedItems, $userId, $managerId, $managerName, $operationId, $operationStore) {
                    $lock = $pdo->prepare(
                            "SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE"
                    );
                    $lock->execute([intval($invoiceId)]);
                    $master = $lock->fetch(PDO::FETCH_ASSOC);
                    if (!$master) {
                        return ["SUCCESS" => 0, "MESSAGE" => "INVOICE_NOT_FOUND_OR_ALREADY_REFUNDED", "RS" => []];
                    }

                    $status = strtoupper(trim(isset($master["VCH_STATUS"]) ? $master["VCH_STATUS"] : ""));
                    if (in_array($status, ["VOID", "REFUNDED"], true)) {
                        return ["SUCCESS" => 0, "MESSAGE" => "INVOICE_NOT_FOUND_OR_ALREADY_REFUNDED", "RS" => []];
                    }
                    $sourceStatus = $status === "" ? "BILLED" : $status;
                    if (!RmsStatusCatalog::canTransition("SALE", $sourceStatus, "PARTIALLY_REFUNDED") && !RmsStatusCatalog::canTransition("SALE", $sourceStatus, "REFUNDED")) {
                        return ["SUCCESS" => 0, "MESSAGE" => "INVALID_REFUND_STATUS", "RS" => []];
                    }
                    $receiptTotal = round(max(0, floatval(isset($master["RECEIPT_TOTAL"]) ? $master["RECEIPT_TOTAL"] : 0)), 2);
                    $outstanding = round(max(0, floatval(isset($master["OUTSTANDING_BALANCE"]) ? $master["OUTSTANDING_BALANCE"] : 0)), 2);
                    if ($receiptTotal <= 0 || $outstanding > 0.01) {
                        return ["SUCCESS" => 0, "MESSAGE" => "REFUND_PAYMENT_NOT_SETTLED", "RS" => []];
                    }

                    $referenceCheck = $pdo->prepare(
                            "SELECT ID FROM " . tableName::RMS_REFUNDS . " WHERE REFUND_REFERENCE = ? AND IS_ACTIVE = 1 LIMIT 1"
                    );
                    $referenceCheck->execute([$reference]);
                    if ($referenceCheck->fetch(PDO::FETCH_ASSOC)) {
                        return ["SUCCESS" => 0, "MESSAGE" => "REFUND_REFERENCE_ALREADY_USED", "RS" => []];
                    }

                    $normalizedItems = [];
                    foreach (is_array($requestedItems) ? $requestedItems : [] as $requested) {
                        if (!is_array($requested)) {
                            return ["SUCCESS" => 0, "MESSAGE" => "RETURN_ITEM_INVALID", "RS" => []];
                        }
                        $itemId = intval(isset($requested["INVOICE_ITEM_ID"]) ? $requested["INVOICE_ITEM_ID"] : (isset($requested["ITEM_ID"]) ? $requested["ITEM_ID"] : 0));
                        $qty = round(floatval(isset($requested["RETURN_QTY"]) ? $requested["RETURN_QTY"] : (isset($requested["QTY"]) ? $requested["QTY"] : 0)), 6);
                        if ($itemId <= 0 || $qty <= 0) {
                            return ["SUCCESS" => 0, "MESSAGE" => "RETURN_ITEM_INVALID", "RS" => []];
                        }
                        if (!isset($normalizedItems[$itemId])) {
                            $normalizedItems[$itemId] = 0.0;
                        }
                        $normalizedItems[$itemId] += $qty;
                    }
                    if (empty($normalizedItems)) {
                        return ["SUCCESS" => 0, "MESSAGE" => "RETURN_ITEMS_REQUIRED", "RS" => []];
                    }
                    ksort($normalizedItems, SORT_NUMERIC);
                    $itemIds = array_keys($normalizedItems);
                    $placeholders = implode(",", array_fill(0, count($itemIds), "?"));
                    $itemLock = $pdo->prepare(
                            "SELECT * FROM " . tableName::T_INV_VOUCHER . "
                     WHERE ID IN (" . $placeholders . ") AND MASTER_ID = ? AND MODULE_TYPE = 'SALE' AND IS_ACTIVE = 1
                     ORDER BY ID ASC FOR UPDATE"
                    );
                    $itemLock->execute(array_merge($itemIds, [intval($invoiceId)]));
                    $lockedItems = $itemLock->fetchAll(PDO::FETCH_ASSOC);
                    if (!$lockedItems || count($lockedItems) !== count($itemIds)) {
                        return ["SUCCESS" => 0, "MESSAGE" => "RETURN_ITEM_INVALID", "RS" => []];
                    }

                    $returnedQuery = $pdo->prepare(
                            "SELECT ri.INVOICE_ITEM_ID, COALESCE(SUM(ri.RETURN_QTY), 0) AS RETURNED_QTY
                     FROM " . tableName::RMS_REFUND_ITEMS . " ri
                     INNER JOIN " . tableName::RMS_REFUNDS . " r ON r.ID = ri.REFUND_ID AND r.STATUS = 'COMPLETED' AND r.IS_ACTIVE = 1
                     WHERE ri.INVOICE_ID = ? AND ri.IS_ACTIVE = 1
                     GROUP BY ri.INVOICE_ITEM_ID"
                    );
                    $returnedQuery->execute([intval($invoiceId)]);
                    $returnedByItem = [];
                    foreach ($returnedQuery->fetchAll(PDO::FETCH_ASSOC) as $returnedRow) {
                        $returnedByItem[intval($returnedRow["INVOICE_ITEM_ID"])] = floatval($returnedRow["RETURNED_QTY"]);
                    }
                    if (($status === "PARTIALLY_REFUNDED" || floatval(isset($master["RETURN_VCH_AMOUNT"]) ? $master["RETURN_VCH_AMOUNT"] : 0) > 0) && empty($returnedByItem)) {
                        return ["SUCCESS" => 0, "MESSAGE" => "RETURN_HISTORY_UNAVAILABLE", "RS" => []];
                    }

                    $lineItems = [];
                    $refundAmount = 0.0;
                    foreach ($lockedItems as $item) {
                        $itemId = intval($item["ID"]);
                        $billedQty = max(0, floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : (isset($item["QNTY"]) ? $item["QNTY"] : 0)));
                        $alreadyReturned = isset($returnedByItem[$itemId]) ? floatval($returnedByItem[$itemId]) : 0.0;
                        $returnQty = round(floatval($normalizedItems[$itemId]), 6);
                        $availableQty = round($billedQty - $alreadyReturned, 6);
                        if ($billedQty <= 0 || $returnQty <= 0 || $returnQty > $availableQty + 0.000001) {
                            return ["SUCCESS" => 0, "MESSAGE" => "RETURN_QTY_EXCEEDED", "RS" => ["ITEM_ID" => $itemId, "AVAILABLE_QTY" => max(0, $availableQty)]];
                        }
                        $lineTotal = max(0, floatval(isset($item["TOTAL_AMOUNT_INCL_TAX"]) ? $item["TOTAL_AMOUNT_INCL_TAX"] : 0));
                        if ($lineTotal <= 0) {
                            $lineTotal = max(0, floatval(isset($item["TOTAL_AMOUNT"]) ? $item["TOTAL_AMOUNT"] : 0));
                        }
                        $lineTax = floatval(isset($item["TOTAL_TAX_AMOUNT"]) ? $item["TOTAL_TAX_AMOUNT"] : (isset($item["TOTAL_TAX"]) ? $item["TOTAL_TAX"] : 0));
                        $unitAmount = round($lineTotal / $billedQty, 6);
                        $taxAmount = round(($lineTax / $billedQty) * $returnQty, 6);
                        $returnAmount = round($unitAmount * $returnQty, 6);
                        $refundAmount += $returnAmount;
                        $lineItems[] = [
                            "ITEM" => $item,
                            "RETURN_QTY" => $returnQty,
                            "UNIT_AMOUNT_INCL_TAX" => $unitAmount,
                            "TAX_AMOUNT" => $taxAmount,
                            "TOTAL_AMOUNT_INCL_TAX" => $returnAmount,
                            "ALREADY_RETURNED_QTY" => $alreadyReturned,
                            "BILLED_QTY" => $billedQty
                        ];
                    }
                    $refundAmount = round($refundAmount, 2);
                    if ($refundAmount <= 0) {
                        return ["SUCCESS" => 0, "MESSAGE" => "RETURN_TOTAL_INVALID", "RS" => []];
                    }
                    $priorRefundsQuery = $pdo->prepare(
                            "SELECT COALESCE(SUM(REFUND_AMOUNT), 0) FROM " . tableName::RMS_REFUNDS . "
                     WHERE INVOICE_ID = ? AND STATUS = 'COMPLETED' AND IS_ACTIVE = 1"
                    );
                    $priorRefundsQuery->execute([intval($invoiceId)]);
                    $priorRefundTotal = max(floatval($master["RETURN_VCH_AMOUNT"]), floatval($priorRefundsQuery->fetchColumn()));
                    $newRefundTotal = round($priorRefundTotal + $refundAmount, 2);
                    if ($newRefundTotal > $receiptTotal + 0.01) {
                        return ["SUCCESS" => 0, "MESSAGE" => "RETURN_TOTAL_INVALID", "RS" => ["REMAINING_REFUND" => round(max(0, $receiptTotal - $priorRefundTotal), 2)]];
                    }
                    $isFullyRefunded = $newRefundTotal >= $receiptTotal - 0.01;
                    $recordedRefundAmount = $isFullyRefunded ? round(max(0, $receiptTotal - $priorRefundTotal), 2) : $refundAmount;
                    $finalStatus = $isFullyRefunded ? "REFUNDED" : "PARTIALLY_REFUNDED";
                    $finalReturnType = $isFullyRefunded ? "REFUND" : "PARTIAL_REFUND";

                    if ($stockAction === "REVERSE_RECIPE") {
                        foreach ($lineItems as $lineItem) {
                            $this->reverse_recipe_stock_for_sale_item_quantity(
                                    $invoiceId, intval($lineItem["ITEM"]["ID"]), floatval($lineItem["RETURN_QTY"]), floatval($lineItem["BILLED_QTY"]), floatval($lineItem["ALREADY_RETURNED_QTY"]), $pdo
                            );
                        }
                    }

                    $now = time();
                    $notes = trim(isset($master["NOTES"]) ? $master["NOTES"] : "");
                    $returnNote = ($isFullyRefunded ? "ITEM RETURN COMPLETED REFUND" : "PARTIAL RETURN") . ": mode=" . $refundMode . "; reference=" . $reference . "; amount=" . $recordedRefundAmount . "; stock_action=" . $stockAction;
                    $notes = trim($notes === "" ? $returnNote : $notes . "\n" . $returnNote);
                    $masterUpdate = $pdo->prepare(
                            "UPDATE " . tableName::T_INV_VOUCHER_MASTER . "
                     SET VCH_STATUS = ?, RETURN_VCH_TYPE = ?, RETURN_VCH_NO = ?,
                         RETURN_VCH_AMOUNT = ?, RETURN_ADJUSTED_BY = ?, RETURN_ADJUSTED_ON = ?, CANCEL_REASON = ?,
                         CANCELLED_BY = ?, CANCELLED_ON = ?, STATUS_CHANGE_ON = ?, NOTES = ?, UPDATE_ON = ?, UPDATE_BY = ?
                     WHERE ID = ? AND IS_ACTIVE = 1"
                    );
                    if (!$masterUpdate->execute([$finalStatus, $finalReturnType, $reference, $newRefundTotal, $userId, $now, trim($reason), $userId, $now, $now, $notes, $now, $userId, intval($invoiceId)]) || $masterUpdate->rowCount() <= 0) {
                        return ["SUCCESS" => 0, "MESSAGE" => "RETURN_FAILED", "RS" => []];
                    }

                    $refundInsert = $pdo->prepare(
                            "INSERT INTO " . tableName::RMS_REFUNDS . "
                     (INVOICE_ID, INVOICE_UUID, VCH_NO, REFUND_REFERENCE, REFUND_TYPE, RETURN_VOUCHER_NO,
                      REFUND_MODE, REFUND_AMOUNT, REFUND_REASON, STOCK_ACTION, STATUS, APPROVED_BY, APPROVED_ON,
                      REFUNDED_BY, REFUNDED_ON, TRACE_ID, OPERATION_UUID, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                     VALUES (?, ?, ?, ?, 'PARTIAL', ?, ?, ?, ?, ?, 'COMPLETED', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
                    );
                    if (!$refundInsert->execute([
                                intval($invoiceId), trim(isset($master["UUID"]) ? $master["UUID"] : ""), trim(isset($master["VCH_NO"]) ? $master["VCH_NO"] : ""),
                                $reference, $reference, $refundMode, $recordedRefundAmount, trim($reason), $stockAction, $managerId, $now, $userId, $now,
                                RmsRequestContext::traceId(), RmsRequestContext::operationUuid(), $now, $userId, $now, $userId
                            ])) {
                        return ["SUCCESS" => 0, "MESSAGE" => "RETURN_FAILED", "RS" => []];
                    }
                    $refundId = intval($pdo->lastInsertId());
                    if ($refundId <= 0) {
                        throw new RuntimeException("RETURN_FAILED");
                    }

                    $itemInsert = $pdo->prepare(
                            "INSERT INTO " . tableName::RMS_REFUND_ITEMS . "
                     (REFUND_ID, INVOICE_ID, INVOICE_ITEM_ID, ITEM_ID, PRICING_ID, ITEM_NAME, RETURN_QTY, UNIT,
                      UNIT_AMOUNT_INCL_TAX, TAX_AMOUNT, TOTAL_AMOUNT_INCL_TAX, STOCK_ACTION, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
                    );
                    foreach ($lineItems as $lineItem) {
                        $item = $lineItem["ITEM"];
                        if (!$itemInsert->execute([
                                    $refundId, intval($invoiceId), intval($item["ID"]), intval(isset($item["ITEM_ID"]) ? $item["ITEM_ID"] : 0),
                                    intval(isset($item["PRICING_ID"]) ? $item["PRICING_ID"] : 0), trim(isset($item["ITEM_NAME"]) ? $item["ITEM_NAME"] : ""),
                                    $lineItem["RETURN_QTY"], trim(isset($item["UNIT"]) ? $item["UNIT"] : ""), $lineItem["UNIT_AMOUNT_INCL_TAX"],
                                    $lineItem["TAX_AMOUNT"], $lineItem["TOTAL_AMOUNT_INCL_TAX"], $stockAction, $now, $userId, $now, $userId
                                ])) {
                            throw new RuntimeException("RETURN_FAILED");
                        }
                    }

                    $accounting = RmsReturnAccountingService::post(
                                    $pdo, $refundId, $invoiceId, $master, $lineItems, $recordedRefundAmount, $refundMode, $reason, $userId, $managerId
                    );

                    if ($isFullyRefunded) {
                        $couponUsage = $pdo->prepare(
                                "UPDATE " . tableName::T_COUPON_USAGE . " SET STATUS = 0 WHERE INVOICE_ID = ? AND STATUS = 1"
                        );
                        if (!$couponUsage->execute([intval($invoiceId)])) {
                            throw new RuntimeException("COUPON_USAGE_REVERSAL_FAILED");
                        }
                        $this->refresh_table_after_void($master, [], $pdo);
                    }
                    RmsStatusEvents::recordOrThrow($this->database, "SALE", $invoiceId, $status === "" ? "BILLED" : $status, $finalStatus, $reason, $pdo);
                    $approvalId = RmsApprovalStore::recordOrThrow(
                                    $this->database, "PARTIAL_RETURN", "SALE", $invoiceId, $reason, $userId, $managerId, "APPROVED", $pdo
                    );
                    $masterQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? LIMIT 1");
                    $masterQuery->execute([intval($invoiceId)]);
                    $updatedMaster = $masterQuery->fetch(PDO::FETCH_ASSOC);
                    $transactionResponse = [
                        "SUCCESS" => intval($invoiceId),
                        "MESSAGE" => "TXN_SUCCESS",
                        "RS" => [
                            "MASTER" => $updatedMaster ? $updatedMaster : [],
                            "REFUND_ID" => $refundId,
                            "REFUND_AMOUNT" => $recordedRefundAmount,
                            "REFUND_MODE" => $refundMode,
                            "REFUND_REFERENCE" => $reference,
                            "REFUND_TYPE" => "PARTIAL",
                            "STOCK_ACTION" => $stockAction,
                            "REFUND_TOTAL_TO_DATE" => $newRefundTotal,
                            "REFUND_REMAINING" => round(max(0, $receiptTotal - $newRefundTotal), 2),
                            "REFUND_APPROVED_BY" => $managerId,
                            "REFUND_APPROVED_NAME" => $managerName,
                            "APPROVAL_ID" => intval($approvalId),
                            "ACCOUNTING_VOUCHER_ID" => intval(isset($accounting["ACCOUNTING_VOUCHER_ID"]) ? $accounting["ACCOUNTING_VOUCHER_ID"] : 0),
                            "ACCOUNTING_VOUCHER_NO" => isset($accounting["ACCOUNTING_VOUCHER_NO"]) ? $accounting["ACCOUNTING_VOUCHER_NO"] : "",
                            "ITEMS" => $lineItems
                        ]
                    ];
                    if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                        $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                        if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                            throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                        }
                    }
                    return $transactionResponse;
                });
    }

    private function refund_invoice_transaction($db, $invoiceId, $reason, $reference, $refundMode, $stockAction, $requestedAmount, $manager) {
        $userId = intval($this->userId);
        $managerId = intval(isset($manager["ID"]) ? $manager["ID"] : 0);
        $managerName = isset($manager["NAME"]) ? trim($manager["NAME"]) : "";
        $operationId = 0;
        $operationStore = null;
        if (RmsRequestContext::endpoint() === "refund_invoice" && is_array($this->activeOperation) && intval($this->activeOperation["ID"]) > 0 && $this->operationStore instanceof RmsOperationStore) {
            $operationId = intval($this->activeOperation["ID"]);
            $operationStore = $this->operationStore;
        }
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($invoiceId, $reason, $reference, $refundMode, $stockAction, $requestedAmount, $userId, $managerId, $managerName, $operationId, $operationStore) {
                    $lock = $pdo->prepare(
                            "SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE"
                    );
                    $lock->execute([intval($invoiceId)]);
                    $master = $lock->fetch(PDO::FETCH_ASSOC);
                    if (!$master) {
                        return ["SUCCESS" => 0, "MESSAGE" => "INVOICE_NOT_FOUND_OR_ALREADY_REFUNDED", "RS" => []];
                    }

                    $status = strtoupper(trim(isset($master["VCH_STATUS"]) ? $master["VCH_STATUS"] : ""));
                    if (in_array($status, ["VOID", "REFUNDED"], true) || floatval(isset($master["RETURN_VCH_AMOUNT"]) ? $master["RETURN_VCH_AMOUNT"] : 0) > 0) {
                        return ["SUCCESS" => 0, "MESSAGE" => "INVOICE_NOT_FOUND_OR_ALREADY_REFUNDED", "RS" => []];
                    }
                    $sourceStatus = $status === "" ? "BILLED" : $status;
                    if (!RmsStatusCatalog::canTransition("SALE", $sourceStatus, "REFUNDED")) {
                        return ["SUCCESS" => 0, "MESSAGE" => "INVALID_REFUND_STATUS", "RS" => []];
                    }

                    $receiptTotal = round(max(0, floatval(isset($master["RECEIPT_TOTAL"]) ? $master["RECEIPT_TOTAL"] : 0)), 2);
                    $outstanding = round(max(0, floatval(isset($master["OUTSTANDING_BALANCE"]) ? $master["OUTSTANDING_BALANCE"] : 0)), 2);
                    if ($receiptTotal <= 0 || $outstanding > 0.01) {
                        return ["SUCCESS" => 0, "MESSAGE" => "REFUND_PAYMENT_NOT_SETTLED", "RS" => []];
                    }

                    $refundAmount = $requestedAmount > 0 ? $requestedAmount : $receiptTotal;
                    if (abs($refundAmount - $receiptTotal) > 0.01) {
                        return ["SUCCESS" => 0, "MESSAGE" => "FULL_REFUND_REQUIRED", "RS" => []];
                    }
                    $refundAmount = $receiptTotal;

                    $referenceCheck = $pdo->prepare(
                            "SELECT ID FROM " . tableName::RMS_REFUNDS . " WHERE REFUND_REFERENCE = ? AND IS_ACTIVE = 1 LIMIT 1"
                    );
                    $referenceCheck->execute([$reference]);
                    if ($referenceCheck->fetch(PDO::FETCH_ASSOC)) {
                        return ["SUCCESS" => 0, "MESSAGE" => "REFUND_REFERENCE_ALREADY_USED", "RS" => []];
                    }

                    if ($stockAction === "REVERSE_RECIPE") {
                        $this->reverse_recipe_stock_for_sale($invoiceId, $pdo);
                    }

                    $now = time();
                    $notes = trim(isset($master["NOTES"]) ? $master["NOTES"] : "");
                    $refundNote = "REFUNDED: mode=" . $refundMode . "; reference=" . $reference . "; stock_action=" . $stockAction;
                    $notes = trim($notes === "" ? $refundNote : $notes . "\n" . $refundNote);
                    $update = $pdo->prepare(
                            "UPDATE " . tableName::T_INV_VOUCHER_MASTER . "
                     SET VCH_STATUS = ?, RETURN_VCH_TYPE = ?, RETURN_VCH_NO = ?, RETURN_VCH_AMOUNT = ?,
                         RETURN_ADJUSTED_BY = ?, RETURN_ADJUSTED_ON = ?, CANCEL_REASON = ?, CANCELLED_BY = ?,
                         CANCELLED_ON = ?, STATUS_CHANGE_ON = ?, NOTES = ?, UPDATE_ON = ?, UPDATE_BY = ?
                     WHERE ID = ? AND IS_ACTIVE = 1"
                    );
                    if (!$update->execute([
                                "REFUNDED", "REFUND", $reference, $refundAmount, $userId, $now, trim($reason), $userId,
                                $now, $now, $notes, $now, $userId, intval($invoiceId)
                            ]) || $update->rowCount() <= 0) {
                        return ["SUCCESS" => 0, "MESSAGE" => "REFUND_FAILED", "RS" => []];
                    }

                    $refundInsert = $pdo->prepare(
                            "INSERT INTO " . tableName::RMS_REFUNDS . "
                     (INVOICE_ID, INVOICE_UUID, VCH_NO, REFUND_REFERENCE, REFUND_TYPE, RETURN_VOUCHER_NO, REFUND_MODE, REFUND_AMOUNT,
                      REFUND_REASON, STOCK_ACTION, STATUS, APPROVED_BY, APPROVED_ON, REFUNDED_BY,
                      REFUNDED_ON, TRACE_ID, OPERATION_UUID, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
                    );
                    if (!$refundInsert->execute([
                                intval($invoiceId),
                                trim(isset($master["UUID"]) ? $master["UUID"] : ""),
                                trim(isset($master["VCH_NO"]) ? $master["VCH_NO"] : ""),
                                $reference,
                                "FULL",
                                $reference,
                                $refundMode,
                                $refundAmount,
                                trim($reason),
                                $stockAction,
                                "COMPLETED",
                                $managerId,
                                $now,
                                $userId,
                                $now,
                                RmsRequestContext::traceId(),
                                RmsRequestContext::operationUuid(),
                                $now,
                                $userId,
                                $now,
                                $userId
                            ])) {
                        return ["SUCCESS" => 0, "MESSAGE" => "REFUND_FAILED", "RS" => []];
                    }
                    $refundId = intval($pdo->lastInsertId());
                    if ($refundId <= 0) {
                        throw new RuntimeException("REFUND_FAILED");
                    }

                    $accounting = RmsReturnAccountingService::post(
                                    $pdo, $refundId, $invoiceId, $master, [], $refundAmount, $refundMode, $reason, $userId, $managerId
                    );

                    $couponUsage = $pdo->prepare(
                            "UPDATE " . tableName::T_COUPON_USAGE . " SET STATUS = 0 WHERE INVOICE_ID = ? AND STATUS = 1"
                    );
                    if (!$couponUsage->execute([intval($invoiceId)])) {
                        throw new RuntimeException("COUPON_USAGE_REVERSAL_FAILED");
                    }

                    $this->refresh_table_after_void($master, [], $pdo);
                    RmsStatusEvents::recordOrThrow($this->database, "SALE", $invoiceId, $status === "" ? "PAID" : $status, "REFUNDED", $reason, $pdo);
                    $approvalId = RmsApprovalStore::recordOrThrow(
                                    $this->database, "REFUND_INVOICE", "SALE", $invoiceId, $reason, $userId, $managerId, "APPROVED", $pdo
                    );

                    $masterQuery = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? LIMIT 1");
                    $masterQuery->execute([intval($invoiceId)]);
                    $updatedMaster = $masterQuery->fetch(PDO::FETCH_ASSOC);
                    if (!$updatedMaster) {
                        return ["SUCCESS" => 0, "MESSAGE" => "REFUND_FAILED", "RS" => []];
                    }
                    $transactionResponse = [
                        "SUCCESS" => intval($invoiceId),
                        "MESSAGE" => "TXN_SUCCESS",
                        "RS" => [
                            "MASTER" => $updatedMaster,
                            "REFUND_AMOUNT" => $refundAmount,
                            "REFUND_ID" => $refundId,
                            "REFUND_MODE" => $refundMode,
                            "REFUND_REFERENCE" => $reference,
                            "STOCK_ACTION" => $stockAction,
                            "REFUND_APPROVED_BY" => $managerId,
                            "REFUND_APPROVED_NAME" => $managerName,
                            "COUPON_USAGE_REVERSED" => intval($couponUsage->rowCount()),
                            "APPROVAL_ID" => intval($approvalId),
                            "ACCOUNTING_VOUCHER_ID" => intval(isset($accounting["ACCOUNTING_VOUCHER_ID"]) ? $accounting["ACCOUNTING_VOUCHER_ID"] : 0),
                            "ACCOUNTING_VOUCHER_NO" => isset($accounting["ACCOUNTING_VOUCHER_NO"]) ? $accounting["ACCOUNTING_VOUCHER_NO"] : ""
                        ]
                    ];
                    if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                        $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                        if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                            throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                        }
                    }
                    return $transactionResponse;
                });
    }

    private function void_invoice_transaction($db, $invoiceId, $reason, $manager) {
        $this->ensure_recipe_stock_tables();
        $this->ensure_coupon_tables();
        $userId = intval($this->userId);
        $managerId = intval(isset($manager["ID"]) ? $manager["ID"] : 0);
        $managerName = isset($manager["NAME"]) ? trim($manager["NAME"]) : "";
        $operationId = 0;
        $operationStore = null;
        if (RmsRequestContext::endpoint() === "void_invoice" && is_array($this->activeOperation) && intval($this->activeOperation["ID"]) > 0 && $this->operationStore instanceof RmsOperationStore) {
            $operationId = intval($this->activeOperation["ID"]);
            $operationStore = $this->operationStore;
        }
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($invoiceId, $reason, $userId, $managerId, $managerName, $operationId, $operationStore) {
                    $lock = $pdo->prepare(
                            "SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE"
                    );
                    $lock->execute([intval($invoiceId)]);
                    $master = $lock->fetch(PDO::FETCH_ASSOC);
                    if (!$master) {
                        return ["SUCCESS" => 0, "MESSAGE" => "INVOICE_NOT_FOUND_OR_ALREADY_VOID", "RS" => []];
                    }
                    $oldStatus = strtoupper(trim(isset($master["VCH_STATUS"]) ? $master["VCH_STATUS"] : ""));
                    if ($oldStatus === "VOID") {
                        return ["SUCCESS" => 0, "MESSAGE" => "INVOICE_ALREADY_VOID", "RS" => []];
                    }
                    if (in_array($oldStatus, ["REFUNDED", "PARTIALLY_REFUNDED"], true) || floatval(isset($master["RETURN_VCH_AMOUNT"]) ? $master["RETURN_VCH_AMOUNT"] : 0) > 0.01) {
                        return ["SUCCESS" => 0, "MESSAGE" => "INVOICE_HAS_REFUND", "RS" => []];
                    }

                    $this->reverse_recipe_stock_for_sale($invoiceId, $pdo);

                    $now = time();
                    $update = $pdo->prepare(
                            "UPDATE " . tableName::T_INV_VOUCHER_MASTER . "
                     SET VCH_STATUS = ?, CANCEL_REASON = ?, CANCELLED_BY = ?, CANCELLED_ON = ?, VOID_APPROVED_BY = ?,
                         VOID_APPROVED_NAME = ?, STATUS_CHANGE_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?, IS_ACTIVE = 0
                     WHERE ID = ? AND IS_ACTIVE = 1"
                    );
                    $update->execute([
                        "VOID", trim($reason), $userId, $now, $managerId, $managerName,
                        $now, $now, $userId, intval($invoiceId)
                    ]);
                    if ($update->rowCount() <= 0) {
                        return ["SUCCESS" => 0, "MESSAGE" => "VOID_FAILED", "RS" => []];
                    }

                    $items = $pdo->prepare(
                            "UPDATE " . tableName::T_INV_VOUCHER . "
                     SET IS_ACTIVE = 0, UPDATE_ON = ?, UPDATE_BY = ?
                     WHERE MASTER_ID = ? AND IS_ACTIVE = 1"
                    );
                    if (!$items->execute([$now, $userId, intval($invoiceId)])) {
                        return ["SUCCESS" => 0, "MESSAGE" => "VOID_FAILED", "RS" => []];
                    }

                    $couponUsage = $pdo->prepare(
                            "UPDATE " . tableName::T_COUPON_USAGE . "
                     SET STATUS = 0
                     WHERE INVOICE_ID = ? AND STATUS = 1"
                    );
                    if (!$couponUsage->execute([intval($invoiceId)])) {
                        throw new RuntimeException("COUPON_USAGE_REVERSAL_FAILED");
                    }

                    $restoredKotIds = $this->restore_kot_orders_for_void($master, $pdo);
                    $this->refresh_table_after_void($master, $restoredKotIds, $pdo);
                    RmsStatusEvents::recordOrThrow($this->database, "SALE", $invoiceId, $oldStatus, "VOID", $reason, $pdo);
                    $approvalId = RmsApprovalStore::recordOrThrow(
                                    $this->database, "VOID_INVOICE", "SALE", $invoiceId, $reason, $userId, $managerId, "APPROVED", $pdo
                    );

                    $transactionResponse = [
                        "SUCCESS" => intval($invoiceId),
                        "MESSAGE" => "TXN_SUCCESS",
                        "RS" => [
                            "INVOICE_ID" => intval($invoiceId),
                            "VOID_APPROVED_BY" => $managerId,
                            "VOID_APPROVED_NAME" => $managerName,
                            "RESTORED_KOT_IDS" => $restoredKotIds,
                            "COUPON_USAGE_REVERSED" => intval($couponUsage->rowCount()),
                            "APPROVAL_ID" => intval($approvalId)
                        ]
                    ];
                    if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                        $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                        if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                            throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                        }
                    }
                    return $transactionResponse;
                });
    }

    private function ensure_sale_void_columns() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function ensure_recipe_stock_tables() {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
    }

    private function recipe_available_qty($row) {
        if (!$row) {
            return 0;
        }
        if (isset($row["AVAILABLE_STOCK"])) {
            return floatval($row["AVAILABLE_STOCK"]);
        }
        return max(0, floatval(isset($row["CLOSING_STOCK"]) ? $row["CLOSING_STOCK"] : 0) - floatval(isset($row["QC_HOLD_STOCK"]) ? $row["QC_HOLD_STOCK"] : 0));
    }

    private function recipe_stock_row($pdo, $pricingId, $godownId = 0, $forUpdate = false) {
        $sql = "SELECT * FROM " . tableName::V_INVENTORY_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([intval($pricingId)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && intval($godownId) > 0) {
            $sql = "SELECT * FROM " . tableName::V_INVENTORY_MASTER . " WHERE INV_ID = ? AND GODOWN_ID = ? AND IS_ACTIVE = 1 LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([intval($row["INV_ID"]), intval($godownId)]);
            $godownRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($godownRow) {
                $row = $godownRow;
            }
        }
        if ($row && $forUpdate) {
            $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $stmt->execute([intval($row["ID"])]);
            $stock = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($stock) {
                $row = array_merge($row, $stock);
            }
        }
        return $row ? $row : null;
    }

    private function active_recipe_for_sale_pricing($pricingId, $skipSchema = false) {
        if (!$skipSchema) {
            $this->ensure_recipe_stock_tables();
        }
        $db = new DbCompanyLoader($this->database);
        $today = strtotime(date("Y-m-d"));
        return $db->select([" * "], tableName::T_PRODUCTION_BOM_MASTER)
                        ->where(["FINISHED_PRICING_ID" => intval($pricingId), "STATUS" => "ACTIVE", "IS_CURRENT" => 1, "IS_ACTIVE" => 1])
                        ->filter(" (EFFECTIVE_FROM <= ? OR EFFECTIVE_FROM = 0) AND (EFFECTIVE_TO >= ? OR EFFECTIVE_TO = 0) ", [$today, $today])
                        ->order("VERSION_NO", "DESC")
                        ->fetchRow();
    }

    private function recipe_requirements_for_sale_items($saleItems, $skipSchema = false) {
        $saleItems = is_array($saleItems) ? $saleItems : [];
        $db = new DbCompanyLoader($this->database);
        $requirements = [];
        foreach ($saleItems as $saleItem) {
            if (!is_array($saleItem)) {
                continue;
            }
            $pricingId = intval(isset($saleItem["PRICING_ID"]) ? $saleItem["PRICING_ID"] : 0);
            $saleQty = floatval(isset($saleItem["QNTY_BILLED"]) ? $saleItem["QNTY_BILLED"] : (isset($saleItem["QNTY"]) ? $saleItem["QNTY"] : 0));
            if ($pricingId <= 0 || $saleQty <= 0) {
                continue;
            }
            $recipe = $this->active_recipe_for_sale_pricing($pricingId, $skipSchema);
            if (!$recipe) {
                continue;
            }
            $recipeItems = $db->select([" * "], tableName::T_PRODUCTION_BOM_ITEMS)
                    ->where(["BOM_ID" => intval($recipe["ID"]), "IS_ACTIVE" => 1])
                    ->order("SL_NO", "ASC")
                    ->fetchAll();
            $scale = $saleQty / max(floatval($recipe["STANDARD_QNTY"]), 0.000001);
            foreach ($recipeItems as $recipeItem) {
                $required = round(floatval($recipeItem["TOTAL_REQUIRED_QNTY"]) * $scale, 6);
                if ($required <= 0 || intval($recipeItem["RAW_PRICING_ID"]) <= 0) {
                    continue;
                }
                $requirements[] = [
                    "SALE_ITEM_ID" => intval(isset($saleItem["ID"]) ? $saleItem["ID"] : 0),
                    "FINISHED_ITEM_ID" => intval(isset($saleItem["ITEM_ID"]) ? $saleItem["ITEM_ID"] : $recipe["FINISHED_ITEM_ID"]),
                    "FINISHED_PRICING_ID" => $pricingId,
                    "FINISHED_ITEM_NAME" => isset($saleItem["ITEM_NAME"]) && trim($saleItem["ITEM_NAME"]) !== "" ? $saleItem["ITEM_NAME"] : $recipe["FINISHED_ITEM_NAME"],
                    "RAW_ITEM_ID" => intval($recipeItem["RAW_ITEM_ID"]),
                    "RAW_PRICING_ID" => intval($recipeItem["RAW_PRICING_ID"]),
                    "RAW_ITEM_NAME" => $recipeItem["RAW_ITEM_NAME"],
                    "QNTY" => $required,
                    "UNIT" => $recipeItem["RAW_UNIT"],
                    "GODOWN_ID" => intval($recipeItem["GODOWN_ID"])
                ];
            }
        }
        return $requirements;
    }

    private function grouped_recipe_requirements($requirements) {
        $grouped = [];
        foreach ($requirements as $requirement) {
            $key = intval($requirement["RAW_PRICING_ID"]) . ":" . intval($requirement["GODOWN_ID"]);
            if (!isset($grouped[$key])) {
                $grouped[$key] = $requirement;
                $grouped[$key]["QNTY"] = 0;
                $grouped[$key]["FINISHED_ITEM_NAME"] = "";
            }
            $grouped[$key]["QNTY"] += floatval($requirement["QNTY"]);
            $finishedName = trim($requirement["FINISHED_ITEM_NAME"]);
            if ($finishedName !== "" && strpos("," . $grouped[$key]["FINISHED_ITEM_NAME"] . ",", "," . $finishedName . ",") === false) {
                $grouped[$key]["FINISHED_ITEM_NAME"] = trim($grouped[$key]["FINISHED_ITEM_NAME"] . ", " . $finishedName, ", ");
            }
        }
        return array_values($grouped);
    }

    private function validate_recipe_stock_sale_items($saleItems, $skipSchema = false) {
        if (!$skipSchema) {
            $this->ensure_recipe_stock_tables();
        }
        $requirements = $this->grouped_recipe_requirements($this->recipe_requirements_for_sale_items($saleItems, $skipSchema));
        if (empty($requirements)) {
            return ["OK" => true, "ITEMS" => []];
        }
        $pdo = new DbCompanyLoader($this->database);
        $shortages = [];
        foreach ($requirements as $requirement) {
            $stock = $this->recipe_stock_row($pdo, intval($requirement["RAW_PRICING_ID"]), intval($requirement["GODOWN_ID"]));
            $available = $this->recipe_available_qty($stock);
            $required = round(floatval($requirement["QNTY"]), 6);
            if (!$stock || $available < $required) {
                $shortages[] = [
                    "RAW_PRICING_ID" => intval($requirement["RAW_PRICING_ID"]),
                    "RAW_ITEM_ID" => intval($requirement["RAW_ITEM_ID"]),
                    "RAW_ITEM_NAME" => $requirement["RAW_ITEM_NAME"],
                    "REQUIRED_QNTY" => $required,
                    "AVAILABLE_QNTY" => round($available, 6),
                    "SHORTAGE_QNTY" => round($required - $available, 6),
                    "UNIT" => $requirement["UNIT"],
                    "GODOWN_ID" => intval($requirement["GODOWN_ID"]),
                    "FINISHED_ITEM_NAME" => $requirement["FINISHED_ITEM_NAME"]
                ];
            }
        }
        return ["OK" => count($shortages) === 0, "ITEMS" => $shortages];
    }

    private function deduct_recipe_stock_for_sale($saleMasterId, $transactionPdo = null) {
        $saleMasterId = intval($saleMasterId);
        if ($saleMasterId <= 0) {
            return ["OK" => false, "ITEMS" => []];
        }
        if (!($transactionPdo instanceof PDO)) {
            $this->ensure_recipe_stock_tables();
            $transactionPdo = (new DbCompanyLoader($this->database))->pdo();
        }
        $postedQuery = $transactionPdo->prepare(
                "SELECT ID FROM " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . "
                 WHERE SALE_MASTER_ID = ? AND DIRECTION = 'OUT' AND IS_ACTIVE = 1
                 LIMIT 1 FOR UPDATE"
        );
        $postedQuery->execute([$saleMasterId]);
        $posted = $postedQuery->fetch(PDO::FETCH_ASSOC);
        if ($posted) {
            return ["OK" => true, "ITEMS" => []];
        }
        $saleItemsQuery = $transactionPdo->prepare(
                "SELECT * FROM " . tableName::T_INV_VOUCHER . " WHERE MASTER_ID = ? AND IS_ACTIVE = 1"
        );
        $saleItemsQuery->execute([$saleMasterId]);
        $saleItems = $saleItemsQuery->fetchAll(PDO::FETCH_ASSOC);
        $validation = $this->validate_recipe_stock_sale_items($saleItems, true);
        if (!$validation["OK"]) {
            return $validation;
        }
        $requirements = $this->grouped_recipe_requirements($this->recipe_requirements_for_sale_items($saleItems, true));
        if (empty($requirements)) {
            return ["OK" => true, "ITEMS" => []];
        }
        $pdo = $transactionPdo;
        foreach ($requirements as $requirement) {
            $stock = $this->recipe_stock_row($pdo, intval($requirement["RAW_PRICING_ID"]), intval($requirement["GODOWN_ID"]), true);
            if (!$stock) {
                return ["OK" => false, "ITEMS" => [$requirement]];
            }
            $qty = round(floatval($requirement["QNTY"]), 6);
            $available = $this->recipe_available_qty($stock);
            if ($available < $qty) {
                $requirement["AVAILABLE_QNTY"] = round($available, 6);
                $requirement["SHORTAGE_QNTY"] = round($qty - $available, 6);
                return ["OK" => false, "ITEMS" => [$requirement]];
            }
            $cost = floatval(isset($stock["COST_WITHOUT_TAX_SU"]) ? $stock["COST_WITHOUT_TAX_SU"] : 0);
            $outward = floatval(isset($stock["OUTWARD_STOCK"]) ? $stock["OUTWARD_STOCK"] : 0) + $qty;
            $closing = floatval(isset($stock["CLOSING_STOCK"]) ? $stock["CLOSING_STOCK"] : 0) - $qty;
            $stmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . "
                    SET OUTWARD_STOCK = ?, OUTWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, UPDATE_ON = ?, UPDATE_BY = ?
                    WHERE ID = ?");
            if (!$stmt->execute([$outward, $outward * $cost, $closing, $closing * $cost, time(), $this->userId, intval($stock["ID"])]) || $stmt->rowCount() <= 0) {
                throw new RuntimeException("RECIPE_STOCK_DEDUCTION_FAILED");
            }

            $movement = [
                "SALE_MASTER_ID" => $saleMasterId,
                "SALE_ITEM_ID" => intval($requirement["SALE_ITEM_ID"]),
                "FINISHED_ITEM_ID" => intval($requirement["FINISHED_ITEM_ID"]),
                "FINISHED_PRICING_ID" => intval($requirement["FINISHED_PRICING_ID"]),
                "FINISHED_ITEM_NAME" => $requirement["FINISHED_ITEM_NAME"],
                "RAW_ITEM_ID" => intval($requirement["RAW_ITEM_ID"]),
                "RAW_PRICING_ID" => intval($requirement["RAW_PRICING_ID"]),
                "RAW_ITEM_NAME" => $requirement["RAW_ITEM_NAME"],
                "QNTY" => $qty,
                "UNIT" => $requirement["UNIT"],
                "GODOWN_ID" => intval($requirement["GODOWN_ID"]),
                "STOCK_PRICE_ID" => intval($stock["ID"]),
                "RATE" => $cost,
                "AMOUNT" => round($qty * $cost, 6),
                "DIRECTION" => "OUT",
                "IS_REVERSED" => 0,
                "CREATE_ON" => time(),
                "CREATE_BY" => $this->userId,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            ];
            $movementInsert = $pdo->prepare(
                    "INSERT INTO " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . "
                     (SALE_MASTER_ID, SALE_ITEM_ID, FINISHED_ITEM_ID, FINISHED_PRICING_ID, FINISHED_ITEM_NAME,
                      RAW_ITEM_ID, RAW_PRICING_ID, RAW_ITEM_NAME, QNTY, UNIT, GODOWN_ID, STOCK_PRICE_ID,
                      RATE, AMOUNT, DIRECTION, IS_REVERSED, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$movementInsert->execute([
                        $movement["SALE_MASTER_ID"], $movement["SALE_ITEM_ID"], $movement["FINISHED_ITEM_ID"],
                        $movement["FINISHED_PRICING_ID"], $movement["FINISHED_ITEM_NAME"], $movement["RAW_ITEM_ID"],
                        $movement["RAW_PRICING_ID"], $movement["RAW_ITEM_NAME"], $movement["QNTY"], $movement["UNIT"],
                        $movement["GODOWN_ID"], $movement["STOCK_PRICE_ID"], $movement["RATE"], $movement["AMOUNT"],
                        $movement["DIRECTION"], $movement["IS_REVERSED"], $movement["CREATE_ON"], $movement["CREATE_BY"],
                        $movement["UPDATE_ON"], $movement["UPDATE_BY"], $movement["IS_ACTIVE"]
                    ])) {
                throw new RuntimeException("RECIPE_STOCK_DEDUCTION_FAILED");
            }
        }
        return ["OK" => true, "ITEMS" => []];
    }

    private function reverse_recipe_stock_for_sale_item_quantity($saleMasterId, $saleItemId, $returnQty, $soldQty, $alreadyReturnedQty, $transactionPdo) {
        $saleMasterId = intval($saleMasterId);
        $saleItemId = intval($saleItemId);
        $returnQty = round(floatval($returnQty), 6);
        $remainingSaleQty = round(floatval($soldQty) - floatval($alreadyReturnedQty), 6);
        if ($saleMasterId <= 0 || $saleItemId <= 0 || $returnQty <= 0 || $remainingSaleQty <= 0) {
            throw new RuntimeException("RECIPE_STOCK_REVERSAL_FAILED");
        }
        $ratio = min(1, max(0, $returnQty / $remainingSaleQty));
        $movementQuery = $transactionPdo->prepare(
                "SELECT * FROM " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . "
                 WHERE SALE_MASTER_ID = ? AND SALE_ITEM_ID = ? AND DIRECTION = 'OUT' AND IS_REVERSED = 0 AND IS_ACTIVE = 1
                 ORDER BY STOCK_PRICE_ID ASC, ID ASC FOR UPDATE"
        );
        $movementQuery->execute([$saleMasterId, $saleItemId]);
        $movements = $movementQuery->fetchAll(PDO::FETCH_ASSOC);
        foreach ($movements as $movement) {
            $movementQty = round(max(0, floatval($movement["QNTY"])), 6);
            $reverseQty = round($movementQty * $ratio, 6);
            if ($reverseQty <= 0) {
                continue;
            }
            $stockQuery = $transactionPdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $stockQuery->execute([intval($movement["STOCK_PRICE_ID"])]);
            $stock = $stockQuery->fetch(PDO::FETCH_ASSOC);
            if (!$stock) {
                throw new RuntimeException("RECIPE_STOCK_REVERSAL_FAILED");
            }
            $cost = floatval(isset($stock["COST_WITHOUT_TAX_SU"]) ? $stock["COST_WITHOUT_TAX_SU"] : 0);
            $outward = max(0, floatval($stock["OUTWARD_STOCK"]) - $reverseQty);
            $closing = floatval($stock["CLOSING_STOCK"]) + $reverseQty;
            $stockUpdate = $transactionPdo->prepare(
                    "UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . "
                     SET OUTWARD_STOCK = ?, OUTWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, UPDATE_ON = ?, UPDATE_BY = ?
                     WHERE ID = ? AND IS_ACTIVE = 1"
            );
            if (!$stockUpdate->execute([$outward, $outward * $cost, $closing, $closing * $cost, time(), $this->userId, intval($stock["ID"])]) || $stockUpdate->rowCount() <= 0) {
                throw new RuntimeException("RECIPE_STOCK_REVERSAL_FAILED");
            }

            $remainingMovementQty = round(max(0, $movementQty - $reverseQty), 6);
            $rate = floatval(isset($movement["RATE"]) ? $movement["RATE"] : 0);
            if ($rate <= 0) {
                $rate = $cost;
            }
            $movementUpdate = $transactionPdo->prepare(
                    "UPDATE " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . "
                     SET QNTY = ?, AMOUNT = ?, IS_REVERSED = ?, REVERSED_ON = ?, REVERSED_BY = ?, UPDATE_ON = ?, UPDATE_BY = ?
                     WHERE ID = ? AND DIRECTION = 'OUT' AND IS_REVERSED = 0 AND IS_ACTIVE = 1"
            );
            if (!$movementUpdate->execute([
                        $remainingMovementQty,
                        round($remainingMovementQty * $rate, 6),
                        $remainingMovementQty <= 0.000001 ? 1 : 0,
                        $remainingMovementQty <= 0.000001 ? time() : 0,
                        $remainingMovementQty <= 0.000001 ? $this->userId : 0,
                        time(),
                        $this->userId,
                        intval($movement["ID"])
                    ]) || $movementUpdate->rowCount() <= 0) {
                throw new RuntimeException("RECIPE_STOCK_REVERSAL_FAILED");
            }

            $now = time();
            $movementInsert = $transactionPdo->prepare(
                    "INSERT INTO " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . "
                     (SALE_MASTER_ID, SALE_ITEM_ID, FINISHED_ITEM_ID, FINISHED_PRICING_ID, FINISHED_ITEM_NAME,
                      RAW_ITEM_ID, RAW_PRICING_ID, RAW_ITEM_NAME, QNTY, UNIT, GODOWN_ID, STOCK_PRICE_ID,
                      RATE, AMOUNT, DIRECTION, IS_REVERSED, REVERSED_ON, REVERSED_BY, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'IN', 0, 0, 0, ?, ?, ?, ?, 1)"
            );
            if (!$movementInsert->execute([
                        $saleMasterId,
                        $saleItemId,
                        intval(isset($movement["FINISHED_ITEM_ID"]) ? $movement["FINISHED_ITEM_ID"] : 0),
                        intval(isset($movement["FINISHED_PRICING_ID"]) ? $movement["FINISHED_PRICING_ID"] : 0),
                        isset($movement["FINISHED_ITEM_NAME"]) ? $movement["FINISHED_ITEM_NAME"] : "",
                        intval(isset($movement["RAW_ITEM_ID"]) ? $movement["RAW_ITEM_ID"] : 0),
                        intval(isset($movement["RAW_PRICING_ID"]) ? $movement["RAW_PRICING_ID"] : 0),
                        isset($movement["RAW_ITEM_NAME"]) ? $movement["RAW_ITEM_NAME"] : "",
                        $reverseQty,
                        isset($movement["UNIT"]) ? $movement["UNIT"] : "",
                        intval(isset($movement["GODOWN_ID"]) ? $movement["GODOWN_ID"] : 0),
                        intval(isset($movement["STOCK_PRICE_ID"]) ? $movement["STOCK_PRICE_ID"] : 0),
                        $rate,
                        round($reverseQty * $rate, 6),
                        $now,
                        $this->userId,
                        $now,
                        $this->userId
                    ])) {
                throw new RuntimeException("RECIPE_STOCK_REVERSAL_FAILED");
            }
        }
    }

    private function reverse_recipe_stock_for_sale($saleMasterId, $transactionPdo = null) {
        $saleMasterId = intval($saleMasterId);
        if ($saleMasterId <= 0) {
            return;
        }
        if (!($transactionPdo instanceof PDO)) {
            $this->ensure_recipe_stock_tables();
            $transactionPdo = (new DbCompanyLoader($this->database))->pdo();
        }
        $movementQuery = $transactionPdo->prepare(
                "SELECT * FROM " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . "
                 WHERE SALE_MASTER_ID = ? AND DIRECTION = 'OUT' AND IS_REVERSED = 0 AND IS_ACTIVE = 1
                 ORDER BY STOCK_PRICE_ID ASC, ID ASC FOR UPDATE"
        );
        $movementQuery->execute([$saleMasterId]);
        $movements = $movementQuery->fetchAll(PDO::FETCH_ASSOC);
        if (empty($movements)) {
            return;
        }
        foreach ($movements as $movement) {
            $stmt = $transactionPdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $stmt->execute([intval($movement["STOCK_PRICE_ID"])]);
            $stock = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$stock) {
                throw new RuntimeException("RECIPE_STOCK_REVERSAL_FAILED");
            }
            $qty = round(floatval($movement["QNTY"]), 6);
            $cost = floatval(isset($stock["COST_WITHOUT_TAX_SU"]) ? $stock["COST_WITHOUT_TAX_SU"] : 0);
            $outward = max(0, floatval(isset($stock["OUTWARD_STOCK"]) ? $stock["OUTWARD_STOCK"] : 0) - $qty);
            $closing = floatval(isset($stock["CLOSING_STOCK"]) ? $stock["CLOSING_STOCK"] : 0) + $qty;
            $update = $transactionPdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . "
                    SET OUTWARD_STOCK = ?, OUTWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, UPDATE_ON = ?, UPDATE_BY = ?
                    WHERE ID = ? AND IS_ACTIVE = 1");
            $update->execute([$outward, $outward * $cost, $closing, $closing * $cost, time(), $this->userId, intval($stock["ID"])]);
            if ($update->rowCount() <= 0) {
                throw new RuntimeException("RECIPE_STOCK_REVERSAL_FAILED");
            }

            $movementUpdate = $transactionPdo->prepare(
                    "UPDATE " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . "
                     SET IS_REVERSED = 1, REVERSED_ON = ?, REVERSED_BY = ?, UPDATE_ON = ?, UPDATE_BY = ?
                     WHERE ID = ? AND IS_REVERSED = 0 AND IS_ACTIVE = 1"
            );
            $movementUpdate->execute([time(), $this->userId, time(), $this->userId, intval($movement["ID"])]);
            if ($movementUpdate->rowCount() <= 0) {
                throw new RuntimeException("RECIPE_STOCK_REVERSAL_FAILED");
            }
        }
    }

    private function sanitize_tip_payment_mode($mode) {
        $mode = strtoupper(trim($mode));
        return in_array($mode, ["CASH", "BANK", "UPI", "CARD", "WALLET", "OTHER"], true) ? $mode : "CASH";
    }

    private function admin_for_void_without_pin($db, $auth) {
        if (strtoupper(trim(strval($auth->getChannel()))) !== "WEB"
                || (session_status() !== PHP_SESSION_ACTIVE && !isset($_COOKIE[session_name()]))) {
            return null;
        }

        Session::init();
        // These getters read the server session without OpenAuth's fallback.
        $user = Session::getString(Session::USER_DETAIL);
        $company = Session::getString(Session::COMPANY_DETAIL);
        $appUserId = intval(isset($user["APP_USER_ID"]) ? $user["APP_USER_ID"] : 0);
        $contactId = intval(isset($user["ID"]) ? $user["ID"] : 0);
        $companyId = intval(isset($company["ID"]) ? $company["ID"] : 0);
        if ($appUserId <= 0 || $contactId <= 0 || $companyId <= 0
                || $companyId !== intval($auth->getId())
                || intval($this->userId) !== $appUserId
                || strtoupper(trim(strval(isset($user["ACCESS"]) ? $user["ACCESS"] : ""))) !== "ADMIN") {
            return null;
        }

        $validSession = Session::is_login();
        // Session login reads the auth file and changes OpenAuth's static context.
        if (!$auth->authCompany() || !$validSession) {
            return null;
        }

        return $db->select(["ID", "NAME", "ACCESS"], tableName::T_USERS)
                ->where(["ID" => $appUserId, "CONTACT_ID" => $contactId, "ACCESS" => "ADMIN", "IS_ACTIVE" => 1])
                ->fetchRow();
    }

    private function manager_for_void_pin($db, $pin, &$rateFailure = null) {
        $pin = trim($pin);
        if ($pin === "") {
            return NULL;
        }
        $ip = isset($_SERVER["REMOTE_ADDR"]) ? trim(strval($_SERVER["REMOTE_ADDR"])) : "";
        $rate = RmsRateLimiter::allow($this->database, "MANAGER_PIN", intval($this->userId) . "|" . $ip, 20, 60);
        if (isset($rate["OK"]) && !$rate["OK"]) {
            $rateFailure = $rate;
            return NULL;
        }
        $settings = $this->rms_settings();
        if (RmsSecurity::verifyManagerPin($pin, isset($settings["MANAGER_PIN"]) ? $settings["MANAGER_PIN"] : "")) {
            $user = $db->select(["ID", "NAME", "ACCESS"], tableName::T_USERS)
                    ->where(array("ID" => intval($this->userId), "IS_ACTIVE" => 1))
                    ->fetchRow();
            return $user ? $user : array("ID" => intval($this->userId), "NAME" => "Manager PIN", "ACCESS" => "MANAGER");
        }
        return RmsAuthorization::managerByPin($db, $pin);
    }

    private function restore_kot_orders_for_void($saleMaster, $transactionPdo = null) {
        $saleId = intval($saleMaster["ID"]);
        if ($saleId <= 0) {
            return [];
        }
        if (!($transactionPdo instanceof PDO)) {
            $transactionPdo = (new DbCompanyLoader($this->database))->pdo();
        }
        $find = $transactionPdo->prepare(
                "SELECT ID FROM INV_VOUCHER_MASTER_ORDER WHERE CONVERT_ID = ? AND VCH_TYPE = ? AND IS_ACTIVE = 1 FOR UPDATE"
        );
        $find->execute([$saleId, "KOT"]);
        $rows = $find->fetchAll(PDO::FETCH_ASSOC);
        $ids = [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $ids[] = intval($row["ID"]);
            }
        }
        if (count($ids) === 0) {
            return [];
        }

        $now = time();
        foreach ($ids as $id) {
            $restore = $transactionPdo->prepare(
                    "UPDATE INV_VOUCHER_MASTER_ORDER
                     SET VCH_STATUS = 'UNBILLED', CONVERT_FROM = '', CONVERT_ID = 0, CONVERT_TO = '',
                         CONVERT_TO_ID = 0, STATUS_CHANGE_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?, IS_ACTIVE = 1
                     WHERE ID = ? AND IS_ACTIVE = 1"
            );
            $restore->execute([$now, $now, $this->userId, intval($id)]);
            if ($restore->rowCount() <= 0) {
                throw new RuntimeException("VOID_FAILED");
            }
        }
        return $ids;
    }

    private function refresh_table_after_void($saleMaster, $restoredKotIds, $transactionPdo = null) {
        $tableId = intval(isset($saleMaster["TABLE_ID"]) ? $saleMaster["TABLE_ID"] : 0);
        if ($tableId <= 0) {
            return;
        }
        if (!($transactionPdo instanceof PDO)) {
            $transactionPdo = (new DbCompanyLoader($this->database))->pdo();
        }
        $remainingQuery = $transactionPdo->prepare(
                "SELECT COUNT(ID) AS TOTAL, IFNULL(SUM(GRAND_TOTAL), 0) AS GRAND_TOTAL, IFNULL(SUM(GUEST_COUNT), 0) AS GUEST_COUNT
                 FROM INV_VOUCHER_MASTER_ORDER
                 WHERE VCH_TYPE = ? AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = 1 AND ITEM_COUNT > 0"
        );
        $remainingQuery->execute(["KOT", $tableId, "UNBILLED"]);
        $remaining = $remainingQuery->fetch(PDO::FETCH_ASSOC);
        $hasKot = $remaining && intval($remaining["TOTAL"]) > 0;
        $columns = [
            "STATUS" => $hasKot ? "OCCUPIED" : "AVAILABLE",
            "CURRENT_ORDER_ID" => "",
            "CURRENT_BILLING_AMOUNT" => $hasKot ? floatval($remaining["GRAND_TOTAL"]) : 0.00,
            "CURRENT_GUEST_COUNT" => $hasKot ? intval($remaining["GUEST_COUNT"]) : 0,
            "UPDATE_BY" => $this->userId
        ];
        if (!$hasKot) {
            $columns["CURRENT_SERVICE_START"] = "";
        }
        $update = $transactionPdo->prepare(
                "UPDATE TABLES
                 SET STATUS = ?, CURRENT_ORDER_ID = ?, CURRENT_BILLING_AMOUNT = ?, CURRENT_GUEST_COUNT = ?, CURRENT_SERVICE_START = ?,
                     UPDATE_BY = ?, UPDATE_ON = ?
                 WHERE ID = ? AND IS_ACTIVE = 1"
        );
        $update->execute([
            $columns["STATUS"], $columns["CURRENT_ORDER_ID"], $columns["CURRENT_BILLING_AMOUNT"],
            $columns["CURRENT_GUEST_COUNT"], isset($columns["CURRENT_SERVICE_START"]) ? $columns["CURRENT_SERVICE_START"] : "",
            $this->userId, time(), $tableId
        ]);
    }

    private function apply_trade_discount_to_invoice($id, $totalTradeDiscountAmount, $tradeDiscountPercentage) {
        $db = new DbCompanyLoader($this->database);
        $itemlist = $db->select([" * "], tableName::T_INV_VOUCHER)
                ->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])
                ->fetchAll();

        if (empty($itemlist)) {
            return $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();
        }

        $totalBaseValue = 0.0;
        foreach ($itemlist as $item) {
            $qty = (float) $item["QNTY_BILLED"];
            if ($item["QNTY_UNIT"] == $item["UNIT"]) {
                $qty = (float) $item["QNTY"];
            }
            $priceExcl = (float) $item["PRICE_EXCL_TAX"];
            $totalBaseValue += round($priceExcl * $qty, 6);
        }

        $totalTradeDiscountAmount = min($totalTradeDiscountAmount, max(0, $totalBaseValue));

        foreach ($itemlist as $item) {
            $itemId = $item["ID"];
            $qty = (float) $item["QNTY_BILLED"];
            if ($item["QNTY_UNIT"] == $item["UNIT"]) {
                $qty = (float) $item["QNTY"];
            }

            $price = (float) $item["PRICE"];
            $priceIncl = (float) $item["PRICE_INCL_TAX"];
            $priceExcl = (float) $item["PRICE_EXCL_TAX"];
            $taxPerc = (float) $item["TAX_PERCENTAGE"];
            $gstPerc = (float) $item["GST_PERCENTAGE"];
            $vatPerc = (float) $item["VAT_TAX_PERCENTAGE"];
            $cessPerc = (float) $item["CESS_PERCENTAGE"];
            $costExcl = (float) $item["COST_EXCL_TAX"];

            $itemBaseTotal = round($priceExcl * $qty, 6);
            $allocatedTradeDiscExcl = ($totalBaseValue > 0.0) ? round(($itemBaseTotal / $totalBaseValue) * $totalTradeDiscountAmount, 6) : 0.0;
            $treadDiscPerUnitExcl = ($qty > 0.0) ? round($allocatedTradeDiscExcl / $qty, 6) : 0.0;
            $treadDiscPercentage = ($priceExcl > 0.0) ? round(($treadDiscPerUnitExcl / $priceExcl) * 100, 6) : 0.0;
            $treadPriceExcl = round($priceExcl - $treadDiscPerUnitExcl, 6);

            $taxBreakdown = RmsCalculationService::taxBreakdown($treadPriceExcl, $taxPerc, $vatPerc, $cessPerc, $gstPerc);
            $taxPerUnit = $taxBreakdown["TAX_AMOUNT"];
            $gstPerUnit = $taxBreakdown["GST_AMOUNT"];
            $vatPerUnit = $taxBreakdown["VAT_AMOUNT"];
            $cessPerUnit = $taxBreakdown["CESS_AMOUNT"];
            $treadPriceIncl = $taxBreakdown["PRICE_INCL_TAX"];

            $billedAmountIncl = round($priceIncl * $qty, 6);
            $billedAmountExcl = round($priceExcl * $qty, 6);
            $totalTreadPriceIncl = round($treadPriceIncl * $qty, 6);
            $totalTreadPriceExcl = round($treadPriceExcl * $qty, 6);
            $totalTreadDiscAmountExcl = round($treadDiscPerUnitExcl * $qty, 6);

            $dataitem = [];
            $dataitem["TREAD_DISC_PERCENTAGE"] = $treadDiscPercentage;
            $dataitem["TREAD_DISC_AMOUNT"] = $treadDiscPerUnitExcl;
            $dataitem["TREAD_DISCOUNTED_PRICE"] = $treadPriceExcl;
            $dataitem["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] = $treadPriceExcl;
            $dataitem["TREAD_DISCOUNTED_PRICE_INCL_TAX"] = $treadPriceIncl;
            $dataitem["TOTAL_TREAD_DISC"] = $totalTreadDiscAmountExcl;
            $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = $totalTreadPriceIncl;
            $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = $totalTreadPriceExcl;
            $dataitem["TAX_AMOUNT"] = $taxPerUnit;
            $dataitem["CGST_AMOUNT"] = round($gstPerUnit / 2, 6);
            $dataitem["SGST_AMOUNT"] = round($gstPerUnit / 2, 6);
            $dataitem["IGST_AMOUNT"] = $gstPerUnit;
            $dataitem["VAT_AMOUNT"] = $vatPerUnit;
            $dataitem["CESS_AMOUNT"] = $cessPerUnit;
            $dataitem["TOTAL_TAX"] = round(($taxPerUnit + $gstPerUnit + $vatPerUnit + $cessPerUnit) * $qty, 6);
            $dataitem["TOTAL_AMOUNT"] = $totalTreadPriceIncl;
            $dataitem["TOTAL_AMOUNT_INCL_TAX"] = $totalTreadPriceIncl;
            $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = $totalTreadPriceExcl;
            $dataitem["UPDATE_ON"] = time();
            $dataitem["UPDATE_BY"] = $this->userId;

            $db_save = new DbCompanySave($this->database);
            $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($dataitem)->update(["ID" => $itemId]);
        }

        $db_master = new DbCompanySave($this->database);
        $db_master->set_table(tableName::T_INV_VOUCHER_MASTER)
                ->set_columns([
                    "SUM_TREAD_DISCOUNT" => $totalTradeDiscountAmount,
                    "SUM_TREAD_DISCOUNT_INCL_TAX" => $totalTradeDiscountAmount,
                    "SUM_TREAD_DISCOUNT_EXCL_TAX" => $totalTradeDiscountAmount,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ])
                ->update(["ID" => $id]);

        $this->summary_update_sale($id);
        $this->summary_ledgers_sales($id);

        return $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();
    }

    private function apply_discount_to_invoice($id, $totalDiscountAmount, $cashDiscountPercentage, $skipSchema = false) {
        $db = new DbCompanyLoader($this->database);
        $itemlist = $db->select([" * "], tableName::T_INV_VOUCHER)
                ->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])
                ->fetchAll();

        if (empty($itemlist)) {
            return $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();
        }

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
                "treadDiscUnit" => $treadDiscPerUnitExcl
            ];
            $totalBaseValue += $baseValue;
        }

        $totalDiscountAmount = min($totalDiscountAmount, max(0, $totalBaseValue));

        foreach ($itemlist as $item) {
            $itemId = $item["ID"];
            $qty = $baseMap[$itemId]["qty"];
            $treadPriceExcl = $baseMap[$itemId]["treadPriceExcl"];
            $treadDiscPerUnitExcl = $baseMap[$itemId]["treadDiscUnit"];

            $price = (float) $item["PRICE"];
            $priceIncl = (float) $item["PRICE_INCL_TAX"];
            $priceExcl = (float) $item["PRICE_EXCL_TAX"];
            $taxPerc = (float) $item["TAX_PERCENTAGE"];
            $gstPerc = isset($item["GST_PERCENTAGE"]) ? (float) $item["GST_PERCENTAGE"] : 0.0;
            $vatPerc = (float) $item["VAT_TAX_PERCENTAGE"];
            $cessPerc = (float) $item["CESS_PERCENTAGE"];
            $costExcl = (float) $item["COST_EXCL_TAX"];

            $treadTaxBreakdown = RmsCalculationService::taxBreakdown($treadPriceExcl, $taxPerc, $vatPerc, $cessPerc, $gstPerc);
            $treadTaxPerUnit = $treadTaxBreakdown["TAX_AMOUNT"];
            $treadVatPerUnit = $treadTaxBreakdown["VAT_AMOUNT"];
            $treadCessPerUnit = $treadTaxBreakdown["CESS_AMOUNT"];
            $treadPriceIncl = $treadTaxBreakdown["PRICE_INCL_TAX"];

            $itemBaseTotal = round($treadPriceExcl * $qty, 6);
            $allocatedDiscTotalEx = ($totalBaseValue > 0.0) ? round(($itemBaseTotal / $totalBaseValue) * $totalDiscountAmount, 6) : 0.0;
            $cashDiscPerUnitExcl = ($qty > 0.0) ? round($allocatedDiscTotalEx / $qty, 6) : 0.0;
            $cashDiscPercentage = ($treadPriceExcl > 0.0) ? round(($cashDiscPerUnitExcl / $treadPriceExcl) * 100, 6) : 0.0;
            $discPriceExcl = round($treadPriceExcl - $cashDiscPerUnitExcl, 6);

            $settings = $this->rms_settings($skipSchema);
            $discountCalcMode = strtoupper(trim(isset($settings["CASH_DISCOUNT_CALCULATION_MODE"]) ? $settings["CASH_DISCOUNT_CALCULATION_MODE"] : "AFTER_TAX"));

            if ($discountCalcMode === "BEFORE_TAX") {
                $discountTaxBreakdown = RmsCalculationService::taxBreakdown($discPriceExcl, $taxPerc, $vatPerc, $cessPerc, $gstPerc);
                $taxPerUnit = $discountTaxBreakdown["TAX_AMOUNT"];
                $gstPerUnit = $discountTaxBreakdown["GST_AMOUNT"];
                $vatPerUnit = $discountTaxBreakdown["VAT_AMOUNT"];
                $cessPerUnit = $discountTaxBreakdown["CESS_AMOUNT"];
                $discPriceIncl = $discountTaxBreakdown["PRICE_INCL_TAX"];
            } else {
                $taxPerUnit = $treadTaxPerUnit;
                $gstPerUnit = $treadTaxBreakdown["GST_AMOUNT"];
                $vatPerUnit = $treadVatPerUnit;
                $cessPerUnit = $treadCessPerUnit;
                $discPriceIncl = round($treadPriceIncl - $cashDiscPerUnitExcl, 6);
            }

            $billedAmountIncl = round($priceIncl * $qty, 6);
            $billedAmountExcl = round($priceExcl * $qty, 6);
            $totalTreadPriceIncl = round($treadPriceIncl * $qty, 6);
            $totalTreadPriceExcl = round($treadPriceExcl * $qty, 6);
            $totalDiscPriceIncl = round($discPriceIncl * $qty, 6);
            $totalDiscPriceExcl = round($discPriceExcl * $qty, 6);
            $totalTreadDiscAmountExcl = round($treadDiscPerUnitExcl * $qty, 6);
            $totalCashDiscAmountExcl = round($cashDiscPerUnitExcl * $qty, 6);
            $totalDiscAmountExcl = round($totalTreadDiscAmountExcl + $totalCashDiscAmountExcl, 6);
            $totalDiscAmountIncl = round($billedAmountIncl - $totalDiscPriceIncl, 6);
            $totalDiscAmountExclCheck = round($billedAmountExcl - $totalDiscPriceExcl, 6);
            $totalGstAmount = round($gstPerUnit * $qty, 6);
            $totalVatAmount = round($vatPerUnit * $qty, 6);
            $totalCessAmount = round($cessPerUnit * $qty, 6);
            $totalTaxAmount = round(($taxPerUnit + $gstPerUnit + $vatPerUnit + $cessPerUnit) * $qty, 6);

            $dataitem = [];
            $dataitem["CASH_DISC_PERCENTAGE"] = $cashDiscPercentage;
            $dataitem["DISCOUNTED_PRICE"] = $discPriceExcl;
            $dataitem["DISC_PRICE_EXCL_TAX"] = $discPriceExcl;
            $dataitem["DISC_PRICE_INCL_TAX"] = $discPriceIncl;
            $dataitem["TREAD_DISC_PERCENTAGE"] = (float) $item["TREAD_DISC_PERCENTAGE"];
            $dataitem["TREAD_DISCOUNTED_PRICE"] = (float) $item["TREAD_DISCOUNTED_PRICE"];
            $dataitem["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] = (float) $item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"];
            $dataitem["TREAD_DISCOUNTED_PRICE_INCL_TAX"] = (float) $item["TREAD_DISCOUNTED_PRICE_INCL_TAX"];
            $dataitem["TREAD_DISC_AMOUNT"] = (float) $item["TREAD_DISC_AMOUNT"];
            $dataitem["CASH_DISC_AMOUNT"] = $cashDiscPerUnitExcl;
            $dataitem["TAX_AMOUNT"] = $taxPerUnit;
            $dataitem["CGST_AMOUNT"] = round($gstPerUnit / 2, 6);
            $dataitem["SGST_AMOUNT"] = round($gstPerUnit / 2, 6);
            $dataitem["IGST_AMOUNT"] = $gstPerUnit;
            $dataitem["VAT_AMOUNT"] = $vatPerUnit;
            $dataitem["CESS_AMOUNT"] = $cessPerUnit;
            $dataitem["BILLED_AMOUNT"] = round($price * $qty, 6);
            $dataitem["BILLED_AMOUNT_INCL_TAX"] = $billedAmountIncl;
            $dataitem["BILLED_AMOUNT_EXCL_TAX"] = $billedAmountExcl;
            $dataitem["SHIPPED_AMOUNT"] = $totalDiscPriceExcl;
            $dataitem["SHIPPED_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
            $dataitem["SHIPPED_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;
            $dataitem["TOTAL_TREAD_DISC"] = $totalTreadDiscAmountExcl;
            $dataitem["TOTAL_CASH_DISC"] = $totalCashDiscAmountExcl;
            $dataitem["TOTAL_DISC_AMOUNT"] = $totalDiscAmountExcl;
            $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = $totalTreadPriceIncl;
            $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = $totalTreadPriceExcl;
            $dataitem["TOTAL_CASH_DISC_INCL_TAX"] = $totalDiscPriceIncl;
            $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] = $totalDiscPriceExcl;
            $dataitem["TOTAL_TAX_AMOUNT"] = $totalTaxAmount;
            $dataitem["TOTAL_CGST_VALUE"] = round($totalGstAmount / 2, 6);
            $dataitem["TOTAL_SGST_VALUE"] = round($totalGstAmount / 2, 6);
            $dataitem["TOTAL_IGST_VALUE"] = $totalGstAmount;
            $dataitem["TOTAL_VAT_AMOUNT"] = $totalVatAmount;
            $dataitem["TOTAL_CESS_AMOUNT"] = $totalCessAmount;
            $dataitem["TOTAL_GST_AMOUNT"] = $totalGstAmount;
            $dataitem["TOTAL_TAX"] = $totalTaxAmount;
            $dataitem["TOTAL_AMOUNT"] = $totalDiscPriceIncl;
            $dataitem["TOTAL_AMOUNT_INCL_TAX"] = $totalDiscPriceIncl;
            $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = $totalDiscPriceExcl;
            $dataitem["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $totalDiscAmountExclCheck;
            $dataitem["TOTAL_DISC_AMOUNT_INCL_TAX"] = $totalDiscAmountIncl;
            $dataitem["PROFIT_AMOUNT"] = round(($discPriceExcl - $costExcl) * $qty, 6);
            $dataitem["UPDATE_ON"] = time();
            $dataitem["UPDATE_BY"] = $this->userId;

            $db_save = new DbCompanySave($this->database);
            if ($db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($dataitem)->update(["ID" => $itemId]) <= 0) {
                throw new RuntimeException("DISCOUNT_ITEM_UPDATE_FAILED");
            }
        }

        $db_master = new DbCompanySave($this->database);
        if ($db_master->set_table(tableName::T_INV_VOUCHER_MASTER)
                        ->set_columns([
                            "CASH_DISC_PERCENTAGE" => $cashDiscountPercentage,
                            "CASH_DISC_AMOUNT" => $totalDiscountAmount,
                            "UPDATE_ON" => time(),
                            "UPDATE_BY" => $this->userId
                        ])
                        ->update(["ID" => $id]) <= 0) {
            throw new RuntimeException("DISCOUNT_MASTER_UPDATE_FAILED");
        }

        $this->summary_update_sale($id);
        $this->summary_ledgers_sales($id);

        return $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();
    }

    private function build_coupon_result($couponCode, $billAmount, $clientId = 0, $invoiceId = 0) {
        $response = array("SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "MESSAGE" => "TXN_FAILED", "RS" => array());
        $couponCode = strtoupper(trim((string) $couponCode));
        $billAmount = floatval($billAmount);

        if ($couponCode === "") {
            $response["MASSAGE"] = $response["MESSAGE"] = "COUPON_CODE_REQUIRED";
            return $response;
        }
        if ($billAmount <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "BILL_AMOUNT_REQUIRED";
            return $response;
        }

        $this->ensure_coupon_tables();
        $db = new DbCompanyLoader($this->database);
        $coupon = $db->select(array(" * "), tableName::T_COUPONS)
                ->filter(" UPPER(CODE) = ? AND IS_ACTIVE = ? ", array($couponCode, 1))
                ->fetchRow();
        if (!$coupon) {
            $response["MASSAGE"] = $response["MESSAGE"] = "COUPON_NOT_FOUND";
            return $response;
        }

        $now = $this->coupon_now();
        if (intval($coupon["START_DATE"]) > 0 && $now < intval($coupon["START_DATE"])) {
            $response["MASSAGE"] = $response["MESSAGE"] = "COUPON_NOT_STARTED";
            return $response;
        }
        if (intval($coupon["END_DATE"]) > 0 && $now > intval($coupon["END_DATE"])) {
            $response["MASSAGE"] = $response["MESSAGE"] = "COUPON_EXPIRED";
            return $response;
        }
        if (floatval($coupon["MIN_ORDER_AMOUNT"]) > 0 && $billAmount < floatval($coupon["MIN_ORDER_AMOUNT"])) {
            $response["MASSAGE"] = $response["MESSAGE"] = "MIN_ORDER_AMOUNT_NOT_MET";
            return $response;
        }

        $usageCount = $db->count("ID", tableName::T_COUPON_USAGE)
                ->filter(" COUPON_ID = ? AND STATUS = ? AND INVOICE_ID != ? ", array(intval($coupon["ID"]), 1, intval($invoiceId)))
                ->fetchRow();
        if (intval($coupon["USAGE_LIMIT"]) > 0 && intval($usageCount["TOTAL"]) >= intval($coupon["USAGE_LIMIT"])) {
            $response["MASSAGE"] = $response["MESSAGE"] = "COUPON_USAGE_LIMIT_REACHED";
            return $response;
        }

        if (intval($coupon["USAGE_PER_USER"]) > 0 && intval($clientId) > 0) {
            $userUsage = $db->count("ID", tableName::T_COUPON_USAGE)
                    ->filter(" COUPON_ID = ? AND CLIENT_ID = ? AND STATUS = ? AND INVOICE_ID != ? ", array(intval($coupon["ID"]), intval($clientId), 1, intval($invoiceId)))
                    ->fetchRow();
            if (intval($userUsage["TOTAL"]) >= intval($coupon["USAGE_PER_USER"])) {
                $response["MASSAGE"] = $response["MESSAGE"] = "COUPON_USER_LIMIT_REACHED";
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
        $discountAmount = round(max(0, min($discountAmount, $billAmount)), 2);
        if ($discountAmount <= 0) {
            $response["MASSAGE"] = $response["MESSAGE"] = "COUPON_DISCOUNT_ZERO";
            return $response;
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = $response["MESSAGE"] = "TXN_SUCCESS";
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

    private function sync_coupon_usage_on_final_sale($masterId, $skipSchema = false) {
        $result = array("SUCCESS" => 1, "MASSAGE" => "COUPON_USAGE_SKIPPED", "MESSAGE" => "COUPON_USAGE_SKIPPED", "RS" => array());
        if (intval($masterId) <= 0) {
            return $result;
        }

        if (!$skipSchema) {
            $this->ensure_coupon_tables();
        }
        $db = new DbCompanyLoader($this->database);
        $saveDb = new DbCompanySave($this->database);
        $master = $db->select(array("ID", "LEDGER_ID", "COUPON_ID", "COUPON_CODE", "COUPON_DISCOUNT"), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("ID" => intval($masterId)))
                ->fetchRow();
        if (!$master) {
            $result["SUCCESS"] = 0;
            $result["MASSAGE"] = $result["MESSAGE"] = "INVOICE_NOT_FOUND";
            return $result;
        }

        $existingRows = $db->select(array("ID"), tableName::T_COUPON_USAGE)
                ->filter(" INVOICE_ID = ? ", array(intval($masterId)))
                ->order("ID", "ASC")
                ->fetchAll();
        $existingRows = is_array($existingRows) ? $existingRows : array();

        if (intval($master["COUPON_ID"]) <= 0 || floatval($master["COUPON_DISCOUNT"]) <= 0 || trim($master["COUPON_CODE"]) === "") {
            foreach ($existingRows as $row) {
                $saveDb->set_table(tableName::T_COUPON_USAGE)
                        ->set_columns(array("STATUS" => 0))
                        ->update(array("ID" => intval($row["ID"])));
            }
            $result["MASSAGE"] = $result["MESSAGE"] = "COUPON_USAGE_REMOVED";
            return $result;
        }

        $usageData = array(
            "COUPON_ID" => intval($master["COUPON_ID"]),
            "CLIENT_ID" => intval($master["LEDGER_ID"]),
            "INVOICE_ID" => intval($master["ID"]),
            "USAGE_DATE" => $this->coupon_now(),
            "DISCOUNT_APPLIED" => round(floatval($master["COUPON_DISCOUNT"]), 2),
            "STATUS" => 1
        );

        if (count($existingRows) > 0) {
            $usageId = intval($existingRows[0]["ID"]);
            $updated = $saveDb->set_table(tableName::T_COUPON_USAGE)->set_columns($usageData)->update(array("ID" => $usageId));
            if (intval($updated) !== 1) {
                $result["SUCCESS"] = 0;
                $result["MASSAGE"] = $result["MESSAGE"] = "COUPON_USAGE_UPDATE_FAILED";
                return $result;
            }
            for ($i = 1; $i < count($existingRows); $i++) {
                $saveDb->set_table(tableName::T_COUPON_USAGE)
                        ->set_columns(array("STATUS" => 0))
                        ->update(array("ID" => intval($existingRows[$i]["ID"])));
            }
        } else {
            $usageId = $saveDb->set_table(tableName::T_COUPON_USAGE)->set_columns($usageData)->insert();
            if (intval($usageId) <= 0) {
                $result["SUCCESS"] = 0;
                $result["MASSAGE"] = $result["MESSAGE"] = "COUPON_USAGE_INSERT_FAILED";
                return $result;
            }
        }

        $result["MASSAGE"] = $result["MESSAGE"] = "COUPON_USAGE_SYNCED";
        $result["RS"] = $usageData;
        return $result;
    }

    private function update_table_after_payment($invoice_id, $master, $settings = null) {
        $db = new DbCompanyLoader($this->database);
        $table = $db->select([" * "], "TABLES")
                ->where(["CURRENT_ORDER_ID" => $invoice_id])
                ->fetchRow();

        if (!$table) {
            return;
        }

        $settings = is_array($settings) ? $settings : $this->rms_settings();
        $outstanding = floatval(isset($master["OUTSTANDING_BALANCE"]) ? $master["OUTSTANDING_BALANCE"] : 0);
        $columns = [];
        if ($outstanding <= 0) {
            $statusAfterPayment = strtoupper(trim(isset($settings["TABLE_STATUS_AFTER_PAYMENT"]) ? $settings["TABLE_STATUS_AFTER_PAYMENT"] : "CLEANING"));
            if (!in_array($statusAfterPayment, array("AVAILABLE", "CLEANING", "OCCUPIED"), true)) {
                $statusAfterPayment = intval(isset($settings["MARK_TABLE_CLEANING_AFTER_PAYMENT"]) ? $settings["MARK_TABLE_CLEANING_AFTER_PAYMENT"] : 0) > 0 ? "CLEANING" : "AVAILABLE";
            }
            if (intval(isset($settings["MARK_TABLE_CLEANING_AFTER_PAYMENT"]) ? $settings["MARK_TABLE_CLEANING_AFTER_PAYMENT"] : 0) <= 0 && $statusAfterPayment === "CLEANING") {
                $statusAfterPayment = "AVAILABLE";
            }
            $columns["STATUS"] = $statusAfterPayment;
            $columns["CURRENT_ORDER_ID"] = "";
            if ($statusAfterPayment !== "OCCUPIED") {
                $columns["CURRENT_BILLING_AMOUNT"] = 0.00;
                $columns["CURRENT_GUEST_COUNT"] = 0;
            }
            if ($statusAfterPayment === "AVAILABLE") {
                $columns["CURRENT_SERVICE_START"] = "";
            }
        } else {
            $columns["STATUS"] = "BILL_PRESENTED";
            $columns["CURRENT_BILLING_AMOUNT"] = $outstanding;
        }
        $columns["UPDATE_BY"] = $this->userId;

        $db_save = new DbCompanySave($this->database);
        $db_save->set_table("TABLES")->set_columns($columns)->update(["ID" => $table["ID"]]);
    }

    private function rms_setting_enabled($key) {
        $settings = $this->rms_settings();
        return intval(isset($settings[$key]) ? $settings[$key] : 0) > 0;
    }

    private function rms_setting_value($key, $default = "") {
        $settings = $this->rms_settings();
        return isset($settings[$key]) ? $settings[$key] : $default;
    }

    private function rms_settings($skipSchema = false) {
        RmsMigrations::requireVersion($this->database, RmsMigrations::CURRENT_VERSION);
        $settings = array(
            "MARK_TABLE_CLEANING_AFTER_PAYMENT" => 1,
            "TABLE_STATUS_AFTER_PAYMENT" => "CLEANING",
            "ALLOW_PARTIAL_PAYMENT" => 1,
            "MAX_DISCOUNT_WITHOUT_MANAGER" => 0,
            "MANAGER_PIN_ENABLED" => 0,
            "MANAGER_PIN" => "",
            "CASH_DISCOUNT_CALCULATION_MODE" => "AFTER_TAX",
            "SERVICE_CHARGE_PERCENT" => 0,
            "ROUND_OFF_RULE" => "NONE"
        );
        $db = new DbCompanyLoader($this->database);
        if ($db->tableExists(tableName::SYSTEM_SETTINGS)) {
            $row = $db->select(array("SETTING_VALUE"), tableName::SYSTEM_SETTINGS)->where(array("SETTING_KEY" => "RMS_SETTINGS"))->fetchRow();
            if ($row && trim($row["SETTING_VALUE"]) !== "") {
                $saved = json_decode($row["SETTING_VALUE"], true);
                if (is_array($saved)) {
                    if (isset($saved["MANAGER_PIN"])) {
                        $saved["MANAGER_PIN"] = RmsSecurity::normalizeStoredManagerPin($saved["MANAGER_PIN"]);
                    }
                    $settings = array_merge($settings, $saved);
                }
            }
        }
        return $settings;
    }

    private function manager_pin_valid($db, $pin) {
        $pin = trim($pin);
        if ($pin === "") {
            return false;
        }
        $settings = $this->rms_settings();
        if (RmsSecurity::verifyManagerPin($pin, isset($settings["MANAGER_PIN"]) ? $settings["MANAGER_PIN"] : "")) {
            return true;
        }
        return !!$this->manager_for_void_pin($db, $pin);
    }

    private function convert_kot_orders_atomic($db, $vchSetup, $waiterId, $tableId, $sourceOrderIds, $saleContext) {
        $operationId = 0;
        $operationStore = null;
        if (RmsRequestContext::endpoint() === "kot_orders_convert_sale" && is_array($this->activeOperation) && intval($this->activeOperation["ID"]) > 0 && $this->operationStore instanceof RmsOperationStore) {
            $operationId = intval($this->activeOperation["ID"]);
            $operationStore = $this->operationStore;
        }
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($vchSetup, $waiterId, $tableId, $sourceOrderIds, $saleContext, $operationId, $operationStore) {
                    $sourceOrderIds = array_values(array_unique(array_map("intval", $sourceOrderIds)));
                    sort($sourceOrderIds);
                    $placeholders = implode(",", array_fill(0, count($sourceOrderIds), "?"));
                    $lock = $pdo->prepare(
                            "SELECT ID, TABLE_ID, VCH_TYPE, VCH_STATUS, IS_ACTIVE FROM INV_VOUCHER_MASTER_ORDER WHERE ID IN (" . $placeholders . ") ORDER BY ID ASC FOR UPDATE"
                    );
                    $lock->execute($sourceOrderIds);
                    $lockedOrders = $lock->fetchAll(PDO::FETCH_ASSOC);
                    if (!$lockedOrders || count($lockedOrders) !== count($sourceOrderIds)) {
                        return array("SUCCESS" => 0, "MESSAGE" => "INVALID_KOT_ORDERS", "RS" => array());
                    }
                    foreach ($lockedOrders as $lockedOrder) {
                        if (strtoupper(trim($lockedOrder["VCH_TYPE"])) !== "KOT" || strtoupper(trim($lockedOrder["VCH_STATUS"])) !== "UNBILLED" || intval($lockedOrder["IS_ACTIVE"]) !== 1) {
                            return array("SUCCESS" => 0, "MESSAGE" => "INVALID_KOT_ORDERS", "RS" => array());
                        }
                        if ($tableId > 0 && intval($lockedOrder["TABLE_ID"]) !== $tableId) {
                            return array("SUCCESS" => 0, "MESSAGE" => "TABLE_CONTEXT_MISMATCH", "RS" => array());
                        }
                    }

                    $itemLock = $pdo->prepare(
                            "SELECT * FROM INV_VOUCHER_ITEM_ORDER
                     WHERE MASTER_ID IN (" . $placeholders . ") AND MODULE_TYPE = 'KOT' AND IS_ACTIVE = 1
                     ORDER BY MASTER_ID ASC, ID ASC FOR UPDATE"
                    );
                    $itemLock->execute($sourceOrderIds);
                    $lockedItems = $itemLock->fetchAll(PDO::FETCH_ASSOC);
                    if (!$lockedItems) {
                        return array("SUCCESS" => 0, "MESSAGE" => "NO_ORDERS_FOUND", "RS" => array());
                    }

                    $saleMaster = $this->create_order_master($vchSetup);
                    if (!$saleMaster) {
                        return array("SUCCESS" => 0, "MESSAGE" => "SALE_MASTER_CREATE_FAILED", "RS" => array());
                    }
                    $this->apply_rms_sale_context($saleMaster["ID"], $waiterId, $tableId, "", $saleContext);
                    $saleMaster["WAITER_ID"] = $waiterId;
                    $saleMaster["TABLE_ID"] = $tableId;

                    foreach ($lockedItems as $item) {
                        // INV_VOUCHER_ITEM_ORDER contains RMS/KOT-only fields which are
                        // not part of the sale-item table.  Passing the locked source
                        // row through directly makes the insert fail on older tenant
                        // schemas (and also attempts to reuse the source identity).
                        // Keep the conversion aligned with the split-item path by
                        // whitelisting sale-item columns and regenerating the row metadata.
                        $item["TOTAL_TAX"] = $this->kot_line_tax($item);
                        $item = array_intersect_key($item, TableColumns::invVoucherItemColumns);
                        unset($item["ID"], $item["UUID"], $item["UPDATE_ON"], $item["UPDATE_BY"]);
                        $item["LONGDATE"] = $saleMaster["LONGDATE"];
                        $item["MASTER_ID"] = $saleMaster["ID"];
                        $item["MODULE_TYPE"] = $saleMaster["VCH_TYPE"];
                        $item["MODULE_ID"] = $saleMaster["ID"];
                        $item["LEDGER_ID"] = (isset($saleMaster["LEDGER_ID"]) && intval($saleMaster["LEDGER_ID"]) > 0) ? intval($saleMaster["LEDGER_ID"]) : DefaultLedgers::CASH;
                        $item["LEDGER_NAME"] = (isset($saleMaster["LEDGER_NAME"]) && trim($saleMaster["LEDGER_NAME"]) !== "") ? trim($saleMaster["LEDGER_NAME"]) : "CASH ACCOUNT";
                        $item["VCH_TYPE"] = $saleMaster["VCH_TYPE"];
                        $item["VCH_NO"] = $saleMaster["VCH_NO"];
                        $item["VOUCHER_GROUP"] = $saleMaster["VCH_GROUP"];
                        $item["FYEAR"] = $saleMaster["FYEAR"];
                        $item["IO_TYPE"] = "O";
                        $item["QNTY_CAL"] = -floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : 0);
                        $item["CREATE_ON"] = time();
                        $item["CREATE_BY"] = $this->userId;
                        $item["IS_ACTIVE"] = 1;
                        $insertId = (new DbCompanySave($this->database))->set_table(tableName::T_INV_VOUCHER)->set_columns($item)->insert();
                        if (intval($insertId) <= 0) {
                            return array("SUCCESS" => 0, "MESSAGE" => "SALE_ITEM_CREATE_FAILED", "RS" => array());
                        }
                    }

                    $deducted = $this->deduct_recipe_stock_for_sale($saleMaster["ID"], $pdo);
                    if (!$deducted["OK"]) {
                        return array("SUCCESS" => 0, "MESSAGE" => "INGREDIENT_STOCK_SHORT", "RS" => $deducted["ITEMS"]);
                    }
                    $saleMaster = $this->summary_update_sale($saleMaster["ID"]);
                    $this->summary_ledgers_sales($saleMaster["ID"]);
                    if (!$this->update_order_status($saleMaster, $tableId, $sourceOrderIds)) {
                        throw new RuntimeException("ORDER_STATUS_UPDATE_FAILED");
                    }
                    $transactionResponse = array("SUCCESS" => intval($saleMaster["ID"]), "MASSAGE" => "SUCCESS", "MESSAGE" => "SUCCESS", "RS" => $saleMaster, "SALE_MASTER" => $saleMaster);
                    if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                        $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                        if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                            throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                        }
                    }
                    return $transactionResponse;
                });
    }

    private function convert_kot_items_atomic($db, $vchSetup, $sourceItems, $mastersById, $itemQty, $tableId, $personName) {
        $operationId = 0;
        $operationStore = null;
        if (RmsRequestContext::endpoint() === "kot_items_convert_sale" && is_array($this->activeOperation) && intval($this->activeOperation["ID"]) > 0 && $this->operationStore instanceof RmsOperationStore) {
            $operationId = intval($this->activeOperation["ID"]);
            $operationStore = $this->operationStore;
        }
        return RmsTransaction::runResponse($db->pdo(), function ($pdo) use ($db, $vchSetup, $sourceItems, $mastersById, $itemQty, $tableId, $personName, $operationId, $operationStore) {
                    $sourceIds = array();
                    foreach ($sourceItems as $sourceItem) {
                        $sourceIds[] = intval($sourceItem["ID"]);
                    }
                    sort($sourceIds);
                    $sourcePlaceholders = implode(",", array_fill(0, count($sourceIds), "?"));
                    $sourceLock = $pdo->prepare(
                            "SELECT * FROM INV_VOUCHER_ITEM_ORDER WHERE ID IN (" . $sourcePlaceholders . ") ORDER BY ID ASC FOR UPDATE"
                    );
                    $sourceLock->execute($sourceIds);
                    $lockedSources = $sourceLock->fetchAll(PDO::FETCH_ASSOC);
                    if (!$lockedSources || count($lockedSources) !== count($sourceIds)) {
                        return array("SUCCESS" => 0, "MESSAGE" => "ITEM_ORDER_NOT_UNBILLED", "RS" => array());
                    }
                    $lockedSourceMap = array();
                    foreach ($lockedSources as $lockedSource) {
                        $lockedSourceMap[intval($lockedSource["ID"])] = $lockedSource;
                    }
                    $orderedLockedSources = array();
                    foreach ($sourceItems as $sourceItem) {
                        $sourceItemId = intval($sourceItem["ID"]);
                        if (!isset($lockedSourceMap[$sourceItemId])) {
                            return array("SUCCESS" => 0, "MESSAGE" => "ITEM_ORDER_NOT_UNBILLED", "RS" => array());
                        }
                        $orderedLockedSources[] = $lockedSourceMap[$sourceItemId];
                    }
                    $sourceItems = $orderedLockedSources;

                    $masterIds = array_map("intval", array_keys($mastersById));
                    sort($masterIds);
                    $masterPlaceholders = implode(",", array_fill(0, count($masterIds), "?"));
                    $masterLock = $pdo->prepare(
                            "SELECT * FROM INV_VOUCHER_MASTER_ORDER WHERE ID IN (" . $masterPlaceholders . ") ORDER BY ID ASC FOR UPDATE"
                    );
                    $masterLock->execute($masterIds);
                    $lockedMasters = $masterLock->fetchAll(PDO::FETCH_ASSOC);
                    if (!$lockedMasters || count($lockedMasters) !== count($masterIds)) {
                        return array("SUCCESS" => 0, "MESSAGE" => "ITEM_ORDER_NOT_UNBILLED", "RS" => array());
                    }
                    foreach ($lockedMasters as $lockedMaster) {
                        if (strtoupper(trim($lockedMaster["VCH_TYPE"])) !== "KOT" || strtoupper(trim($lockedMaster["VCH_STATUS"])) !== "UNBILLED" || intval($lockedMaster["IS_ACTIVE"]) !== 1) {
                            return array("SUCCESS" => 0, "MESSAGE" => "ITEM_ORDER_NOT_UNBILLED", "RS" => array());
                        }
                    }
                    $lockedMasterMap = array();
                    foreach ($lockedMasters as $lockedMaster) {
                        $lockedMasterMap[intval($lockedMaster["ID"])] = $lockedMaster;
                    }
                    foreach ($sourceItems as $sourceItem) {
                        $sourceMasterId = intval($sourceItem["MASTER_ID"]);
                        if (!isset($lockedMasterMap[$sourceMasterId])) {
                            return array("SUCCESS" => 0, "MESSAGE" => "ITEM_ORDER_NOT_UNBILLED", "RS" => array());
                        }
                        if ($tableId > 0 && intval($lockedMasterMap[$sourceMasterId]["TABLE_ID"]) !== $tableId) {
                            return array("SUCCESS" => 0, "MESSAGE" => "ITEM_TABLE_MISMATCH", "RS" => array());
                        }
                    }
                    $mastersById = $lockedMasterMap;

                    $waiterId = 0;
                    foreach ($mastersById as $kotMaster) {
                        if ($kotMaster && intval($kotMaster["WAITER_ID"]) > 0) {
                            $waiterId = intval($kotMaster["WAITER_ID"]);
                            break;
                        }
                    }

                    $saleMaster = $this->create_order_master($vchSetup);
                    if (!$saleMaster) {
                        return array("SUCCESS" => 0, "MESSAGE" => "SALE_MASTER_CREATE_FAILED", "RS" => array());
                    }
                    $saleContext = $this->get_rms_order_context($db, array_keys($mastersById));
                    $this->apply_rms_sale_context($saleMaster["ID"], $waiterId, $tableId, "", $saleContext);
                    $saleMaster["WAITER_ID"] = $waiterId;
                    $saleMaster["TABLE_ID"] = $tableId;

                    $affectedMasters = array();
                    $insertedCount = 0;
                    foreach ($sourceItems as $sourceItem) {
                        $sourceQty = $this->source_item_qty($sourceItem);
                        $requestedQty = isset($itemQty[$sourceItem["ID"]]) ? floatval($itemQty[$sourceItem["ID"]]) : $sourceQty;
                        $splitQty = round(min(max(0, $requestedQty), $sourceQty), 3);
                        if ($splitQty <= 0) {
                            continue;
                        }

                        $saleItem = $this->prepare_sale_item_from_kot_item($sourceItem, $saleMaster, $splitQty, $sourceQty);
                        $insertId = (new DbCompanySave($this->database))->set_table(tableName::T_INV_VOUCHER)->set_columns($saleItem)->insert();
                        if (intval($insertId) <= 0) {
                            return array("SUCCESS" => 0, "MESSAGE" => "SALE_ITEM_CREATE_FAILED", "RS" => array());
                        }
                        $insertedCount++;

                        $affectedMasters[intval($sourceItem["MASTER_ID"])] = intval($sourceItem["MASTER_ID"]);
                        $remainingQty = round($sourceQty - $splitQty, 3);
                        if ($remainingQty <= 0) {
                            $updated = (new DbCompanySave($this->database))->set_table("INV_VOUCHER_ITEM_ORDER")
                                    ->set_columns(array("IS_ACTIVE" => 0, "UPDATE_ON" => time(), "UPDATE_BY" => $this->userId))
                                    ->update(array("ID" => $sourceItem["ID"]));
                        } else {
                            $remainingItem = $this->scale_item_for_qty($sourceItem, $remainingQty, $sourceQty);
                            unset($remainingItem["ID"], $remainingItem["UUID"], $remainingItem["CREATE_ON"], $remainingItem["CREATE_BY"]);
                            $remainingItem["UPDATE_ON"] = time();
                            $remainingItem["UPDATE_BY"] = $this->userId;
                            $updated = (new DbCompanySave($this->database))->set_table("INV_VOUCHER_ITEM_ORDER")
                                    ->set_columns($remainingItem)
                                    ->update(array("ID" => $sourceItem["ID"]));
                        }
                        if (intval($updated) <= 0) {
                            return array("SUCCESS" => 0, "MESSAGE" => "SOURCE_ITEM_UPDATE_FAILED", "RS" => array());
                        }
                    }

                    if ($insertedCount <= 0) {
                        return array("SUCCESS" => 0, "MESSAGE" => "NO_VALID_SPLIT_QUANTITY", "RS" => array());
                    }

                    $deducted = $this->deduct_recipe_stock_for_sale($saleMaster["ID"], $pdo);
                    if (!$deducted["OK"]) {
                        return array("SUCCESS" => 0, "MESSAGE" => "INGREDIENT_STOCK_SHORT", "RS" => $deducted["ITEMS"]);
                    }
                    $saleMaster = $this->summary_update_sale($saleMaster["ID"]);
                    if ($personName !== "") {
                        $updated = (new DbCompanySave($this->database))->set_table(tableName::T_INV_VOUCHER_MASTER)
                                ->set_columns(array(
                                    "BUYER_NAME" => $personName,
                                    "NOTES" => "Person-wise split bill: " . $personName,
                                    "UPDATE_ON" => time(),
                                    "UPDATE_BY" => $this->userId
                                ))
                                ->update(array("ID" => $saleMaster["ID"]));
                        if (intval($updated) <= 0) {
                            return array("SUCCESS" => 0, "MESSAGE" => "SALE_PERSON_UPDATE_FAILED", "RS" => array());
                        }
                        $saleMaster["BUYER_NAME"] = $personName;
                        $saleMaster["NOTES"] = "Person-wise split bill: " . $personName;
                    }
                    $this->summary_ledgers_sales($saleMaster["ID"]);
                    foreach ($affectedMasters as $masterId) {
                        $this->refresh_kot_master_after_item_split($masterId, $saleMaster);
                    }
                    $this->update_table_after_split_invoice($saleMaster, $tableId);

                    $transactionResponse = array("SUCCESS" => intval($saleMaster["ID"]), "MASSAGE" => "SUCCESS", "MESSAGE" => "SUCCESS", "RS" => $saleMaster, "SALE_MASTER" => $saleMaster);
                    if ($operationId > 0 && $operationStore instanceof RmsOperationStore) {
                        $operationResult = RmsResponse::normalize($transactionResponse, RmsRequestContext::endpoint());
                        if (!$operationStore->complete($operationId, $operationResult, "COMPLETE", $pdo)) {
                            throw new RuntimeException("RMS_OPERATION_RESULT_WRITE_FAILED");
                        }
                    }
                    return $transactionResponse;
                });
    }

    private function validate_kot_orders_for_conversion($db, $order_ids, $table_id) {
        $response = ["SUCCESS" => false, "MESSAGE" => "INVALID_KOT_ORDERS", "RS" => []];
        $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
        $orders = $db->select([
                    "ID",
                    "VCH_NO",
                    "TABLE_ID",
                    "VCH_STATUS",
                    "CONVERT_ID",
                    "ITEM_COUNT",
                    "IS_ACTIVE"
                        ], "INV_VOUCHER_MASTER_ORDER")
                ->filter("ID IN ($placeholders)", $order_ids)
                ->fetchAll();

        if (!$orders || count($orders) !== count($order_ids)) {
            $response["MESSAGE"] = "KOT_ORDER_NOT_FOUND";
            return $response;
        }

        $blocked = [];
        foreach ($orders as $order) {
            $reason = "";
            if (intval($order["IS_ACTIVE"]) !== 1) {
                $reason = "INACTIVE_ORDER";
            } elseif ($table_id > 0 && intval($order["TABLE_ID"]) !== $table_id) {
                $reason = "TABLE_MISMATCH";
            } elseif (trim($order["VCH_STATUS"]) !== "UNBILLED") {
                $reason = "ORDER_NOT_UNBILLED";
            } elseif (intval($order["CONVERT_ID"]) > 0) {
                $reason = "ORDER_ALREADY_CONVERTED";
            } elseif (intval($order["ITEM_COUNT"]) <= 0) {
                $reason = "ORDER_HAS_NO_ITEMS";
            }

            if ($reason !== "") {
                $order["BLOCK_REASON"] = $reason;
                $blocked[] = $order;
            }
        }

        if (count($blocked) > 0) {
            $response["MESSAGE"] = "KOT_ALREADY_BILLED_OR_INVALID";
            $response["RS"] = $blocked;
            return $response;
        }

        $response["SUCCESS"] = true;
        $response["MESSAGE"] = "OK";
        $response["RS"] = $orders;
        return $response;
    }

    private function create_order_master($vch_setup) {
        $db = new DbCompanyLoader($this->database);
        $master = NULL;
        $fy = $this->fy !== "" ? $this->fy : date("Y") . "-" . date("y", strtotime("+1 year"));

        $vchGroupId = (isset($vch_setup["ID"]) && intval($vch_setup["ID"]) > 0) ? intval($vch_setup["ID"]) : voucherGroup::SALE;
        $vchTypeName = (isset($vch_setup["VOUCHER_NAME"]) && trim($vch_setup["VOUCHER_NAME"]) !== "") ? trim($vch_setup["VOUCHER_NAME"]) : "SALES";
        $categoryName = (isset($vch_setup["CATEGORY_NAME"]) && trim($vch_setup["CATEGORY_NAME"]) !== "") ? trim($vch_setup["CATEGORY_NAME"]) : "SALES";
        $vchPrefix = isset($vch_setup["VOUCHER_PREFIX"]) ? trim($vch_setup["VOUCHER_PREFIX"]) : "";

        $slNo = RmsDocumentSequence::next($db->pdo(), $fy, $vchGroupId, $this->userId);

        $partyLedgerId = (isset($vch_setup["PARTY_LEDGER_ID"]) && intval($vch_setup["PARTY_LEDGER_ID"]) > 0) ? intval($vch_setup["PARTY_LEDGER_ID"]) : 0;
        $ledger = null;
        if ($partyLedgerId > 0) {
            $ledger = $db->select([" * "], "LEDGER_MASTER")
                    ->where(["ID" => $partyLedgerId])
                    ->fetchRow();
        }

        if (!$ledger || !isset($ledger["ID"]) || intval($ledger["ID"]) <= 0) {
            $ledger = $db->select([" * "], "LEDGER_MASTER")
                    ->filter("(ID = ? OR UUID = ? OR UPPER(LEDGER_NAME) LIKE ?)", [DefaultLedgers::CASH, DefaultLedgers::CASH, "%CASH%"])
                    ->fetchRow();
        }

        if (!$ledger || !isset($ledger["ID"]) || intval($ledger["ID"]) <= 0) {
            $ledger = $db->select([" * "], "LEDGER_MASTER")
                    ->order("ID", "ASC")
                    ->fetchRow();
        }

        $ledgerId = ($ledger && isset($ledger["ID"]) && intval($ledger["ID"]) > 0) ? intval($ledger["ID"]) : DefaultLedgers::CASH;
        $ledgerName = ($ledger && isset($ledger["LEDGER_NAME"]) && trim($ledger["LEDGER_NAME"]) !== "") ? trim($ledger["LEDGER_NAME"]) : "CASH ACCOUNT";

        $master_array = array();
        $master_array["VCH_GROUP"] = $vchGroupId;
        $master_array["VCH_TYPE"] = $vchTypeName;
        $master_array["CATEGORY"] = $categoryName;
        $master_array["TAX_NAME"] = "GST";
        $master_array["LEDGER_ID"] = $ledgerId;
        $master_array["LEDGER_NAME"] = $ledgerName;
        $master_array["FYEAR"] = $fy;
        $master_array["SL_NO"] = intval($slNo);
        $master_array["PREFIX"] = $vchPrefix;
        $master_array["VCH_NO"] = $master_array["FYEAR"] . "/" . $master_array["SL_NO"];
        $master_array["LONGDATE"] = time();
        $master_array["CREATE_ON"] = time();
        $master_array["CREATE_BY"] = $this->userId;

        $db_sv = new DbCompanySave($this->database);
        $save = $db_sv->set_table("INV_VOUCHER_MASTER")->set_columns($master_array)->insert();
        if ($save > 0) {
            $master = $db->select([" * "], "INV_VOUCHER_MASTER")->where(["ID" => $save])->fetchRow();
        }
        return $master;
    }

    private function resolve_waiter_id_from_kot_orders($db, $orderIds) {
        if (empty($orderIds)) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $row = $db->select(["WAITER_ID"], "INV_VOUCHER_MASTER_ORDER")
                ->filter("ID IN ($placeholders) AND WAITER_ID > ?", array_merge($orderIds, [0]))
                ->order("ID", "ASC")
                ->fetchRow();
        return $row ? intval($row["WAITER_ID"]) : 0;
    }

    private function get_rms_order_context($db, $orderIds) {
        if (empty($orderIds)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $rows = $db->select(array("DELIVERY_MODE", "ORDER_SOURCE", "ORDER_REFF", "ONLINE_PAYMENT_STATUS", "ONLINE_PAYMENT_MODE", "ONLINE_PAYMENT_REFERENCE", "BUYER_NAME", "BUYER_PHONE_NO", "DELIVERY_ADDRESS", "DELIVERY_NOTE", "EXTRA_CHARGE_HEAD", "EXTRA_CHARGE", "NOTES", "GUEST_COUNT", "RMS_MENU_ID", "RMS_MENU_NAME"), "INV_VOUCHER_MASTER_ORDER")
                ->filter("ID IN ($placeholders)", array_values($orderIds))
                ->order("ID", "ASC")
                ->fetchAll();
        if (!is_array($rows) || count($rows) === 0) {
            return array();
        }
        $row = $rows[0];
        $menuId = intval(isset($row["RMS_MENU_ID"]) ? $row["RMS_MENU_ID"] : 0);
        $menuName = isset($row["RMS_MENU_NAME"]) ? trim($row["RMS_MENU_NAME"]) : "";
        foreach ($rows as $contextRow) {
            if (intval(isset($contextRow["RMS_MENU_ID"]) ? $contextRow["RMS_MENU_ID"] : 0) !== $menuId) {
                $menuId = 0;
                $menuName = "";
                break;
            }
        }
        return array(
            "DELIVERY_MODE" => isset($row["DELIVERY_MODE"]) ? trim($row["DELIVERY_MODE"]) : "",
            "ORDER_SOURCE" => isset($row["ORDER_SOURCE"]) ? trim($row["ORDER_SOURCE"]) : "",
            "ORDER_REFF" => isset($row["ORDER_REFF"]) ? trim($row["ORDER_REFF"]) : "",
            "ONLINE_PAYMENT_STATUS" => isset($row["ONLINE_PAYMENT_STATUS"]) ? trim($row["ONLINE_PAYMENT_STATUS"]) : "",
            "ONLINE_PAYMENT_MODE" => isset($row["ONLINE_PAYMENT_MODE"]) ? trim($row["ONLINE_PAYMENT_MODE"]) : "",
            "ONLINE_PAYMENT_REFERENCE" => isset($row["ONLINE_PAYMENT_REFERENCE"]) ? trim($row["ONLINE_PAYMENT_REFERENCE"]) : "",
            "BUYER_NAME" => isset($row["BUYER_NAME"]) ? trim($row["BUYER_NAME"]) : "",
            "BUYER_PHONE_NO" => isset($row["BUYER_PHONE_NO"]) ? trim($row["BUYER_PHONE_NO"]) : "",
            "DELIVERY_ADDRESS" => isset($row["DELIVERY_ADDRESS"]) ? trim($row["DELIVERY_ADDRESS"]) : "",
            "DELIVERY_NOTE" => isset($row["DELIVERY_NOTE"]) ? trim($row["DELIVERY_NOTE"]) : "",
            "EXTRA_CHARGE_HEAD" => isset($row["EXTRA_CHARGE_HEAD"]) ? trim($row["EXTRA_CHARGE_HEAD"]) : "",
            "EXTRA_CHARGE" => isset($row["EXTRA_CHARGE"]) ? max(0, floatval($row["EXTRA_CHARGE"])) : 0,
            "NOTES" => isset($row["NOTES"]) ? trim($row["NOTES"]) : "",
            "GUEST_COUNT" => isset($row["GUEST_COUNT"]) ? intval($row["GUEST_COUNT"]) : 0,
            "RMS_MENU_ID" => $menuId,
            "RMS_MENU_NAME" => $menuName
        );
    }

    private function apply_rms_sale_context($saleMasterId, $waiterId, $tableId, $notes, $context = array()) {
        $columns = [
            "WAITER_ID" => intval($waiterId),
            "TABLE_ID" => intval($tableId),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ];
        foreach (array("DELIVERY_MODE", "ORDER_SOURCE", "ORDER_REFF", "ONLINE_PAYMENT_STATUS", "ONLINE_PAYMENT_MODE", "ONLINE_PAYMENT_REFERENCE", "BUYER_NAME", "BUYER_PHONE_NO", "DELIVERY_ADDRESS", "DELIVERY_NOTE", "RMS_MENU_NAME") as $field) {
            if (isset($context[$field]) && trim($context[$field]) !== "") {
                $columns[$field] = trim($context[$field]);
            }
        }
        if (isset($context["RMS_MENU_ID"]) && intval($context["RMS_MENU_ID"]) > 0) {
            $columns["RMS_MENU_ID"] = intval($context["RMS_MENU_ID"]);
        }
        if (isset($context["EXTRA_CHARGE"]) && floatval($context["EXTRA_CHARGE"]) > 0) {
            $columns["EXTRA_CHARGE"] = max(0, floatval($context["EXTRA_CHARGE"]));
            $columns["EXTRA_CHARGE_HEAD"] = isset($context["EXTRA_CHARGE_HEAD"]) && trim($context["EXTRA_CHARGE_HEAD"]) !== "" ? trim($context["EXTRA_CHARGE_HEAD"]) : "Delivery Charge";
        }
        if (trim($notes) !== "") {
            $columns["NOTES"] = $notes;
        } elseif (isset($context["NOTES"]) && trim($context["NOTES"]) !== "") {
            $columns["NOTES"] = trim($context["NOTES"]);
        }
        $db = new DbCompanySave($this->database);
        return $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($columns)->update(["ID" => $saleMasterId]);
    }

    private function source_item_qty($item) {
        $qty = floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : 0);
        if ($qty <= 0) {
            $qty = floatval(isset($item["QNTY"]) ? $item["QNTY"] : 0);
        }
        return max(0, $qty);
    }

    private function prepare_sale_item_from_kot_item($sourceItem, $saleMaster, $splitQty, $sourceQty) {
        $saleItem = $this->scale_item_for_qty($sourceItem, $splitQty, $sourceQty);
        $saleItem = array_intersect_key($saleItem, TableColumns::invVoucherItemColumns);
        unset($saleItem["ID"], $saleItem["UUID"], $saleItem["UPDATE_ON"], $saleItem["UPDATE_BY"]);

        $saleItem["LONGDATE"] = $saleMaster["LONGDATE"];
        $saleItem["MASTER_ID"] = $saleMaster["ID"];
        $saleItem["MODULE_TYPE"] = $saleMaster["VCH_TYPE"];
        $saleItem["MODULE_ID"] = $saleMaster["ID"];
        $saleItem["LEDGER_ID"] = (isset($saleMaster["LEDGER_ID"]) && intval($saleMaster["LEDGER_ID"]) > 0) ? intval($saleMaster["LEDGER_ID"]) : DefaultLedgers::CASH;
        $saleItem["LEDGER_NAME"] = (isset($saleMaster["LEDGER_NAME"]) && trim($saleMaster["LEDGER_NAME"]) !== "") ? trim($saleMaster["LEDGER_NAME"]) : "CASH ACCOUNT";
        $saleItem["VCH_TYPE"] = $saleMaster["VCH_TYPE"];
        $saleItem["VCH_NO"] = $saleMaster["VCH_NO"];
        $saleItem["VOUCHER_GROUP"] = $saleMaster["VCH_GROUP"];
        $saleItem["FYEAR"] = $saleMaster["FYEAR"];
        $saleItem["IO_TYPE"] = "O";
        $saleItem["QNTY_CAL"] = -$splitQty;
        $saleItem["CREATE_ON"] = time();
        $saleItem["CREATE_BY"] = $this->userId;
        $saleItem["IS_ACTIVE"] = 1;

        return $saleItem;
    }

    private function scale_item_for_qty($item, $qty, $sourceQty) {
        $sourceQty = floatval($sourceQty);
        $qty = floatval($qty);
        $ratio = $sourceQty > 0 ? ($qty / $sourceQty) : 0;
        $scaled = $item;

        $scaled["QNTY_BILLED"] = $qty;
        $scaled["QNTY"] = $qty;

        $amountFields = array(
            "QNTY_SHIPPED", "QNTY_UNBILLED", "PKGING_QNTY",
            "TAX_AMOUNT", "CGST_AMOUNT", "SGST_AMOUNT", "IGST_AMOUNT", "VAT_AMOUNT", "CESS_AMOUNT",
            "MRP_TOTAL", "BILLED_AMOUNT", "BILLED_AMOUNT_INCL_TAX", "BILLED_AMOUNT_EXCL_TAX",
            "SHIPPED_AMOUNT", "SHIPPED_AMOUNT_INCL_TAX", "SHIPPED_AMOUNT_EXCL_TAX",
            "UNBILLED_AMOUNT", "UNBILLED_AMOUNT_INCL_TAX", "UNBILLED_AMOUNT_EXCL_TAX",
            "TOTAL_TREAD_DISC", "TOTAL_TREAD_DISC_INCL_TAX", "TOTAL_TREAD_DISC_EXCL_TAX",
            "TOTAL_CASH_DISC", "TOTAL_CASH_DISC_INCL_TAX", "TOTAL_CASH_DISC_EXCL_TAX",
            "TOTAL_DISC_AMOUNT", "TOTAL_DISC_AMOUNT_INCL_TAX", "TOTAL_DISC_AMOUNT_EXCL_TAX",
            "ITEM_TOTAL", "ITEM_TOTAL_INCL_TAX", "ITEM_TOTAL_EXCL_TAX",
            "TOTAL_TAX_AMOUNT", "TOTAL_CGST_VALUE", "TOTAL_SGST_VALUE", "TOTAL_IGST_VALUE",
            "TOTAL_STATE_CESS_VALUE", "TOTAL_GST_AMOUNT", "TOTAL_VAT_AMOUNT", "TOTAL_CESS_AMOUNT",
            "TOTAL_TAX", "TOTAL_AMOUNT", "TOTAL_AMOUNT_INCL_TAX", "TOTAL_AMOUNT_EXCL_TAX",
            "COST_TOTAL", "COST_TOTAL_INCL_TAX", "COST_TOTAL_EXCL_TAX", "PROFIT_AMOUNT",
            "DEBIT", "CREDIT", "BALANCE", "CAL_AMOUNT"
        );

        foreach ($amountFields as $field) {
            if (isset($scaled[$field])) {
                $scaled[$field] = round(floatval($item[$field]) * $ratio, 6);
            }
        }

        $scaled["TOTAL_TAX"] = $this->kot_line_tax($scaled);
        return $scaled;
    }

    private function kot_line_tax($item) {
        // Older POS KOTs can store unit tax in TOTAL_TAX alongside the correct line tax.
        $lineTax = isset($item["TOTAL_TAX_AMOUNT"]) ? floatval($item["TOTAL_TAX_AMOUNT"]) : 0.0;
        return $lineTax != 0 ? $lineTax : (isset($item["TOTAL_TAX"]) ? floatval($item["TOTAL_TAX"]) : 0.0);
    }

    private function refresh_kot_master_after_item_split($masterId, $saleMaster) {
        $db = new DbCompanyLoader($this->database);
        $itemData = $db->select([
                    "COUNT(ID) AS ITEM_COUNT",
                    "IFNULL(SUM(MRP_TOTAL), 0) AS SUM_MRP",
                    "IFNULL(SUM(BILLED_AMOUNT), 0) AS SUM_BILLED_AMOUNT",
                    "IFNULL(SUM(BILLED_AMOUNT_INCL_TAX), 0) AS SUM_BILLED_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(BILLED_AMOUNT_EXCL_TAX), 0) AS SUM_BILLED_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(TREAD_DISC_AMOUNT), 0) AS SUM_TREAD_DISCOUNT",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_INCL_TAX), 0) AS SUM_TREAD_DISCOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_TREAD_DISC_EXCL_TAX), 0) AS SUM_TREAD_DISCOUNT_EXCL_TAX",
                    "IFNULL(SUM(CASH_DISC_AMOUNT), 0) AS CASH_DISC_AMOUNT",
                    "IFNULL(SUM(TOTAL_CASH_DISC_INCL_TAX), 0) AS CASH_DISC_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_CASH_DISC_EXCL_TAX), 0) AS CASH_DISC_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT), 0) AS TOTAL_DISC_AMOUNT",
                    "IFNULL(SUM(ITEM_TOTAL), 0) AS SUM_ITEM_TOTAL",
                    "IFNULL(SUM(TOTAL_AMOUNT_EXCL_TAX), 0) AS TAXABLE_VALUE",
                    "IFNULL(SUM(COALESCE(NULLIF(TOTAL_TAX_AMOUNT, 0), TOTAL_TAX)), 0) AS TAX_AMOUNT",
                    "IFNULL(SUM(TOTAL_AMOUNT), 0) AS TOTAL_AMOUNT",
                    "IFNULL(SUM(COST_TOTAL), 0) AS SUM_COST_TOTAL",
                    "IFNULL(SUM(COST_TOTAL_INCL_TAX), 0) AS SUM_COST_TOTAL_INCL_TAX",
                    "IFNULL(SUM(COST_TOTAL_EXCL_TAX), 0) AS SUM_COST_TOTAL_EXCL_TAX",
                    "IFNULL(AVG(MARGIN_PERCENTAGE), 0) AS MASTER_MARGIN_PERCENTAGE",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT_INCL_TAX), 0) AS TOTAL_DISC_AMOUNT_INCL_TAX",
                    "IFNULL(SUM(TOTAL_DISC_AMOUNT_EXCL_TAX), 0) AS TOTAL_DISC_AMOUNT_EXCL_TAX",
                    "IFNULL(SUM(PROFIT_AMOUNT), 0) AS SUM_PROFIT_AMOUNT"
                        ], "INV_VOUCHER_ITEM_ORDER")
                ->where(["MASTER_ID" => $masterId, "MODULE_TYPE" => "KOT", "IS_ACTIVE" => 1])
                ->fetchRow();

        $costBase = floatval($itemData["SUM_COST_TOTAL_EXCL_TAX"]);
        $profit = floatval($itemData["SUM_PROFIT_AMOUNT"]);
        $grandTotalRaw = floatval($itemData["TAXABLE_VALUE"]) + floatval($itemData["TAX_AMOUNT"]);
        $itemData["MASTER_MARKUP_PERCENTAGE"] = $costBase > 0 ? round(($profit / $costBase) * 100, 2) : 0;
        $roundRule = $this->rms_setting_value("ROUND_OFF_RULE", "NONE");
        $itemData["GRAND_TOTAL"] = RmsCalculationService::roundOrderTotal($grandTotalRaw, $roundRule);
        $itemData["ROUND_OFF"] = $grandTotalRaw - $itemData["GRAND_TOTAL"];
        $itemData["UPDATE_ON"] = time();
        $itemData["UPDATE_BY"] = $this->userId;

        if (intval($itemData["ITEM_COUNT"]) <= 0) {
            $itemData["VCH_STATUS"] = "BILLED";
            $itemData["CONVERT_FROM"] = "KOT ORDER";
            $itemData["CONVERT_ID"] = $saleMaster["ID"];
            $itemData["CONVERT_TO"] = $saleMaster["VCH_NO"];
            $itemData["STATUS_CHANGE_ON"] = time();
        }

        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("INV_VOUCHER_MASTER_ORDER")->set_columns($itemData)->update(["ID" => $masterId]);
    }

    private function update_table_after_split_invoice($saleMaster, $tableId) {
        if (intval($tableId) <= 0) {
            return;
        }
        $db = new DbCompanyLoader($this->database);
        $remaining = $db->select(["COUNT(ID) AS TOTAL", "IFNULL(SUM(GRAND_TOTAL), 0) AS GRAND_TOTAL"], "INV_VOUCHER_MASTER_ORDER")
                ->filter("VCH_TYPE = ? AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?", ["KOT", $tableId, "UNBILLED", 1, 0])
                ->fetchRow();
        $hasRemaining = $remaining && intval($remaining["TOTAL"]) > 0;
        $columns = [
            "STATUS" => $hasRemaining ? "OCCUPIED" : "BILL_PRESENTED",
            "CURRENT_ORDER_ID" => $hasRemaining ? "" : $saleMaster["ID"],
            "CURRENT_BILLING_AMOUNT" => $hasRemaining ? $remaining["GRAND_TOTAL"] : $saleMaster["GRAND_TOTAL"],
            "UPDATE_BY" => $this->userId
        ];
        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("TABLES")->set_columns($columns)->update(["ID" => $tableId]);
    }

    private function summary_update_sale($id) {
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

        if (!$result) {
            throw new RuntimeException("SALE_SUMMARY_ITEMS_NOT_FOUND");
        }

        $costBase = $result["SUM_COST_TOTAL_EXCL_TAX"];
        $profit = $result["SUM_PROFIT_AMOUNT"];
        $result["MASTER_MARKUP_PERCENTAGE"] = ($costBase > 0) ? round(($profit / $costBase) * 100, 2) : 0;
        $result["SUM_PROFIT_AMOUNT"] = $profit;

        $db = new DbCompanySave($this->database);
        $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($result)->update(["ID" => $id]);
        if (intval($success) <= 0) {
            throw new RuntimeException("SALE_SUMMARY_UPDATE_FAILED");
        }

        $db_loaderxxxxx = new DbCompanyLoader($this->database);
        $dataxxxx = $db_loaderxxxxx->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $id])
                ->fetchRow();
        if (!$dataxxxx) {
            throw new RuntimeException("SALE_SUMMARY_NOT_FOUND");
        }

        $db_ledger_details = new DbCompanyLoader($this->database);
        $ledger_details = $db_ledger_details->select([" * "], "VIEW_LEDGER_LIST")
                ->where(["ID" => $dataxxxx["LEDGER_ID"]])
                ->fetchRow();

        if (!$ledger_details) {
            throw new RuntimeException("SALE_LEDGER_PARTY_NOT_FOUND");
        }


        $buyerState = $ledger_details["STATE_CODE"];
        $sellerState = system_settings::getSetting(system_settings::STATE_CODE);
        $okx = [];
        if (strlen($buyerState) == 2 && strlen($sellerState) == 2 && $buyerState !== $sellerState) {
            $okx["TAX_NAME"] = "IGST";
        } else {
            $okx["TAX_NAME"] = "GST";
        }


        $okx["TOTAL_AMOUNT"] = $dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"];
        $grandTotalRaw = ($dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"] + $dataxxxx["EXTRA_CHARGE"]) - $dataxxxx["ADJUSTMENT"] - $dataxxxx["COUPON_DISCOUNT"] - $dataxxxx["DISCOUNT_PLAN_DISCOUNT"];
        $roundRule = strtoupper(trim(strval($this->rms_setting_value("ROUND_OFF_RULE", "NONE"))));
        $grandTotalRounded = RmsCalculationService::roundOrderTotal($grandTotalRaw, $roundRule);
        $okx["GRAND_TOTAL"] = $grandTotalRounded;
        $okx["ROUND_OFF"] = $grandTotalRaw - $grandTotalRounded;
        $dbxxxx = new DbCompanySave($this->database);
        if (intval($dbxxxx->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($okx)->update(["ID" => $id])) <= 0) {
            throw new RuntimeException("SALE_SUMMARY_TOTAL_UPDATE_FAILED");
        }

        $db_load = new DbCompanyLoader($this->database);
        $final = $db_load->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();
        if (!$final) {
            throw new RuntimeException("SALE_SUMMARY_NOT_FOUND");
        }
        return $final;
    }

    private function summary_ledgers_sales($id) {
        $db1sdsad = new DbCompanyLoader($this->database);
        $invMaster = $db1sdsad->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter(" ID = ? ", [$id])
                ->fetchRow();

        if (!$invMaster) {
            throw new RuntimeException("SALE_LEDGER_MASTER_NOT_FOUND");
        }

        $db1sdsadx = new DbCompanyLoader($this->database);
        $vchType = $db1sdsadx->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                ->filter(" CATEGORY_NAME = ? ", [$invMaster["VCH_TYPE"]])
                ->fetchRow();

        if (!$vchType) {
            throw new RuntimeException("SALE_LEDGER_TYPE_NOT_FOUND");
        }


        $data = array();
        $data["MODULE_TYPE"] = $this->module;
        $data["MODULE_ID"] = $id;
        $data["LONGDATE"] = $invMaster["LONGDATE"];
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["VCH_INV_ID"] = $id;
        $data["VCH_AC_ID"] = 0;
        $data["VOUCHER_GROUP"] = isset($invMaster["VCH_GROUP"]) && intval($invMaster["VCH_GROUP"]) > 0 ? intval($invMaster["VCH_GROUP"]) : voucherGroup::SALE;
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


        if ($invMaster["CASH_DISC_AMOUNT"] > 0) {

            //Bill Discount
            $data["LEDGER_ID_AC"] = $vchType["DISCOUNT_LEDGER_ID"];
            $data["PARTICULARS"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $invMaster["CASH_DISC_AMOUNT"];
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["CASH_DISC_AMOUNT"];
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
        } elseif (intval($invMaster["ACID_ROFF"]) > 0) {
            $dbxx = new DbCompanySave($this->database);
            $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns(["IS_ACTIVE" => 0])->update_temp(["ID" => $invMaster["ACID_ROFF"]]);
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

        if (intval(isset($vchType["GIFT_CARD_LEDGER_ID"]) ? $vchType["GIFT_CARD_LEDGER_ID"] : 0) > 0) {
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

        $this->assert_sale_ledger_posting($id);
        return true;
    }

    private function assert_sale_ledger_posting($id) {
        $db = new DbCompanyLoader($this->database);
        $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $id])
                ->fetchRow();

        if (!$master) {
            throw new RuntimeException("SALE_LEDGER_MASTER_NOT_FOUND");
        }

        $required = ["ACID_PARTY", "ACID_ACCOUNT", "ACID_TAX"];
        if (floatval(isset($master["CASH_DISC_AMOUNT"]) ? $master["CASH_DISC_AMOUNT"] : 0) > 0) {
            $required[] = "DISCOUNT_LEDGER";
        }
        if (floatval(isset($master["EXTRA_CHARGE"]) ? $master["EXTRA_CHARGE"] : 0) > 0) {
            $required[] = "EXTRA_CHARGE_LEDGER";
        }
        if (floatval(isset($master["ADJUSTMENT"]) ? $master["ADJUSTMENT"] : 0) > 0) {
            $required[] = "ACID_ADJUSTMENT";
        }
        if (abs(floatval(isset($master["ROUND_OFF"]) ? $master["ROUND_OFF"] : 0)) > 0.00001) {
            $required[] = "ACID_ROFF";
        }
        if (floatval(isset($master["RECEIPT_TO_CASH"]) ? $master["RECEIPT_TO_CASH"] : 0) > 0) {
            $required[] = "RECEIPT_CASH_VCH_ID";
            $required[] = "ACID_CASH_RCPT_CR";
        }
        if (floatval(isset($master["RECEIPT_TO_BANK"]) ? $master["RECEIPT_TO_BANK"] : 0) > 0) {
            $required[] = "RECEIPT_BANK_VCH_ID";
            $required[] = "ACID_BANK_RCPT_CR";
        }

        foreach (array_unique($required) as $field) {
            if (intval(isset($master[$field]) ? $master[$field] : 0) <= 0) {
                throw new RuntimeException("SALE_LEDGER_POSTING_INCOMPLETE");
            }
        }

        $ledgerIds = [];
        foreach (["ACID_PARTY", "ACID_ACCOUNT", "ACID_TAX", "DISCOUNT_LEDGER", "EXTRA_CHARGE_LEDGER", "ACID_ADJUSTMENT", "ACID_ROFF", "RECEIPT_CASH_VCH_ID", "ACID_CASH_RCPT_CR", "RECEIPT_BANK_VCH_ID", "ACID_BANK_RCPT_CR", "RECEIPT_GIFT_CARD_VCH_ID", "ACID_GIFT_CARD_RCPT_CR"] as $field) {
            $ledgerId = intval(isset($master[$field]) ? $master[$field] : 0);
            if ($ledgerId > 0) {
                $ledgerIds[$ledgerId] = true;
            }
        }

        if (!empty($ledgerIds)) {
            $placeholders = implode(",", array_fill(0, count($ledgerIds), "?"));
            $ledgerRows = $db->select(["ID"], tableName::T_INV_VOUCHER)
                    ->filter("ID IN (" . $placeholders . ")", array_keys($ledgerIds))
                    ->fetchAll();
            $found = [];
            foreach ($ledgerRows as $row) {
                $found[intval($row["ID"])] = true;
            }
            if (count($found) !== count($ledgerIds)) {
                throw new RuntimeException("SALE_LEDGER_POSTING_INCOMPLETE");
            }
        }
    }

    private function update_order_status($master, $table_id, $sanitized_ids) {
        $pdo = (new DbCompanyLoader($this->database))->pdo();
        $now = time();
        $updateMaster = $pdo->prepare(
                "UPDATE INV_VOUCHER_MASTER_ORDER
                 SET VCH_STATUS = 'BILLED', CONVERT_FROM = 'KOT ORDER', CONVERT_ID = ?, CONVERT_TO = ?,
                     STATUS_CHANGE_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?
                 WHERE ID = ? AND VCH_TYPE = 'KOT' AND VCH_STATUS = 'UNBILLED' AND IS_ACTIVE = 1"
        );
        foreach ($sanitized_ids as $order_id) {
            if (!$updateMaster->execute(array(
                        intval($master["ID"]), $master["VCH_NO"], $now, $now, intval($this->userId), intval($order_id)
                    )) || $updateMaster->rowCount() <= 0) {
                return false;
            }
        }

        $remainingStmt = $pdo->prepare(
                "SELECT COUNT(ID) AS TOTAL, IFNULL(SUM(GRAND_TOTAL), 0) AS GRAND_TOTAL
                 FROM INV_VOUCHER_MASTER_ORDER
                 WHERE VCH_TYPE = ? AND TABLE_ID = ? AND VCH_STATUS = ? AND IS_ACTIVE = ? AND ITEM_COUNT > ?"
        );
        $remainingStmt->execute(array("KOT", intval($table_id), "UNBILLED", 1, 0));
        $remaining = $remainingStmt->fetch(PDO::FETCH_ASSOC);

        $hasRemainingKot = $remaining && intval($remaining["TOTAL"]) > 0;
        $updateTable = $pdo->prepare(
                "UPDATE TABLES
                 SET STATUS = ?, CURRENT_ORDER_ID = ?, CURRENT_BILLING_AMOUNT = ?, UPDATE_BY = ?
                 WHERE ID = ? AND IS_ACTIVE = 1"
        );
        if (!$updateTable->execute(array(
                    $hasRemainingKot ? "OCCUPIED" : "BILL_PRESENTED",
                    $hasRemainingKot ? "" : intval($master["ID"]),
                    $hasRemainingKot ? floatval($remaining["GRAND_TOTAL"]) : floatval($master["GRAND_TOTAL"]),
                    intval($this->userId), intval($table_id)
                ))) {
            return false;
        }
        return true;
    }

}
