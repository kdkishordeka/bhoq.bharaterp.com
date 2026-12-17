<?php

class stock_adj_out_save extends Controller {

    private $database = null;
    private $channel = "";
    private $userId = 1;
    private $fyear = "";
    private $module = "STOCK ADJUSTMENT OUT";
    private $group = voucherGroup::ADJUSTMENT_OUT;

    public function index() {
        Session::apiHeader();
        $this->response(0, "INVALID_REQUEST", array());
    }

    public function load_item_by_barcode() {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $barcode = trim((string) filter_input(INPUT_POST, "ITEM_BARCODE"));
        if ($barcode === "") {
            $this->response(0, "BARCODE_REQUIRED");
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::V_INVENTORY_MASTER . "
                WHERE IS_ACTIVE = 1 AND (ITEM_CODE = ? OR SHORT_CODE = ? OR SKU = ?)
                ORDER BY ID DESC LIMIT 1");
        $stmt->execute(array($barcode, $barcode, $barcode));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->response(intval($row["ID"]), "TXN_SUCCESS", $row);
            return;
        }

        $this->response(0, "ITEM_NOT_FOUND");
    }

    public function load_item_by_sortcode() {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $sortcode = trim((string) filter_input(INPUT_POST, "ITEM_SORTCODE"));
        if ($sortcode === "") {
            $this->response(0, "SORTCODE_REQUIRED");
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::V_INVENTORY_MASTER . "
                WHERE IS_ACTIVE = 1 AND (SHORT_CODE = ? OR ITEM_CODE = ? OR SKU = ?)
                ORDER BY ID DESC LIMIT 1");
        $stmt->execute(array($sortcode, $sortcode, $sortcode));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->response(intval($row["ID"]), "TXN_SUCCESS", $row);
            return;
        }

        $this->response(0, "ITEM_NOT_FOUND");
    }

