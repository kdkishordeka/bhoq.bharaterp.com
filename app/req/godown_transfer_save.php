<?php

class godown_transfer_save extends Controller {

    private $auth = null;
    private $database = null;
    private $userId = 1;
    private $fyear = "";

    public function index() {
        Session::apiHeader();
        echo json_encode(["SUCCESS" => 0, "MASSAGE" => "INVALID_REQUEST", "RS" => []]);
    }

    public function search_items() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("create_or_update")) {
            $this->permissionDenied($response);
            return;
        }

        $godownId = intval(filter_input(INPUT_POST, "GODOWN_ID"));
        $term = trim((string) filter_input(INPUT_POST, "TERM"));

        if ($godownId <= 0) {
            $response["MASSAGE"] = "GODOWN_REQUIRED";
            echo json_encode($response);
            return;
        }

        $db = new DbCompanyLoader($this->database);
        $query = $db->select([
                    "ID", "INV_ID", "ITEM_CODE", "ITEM_NAME", "HSN_CODE", "UNIT",
                    "GODOWN_ID", "CLOSING_STOCK", "COST_WITHOUT_TAX_SU",
                    "PRICE_WITHOUT_TAX_SU", "MRP"
                        ], tableName::V_INVENTORY_MASTER)
                ->where(["GODOWN_ID" => $godownId]);

        if ($term !== "") {
            $query->filter("(ITEM_NAME LIKE ? OR ITEM_CODE LIKE ? OR SHORT_CODE LIKE ?)", [
                "%" . $term . "%",
                "%" . $term . "%",
                "%" . $term . "%"
            ]);
        }

        $rows = $query->filter("CLOSING_STOCK > ?", [0])
                ->order("ITEM_NAME", "ASC")
                ->limit(25)
                ->fetchAll();

        if ($rows && count($rows) > 0) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        }

        echo json_encode($response);
    }

    public function load_item_by_barcode() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("create_or_update")) {
            $this->permissionDenied($response);
            return;
        }

        $godownId = intval(filter_input(INPUT_POST, "GODOWN_ID"));
        $barcode = trim((string) filter_input(INPUT_POST, "BARCODE"));
        if ($godownId <= 0) {
            $response["MASSAGE"] = "GODOWN_REQUIRED";
            echo json_encode($response);
            return;
        }
        if ($barcode === "") {
            $response["MASSAGE"] = "BARCODE_REQUIRED";
            echo json_encode($response);
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $sql = "SELECT ID, INV_ID, ITEM_CODE, ITEM_NAME, HSN_CODE, UNIT, GODOWN_ID,
                       CLOSING_STOCK, COST_WITHOUT_TAX_SU, PRICE_WITHOUT_TAX_SU, MRP
                FROM " . tableName::V_INVENTORY_MASTER . "
                WHERE GODOWN_ID = ? AND CLOSING_STOCK > 0
                  AND (ITEM_CODE = ? OR SHORT_CODE = ? OR SKU = ? OR ID IN (
                      SELECT PRICE_ID FROM " . tableName::T_BARCODE_PRINT . " WHERE (ID = ? OR PRICE_ID = ? OR ITEM_ID = ?) AND IS_ACTIVE = 1
                  ))
                ORDER BY ID DESC
                LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$godownId, $barcode, $barcode, $barcode, $barcode, $barcode, $barcode]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $response["SUCCESS"] = intval($row["ID"]);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $row;
        } else {
            $response["MASSAGE"] = "ITEM_NOT_FOUND_OR_NO_STOCK";
        }

        echo json_encode($response);
    }

    public function save() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());
        $this->fyear = $this->auth->getFy();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("create")) {
            $this->permissionDenied($response);
            return;
        }

        $payload = json_decode(file_get_contents("php://input"), true);
        if (!is_array($payload)) {
            $response["MASSAGE"] = "INVALID_JSON";
            echo json_encode($response);
            return;
        }

        $fromGodownId = intval(isset($payload["FROM_GODOWN_ID"]) ? $payload["FROM_GODOWN_ID"] : 0);
        $toGodownId = intval(isset($payload["TO_GODOWN_ID"]) ? $payload["TO_GODOWN_ID"] : 0);
        $items = isset($payload["ITEMS"]) && is_array($payload["ITEMS"]) ? $payload["ITEMS"] : [];
        $longdate = $this->parseDate(isset($payload["LONGDATE"]) ? $payload["LONGDATE"] : "");
        $remarks = trim((string) (isset($payload["REMARKS"]) ? $payload["REMARKS"] : ""));

        if ($fromGodownId <= 0 || $toGodownId <= 0) {
            $response["MASSAGE"] = "GODOWN_REQUIRED";
            echo json_encode($response);
            return;
        }

        if ($fromGodownId === $toGodownId) {
            $response["MASSAGE"] = "FROM_TO_GODOWN_SAME";
            echo json_encode($response);
            return;
        }

        if (count($items) === 0) {
            $response["MASSAGE"] = "ITEM_REQUIRED";
            echo json_encode($response);
            return;
        }

        try {
            $pdo = new DbCompanyLoader($this->database);
            $pdo->beginTransaction();

            $fromGodown = $this->fetchGodown($pdo, $fromGodownId);
            $toGodown = $this->fetchGodown($pdo, $toGodownId);
            if (!$fromGodown || !$toGodown) {
                throw new Exception("INVALID_GODOWN");
            }

            $voucherNumber = $this->buildTransferVoucherNumber($pdo);
            $slNo = $voucherNumber["SL_NO"];
            $voucherNo = $voucherNumber["VCH_NO"];
            $now = time();

            $masterId = $this->insertMaster($pdo, [
                "VCH_GROUP" => voucherGroup::TRANSFER_OUT,
                "VCH_TYPE" => voucherNames::GODOWN_TRANSFER,
                "DOCUMENT_TYPE" => "GODOWN TRANSFER",
                "TRANSACTION_TYPE" => "TRANSFER",
                "CATEGORY" => voucherNames::GODOWN_TRANSFER,
                "LEDGER_ID" => 1,
                "LEDGER_NAME" => "Godown Transfer",
                "PARTICULARS" => $remarks,
                "GODOWN_ID_IN" => $toGodownId,
                "GODOWN_ID_OUT" => $fromGodownId,
                "GODOWN_ID" => $fromGodownId,
                "GODOWN_NAME" => $fromGodown["GODOWN_NAME"],
                "FYEAR" => $this->fyear,
                "SL_NO" => $slNo,
                "PREFIX" => $voucherNumber["PREFIX"],
                "VCH_NO" => $voucherNo,
                "PRINT_NAME" => $voucherNumber["PRINT_NAME"],
                "INVENTORY_IO" => "TRANSFER",
                "LONGDATE" => $longdate,
                "VCH_STATUS" => "Active",
                "STATUS_CHANGE_ON" => $now,
                "GRAND_TOTAL" => 0,
                "CREATE_ON" => $now,
                "CREATE_BY" => $this->userId,
                "UPDATE_ON" => $now,
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            ]);

            $totalQty = 0;
            foreach ($items as $item) {
                $pricingId = intval(isset($item["PRICING_ID"]) ? $item["PRICING_ID"] : 0);
                $qty = floatval(isset($item["QNTY"]) ? $item["QNTY"] : 0);
                if ($pricingId <= 0 || $qty <= 0) {
                    throw new Exception("INVALID_ITEM");
                }

                $source = $this->fetchStockRow($pdo, $pricingId, $fromGodownId, true);
                if (!$source) {
                    throw new Exception("SOURCE_STOCK_NOT_FOUND");
                }
                if (floatval($source["CLOSING_STOCK"]) < $qty) {
                    throw new Exception("INSUFFICIENT_STOCK: " . $source["ITEM_NAME"]);
                }

                $target = $this->fetchStockByInvGodown($pdo, intval($source["INV_ID"]), $toGodownId);
                if (!$target) {
                    $targetId = $this->cloneStockRow($pdo, $source, $toGodownId, $qty);
                    $target = $this->fetchStockRow($pdo, $targetId, $toGodownId, true);
                } else {
                    $this->increaseTargetStock($pdo, $target, $qty);
                }

                $this->decreaseSourceStock($pdo, $source, $qty);
                $this->insertTransferItems($pdo, $masterId, $voucherNo, $longdate, $source, $target, $fromGodownId, $toGodownId, $qty, $remarks);
                $totalQty += $qty;
            }

            $this->updateMasterTotals($pdo, $masterId, $totalQty);
            $master = $this->fetchMaster($pdo, $masterId);

            $pdo->commit();
            $response["SUCCESS"] = $masterId;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $master;
        } catch (Exception $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $ex->getMessage();
        }

        echo json_encode($response);
    }

    public function load($id) {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("read_or_update")) {
            $this->permissionDenied($response);
            return;
        }

        $pdo = new DbCompanyLoader($this->database);
        $master = $this->fetchMaster($pdo, intval($id));
        if (!$master || $master["VCH_TYPE"] !== voucherNames::GODOWN_TRANSFER) {
            $response["MASSAGE"] = "TRANSFER_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $items = $this->fetchTransferOutItems($pdo, intval($id));
        $response["SUCCESS"] = intval($id);
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["RS"] = ["MASTER" => $master, "ITEMS" => $items];
        echo json_encode($response);
    }

    public function update($id) {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());
        $this->fyear = $this->auth->getFy();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("update")) {
            $this->permissionDenied($response);
            return;
        }

        $payload = json_decode(file_get_contents("php://input"), true);
        if (!is_array($payload)) {
            $response["MASSAGE"] = "INVALID_JSON";
            echo json_encode($response);
            return;
        }

        try {
            $pdo = new DbCompanyLoader($this->database);
            $pdo->beginTransaction();

            $master = $this->fetchMasterForUpdate($pdo, intval($id));
            if (!$master || $master["VCH_TYPE"] !== voucherNames::GODOWN_TRANSFER || intval($master["IS_ACTIVE"]) !== 1) {
                throw new Exception("TRANSFER_NOT_FOUND");
            }

            $this->reverseTransferStock($pdo, intval($id));
            $this->deactivateTransferItems($pdo, intval($id));
            $updatedMaster = $this->applyTransferPayload($pdo, $payload, intval($id), $master);

            $pdo->commit();
            $response["SUCCESS"] = intval($id);
            $response["MASSAGE"] = "TXN_UPDATED";
            $response["RS"] = $updatedMaster;
        } catch (Exception $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $ex->getMessage();
        }

        echo json_encode($response);
    }

    public function cancel($id) {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("delete")) {
            $this->permissionDenied($response);
            return;
        }

        try {
            $pdo = new DbCompanyLoader($this->database);
            $pdo->beginTransaction();

            $master = $this->fetchMasterForUpdate($pdo, intval($id));
            if (!$master || $master["VCH_TYPE"] !== voucherNames::GODOWN_TRANSFER || intval($master["IS_ACTIVE"]) !== 1) {
                throw new Exception("TRANSFER_NOT_FOUND");
            }

            $this->reverseTransferStock($pdo, intval($id));
            $this->deactivateTransferItems($pdo, intval($id));

            $stmt = $pdo->prepare("UPDATE " . tableName::T_INV_VOUCHER_MASTER . " SET IS_ACTIVE = 0, VCH_STATUS = 'Cancelled', STATUS_CHANGE_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?, PARTICULARS = CONCAT(IFNULL(PARTICULARS, ''), ' [CANCELLED]') WHERE ID = ?");
            $stmt->execute([time(), time(), $this->userId, intval($id)]);

            $pdo->commit();
            $response["SUCCESS"] = intval($id);
            $response["MASSAGE"] = "TXN_CANCELLED";
        } catch (Exception $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $ex->getMessage();
        }

        echo json_encode($response);
    }

    public function datewise() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("read")) {
            $this->permissionDenied($response);
            return;
        }

        $startDate = trim((string) filter_input(INPUT_POST, "START_DATE"));
        $endDate = trim((string) filter_input(INPUT_POST, "END_DATE"));
        $search = trim((string) filter_input(INPUT_POST, "SEARCH"));
        $from = $this->parseDate($startDate === "" ? date("d-m-Y") : $startDate);
        $to = $this->parseDate($endDate === "" ? date("d-m-Y") : $endDate) + 86399;

        $db = new DbCompanyLoader($this->database);
        $query = $db->select([
                    "ID", "UUID", "LONGDATE", "VCH_NO", "PARTICULARS",
                    "GODOWN_ID_OUT", "GODOWN_ID_IN", "TOTAL_QNTY", "VCH_STATUS", "IS_ACTIVE", "CREATE_ON"
                        ], tableName::T_INV_VOUCHER_MASTER)
                ->where(["VCH_TYPE" => voucherNames::GODOWN_TRANSFER])
                ->filter("LONGDATE BETWEEN ? AND ?", [$from, $to]);

        if ($search !== "") {
            $query->filter("(VCH_NO LIKE ? OR PARTICULARS LIKE ? OR GODOWN_ID_OUT IN (SELECT ID FROM " . tableName::T_INVENTORY_GODOWN . " WHERE GODOWN_NAME LIKE ?) OR GODOWN_ID_IN IN (SELECT ID FROM " . tableName::T_INVENTORY_GODOWN . " WHERE GODOWN_NAME LIKE ?) OR ID IN (SELECT MASTER_ID FROM " . tableName::T_INV_VOUCHER . " WHERE VCH_TYPE = ? AND IS_ACTIVE = 1 AND (ITEM_NAME LIKE ? OR ITEM_CODE LIKE ?)))", [
                "%" . $search . "%",
                "%" . $search . "%",
                "%" . $search . "%",
                "%" . $search . "%",
                voucherNames::GODOWN_TRANSFER,
                "%" . $search . "%",
                "%" . $search . "%"
            ]);
        }

        $rows = $query->order("ID", "DESC")
                ->limit(200)
                ->fetchAll();

        if ($rows && count($rows) > 0) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        }

        echo json_encode($response);
    }

    public function report($type) {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("read")) {
            $this->permissionDenied($response);
            return;
        }

        $startDate = trim((string) filter_input(INPUT_POST, "START_DATE"));
        $endDate = trim((string) filter_input(INPUT_POST, "END_DATE"));
        $from = $this->parseDate($startDate === "" ? date("d-m-Y") : $startDate);
        $to = $this->parseDate($endDate === "" ? date("d-m-Y") : $endDate) + 86399;
        $filters = [
            "FROM_GODOWN_ID" => intval(filter_input(INPUT_POST, "FROM_GODOWN_ID")),
            "TO_GODOWN_ID" => intval(filter_input(INPUT_POST, "TO_GODOWN_ID")),
            "ITEM_ID" => intval(filter_input(INPUT_POST, "ITEM_ID"))
        ];

        try {
            $pdo = new DbCompanyLoader($this->database);
            if ($type === "from_godown") {
                $rows = $this->reportFromGodown($pdo, $from, $to, $filters);
            } else if ($type === "to_godown") {
                $rows = $this->reportToGodown($pdo, $from, $to, $filters);
            } else if ($type === "item") {
                $rows = $this->reportItemWise($pdo, $from, $to, $filters);
            } else if ($type === "date_summary") {
                $rows = $this->reportDateSummary($pdo, $from, $to, $filters);
            } else {
                throw new Exception("INVALID_REPORT");
            }

            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        } catch (Exception $ex) {
            $response["MASSAGE"] = $ex->getMessage();
        }

        echo json_encode($response);
    }

    public function search_transfer_items() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("read")) {
            $this->permissionDenied($response);
            return;
        }

        $term = trim((string) filter_input(INPUT_POST, "TERM"));
        $pdo = new DbCompanyLoader($this->database);
        $sql = "SELECT VI.ITEM_ID, VI.ITEM_CODE, VI.ITEM_NAME
                FROM " . tableName::T_INV_VOUCHER . " VI
                INNER JOIN " . tableName::T_INV_VOUCHER_MASTER . " M ON M.ID = VI.MASTER_ID
                WHERE M.VCH_TYPE = ? AND M.IS_ACTIVE = 1 AND VI.IS_ACTIVE = 1 AND VI.VOUCHER_GROUP = ?";
        $params = [voucherNames::GODOWN_TRANSFER, voucherGroup::TRANSFER_OUT];
        if ($term !== "") {
            $sql .= " AND (VI.ITEM_NAME LIKE ? OR VI.ITEM_CODE LIKE ?)";
            $params[] = "%" . $term . "%";
            $params[] = "%" . $term . "%";
        }
        $sql .= " GROUP BY VI.ITEM_ID, VI.ITEM_CODE, VI.ITEM_NAME ORDER BY VI.ITEM_NAME ASC LIMIT 25";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($rows && count($rows) > 0) {
            $response["SUCCESS"] = count($rows);
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $rows;
        }

        echo json_encode($response);
    }

    private function parseDate($date) {
        $date = trim((string) $date);
        if ($date === "") {
            return time();
        }
        $dt = DateTime::createFromFormat("d-m-Y", $date);
        return $dt ? $dt->getTimestamp() : time();
    }

    private function hasPermission($action) {
        if (!settings::isGodownEnabled()) {
            return false;
        }
        if ($this->auth->isAdmin()) {
            return true;
        }

        $userId = intval($this->userId);
        if ($userId <= 0) {
            return false;
        }

        $db = new DbCompanyLoader($this->database);
        $stmt = $db->prepare("SELECT IS_READ, IS_CREATE, IS_UPDATE, IS_DELETE FROM " . tableName::T_USER_SETTINGS . " WHERE USER_ID = ? AND CODE = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute([$userId, UserSettings::GODOWN_TRANSFER]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }

        if ($action === "read") {
            return intval($row["IS_READ"]) > 0;
        }
        if ($action === "create") {
            return intval($row["IS_CREATE"]) > 0;
        }
        if ($action === "update") {
            return intval($row["IS_UPDATE"]) > 0;
        }
        if ($action === "delete") {
            return intval($row["IS_DELETE"]) > 0;
        }
        if ($action === "create_or_update") {
            return intval($row["IS_CREATE"]) > 0 || intval($row["IS_UPDATE"]) > 0;
        }
        if ($action === "read_or_update") {
            return intval($row["IS_READ"]) > 0 || intval($row["IS_UPDATE"]) > 0;
        }
        return false;
    }

    private function permissionDenied($response) {
        $response["SUCCESS"] = -2;
        $response["MASSAGE"] = "NO_PERMISSION";
        $response["RS"] = [];
        echo json_encode($response);
    }

    private function fetchGodown($pdo, $id) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_GODOWN . " WHERE ID = ? AND IS_ACTIVE = 1");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function nextVoucherNo($pdo) {
        $stmt = $pdo->prepare("SELECT MAX(CAST(SL_NO AS UNSIGNED)) AS SL_NO FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE VCH_TYPE = ? AND FYEAR = ?");
        $stmt->execute([voucherNames::GODOWN_TRANSFER, $this->fyear]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return intval(isset($row["SL_NO"]) ? $row["SL_NO"] : 0) + 1;
    }

    private function buildTransferVoucherNumber($pdo) {
        $setup = $this->getTransferVoucherSetup($pdo);
        $startNo = intval(isset($setup["START_NO"]) ? $setup["START_NO"] : 1);
        if ($startNo <= 0) {
            $startNo = 1;
        }

        $stmt = $pdo->prepare("SELECT MAX(CAST(SL_NO AS UNSIGNED)) AS SL_NO FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE VCH_TYPE = ? AND FYEAR = ?");
        $stmt->execute([voucherNames::GODOWN_TRANSFER, $this->fyear]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $lastNo = intval(isset($row["SL_NO"]) ? $row["SL_NO"] : 0);
        $slNo = $lastNo > 0 ? ($lastNo + 1) : $startNo;

        $prefix = trim((string) (isset($setup["VOUCHER_PREFIX"]) ? $setup["VOUCHER_PREFIX"] : ""));
        $printName = trim((string) (isset($setup["PRINT_NAME"]) ? $setup["PRINT_NAME"] : ""));
        if ($printName === "") {
            $printName = "GODOWN TRANSFER";
        }

        return [
            "SL_NO" => $slNo,
            "PREFIX" => $prefix,
            "VCH_NO" => $this->formatTransferVoucherNo($setup, $slNo, $prefix),
            "PRINT_NAME" => $printName
        ];
    }

    private function getTransferVoucherSetup($pdo) {
        $defaults = [
            "AUTO_NUMBERING" => "YES",
            "START_NO" => 1,
            "VOUCHER_PREFIX" => "O",
            "ADD_FISCAL_YEAR" => "YES",
            "PRINT_NAME" => "GODOWN TRANSFER"
        ];

        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_TYPES . "
                WHERE ID = ? OR CATEGORY_NAME = ? OR VOUCHER_NAME = ? OR ALIAS_NAME = ?
                ORDER BY CASE
                    WHEN ID = ? THEN 0
                    WHEN CATEGORY_NAME = ? THEN 1
                    ELSE 2
                END
                LIMIT 1");
        $stmt->execute([
            voucherGroup::TRANSFER_OUT,
            "TRANSFER-OUT",
            "TRANSFER-OUT",
            "TRANSFER-OUT",
            voucherGroup::TRANSFER_OUT,
            "TRANSFER-OUT"
        ]);
        $setup = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$setup) {
            return $defaults;
        }

        foreach ($defaults as $key => $value) {
            if (!isset($setup[$key]) || trim((string) $setup[$key]) === "") {
                $setup[$key] = $value;
            }
        }
        return $setup;
    }

    private function formatTransferVoucherNo($setup, $slNo, $prefix) {
        $addFiscalYear = strtoupper(trim((string) (isset($setup["ADD_FISCAL_YEAR"]) ? $setup["ADD_FISCAL_YEAR"] : "YES")));
        $parts = [];
        if ($prefix !== "") {
            $parts[] = $prefix;
        }
        if ($addFiscalYear === "YES") {
            $parts[] = $this->fyear;
        }
        $parts[] = $slNo;
        return implode("/", $parts);
    }

    private function insertMaster($pdo, $data) {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), "?");
        $stmt = $pdo->prepare("INSERT INTO " . tableName::T_INV_VOUCHER_MASTER . " (" . implode(",", $columns) . ") VALUES (" . implode(",", $placeholders) . ")");
        $stmt->execute(array_values($data));
        return intval($pdo->lastInsertId());
    }

    private function applyTransferPayload($pdo, $payload, $masterId, $existingMaster = null) {
        $fromGodownId = intval(isset($payload["FROM_GODOWN_ID"]) ? $payload["FROM_GODOWN_ID"] : 0);
        $toGodownId = intval(isset($payload["TO_GODOWN_ID"]) ? $payload["TO_GODOWN_ID"] : 0);
        $items = isset($payload["ITEMS"]) && is_array($payload["ITEMS"]) ? $payload["ITEMS"] : [];
        $longdate = $this->parseDate(isset($payload["LONGDATE"]) ? $payload["LONGDATE"] : "");
        $remarks = trim((string) (isset($payload["REMARKS"]) ? $payload["REMARKS"] : ""));

        if ($fromGodownId <= 0 || $toGodownId <= 0) {
            throw new Exception("GODOWN_REQUIRED");
        }
        if ($fromGodownId === $toGodownId) {
            throw new Exception("FROM_TO_GODOWN_SAME");
        }
        if (count($items) === 0) {
            throw new Exception("ITEM_REQUIRED");
        }

        $fromGodown = $this->fetchGodown($pdo, $fromGodownId);
        $toGodown = $this->fetchGodown($pdo, $toGodownId);
        if (!$fromGodown || !$toGodown) {
            throw new Exception("INVALID_GODOWN");
        }

        if ($masterId > 0 && $existingMaster) {
            $voucherNo = $existingMaster["VCH_NO"];
            $slNo = $existingMaster["SL_NO"];
            $this->updateMasterHeader($pdo, $masterId, [
                "PARTICULARS" => $remarks,
                "GODOWN_ID_IN" => $toGodownId,
                "GODOWN_ID_OUT" => $fromGodownId,
                "GODOWN_ID" => $fromGodownId,
                "GODOWN_NAME" => $fromGodown["GODOWN_NAME"],
                "LONGDATE" => $longdate,
                "VCH_STATUS" => "Active",
                "STATUS_CHANGE_ON" => time(),
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId
            ]);
        } else {
            $voucherNumber = $this->buildTransferVoucherNumber($pdo);
            $slNo = $voucherNumber["SL_NO"];
            $voucherNo = $voucherNumber["VCH_NO"];
            $masterId = $this->insertMaster($pdo, [
                "VCH_GROUP" => voucherGroup::TRANSFER_OUT,
                "VCH_TYPE" => voucherNames::GODOWN_TRANSFER,
                "DOCUMENT_TYPE" => "GODOWN TRANSFER",
                "TRANSACTION_TYPE" => "TRANSFER",
                "CATEGORY" => voucherNames::GODOWN_TRANSFER,
                "LEDGER_ID" => 1,
                "LEDGER_NAME" => "Godown Transfer",
                "PARTICULARS" => $remarks,
                "GODOWN_ID_IN" => $toGodownId,
                "GODOWN_ID_OUT" => $fromGodownId,
                "GODOWN_ID" => $fromGodownId,
                "GODOWN_NAME" => $fromGodown["GODOWN_NAME"],
                "FYEAR" => $this->fyear,
                "SL_NO" => $slNo,
                "PREFIX" => $voucherNumber["PREFIX"],
                "VCH_NO" => $voucherNo,
                "PRINT_NAME" => $voucherNumber["PRINT_NAME"],
                "INVENTORY_IO" => "TRANSFER",
                "LONGDATE" => $longdate,
                "VCH_STATUS" => "Active",
                "STATUS_CHANGE_ON" => time(),
                "GRAND_TOTAL" => 0,
                "CREATE_ON" => time(),
                "CREATE_BY" => $this->userId,
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            ]);
        }

        $totalQty = 0;
        foreach ($items as $item) {
            $pricingId = intval(isset($item["PRICING_ID"]) ? $item["PRICING_ID"] : 0);
            $qty = floatval(isset($item["QNTY"]) ? $item["QNTY"] : 0);
            if ($pricingId <= 0 || $qty <= 0) {
                throw new Exception("INVALID_ITEM");
            }

            $source = $this->fetchStockRow($pdo, $pricingId, $fromGodownId, true);
            if (!$source) {
                throw new Exception("SOURCE_STOCK_NOT_FOUND");
            }
            if (floatval($source["CLOSING_STOCK"]) < $qty) {
                throw new Exception("INSUFFICIENT_STOCK: " . $source["ITEM_NAME"]);
            }

            $target = $this->fetchStockByInvGodown($pdo, intval($source["INV_ID"]), $toGodownId);
            if (!$target) {
                $targetId = $this->cloneStockRow($pdo, $source, $toGodownId, $qty);
                $target = $this->fetchStockRow($pdo, $targetId, $toGodownId, true);
            } else {
                $this->increaseTargetStock($pdo, $target, $qty);
            }

            $this->decreaseSourceStock($pdo, $source, $qty);
            $this->insertTransferItems($pdo, $masterId, $voucherNo, $longdate, $source, $target, $fromGodownId, $toGodownId, $qty, $remarks);
            $totalQty += $qty;
        }

        $this->updateMasterTotals($pdo, $masterId, $totalQty);
        return $this->fetchMaster($pdo, $masterId);
    }

    private function updateMasterHeader($pdo, $masterId, $data) {
        $sets = [];
        $values = [];
        foreach ($data as $key => $value) {
            $sets[] = $key . " = ?";
            $values[] = $value;
        }
        $values[] = $masterId;
        $stmt = $pdo->prepare("UPDATE " . tableName::T_INV_VOUCHER_MASTER . " SET " . implode(", ", $sets) . " WHERE ID = ?");
        $stmt->execute($values);
    }

    private function fetchStockRow($pdo, $pricingId, $godownId, $forUpdate = false) {
        $sql = "SELECT ISP.*, IM.ITEM_NAME, IM.ITEM_CODE, IM.HSN_CODE, IM.UNIT, IM.ALT_UNIT, IM.UNIT_CONVERSION, IM.UNIT_DECIMAL_SCALE, IM.PACKING, IM.PACKING_UNIT, IM.LEDGER_ID AS ITEM_LEDGER_ID
                FROM " . tableName::T_INVENTORY_STOCK_PRICE . " ISP
                LEFT JOIN " . tableName::T_INVENTORY_MASTER . " IM ON IM.ID = ISP.INV_ID
                WHERE ISP.ID = ? AND ISP.GODOWN_ID = ? AND ISP.IS_ACTIVE = 1";
        if ($forUpdate) {
            $sql .= " FOR UPDATE";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$pricingId, $godownId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function fetchStockByInvGodown($pdo, $invId, $godownId) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE INV_ID = ? AND GODOWN_ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
        $stmt->execute([$invId, $godownId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function cloneStockRow($pdo, $source, $toGodownId, $qty) {
        $sourceStockId = intval($source["ID"]);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ?");
        $stmt->execute([$sourceStockId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        unset($row["ID"], $row["UUID"]);

        $now = time();
        $cost = floatval(isset($row["COST_WITHOUT_TAX_SU"]) ? $row["COST_WITHOUT_TAX_SU"] : 0);
        $row["GODOWN_ID"] = $toGodownId;
        $row["OPENING_STOCK"] = 0;
        $row["OPENING_VALUE"] = 0;
        $row["INWARD_STOCK"] = $qty;
        $row["INWARD_VALUE"] = $qty * $cost;
        $row["OUTWARD_STOCK"] = 0;
        $row["OUTWARD_VALUE"] = 0;
        $row["CLOSING_STOCK"] = $qty;
        $row["CLOSING_VALUE"] = $qty * $cost;
        $row["CREATE_ON"] = $now;
        $row["CREATE_BY"] = $this->userId;
        $row["UPDATE_ON"] = $now;
        $row["UPDATE_BY"] = $this->userId;

        $columns = array_keys($row);
        $stmt = $pdo->prepare("INSERT INTO " . tableName::T_INVENTORY_STOCK_PRICE . " (" . implode(",", $columns) . ") VALUES (" . implode(",", array_fill(0, count($columns), "?")) . ")");
        $stmt->execute(array_values($row));
        return intval($pdo->lastInsertId());
    }

    private function increaseTargetStock($pdo, $target, $qty) {
        $cost = floatval(isset($target["COST_WITHOUT_TAX_SU"]) ? $target["COST_WITHOUT_TAX_SU"] : 0);
        $inward = floatval($target["INWARD_STOCK"]) + $qty;
        $closing = floatval($target["CLOSING_STOCK"]) + $qty;
        $stmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . " SET INWARD_STOCK = ?, INWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
        $stmt->execute([$inward, $inward * $cost, $closing, $closing * $cost, time(), $this->userId, intval($target["ID"])]);
    }

    private function decreaseSourceStock($pdo, $source, $qty) {
        $price = floatval(isset($source["PRICE_WITHOUT_TAX_SU"]) ? $source["PRICE_WITHOUT_TAX_SU"] : 0);
        $cost = floatval(isset($source["COST_WITHOUT_TAX_SU"]) ? $source["COST_WITHOUT_TAX_SU"] : 0);
        $outward = floatval($source["OUTWARD_STOCK"]) + $qty;
        $closing = floatval($source["CLOSING_STOCK"]) - $qty;
        $stmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . " SET OUTWARD_STOCK = ?, OUTWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
        $stmt->execute([$outward, $outward * $price, $closing, $closing * $cost, time(), $this->userId, intval($source["ID"])]);
    }

    private function insertTransferItems($pdo, $masterId, $voucherNo, $longdate, $source, $target, $fromGodownId, $toGodownId, $qty, $remarks) {
        $base = [
            "MASTER_ID" => $masterId,
            "MODULE_TYPE" => voucherNames::GODOWN_TRANSFER,
            "MODULE_ID" => $masterId,
            "LONGDATE" => $longdate,
            "LEDGER_ID" => 1,
            "LEDGER_NAME" => "Godown Transfer",
            "VCH_TYPE" => voucherNames::GODOWN_TRANSFER,
            "VCH_NO" => $voucherNo,
            "CATEGORY" => voucherNames::GODOWN_TRANSFER,
            "ITEM_ID" => intval($source["INV_ID"]),
            "ITEM_CODE" => $source["ITEM_CODE"],
            "ITEM_NAME" => $source["ITEM_NAME"],
            "PARTICULARS" => $remarks,
            "FYEAR" => $this->fyear,
            "PACKING" => $source["PACKING"],
            "PACKING_UNIT" => $source["PACKING_UNIT"],
            "ITEM_LEDGER_ID" => intval($source["ITEM_LEDGER_ID"]),
            "HSN_CODE" => $source["HSN_CODE"],
            "QNTY_BILLED" => $qty,
            "QNTY" => $qty,
            "QNTY_UNIT" => $source["UNIT"],
            "QNTY_SHIPPED" => $qty,
            "UNIT" => $source["UNIT"],
            "ALT_UNIT" => $source["ALT_UNIT"],
            "UNIT_CONVERSION" => floatval($source["UNIT_CONVERSION"]),
            "UNIT_DECIMAL_SCALE" => intval($source["UNIT_DECIMAL_SCALE"]),
            "MRP" => floatval($source["MRP"]),
            "PRICE" => floatval($source["PRICE_WITHOUT_TAX_SU"]),
            "COST" => floatval($source["COST_WITHOUT_TAX_SU"]),
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ];

        $out = $base;
        $out["GODOWN_ID"] = $fromGodownId;
        $out["PRICING_ID"] = intval($source["ID"]);
        $out["IO_TYPE"] = "OUT";
        $out["QNTY_CAL"] = -$qty;
        $out["QNTY_CR"] = 0;
        $out["QNTY_DR"] = $qty;
        $out["VOUCHER_GROUP"] = voucherGroup::TRANSFER_OUT;
        $this->insertItem($pdo, $out);

        $in = $base;
        $in["GODOWN_ID"] = $toGodownId;
        $in["PRICING_ID"] = intval($target["ID"]);
        $in["IO_TYPE"] = "IN";
        $in["QNTY_CAL"] = $qty;
        $in["QNTY_CR"] = $qty;
        $in["QNTY_DR"] = 0;
        $in["VOUCHER_GROUP"] = voucherGroup::TRANSFER_IN;
        $this->insertItem($pdo, $in);
    }

    private function insertItem($pdo, $data) {
        $columns = array_keys($data);
        $stmt = $pdo->prepare("INSERT INTO " . tableName::T_INV_VOUCHER . " (" . implode(",", $columns) . ") VALUES (" . implode(",", array_fill(0, count($columns), "?")) . ")");
        $stmt->execute(array_values($data));
    }

    private function updateMasterTotals($pdo, $masterId, $totalQty) {
        $stmt = $pdo->prepare("UPDATE " . tableName::T_INV_VOUCHER_MASTER . " SET TOTAL_QNTY = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
        $stmt->execute([$totalQty, time(), $this->userId, $masterId]);
    }

    private function fetchMaster($pdo, $masterId) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ?");
        $stmt->execute([$masterId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function reportFromGodown($pdo, $from, $to, $filters) {
        $sql = "SELECT M.ID, M.UUID, M.LONGDATE, M.VCH_NO, M.VCH_STATUS, M.IS_ACTIVE,
                       M.GODOWN_ID_OUT AS GODOWN_ID, IFNULL(G.GODOWN_NAME, M.GODOWN_ID_OUT) AS GODOWN_NAME,
                       IFNULL(GT.GODOWN_NAME, M.GODOWN_ID_IN) AS TO_GODOWN_NAME,
                       1 AS TRANSFER_COUNT, M.TOTAL_QNTY AS TOTAL_QNTY
                FROM " . tableName::T_INV_VOUCHER_MASTER . " M
                LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " G ON G.ID = M.GODOWN_ID_OUT
                LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " GT ON GT.ID = M.GODOWN_ID_IN
                WHERE M.VCH_TYPE = ? AND M.IS_ACTIVE = 1 AND M.LONGDATE BETWEEN ? AND ?
                " . $this->masterReportFilterSql($filters, "M") . "
                ORDER BY G.GODOWN_NAME ASC, M.LONGDATE DESC, M.ID DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($this->masterReportParams($from, $to, $filters));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function reportToGodown($pdo, $from, $to, $filters) {
        $sql = "SELECT M.ID, M.UUID, M.LONGDATE, M.VCH_NO, M.VCH_STATUS, M.IS_ACTIVE,
                       M.GODOWN_ID_IN AS GODOWN_ID, IFNULL(G.GODOWN_NAME, M.GODOWN_ID_IN) AS GODOWN_NAME,
                       IFNULL(GF.GODOWN_NAME, M.GODOWN_ID_OUT) AS FROM_GODOWN_NAME,
                       1 AS TRANSFER_COUNT, M.TOTAL_QNTY AS TOTAL_QNTY
                FROM " . tableName::T_INV_VOUCHER_MASTER . " M
                LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " G ON G.ID = M.GODOWN_ID_IN
                LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " GF ON GF.ID = M.GODOWN_ID_OUT
                WHERE M.VCH_TYPE = ? AND M.IS_ACTIVE = 1 AND M.LONGDATE BETWEEN ? AND ?
                " . $this->masterReportFilterSql($filters, "M") . "
                ORDER BY G.GODOWN_NAME ASC, M.LONGDATE DESC, M.ID DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($this->masterReportParams($from, $to, $filters));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function reportItemWise($pdo, $from, $to, $filters) {
        $sql = "SELECT M.ID, M.UUID, M.LONGDATE, M.VCH_NO, M.VCH_STATUS, M.IS_ACTIVE,
                       VI.ITEM_ID, VI.ITEM_CODE, VI.ITEM_NAME, VI.UNIT,
                       IFNULL(GF.GODOWN_NAME, M.GODOWN_ID_OUT) AS FROM_GODOWN_NAME,
                       IFNULL(GT.GODOWN_NAME, M.GODOWN_ID_IN) AS TO_GODOWN_NAME,
                       1 AS TRANSFER_COUNT,
                       VI.QNTY AS TOTAL_QNTY
                FROM " . tableName::T_INV_VOUCHER . " VI
                INNER JOIN " . tableName::T_INV_VOUCHER_MASTER . " M ON M.ID = VI.MASTER_ID
                LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " GF ON GF.ID = M.GODOWN_ID_OUT
                LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " GT ON GT.ID = M.GODOWN_ID_IN
                WHERE M.VCH_TYPE = ? AND M.IS_ACTIVE = 1 AND VI.IS_ACTIVE = 1
                  AND VI.VOUCHER_GROUP = ? AND M.LONGDATE BETWEEN ? AND ?
                  " . $this->itemReportFilterSql($filters, "M", "VI") . "
                ORDER BY VI.ITEM_NAME ASC, M.LONGDATE DESC, M.ID DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($this->itemReportParams($from, $to, $filters));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function reportDateSummary($pdo, $from, $to, $filters) {
        $sql = "SELECT M.ID, M.UUID, M.LONGDATE, M.VCH_NO, M.VCH_STATUS, M.IS_ACTIVE,
                       FROM_UNIXTIME(M.LONGDATE, '%d-%m-%Y') AS TRANSFER_DATE,
                       IFNULL(GF.GODOWN_NAME, M.GODOWN_ID_OUT) AS FROM_GODOWN_NAME,
                       IFNULL(GT.GODOWN_NAME, M.GODOWN_ID_IN) AS TO_GODOWN_NAME,
                       1 AS TRANSFER_COUNT,
                       SUM(VI.QNTY) AS TOTAL_QNTY
                FROM " . tableName::T_INV_VOUCHER_MASTER . " M
                INNER JOIN " . tableName::T_INV_VOUCHER . " VI ON VI.MASTER_ID = M.ID AND VI.IS_ACTIVE = 1
                LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " GF ON GF.ID = M.GODOWN_ID_OUT
                LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " GT ON GT.ID = M.GODOWN_ID_IN
                WHERE M.VCH_TYPE = ? AND M.IS_ACTIVE = 1 AND M.LONGDATE BETWEEN ? AND ?
                  AND VI.VOUCHER_GROUP = ?
                  " . $this->itemReportFilterSql($filters, "M", "VI") . "
                GROUP BY M.ID, M.UUID, M.LONGDATE, M.VCH_NO, M.VCH_STATUS, M.IS_ACTIVE, GF.GODOWN_NAME, GT.GODOWN_NAME
                ORDER BY M.LONGDATE DESC, M.ID DESC";
        $stmt = $pdo->prepare($sql);
        $params = [voucherNames::GODOWN_TRANSFER, $from, $to, voucherGroup::TRANSFER_OUT];
        $params = array_merge($params, $this->filterParams($filters));
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function masterReportFilterSql($filters, $masterAlias) {
        $sql = "";
        if (intval($filters["FROM_GODOWN_ID"]) > 0) {
            $sql .= " AND " . $masterAlias . ".GODOWN_ID_OUT = ?";
        }
        if (intval($filters["TO_GODOWN_ID"]) > 0) {
            $sql .= " AND " . $masterAlias . ".GODOWN_ID_IN = ?";
        }
        if (intval($filters["ITEM_ID"]) > 0) {
            $sql .= " AND EXISTS (SELECT 1 FROM " . tableName::T_INV_VOUCHER . " VX WHERE VX.MASTER_ID = " . $masterAlias . ".ID AND VX.IS_ACTIVE = 1 AND VX.VOUCHER_GROUP = " . voucherGroup::TRANSFER_OUT . " AND VX.ITEM_ID = ?)";
        }
        return $sql;
    }

    private function itemReportFilterSql($filters, $masterAlias, $itemAlias) {
        $sql = "";
        if (intval($filters["FROM_GODOWN_ID"]) > 0) {
            $sql .= " AND " . $masterAlias . ".GODOWN_ID_OUT = ?";
        }
        if (intval($filters["TO_GODOWN_ID"]) > 0) {
            $sql .= " AND " . $masterAlias . ".GODOWN_ID_IN = ?";
        }
        if (intval($filters["ITEM_ID"]) > 0) {
            $sql .= " AND " . $itemAlias . ".ITEM_ID = ?";
        }
        return $sql;
    }

    private function masterReportParams($from, $to, $filters) {
        $params = [voucherNames::GODOWN_TRANSFER, $from, $to];
        return array_merge($params, $this->filterParams($filters));
    }

    private function itemReportParams($from, $to, $filters) {
        $params = [voucherNames::GODOWN_TRANSFER, voucherGroup::TRANSFER_OUT, $from, $to];
        return array_merge($params, $this->filterParams($filters));
    }

    private function filterParams($filters) {
        $params = [];
        if (intval($filters["FROM_GODOWN_ID"]) > 0) {
            $params[] = intval($filters["FROM_GODOWN_ID"]);
        }
        if (intval($filters["TO_GODOWN_ID"]) > 0) {
            $params[] = intval($filters["TO_GODOWN_ID"]);
        }
        if (intval($filters["ITEM_ID"]) > 0) {
            $params[] = intval($filters["ITEM_ID"]);
        }
        return $params;
    }

    private function fetchMasterForUpdate($pdo, $masterId) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? FOR UPDATE");
        $stmt->execute([$masterId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function fetchTransferOutItems($pdo, $masterId) {
        $sql = "SELECT VI.ID, VI.PRICING_ID, VI.ITEM_ID AS INV_ID, VI.ITEM_CODE, VI.ITEM_NAME, VI.UNIT,
                       VI.QNTY, VI.GODOWN_ID, VI.PARTICULARS,
                       (IFNULL(ISP.CLOSING_STOCK, 0) + VI.QNTY) AS CLOSING_STOCK
                FROM " . tableName::T_INV_VOUCHER . " VI
                LEFT JOIN " . tableName::T_INVENTORY_STOCK_PRICE . " ISP ON ISP.ID = VI.PRICING_ID
                WHERE VI.MASTER_ID = ? AND VI.VCH_TYPE = ? AND VI.VOUCHER_GROUP = ? AND VI.IS_ACTIVE = 1
                ORDER BY VI.ID ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$masterId, voucherNames::GODOWN_TRANSFER, voucherGroup::TRANSFER_OUT]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function fetchActiveTransferItemsForUpdate($pdo, $masterId) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_VOUCHER . " WHERE MASTER_ID = ? AND VCH_TYPE = ? AND IS_ACTIVE = 1 ORDER BY ID ASC FOR UPDATE");
        $stmt->execute([$masterId, voucherNames::GODOWN_TRANSFER]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function reverseTransferStock($pdo, $masterId) {
        $items = $this->fetchActiveTransferItemsForUpdate($pdo, $masterId);
        foreach ($items as $item) {
            $stock = $this->fetchStockPriceForUpdate($pdo, intval($item["PRICING_ID"]));
            if (!$stock) {
                throw new Exception("STOCK_ROW_NOT_FOUND");
            }

            $qty = floatval($item["QNTY"]);
            $cost = floatval(isset($stock["COST_WITHOUT_TAX_SU"]) ? $stock["COST_WITHOUT_TAX_SU"] : 0);
            $price = floatval(isset($stock["PRICE_WITHOUT_TAX_SU"]) ? $stock["PRICE_WITHOUT_TAX_SU"] : 0);

            if (intval($item["VOUCHER_GROUP"]) === voucherGroup::TRANSFER_OUT || $item["IO_TYPE"] === "OUT") {
                $outward = floatval($stock["OUTWARD_STOCK"]) - $qty;
                $closing = floatval($stock["CLOSING_STOCK"]) + $qty;
                $stmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . " SET OUTWARD_STOCK = ?, OUTWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
                $stmt->execute([$outward, $outward * $price, $closing, $closing * $cost, time(), $this->userId, intval($stock["ID"])]);
            } else if (intval($item["VOUCHER_GROUP"]) === voucherGroup::TRANSFER_IN || $item["IO_TYPE"] === "IN") {
                if (floatval($stock["CLOSING_STOCK"]) < $qty) {
                    throw new Exception("TRANSFER_CANCEL_BLOCKED_STOCK_USED: " . $item["ITEM_NAME"]);
                }
                $inward = floatval($stock["INWARD_STOCK"]) - $qty;
                $closing = floatval($stock["CLOSING_STOCK"]) - $qty;
                $stmt = $pdo->prepare("UPDATE " . tableName::T_INVENTORY_STOCK_PRICE . " SET INWARD_STOCK = ?, INWARD_VALUE = ?, CLOSING_STOCK = ?, CLOSING_VALUE = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
                $stmt->execute([$inward, $inward * $cost, $closing, $closing * $cost, time(), $this->userId, intval($stock["ID"])]);
            }
        }
    }

    private function fetchStockPriceForUpdate($pdo, $pricingId) {
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
        $stmt->execute([$pricingId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function deactivateTransferItems($pdo, $masterId) {
        $stmt = $pdo->prepare("UPDATE " . tableName::T_INV_VOUCHER . " SET IS_ACTIVE = 0, UPDATE_ON = ?, UPDATE_BY = ? WHERE MASTER_ID = ? AND VCH_TYPE = ?");
        $stmt->execute([time(), $this->userId, $masterId, voucherNames::GODOWN_TRANSFER]);
    }


    /**
     * Helper to auto-create 2-step in-transit transfer tables if not yet created.
     */
    private function ensureTransitTables($pdo) {
        if (class_exists('AccessGuard') && method_exists('AccessGuard', 'ensureUserGodownMappingTable')) {
            AccessGuard::ensureUserGodownMappingTable($pdo);
        }

        $sqlRequest = "CREATE TABLE IF NOT EXISTS `INV_GODOWN_TRANSFER_REQUEST` (
            `ID` BIGINT(20) NOT NULL AUTO_INCREMENT,
            `UUID` VARCHAR(36) NOT NULL DEFAULT '',
            `INDENT_NO` VARCHAR(50) NOT NULL,
            `REQUEST_DATE` BIGINT(20) NOT NULL,
            `FROM_GODOWN_ID` BIGINT(20) NOT NULL,
            `TO_GODOWN_ID` BIGINT(20) NOT NULL,
            `STATUS` ENUM('PENDING', 'APPROVED', 'PARTIAL_DISPATCH', 'COMPLETED', 'CANCELLED', 'REJECTED') NOT NULL DEFAULT 'PENDING',
            `REMARKS` TEXT DEFAULT NULL,
            `IS_INTERSTATE` TINYINT(1) NOT NULL DEFAULT 0,
            `EWAY_BILL_NO` VARCHAR(30) DEFAULT '',
            `APPROVED_BY` BIGINT(20) DEFAULT 0,
            `APPROVED_ON` BIGINT(20) DEFAULT 0,
            `CREATE_ON` BIGINT(20) DEFAULT 0,
            `CREATE_BY` BIGINT(20) DEFAULT 0,
            `UPDATE_ON` BIGINT(20) DEFAULT 0,
            `UPDATE_BY` BIGINT(20) DEFAULT 0,
            `IS_ACTIVE` TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (`ID`),
            UNIQUE KEY `uq_indent_no` (`INDENT_NO`),
            INDEX `idx_req_status` (`STATUS`),
            INDEX `idx_req_godowns` (`FROM_GODOWN_ID`, `TO_GODOWN_ID`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $sqlItems = "CREATE TABLE IF NOT EXISTS `INV_GODOWN_TRANSFER_ITEMS` (
            `ID` BIGINT(20) NOT NULL AUTO_INCREMENT,
            `UUID` VARCHAR(36) NOT NULL DEFAULT '',
            `TRANSFER_REQUEST_ID` BIGINT(20) DEFAULT 0,
            `DISPATCH_MASTER_ID` BIGINT(20) DEFAULT 0,
            `RECEIVE_MASTER_ID` BIGINT(20) DEFAULT 0,
            `INV_ID` BIGINT(20) NOT NULL,
            `BATCH_NO` VARCHAR(30) DEFAULT '',
            `REQUEST_QTY` DOUBLE NOT NULL DEFAULT 0,
            `DISPATCH_QTY` DOUBLE NOT NULL DEFAULT 0,
            `RECEIVED_QTY` DOUBLE NOT NULL DEFAULT 0,
            `LOST_QTY` DOUBLE NOT NULL DEFAULT 0,
            `UNIT_COST` DECIMAL(15,4) NOT NULL DEFAULT 0.0000,
            `REMARKS` TEXT DEFAULT NULL,
            `STATUS` ENUM('PENDING', 'IN_TRANSIT', 'RECEIVED', 'SHORTAGE', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
            PRIMARY KEY (`ID`),
            INDEX `idx_ti_req` (`TRANSFER_REQUEST_ID`),
            INDEX `idx_ti_dispatch` (`DISPATCH_MASTER_ID`),
            INDEX `idx_ti_inv` (`INV_ID`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        try {
            $pdo->exec($sqlRequest);
            $pdo->exec($sqlItems);
        } catch (\Throwable $e) {
            // Ignore if already created or permission constrained
        }
    }

    /**
     * M5: Create Material Indent Requisition
     */
    public function create_indent() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid()) ?: 1;

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $fromGodownId = intval(filter_input(INPUT_POST, "FROM_GODOWN_ID"));
        $toGodownId = intval(filter_input(INPUT_POST, "TO_GODOWN_ID"));
        $remarks = trim((string) filter_input(INPUT_POST, "REMARKS"));
        $itemsJson = filter_input(INPUT_POST, "ITEMS");
        $items = json_decode($itemsJson, true);

        if ($fromGodownId <= 0 || $toGodownId <= 0 || $fromGodownId === $toGodownId) {
            $response["MASSAGE"] = "INVALID_GODOWNS";
            echo json_encode($response);
            return;
        }

        if (empty($items) || !is_array($items)) {
            $response["MASSAGE"] = "ITEMS_REQUIRED";
            echo json_encode($response);
            return;
        }

        try {
            $pdo = DbManager::pdo($this->database);
            $this->ensureTransitTables($pdo);

            $indentNo = "IND-" . date('Ym') . "-" . rand(1000, 9999);
            $now = time();

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO " . tableName::T_INV_GODOWN_TRANSFER_REQUEST . "
                (INDENT_NO, REQUEST_DATE, FROM_GODOWN_ID, TO_GODOWN_ID, STATUS, REMARKS, CREATE_ON, CREATE_BY)
                VALUES (?, ?, ?, ?, 'PENDING', ?, ?, ?)");
            $stmt->execute([$indentNo, $now, $fromGodownId, $toGodownId, $remarks, $now, $this->userId]);
            $requestId = intval($pdo->lastInsertId());

            $itemStmt = $pdo->prepare("INSERT INTO " . tableName::T_INV_GODOWN_TRANSFER_ITEMS . "
                (TRANSFER_REQUEST_ID, INV_ID, BATCH_NO, REQUEST_QTY, UNIT_COST, STATUS)
                VALUES (?, ?, ?, ?, ?, 'PENDING')");

            foreach ($items as $item) {
                $invId = intval($item["INV_ID"]);
                $qty = floatval($item["REQUEST_QTY"]);
                $batch = isset($item["BATCH_NO"]) ? trim((string) $item["BATCH_NO"]) : "";
                $cost = isset($item["UNIT_COST"]) ? floatval($item["UNIT_COST"]) : 0;
                if ($invId > 0 && $qty > 0) {
                    $itemStmt->execute([$requestId, $invId, $batch, $qty, $cost]);
                }
            }

            $pdo->commit();

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "INDENT_CREATED";
            $response["INDENT_ID"] = $requestId;
            $response["INDENT_NO"] = $indentNo;
        } catch (\Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $e->getMessage();
        }

        echo json_encode($response);
    }

    /**
     * M5: List Indents
     */
    public function list_indents() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        try {
            $pdo = DbManager::pdo($this->database);
            $this->ensureTransitTables($pdo);

            $status = trim((string) filter_input(INPUT_POST, "STATUS"));
            $sql = "SELECT r.*, 
                           g1.GODOWN_NAME AS FROM_GODOWN_NAME, 
                           g2.GODOWN_NAME AS TO_GODOWN_NAME,
                           (SELECT COUNT(*) FROM " . tableName::T_INV_GODOWN_TRANSFER_ITEMS . " i WHERE i.TRANSFER_REQUEST_ID = r.ID) AS TOTAL_ITEMS
                    FROM " . tableName::T_INV_GODOWN_TRANSFER_REQUEST . " r
                    LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " g1 ON g1.ID = r.FROM_GODOWN_ID
                    LEFT JOIN " . tableName::T_INVENTORY_GODOWN . " g2 ON g2.ID = r.TO_GODOWN_ID
                    WHERE r.IS_ACTIVE = 1";
            $params = [];
            if (!empty($status)) {
                $sql .= " AND r.STATUS = ?";
                $params[] = $status;
            }
            $sql .= " ORDER BY r.ID DESC LIMIT 100";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = is_array($rows) ? $rows : [];
        } catch (\Throwable $e) {
            $response["MASSAGE"] = $e->getMessage();
        }

        echo json_encode($response);
    }

    /**
     * M5: Dispatch Indent (Transit Out)
     */
    public function dispatch() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid()) ?: 1;

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $requestId = intval(filter_input(INPUT_POST, "TRANSFER_REQUEST_ID"));
        $itemsJson = filter_input(INPUT_POST, "DISPATCH_ITEMS");
        $dispatchItems = json_decode($itemsJson, true);

        if ($requestId <= 0 || empty($dispatchItems) || !is_array($dispatchItems)) {
            $response["MASSAGE"] = "INVALID_REQUEST_PARAMETERS";
            echo json_encode($response);
            return;
        }

        try {
            $pdo = DbManager::pdo($this->database);
            $this->ensureTransitTables($pdo);

            $pdo->beginTransaction();

            $reqStmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_GODOWN_TRANSFER_REQUEST . " WHERE ID = ? FOR UPDATE");
            $reqStmt->execute([$requestId]);
            $request = $reqStmt->fetch(PDO::FETCH_ASSOC);

            if (!$request || !in_array($request["STATUS"], ["PENDING", "APPROVED", "PARTIAL_DISPATCH"])) {
                throw new Exception("INDENT_NOT_ELIGIBLE_FOR_DISPATCH");
            }

            $stockMgr = new StockManager($this->database, $this->userId);
            $fromGodownId = intval($request["FROM_GODOWN_ID"]);
            $toGodownId = intval($request["TO_GODOWN_ID"]);

            // Inter-State & GST Compliance check
            $gStmt = $pdo->prepare("SELECT * FROM " . tableName::T_INVENTORY_GODOWN . " WHERE ID IN (?, ?)");
            $gStmt->execute([$fromGodownId, $toGodownId]);
            $godownRows = $gStmt->fetchAll(PDO::FETCH_ASSOC);
            $godownMap = [];
            foreach ($godownRows as $g) {
                $godownMap[intval($g["ID"])] = $g;
            }
            $fromG = isset($godownMap[$fromGodownId]) ? $godownMap[$fromGodownId] : [];
            $toG = isset($godownMap[$toGodownId]) ? $godownMap[$toGodownId] : [];

            $fromState = isset($fromG["STATE_CODE"]) ? trim((string)$fromG["STATE_CODE"]) : "";
            $toState = isset($toG["STATE_CODE"]) ? trim((string)$toG["STATE_CODE"]) : "";
            $fromGstin = isset($fromG["GSTIN"]) ? trim((string)$fromG["GSTIN"]) : "";
            $toGstin = isset($toG["GSTIN"]) ? trim((string)$toG["GSTIN"]) : "";

            $isInterstate = (!empty($fromState) && !empty($toState) && $fromState !== $toState) ? 1 : 0;
            $isDiffGstin = (!empty($fromGstin) && !empty($toGstin) && $fromGstin !== $toGstin) ? 1 : 0;
            $allowNegative = !empty($fromG["ALLOW_NEGATIVE_STOCK"]);

            $updateItemStmt = $pdo->prepare("UPDATE " . tableName::T_INV_GODOWN_TRANSFER_ITEMS . " 
                SET DISPATCH_QTY = DISPATCH_QTY + ?, STATUS = 'IN_TRANSIT' WHERE ID = ?");

            $totalValuation = 0.0;
            foreach ($dispatchItems as $dItem) {
                $itemId = intval($dItem["ITEM_ID"]);
                $qty = floatval($dItem["DISPATCH_QTY"]);
                $invId = intval($dItem["INV_ID"]);
                $batch = isset($dItem["BATCH_NO"]) ? trim((string)$dItem["BATCH_NO"]) : "";

                if ($qty <= 0) continue;

                // 1. Resolve source stock pricing row
                $sourcePricing = $stockMgr->resolveOrCreateStockPrice($invId, $fromGodownId, $batch, $pdo);
                $unitCost = floatval(!empty($dItem["UNIT_COST"]) ? $dItem["UNIT_COST"] : (!empty($sourcePricing["COST_WITHOUT_TAX_SU"]) ? $sourcePricing["COST_WITHOUT_TAX_SU"] : 0));
                $totalValuation += ($qty * $unitCost);

                if (!$allowNegative && floatval($sourcePricing["CLOSING_STOCK"]) < $qty) {
                    throw new Exception("INSUFFICIENT_STOCK_IN_SOURCE_GODOWN: INV_" . $invId);
                }

                // 2. Deduct from source warehouse
                $stockMgr->deductStock($sourcePricing["ID"], $qty, $pdo, $allowNegative);

                // 3. Mark in-transit
                $updateItemStmt->execute([$qty, $itemId]);
            }

            $ewayBillRequired = ($totalValuation >= 50000 || $isInterstate) ? 1 : 0;

            // Update master request status
            $upReq = $pdo->prepare("UPDATE " . tableName::T_INV_GODOWN_TRANSFER_REQUEST . " 
                SET STATUS = 'PARTIAL_DISPATCH', IS_INTERSTATE = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
            $upReq->execute([$isInterstate, time(), $this->userId, $requestId]);

            $pdo->commit();

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "DISPATCHED_IN_TRANSIT";
            $response["IS_INTERSTATE"] = $isInterstate;
            $response["IS_DIFF_GSTIN"] = $isDiffGstin;
            $response["TOTAL_VALUATION"] = round($totalValuation, 2);
            $response["EWAY_BILL_REQUIRED"] = $ewayBillRequired;
            $response["RULE_55_CHALLAN_REQUIRED"] = 1;
        } catch (\Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $e->getMessage();
        }

        echo json_encode($response);
    }

    /**
     * M5: Receive Consignment (GRN Inward & Transit Loss Adjustment)
     */
    public function receive() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid()) ?: 1;

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $requestId = intval(filter_input(INPUT_POST, "TRANSFER_REQUEST_ID"));
        $itemsJson = filter_input(INPUT_POST, "RECEIVE_ITEMS");
        $receiveItems = json_decode($itemsJson, true);

        if ($requestId <= 0 || empty($receiveItems) || !is_array($receiveItems)) {
            $response["MASSAGE"] = "INVALID_REQUEST_PARAMETERS";
            echo json_encode($response);
            return;
        }

        try {
            $pdo = DbManager::pdo($this->database);
            $this->ensureTransitTables($pdo);

            $pdo->beginTransaction();

            $reqStmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_GODOWN_TRANSFER_REQUEST . " WHERE ID = ? FOR UPDATE");
            $reqStmt->execute([$requestId]);
            $request = $reqStmt->fetch(PDO::FETCH_ASSOC);

            if (!$request || in_array($request["STATUS"], ["COMPLETED", "REJECTED"])) {
                throw new Exception("INDENT_ALREADY_COMPLETED_OR_INVALID");
            }

            $stockMgr = new StockManager($this->database, $this->userId);
            $toGodownId = intval($request["TO_GODOWN_ID"]);

            $updateItemStmt = $pdo->prepare("UPDATE " . tableName::T_INV_GODOWN_TRANSFER_ITEMS . " 
                SET RECEIVED_QTY = RECEIVED_QTY + ?, LOST_QTY = LOST_QTY + ?, STATUS = 'RECEIVED' WHERE ID = ?");

            foreach ($receiveItems as $rItem) {
                $itemId = intval($rItem["ITEM_ID"]);
                $receivedQty = floatval($rItem["RECEIVED_QTY"]);
                $lostQty = floatval(isset($rItem["LOST_QTY"]) ? $rItem["LOST_QTY"] : 0);
                $invId = intval($rItem["INV_ID"]);
                $batch = isset($rItem["BATCH_NO"]) ? trim((string)$rItem["BATCH_NO"]) : "";
                $unitCost = floatval(isset($rItem["UNIT_COST"]) ? $rItem["UNIT_COST"] : 0);

                if ($receivedQty > 0) {
                    // Credit to destination warehouse
                    $targetPricing = $stockMgr->resolveOrCreateStockPrice($invId, $toGodownId, $batch, $pdo);
                    $stockMgr->addStock($targetPricing["ID"], $receivedQty, $unitCost, $pdo);
                }

                $updateItemStmt->execute([$receivedQty, $lostQty, $itemId]);
            }

            // Check if all items received
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM " . tableName::T_INV_GODOWN_TRANSFER_ITEMS . " 
                WHERE TRANSFER_REQUEST_ID = ? AND STATUS != 'RECEIVED'");
            $checkStmt->execute([$requestId]);
            $remaining = intval($checkStmt->fetchColumn());

            $newStatus = ($remaining === 0) ? 'COMPLETED' : 'PARTIAL_DISPATCH';
            $upReq = $pdo->prepare("UPDATE " . tableName::T_INV_GODOWN_TRANSFER_REQUEST . " 
                SET STATUS = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
            $upReq->execute([$newStatus, time(), $this->userId, $requestId]);

            $pdo->commit();

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TRANSFER_RECEIVED_AND_PROVISIONED";
            $response["STATUS"] = $newStatus;
        } catch (\Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $e->getMessage();
        }

        echo json_encode($response);
    }

    public function cancel_dispatch() {
        Session::apiHeader();
        $this->auth = new OpenAuth();
        $isAuth = $this->auth->authCompany();
        $this->database = $this->auth->getDatabase();
        $this->userId = intval($this->auth->getUid());

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];
        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }
        if (!$this->hasPermission("create_or_update")) {
            $this->permissionDenied($response);
            return;
        }

        $requestId = intval(filter_input(INPUT_POST, "REQUEST_ID"));
        $cancelReason = trim((string) filter_input(INPUT_POST, "REASON"));
        if ($requestId <= 0) {
            $response["MASSAGE"] = "REQUEST_ID_REQUIRED";
            echo json_encode($response);
            return;
        }

        try {
            $dbLoader = new DbCompanyLoader($this->database);
            $pdo = method_exists($dbLoader, 'getPdo') ? $dbLoader->getPdo() : $dbLoader->pdo();
            $this->ensureTransitTables($pdo);

            $pdo->beginTransaction();

            $reqStmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_GODOWN_TRANSFER_REQUEST . " WHERE ID = ? FOR UPDATE");
            $reqStmt->execute([$requestId]);
            $request = $reqStmt->fetch(PDO::FETCH_ASSOC);

            if (!$request) {
                throw new Exception("TRANSFER_REQUEST_NOT_FOUND");
            }
            if (in_array($request["STATUS"], ["COMPLETED", "CANCELLED", "REJECTED"])) {
                throw new Exception("TRANSFER_CANNOT_BE_CANCELLED_IN_CURRENT_STATUS_" . $request["STATUS"]);
            }

            $stockMgr = new StockManager($this->database, $this->userId);
            $fromGodownId = intval($request["FROM_GODOWN_ID"]);

            // Fetch dispatched items
            $itemStmt = $pdo->prepare("SELECT * FROM " . tableName::T_INV_GODOWN_TRANSFER_ITEMS . " 
                WHERE TRANSFER_REQUEST_ID = ? AND DISPATCH_QTY > 0 AND STATUS = 'IN_TRANSIT'");
            $itemStmt->execute([$requestId]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $invId = intval($item["INV_ID"]);
                $qty = floatval($item["DISPATCH_QTY"]);
                $batch = trim((string) $item["BATCH_NO"]);

                // Find source pricing ID to restore stock
                $srcPricing = $stockMgr->resolveOrCreateStockPrice($invId, $fromGodownId, $batch, $pdo);
                $stockMgr->revertStockDeduction($srcPricing["ID"], $qty, $pdo);

                // Update item status
                $upItem = $pdo->prepare("UPDATE " . tableName::T_INV_GODOWN_TRANSFER_ITEMS . " 
                    SET DISPATCH_QTY = 0, STATUS = 'CANCELLED', REMARKS = CONCAT(COALESCE(REMARKS, ''), ' [CANCELLED: ', ?, ']') 
                    WHERE ID = ?");
                $upItem->execute([$cancelReason, intval($item["ID"])]);
            }

            // Update request status to CANCELLED
            $upReq = $pdo->prepare("UPDATE " . tableName::T_INV_GODOWN_TRANSFER_REQUEST . " 
                SET STATUS = 'CANCELLED', REMARKS = CONCAT(COALESCE(REMARKS, ''), ' [CANCELLED: ', ?, ']'), 
                    UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
            $upReq->execute([$cancelReason, time(), $this->userId, $requestId]);

            $pdo->commit();

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "DISPATCH_CANCELLED_AND_STOCK_RESTORED";
            $response["ITEMS_RESTORED"] = count($items);
        } catch (\Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MASSAGE"] = $e->getMessage();
        }

        echo json_encode($response);
    }

}