    public function get_product_id_by_id($id) {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::V_INVENTORY_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array(intval($id)));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $this->response(intval($row["ID"]), "TXN_SUCCESS", $row);
            return;
        }

        $this->response(0, "ITEM_NOT_FOUND");
    }

    public function stock_adj_out() {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $payload = $this->jsonPayload();
        if (!is_array($payload)) {
            $this->response(0, "INVALID_JSON");
            return;
        }

        $this->saveItem($payload, true);
    }

    public function update() {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $payload = $this->jsonPayload();
        if (!is_array($payload)) {
            $this->response(0, "INVALID_JSON");
            return;
        }

        $this->saveItem($payload, false);
    }

    public function loadVoucherItem($id) {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER . "
                WHERE MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1
                ORDER BY ID DESC");
        $stmt->execute(array(intval($id), $this->module));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->response(1, "TXN_SUCCESS", $rows ? $rows : array());
    }

    public function item_delete() {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $payload = $this->jsonPayload();
        if (!is_array($payload)) {
            $this->response(0, "INVALID_JSON");
            return;
        }

        $masterId = intval($this->arr($payload, "MASTER_ID", 0));
        $pricingId = intval($this->arr($payload, "PRICING_ID", 0));
        $itemId = intval($this->arr($payload, "ID", 0));

        if ($masterId <= 0 || ($pricingId <= 0 && $itemId <= 0)) {
            $this->response(0, "INVALID_ITEM");
            return;
        }

        try {
            $pdo = new DbCompanyLoader($this->database);
            $pdo->beginTransaction();

            $item = $this->fetchVoucherItem($pdo, $masterId, $pricingId, $itemId, true);
            if (!$item) {
                throw new Exception("ITEM_NOT_FOUND");
            }

            $this->reverseOutwardStock($pdo, $item);
            $this->updateRow($pdo, tableName::T_INV_VOUCHER, array(
                "IS_ACTIVE" => 0,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId
            ), array("ID" => intval($item["ID"])));
            $this->refreshMasterTotals($pdo, $masterId);
            $master = $this->fetchMaster($pdo, $masterId);

            $pdo->commit();
            $this->response(1, "TXN_SUCCESS", $master);
        } catch (Exception $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->response(0, $ex->getMessage());
        }
    }

    public function remove_invoice($id) {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $masterId = intval($id);
        if ($masterId <= 0) {
            $this->response(0, "INVALID_MASTER");
            return;
        }

        try {
            $pdo = new DbCompanyLoader($this->database);
            $pdo->beginTransaction();

            $master = $this->fetchMaster($pdo, $masterId, true);
            if (!$master) {
                throw new Exception("VOUCHER_NOT_FOUND");
            }

            $items = $this->fetchVoucherItems($pdo, $masterId, true);
            foreach ($items as $item) {
                $this->reverseOutwardStock($pdo, $item);
            }

            $this->updateRow($pdo, tableName::T_INV_VOUCHER, array(
                "IS_ACTIVE" => 0,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId
            ), array("MASTER_ID" => $masterId, "MODULE_TYPE" => $this->module));

            $this->updateRow($pdo, tableName::T_INV_VOUCHER_MASTER, array(
                "IS_ACTIVE" => 0,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId
            ), array("ID" => $masterId));

            $master = $this->fetchMasterById($pdo, $masterId);
            $pdo->commit();
            $this->response(1, "TXN_SUCCESS", $master);
        } catch (Exception $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->response(0, $ex->getMessage());
        }
    }

    public function duplicate($id) {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $masterId = intval($id);
        if ($masterId <= 0) {
            $this->response(0, "INVALID_MASTER");
            return;
        }

        try {
            $pdo = new DbCompanyLoader($this->database);
            $pdo->beginTransaction();

            $master = $this->fetchMaster($pdo, $masterId);
            if (!$master) {
                throw new Exception("VOUCHER_NOT_FOUND");
            }

            $newNo = $this->nextVoucherNumber($pdo);
            unset($master["ID"]);
            unset($master["UUID"]);
            $master["SL_NO"] = $newNo["SL_NO"];
            $master["PREFIX"] = $newNo["PREFIX"];
            $master["VCH_NO"] = $newNo["VCH_NO"];
            $master["LONGDATE"] = time();
            $master["CREATE_ON"] = time();
            $master["CREATE_BY"] = $this->userId;
            $master["UPDATE_ON"] = time();
            $master["UPDATE_BY"] = $this->userId;
            $master["IS_ACTIVE"] = 1;
            $newMasterId = $this->insertRow($pdo, tableName::T_INV_VOUCHER_MASTER, $this->filterMaster($master));

            $items = $this->fetchVoucherItems($pdo, $masterId, false);
            foreach ($items as $item) {
                unset($item["ID"]);
                unset($item["UUID"]);
                $item["MASTER_ID"] = $newMasterId;
                $item["MODULE_ID"] = $newMasterId;
                $item["VCH_NO"] = $newNo["VCH_NO"];
                $item["LONGDATE"] = $master["LONGDATE"];
                $item["CREATE_ON"] = time();
                $item["CREATE_BY"] = $this->userId;
                $item["UPDATE_ON"] = time();
                $item["UPDATE_BY"] = $this->userId;
                $item["IS_ACTIVE"] = 1;
                $this->applyOutwardStock($pdo, $item);
                $this->insertRow($pdo, tableName::T_INV_VOUCHER, $this->filterItem($item));
            }

            $this->refreshMasterTotals($pdo, $newMasterId);
            $newMaster = $this->fetchMaster($pdo, $newMasterId);
            $pdo->commit();
            $this->response($newMasterId, "TXN_SUCCESS", $newMaster);
        } catch (Exception $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->response(0, $ex->getMessage());
        }
    }

    public function update_amount() {
        $this->updateMasterAmounts(array("EXTRA_CHARGE_HEAD", "EXTRA_CHARGE", "ADJUSTMENT"));
    }

    public function change_ledger() {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $data = filter_input_array(INPUT_POST);
        $masterId = intval($this->arr($data, "MASTER_ID", 0));
        $ledgerId = intval($this->arr($data, "LEDGER_ID", 0));
        $ledgerName = trim((string) $this->arr($data, "LEDGER_NAME", ""));

        if ($masterId <= 0 || $ledgerId <= 0) {
            $this->response(0, "INVALID_LEDGER");
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $this->updateRow($pdo, tableName::T_INV_VOUCHER_MASTER, array(
            "LEDGER_ID" => $ledgerId,
            "LEDGER_NAME" => $ledgerName,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ), array("ID" => $masterId, "VCH_TYPE" => $this->module));

        $this->updateRow($pdo, tableName::T_INV_VOUCHER, array(
            "LEDGER_ID" => $ledgerId,
            "LEDGER_NAME" => $ledgerName,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ), array("MASTER_ID" => $masterId, "MODULE_TYPE" => $this->module));

        $this->response(1, "TXN_SUCCESS", $this->fetchMaster($pdo, $masterId));
    }

    public function change_date() {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $data = filter_input_array(INPUT_POST);
        $masterId = intval($this->arr($data, "ID", 0));
        $date = intval($this->arr($data, "DATE", 0));
        if ($masterId <= 0 || $date <= 0) {
            $this->response(0, "INVALID_DATE");
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $this->updateRow($pdo, tableName::T_INV_VOUCHER_MASTER, array(
            "LONGDATE" => $date,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ), array("ID" => $masterId, "VCH_TYPE" => $this->module));

        $this->updateRow($pdo, tableName::T_INV_VOUCHER, array(
            "LONGDATE" => $date,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ), array("MASTER_ID" => $masterId, "MODULE_TYPE" => $this->module));

        $this->response(1, "TXN_SUCCESS", $this->fetchMaster($pdo, $masterId));
    }

    public function change_voucher_no($id) {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $data = filter_input_array(INPUT_POST);
        $voucherNo = trim((string) $this->arr($data, "VOUCHER_NO", ""));
        $masterId = intval($id);
        if ($masterId <= 0 || $voucherNo === "") {
            $this->response(0, "INVALID_VOUCHER_NO");
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $stmt = $pdo->prepare("SELECT ID FROM " . tableName::T_INV_VOUCHER_MASTER . "
                WHERE VCH_TYPE = ? AND VCH_NO = ? AND ID <> ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array($this->module, $voucherNo, $masterId));
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->response(0, "DUPLICATE_VOUCHER_NO");
            return;
        }

        $this->updateRow($pdo, tableName::T_INV_VOUCHER_MASTER, array(
            "VCH_NO" => $voucherNo,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ), array("ID" => $masterId, "VCH_TYPE" => $this->module));

        $this->updateRow($pdo, tableName::T_INV_VOUCHER, array(
            "VCH_NO" => $voucherNo,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ), array("MASTER_ID" => $masterId, "MODULE_TYPE" => $this->module));

        $this->response(1, "TXN_SUCCESS", $this->fetchMaster($pdo, $masterId));
    }

    public function change_notes() {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $data = filter_input_array(INPUT_POST);
        $masterId = intval($this->arr($data, "ID", 0));
        if ($masterId <= 0) {
            $this->response(0, "INVALID_MASTER");
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $this->updateRow($pdo, tableName::T_INV_VOUCHER_MASTER, array(
            "NOTES" => trim((string) $this->arr($data, "NOTES", "")),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ), array("ID" => $masterId, "VCH_TYPE" => $this->module));

        $this->response(1, "TXN_SUCCESS", $this->fetchMaster($pdo, $masterId));
    }

    private function saveItem($payload, $allowCreateMaster) {
        $masterId = intval($this->arr($payload, "MASTER_ID", 0));
        $pricingId = intval($this->arr($payload, "PRICING_ID", 0));
        $godownId = intval($this->arr($payload, "GODOWN_ID", 0));
        if (!settings::isGodownEnabled()) {
            $godownId = 1;
            $payload["GODOWN_ID"] = 1;
        } else {
            if ($godownId <= 0 && class_exists('Session')) {
                $godownId = Session::getActiveGodownId();
            }
            if ($godownId <= 0) {
                $this->response(0, "GODOWN_REQUIRED");
                return;
            }
            $payload["GODOWN_ID"] = $godownId;
        }
        $qty = $this->itemQty($payload);

        if ($pricingId <= 0 || $qty <= 0) {
            $this->response(0, "INVALID_ITEM_QTY");
            return;
        }

        try {
            $pdo = new DbCompanyLoader($this->database);
            $pdo->beginTransaction();

            $stock = $this->fetchStock($pdo, $pricingId, $godownId, true);
            if (!$stock) {
                throw new Exception("STOCK_ROW_NOT_FOUND");
            }
            if ($godownId <= 0) {
                $godownId = intval($stock["GODOWN_ID"]);
                $payload["GODOWN_ID"] = $godownId;
            }

            if ($masterId <= 0) {
                if (!$allowCreateMaster) {
                    throw new Exception("MASTER_REQUIRED");
                }
                $masterId = $this->createMaster($pdo, $payload, $stock);
                $payload["MASTER_ID"] = $masterId;
                $master = $this->fetchMaster($pdo, $masterId, true);
            } else {
                $master = $this->fetchMaster($pdo, $masterId, true);
                if (!$master) {
                    throw new Exception("VOUCHER_NOT_FOUND");
                }
                if (array_key_exists("NOTES", $payload)) {
                    $this->updateRow($pdo, tableName::T_INV_VOUCHER_MASTER, array(
                        "NOTES" => trim((string) $this->arr($payload, "NOTES", "")),
                        "UPDATE_ON" => time(),
                        "UPDATE_BY" => $this->userId
                    ), array("ID" => $masterId, "VCH_TYPE" => $this->module));
                }
            }

            $payload["VCH_NO"] = $master["VCH_NO"];
            $payload["LONGDATE"] = $master["LONGDATE"];
            $payload = $this->prepareItemPayload($payload, $masterId);
            $existing = $this->fetchVoucherItem($pdo, $masterId, $pricingId, intval($this->arr($payload, "ID", 0)), true);
            if ($existing) {
                $this->reverseOutwardStock($pdo, $existing);
                $this->applyOutwardStock($pdo, $payload);
                $this->updateRow($pdo, tableName::T_INV_VOUCHER, $this->filterItem($payload), array("ID" => intval($existing["ID"])));
            } else {
                $this->applyOutwardStock($pdo, $payload);
                $this->insertRow($pdo, tableName::T_INV_VOUCHER, $this->filterItem($payload));
            }

            $this->refreshMasterTotals($pdo, $masterId);
            $master = $this->fetchMaster($pdo, $masterId);

            $pdo->commit();
            $this->response($masterId, "TXN_SUCCESS", $master);
        } catch (Exception $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->response(0, $ex->getMessage());
        }
    }

    private function createMaster($pdo, $payload, $stock) {
        $voucherNo = $this->nextVoucherNumber($pdo);
        $longdate = intval($this->arr($payload, "LONGDATE", time()));
        if ($longdate <= 0) {
            $longdate = time();
        }

        $data = array(
            "VCH_GROUP" => $this->group,
            "VCH_TYPE" => $this->module,
            "DOCUMENT_TYPE" => $this->module,
            "TRANSACTION_TYPE" => "OUT",
            "CATEGORY" => $this->module,
            "LEDGER_ID" => intval($this->arr($payload, "LEDGER_ID", 1)),
            "LEDGER_NAME" => $this->arr($payload, "LEDGER_NAME", ""),
            "NOTES" => $this->arr($payload, "NOTES", ""),
            "FYEAR" => $this->fyear,
            "SL_NO" => $voucherNo["SL_NO"],
            "PREFIX" => $voucherNo["PREFIX"],
            "VCH_NO" => $voucherNo["VCH_NO"],
            "PRINT_NAME" => $this->module,
            "INVENTORY_IO" => "OUT",
            "LONGDATE" => $longdate,
            "GODOWN_ID" => intval($stock["GODOWN_ID"]),
            "GODOWN_ID_OUT" => intval($stock["GODOWN_ID"]),
            "GODOWN_NAME" => $this->arr($stock, "GODOWN_NAME", ""),
            "VCH_STATUS" => "Active",
            "STATUS_CHANGE_ON" => time(),
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );

        return $this->insertRow($pdo, tableName::T_INV_VOUCHER_MASTER, $this->filterMaster($data));
    }

    private function prepareItemPayload($payload, $masterId) {
        $payload["MASTER_ID"] = $masterId;
        $payload["MODULE_TYPE"] = $this->module;
        $payload["MODULE_ID"] = $masterId;
        $payload["VCH_TYPE"] = $this->module;
        $payload["VOUCHER_GROUP"] = $this->group;
        $payload["CATEGORY"] = $this->module;
        $payload["IO_TYPE"] = "OUT";
        $payload["PARTICULARS"] = $this->module . " : " . $this->arr($payload, "VCH_NO", "");
        $payload["QNTY_BILLED"] = $this->itemQty($payload);
        $payload["QNTY_SHIPPED"] = $payload["QNTY_BILLED"];
        $payload["DEBIT"] = 0;
        $payload["CREDIT"] = floatval($this->arr($payload, "COST_TOTAL_EXCL_TAX", $this->arr($payload, "TOTAL_AMOUNT_EXCL_TAX", 0)));
        $payload["CRDR"] = "Cr";
        $payload["BALANCE"] = -$payload["CREDIT"];
        $payload["ITEM_CURRENCY"] = $this->arr($payload, "ITEM_CURRENCY", "INR");
        $payload["CONVERSION_RATE"] = floatval($this->arr($payload, "CONVERSION_RATE", 1));
        $payload["IS_ACTIVE"] = 1;
        $payload["UPDATE_ON"] = time();
        $payload["UPDATE_BY"] = $this->userId;
        if (!isset($payload["CREATE_ON"]) || intval($payload["CREATE_ON"]) <= 0) {
            $payload["CREATE_ON"] = time();
        }
        if (!isset($payload["CREATE_BY"]) || intval($payload["CREATE_BY"]) <= 0) {
            $payload["CREATE_BY"] = $this->userId;
        }

        return $payload;
    }

    private function applyOutwardStock($pdo, $item) {
        $pricingId = intval($this->arr($item, "PRICING_ID", 0));
        $godownId = intval($this->arr($item, "GODOWN_ID", 0));
        $qty = $this->itemQty($item);
        $stock = $this->fetchStock($pdo, $pricingId, $godownId, true);
        if (!$stock) {
            throw new Exception("STOCK_ROW_NOT_FOUND");
        }

        if (floatval($stock["CLOSING_STOCK"]) < $qty) {
            throw new Exception("INSUFFICIENT_STOCK");
        }

        $outward = floatval($stock["OUTWARD_STOCK"]) + $qty;
        $closing = floatval($stock["CLOSING_STOCK"]) - $qty;
        $this->writeStock($pdo, $stock, $outward, $closing);
    }

    private function reverseOutwardStock($pdo, $item) {
        $pricingId = intval($this->arr($item, "PRICING_ID", 0));
        $godownId = intval($this->arr($item, "GODOWN_ID", 0));
        $qty = $this->itemQty($item);
        $stock = $this->fetchStock($pdo, $pricingId, $godownId, true);
        if (!$stock) {
            throw new Exception("STOCK_ROW_NOT_FOUND");
        }

        $outward = max(0, floatval($stock["OUTWARD_STOCK"]) - $qty);
        $closing = floatval($stock["CLOSING_STOCK"]) + $qty;
        $this->writeStock($pdo, $stock, $outward, $closing);
    }

    private function writeStock($pdo, $stock, $outward, $closing) {
        $cost = floatval($this->arr($stock, "COST_WITHOUT_TAX_SU", 0));
        if ($cost <= 0) {
            $cost = floatval($this->arr($stock, "COST_WITHOUT_TAX", 0));
        }

        $this->updateRow($pdo, tableName::T_INVENTORY_STOCK_PRICE, array(
            "OUTWARD_STOCK" => $outward,
            "OUTWARD_VALUE" => $outward * $cost,
            "CLOSING_STOCK" => $closing,
            "CLOSING_VALUE" => $closing * $cost,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ), array("ID" => intval($stock["ID"])));
    }

    private function refreshMasterTotals($pdo, $masterId) {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS ITEM_COUNT,
                       COALESCE(SUM(QNTY_BILLED), 0) AS TOTAL_QNTY,
                       COALESCE(SUM(MRP_TOTAL), 0) AS SUM_MRP,
                       COALESCE(SUM(BILLED_AMOUNT), 0) AS SUM_BILLED_AMOUNT,
                       COALESCE(SUM(BILLED_AMOUNT_INCL_TAX), 0) AS SUM_BILLED_AMOUNT_INCL_TAX,
                       COALESCE(SUM(BILLED_AMOUNT_EXCL_TAX), 0) AS SUM_BILLED_AMOUNT_EXCL_TAX,
                       COALESCE(SUM(TOTAL_TREAD_DISC), 0) AS SUM_TREAD_DISCOUNT,
                       COALESCE(SUM(TOTAL_TREAD_DISC_INCL_TAX), 0) AS SUM_TREAD_DISCOUNT_INCL_TAX,
                       COALESCE(SUM(TOTAL_TREAD_DISC_EXCL_TAX), 0) AS SUM_TREAD_DISCOUNT_EXCL_TAX,
                       COALESCE(SUM(TOTAL_DISC_AMOUNT), 0) AS TOTAL_DISC_AMOUNT,
                       COALESCE(SUM(ITEM_TOTAL), 0) AS SUM_ITEM_TOTAL,
                       COALESCE(SUM(ITEM_TOTAL_EXCL_TAX), 0) AS TAXABLE_VALUE,
                       COALESCE(SUM(TOTAL_TAX), 0) AS TAX_AMOUNT,
                       COALESCE(SUM(TOTAL_CESS_AMOUNT), 0) AS TOTAL_CESS_VALUE,
                       COALESCE(SUM(TOTAL_AMOUNT), 0) AS TOTAL_AMOUNT,
                       COALESCE(SUM(COST_TOTAL), 0) AS SUM_COST_TOTAL,
                       COALESCE(SUM(COST_TOTAL_INCL_TAX), 0) AS SUM_COST_TOTAL_INCL_TAX,
                       COALESCE(SUM(COST_TOTAL_EXCL_TAX), 0) AS SUM_COST_TOTAL_EXCL_TAX,
                       COALESCE(SUM(PROFIT_AMOUNT), 0) AS SUM_PROFIT_AMOUNT
                FROM " . tableName::T_INV_VOUCHER . "
                WHERE MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1");
        $stmt->execute(array($masterId, $this->module));
        $totals = $stmt->fetch(PDO::FETCH_ASSOC);

        $master = $this->fetchMasterById($pdo, $masterId);
        $extra = floatval($this->arr($master, "EXTRA_CHARGE", 0));
        $adjustment = floatval($this->arr($master, "ADJUSTMENT", 0));
        $discount = floatval($this->arr($master, "CASH_DISC_AMOUNT", 0));
        $totalAmount = floatval($totals["TOTAL_AMOUNT"]);
        $grandTotal = round(($totalAmount + $extra) - $adjustment - $discount);
        $beforeRound = ($totalAmount + $extra) - $adjustment - $discount;

        $updates = array(
            "ITEM_COUNT" => intval($totals["ITEM_COUNT"]),
            "TOTAL_QNTY" => floatval($totals["TOTAL_QNTY"]),
            "SUM_MRP" => floatval($totals["SUM_MRP"]),
            "SUM_BILLED_AMOUNT" => floatval($totals["SUM_BILLED_AMOUNT"]),
            "SUM_BILLED_AMOUNT_INCL_TAX" => floatval($totals["SUM_BILLED_AMOUNT_INCL_TAX"]),
            "SUM_BILLED_AMOUNT_EXCL_TAX" => floatval($totals["SUM_BILLED_AMOUNT_EXCL_TAX"]),
            "SUM_TREAD_DISCOUNT" => floatval($totals["SUM_TREAD_DISCOUNT"]),
            "SUM_TREAD_DISCOUNT_INCL_TAX" => floatval($totals["SUM_TREAD_DISCOUNT_INCL_TAX"]),
            "SUM_TREAD_DISCOUNT_EXCL_TAX" => floatval($totals["SUM_TREAD_DISCOUNT_EXCL_TAX"]),
            "TOTAL_DISC_AMOUNT" => floatval($totals["TOTAL_DISC_AMOUNT"]) + $discount,
            "SUM_ITEM_TOTAL" => floatval($totals["SUM_ITEM_TOTAL"]),
            "TAXABLE_VALUE" => floatval($totals["TAXABLE_VALUE"]),
            "TAX_AMOUNT" => floatval($totals["TAX_AMOUNT"]),
            "TOTAL_CESS_VALUE" => floatval($totals["TOTAL_CESS_VALUE"]),
            "TOTAL_AMOUNT" => $totalAmount,
            "NET_TOTAL_BEFORE_ROUND" => $beforeRound,
            "ROUND_OFF" => $beforeRound - $grandTotal,
            "GRAND_TOTAL" => $grandTotal,
            "PAYABLE_AMOUNT" => $grandTotal,
            "OUTSTANDING_BALANCE" => $grandTotal - floatval($this->arr($master, "RECEIPT_TOTAL", 0)),
            "SUM_COST_TOTAL" => floatval($totals["SUM_COST_TOTAL"]),
            "SUM_COST_TOTAL_INCL_TAX" => floatval($totals["SUM_COST_TOTAL_INCL_TAX"]),
            "SUM_COST_TOTAL_EXCL_TAX" => floatval($totals["SUM_COST_TOTAL_EXCL_TAX"]),
            "SUM_PROFIT_AMOUNT" => floatval($totals["SUM_PROFIT_AMOUNT"]),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        );

        $this->updateRow($pdo, tableName::T_INV_VOUCHER_MASTER, $updates, array("ID" => $masterId));
    }

    private function updateMasterAmounts($allowed) {
        if (!$this->initAuth()) {
            $this->response(-1, "UNAUTHORIZED");
            return;
        }

        $data = filter_input_array(INPUT_POST);
        $masterId = intval($this->arr($data, "ID", 0));
        if ($masterId <= 0) {
            $this->response(0, "INVALID_MASTER");
            return;
        }

        $updates = array();
        foreach ($allowed as $key) {
            if (isset($data[$key])) {
                $updates[$key] = $data[$key];
            }
        }
        $updates["UPDATE_ON"] = time();
        $updates["UPDATE_BY"] = $this->userId;

        try {
            $pdo = new DbCompanyLoader($this->database);
            $pdo->beginTransaction();
            $this->updateRow($pdo, tableName::T_INV_VOUCHER_MASTER, $updates, array("ID" => $masterId, "VCH_TYPE" => $this->module));
            $this->refreshMasterTotals($pdo, $masterId);
            $master = $this->fetchMaster($pdo, $masterId);
            $pdo->commit();
            $this->response(1, "TXN_SUCCESS", $master);
        } catch (Exception $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->response(0, $ex->getMessage());
        }
    }

    private function fetchStock($pdo, $pricingId, $godownId, $lock) {
        $sql = "SELECT * FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ?";
        $values = array(intval($pricingId));
        if (intval($godownId) > 0) {
            $sql .= " AND GODOWN_ID = ?";
            $values[] = intval($godownId);
        }
        $sql .= " AND IS_ACTIVE = 1 LIMIT 1";
        if ($lock) {
            $sql .= " FOR UPDATE";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function fetchVoucherItem($pdo, $masterId, $pricingId, $itemId, $lock) {
        if ($itemId > 0) {
            $sql = "SELECT * FROM " . tableName::T_INV_VOUCHER . " WHERE ID = ? AND MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1 LIMIT 1";
            if ($lock) {
                $sql .= " FOR UPDATE";
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array($itemId, $masterId, $this->module));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        }

        if ($pricingId <= 0) {
            return null;
        }

        $sql = "SELECT * FROM " . tableName::T_INV_VOUCHER . " WHERE MASTER_ID = ? AND MODULE_TYPE = ? AND PRICING_ID = ? AND IS_ACTIVE = 1 LIMIT 1";
        if ($lock) {
            $sql .= " FOR UPDATE";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($masterId, $this->module, $pricingId));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function fetchVoucherItems($pdo, $masterId, $lock) {
        $sql = "SELECT * FROM " . tableName::T_INV_VOUCHER . " WHERE MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1";
        if ($lock) {
            $sql .= " FOR UPDATE";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($masterId, $this->module));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $rows ? $rows : array();
    }

    private function fetchMaster($pdo, $masterId, $lock = false) {
        $sql = "SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND VCH_TYPE = ? AND IS_ACTIVE = 1 LIMIT 1";
        if ($lock) {
            $sql .= " FOR UPDATE";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array($masterId, $this->module));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function fetchMasterById($pdo, $masterId) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? LIMIT 1");
        $stmt->execute(array($masterId));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function nextVoucherNumber($pdo) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_TYPES . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array($this->group));
        $setup = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("SELECT MAX(CAST(SL_NO AS UNSIGNED)) AS SL_NO FROM " . tableName::T_INV_VOUCHER_MASTER . "
                WHERE FYEAR = ? AND VCH_TYPE = ?");
        $stmt->execute(array($this->fyear, $this->module));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $sl = intval($this->arr($row, "SL_NO", 0)) + 1;

        $prefix = $setup ? $this->arr($setup, "VOUCHER_PREFIX", "ADJST") : "ADJST";
        $vchNo = $this->fyear . "/" . $sl;
        if ($prefix !== "") {
            $vchNo = $prefix . "/" . $vchNo;
        }

        return array("SL_NO" => $sl, "PREFIX" => $prefix, "VCH_NO" => $vchNo);
    }

    private function insertRow($pdo, $table, $data) {
        if (count($data) === 0) {
            throw new Exception("NO_INSERT_DATA");
        }
        $columns = array_keys($data);
        $marks = array_fill(0, count($columns), "?");
        $stmt = $pdo->prepare("INSERT INTO " . $table . " (" . implode(", ", $columns) . ") VALUES (" . implode(", ", $marks) . ")");
        $stmt->execute(array_values($data));
        return intval($pdo->lastInsertId());
    }

    private function updateRow($pdo, $table, $data, $where) {
        if (count($data) === 0 || count($where) === 0) {
            return 0;
        }
        $sets = array();
        foreach (array_keys($data) as $column) {
            $sets[] = $column . " = ?";
        }
        $wheres = array();
        foreach (array_keys($where) as $column) {
            $wheres[] = $column . " = ?";
        }
        $stmt = $pdo->prepare("UPDATE " . $table . " SET " . implode(", ", $sets) . " WHERE " . implode(" AND ", $wheres));
        $stmt->execute(array_merge(array_values($data), array_values($where)));
        return 1;
    }

    private function filterMaster($data) {
        return $this->filterColumns($data, array_keys(TableColumns::invVoucherMasterColumns));
    }

    private function filterItem($data) {
        return $this->filterColumns($data, array_keys(TableColumns::invVoucherItemColumns));
    }

    private function filterColumns($data, $allowed) {
        $out = array();
        foreach ($allowed as $column) {
            if (array_key_exists($column, $data)) {
                $out[$column] = $data[$column];
            }
        }
        return $out;
    }

    private function itemQty($item) {
        $qty = floatval($this->arr($item, "QNTY_BILLED", 0));
        if ($qty <= 0) {
            $qty = floatval($this->arr($item, "QNTY", 0));
        }
        return $qty;
    }

    private function jsonPayload() {
        $raw = file_get_contents("php://input");
        return json_decode($raw, true);
    }

    private function initAuth() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->userId = intval($auth->getUid());
        $this->fyear = $auth->getFy();
        return $isAuth;
    }

    private function response($success, $message = "TXN_FAILED", $rs = array()) {
        echo json_encode(array("SUCCESS" => $success, "MASSAGE" => $message, "RS" => $rs));
    }

    private function arr($arr, $key, $default = null) {
        return is_array($arr) && array_key_exists($key, $arr) ? $arr[$key] : $default;
    }
}

