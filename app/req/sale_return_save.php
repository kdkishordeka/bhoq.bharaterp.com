<?php

require_once __DIR__ . '/../core/SaleLinkedReturn.php';

class sale_return_save extends Controller {

    private $database = null;
    private $channel = "";
    private $create_by = 1;
    private $modify_by = 1;
    private $module = "SALE RETURN";

    public function index() {
        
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
            $item_code = filter_input(INPUT_POST, "ITEM_BARCODE");
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)->filter("ITEM_CODE = ? AND IS_ACTIVE = ?", [$item_code, 1])->fetchRow();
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

    public function get_product_id_by_id($id) {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->create_by = $auth->getUid();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $id])->fetchAll();
            if ($row) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function linked() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany() || !$this->linkedReturnSessionAllowed($auth)
                || !UserSettings::canCreate(UserSettings::SALE_RETURN)) {
            echo json_encode(["SUCCESS" => -1, "MASSAGE" => "UNAUTHORIZED", "RS" => []]);
            return;
        }
        $this->database = $auth->getDatabase();
        $this->create_by = Session::getUserId();
        $request = json_decode(file_get_contents("php://input"), true);
        $lineId = filter_var((isset($request['SOURCE_LINE_ID']) ? $request['SOURCE_LINE_ID'] : null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $requestKey = (isset($request['REQUEST_KEY']) ? $request['REQUEST_KEY'] : null);
        if (!$lineId || !is_string($requestKey) || !preg_match('/^[A-Za-z0-9-]{1,80}$/D', $requestKey)) {
            echo json_encode(["SUCCESS" => 0, "MASSAGE" => "LINKED_RETURN_REQUEST_INVALID", "RS" => []]);
            return;
        }

        try {
            $pdo = DbManager::pdo($this->database);
            $sourceLookup = $pdo->prepare("SELECT MASTER_ID FROM " . tableName::T_INV_VOUCHER . " WHERE ID = ?");
            $sourceLookup->execute([$lineId]);
            $masterId = (int) $sourceLookup->fetchColumn();
            $result = RmsTransaction::run($pdo, function ($pdo) use ($masterId, $lineId, $requestKey, $request, $auth) {
                return $this->postLinkedReturn($pdo, $masterId, $lineId, $requestKey, $request, $auth->getFy());
            });
            echo json_encode(["SUCCESS" => (int) $result["ID"], "MASSAGE" => "TXN_SUCCESS", "RS" => $result]);
        } catch (DomainException $error) {
            echo json_encode(["SUCCESS" => 0, "MASSAGE" => $error->getMessage(), "RS" => []]);
        } catch (Exception $error) {
            error_log('Linked sale return could not be posted: ' . $error->getMessage());
            echo json_encode(["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []]);
        } catch (Throwable $error) {
            error_log('Linked sale return could not be posted: ' . $error->getMessage());
            echo json_encode(["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []]);
        }
    }

    private function postLinkedReturn(PDO $pdo, $masterId, $lineId, $requestKey, array $request, $fyear) {
        $masterTable = tableName::T_INV_VOUCHER_MASTER;
        $itemTable = tableName::T_INV_VOUCHER;
        $masterQuery = $pdo->prepare("SELECT * FROM $masterTable WHERE ID = ? AND VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 FOR UPDATE");
        $masterQuery->execute([$masterId]);
        $sourceMaster = $masterQuery->fetch(PDO::FETCH_ASSOC);

        $sourceQuery = $pdo->prepare("SELECT * FROM $itemTable WHERE ID = ? AND MASTER_ID = ? AND MODULE_TYPE = 'SALE' AND IO_TYPE = 'O' AND IS_ACTIVE = 1 FOR UPDATE");
        $sourceQuery->execute([$lineId, $masterId]);
        $source = $sourceQuery->fetch(PDO::FETCH_ASSOC);
        if (!$sourceMaster || !$source || (int) $sourceMaster['LEDGER_ID'] <= 0 || (int) $source['PRICING_ID'] <= 0 || (int) $source['ITEM_ID'] <= 0) {
            throw new DomainException('LINKED_RETURN_SOURCE_UNAVAILABLE');
        }

        $stockQuery = $pdo->prepare("SELECT GODOWN_ID, BATCH_NO FROM " . tableName::T_INVENTORY_STOCK_PRICE . " WHERE ID = ? AND INV_ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
        $stockQuery->execute([$source['PRICING_ID'], $source['ITEM_ID']]);
        $stock = $stockQuery->fetch(PDO::FETCH_ASSOC);
        if (!$stock) {
            throw new DomainException('LINKED_RETURN_SOURCE_UNAVAILABLE');
        }
        $godownId = (int) $stock['GODOWN_ID'];
        if (!AccessGuard::canUserAccessGodown($this->create_by, $godownId, 'CAN_BILL', $this->database, true)) {
            throw new DomainException('UNAUTHORIZED_GODOWN_ACCESS');
        }

        $referenceType = SaleLinkedReturn::REFERENCE_TYPE;
        $billQty = (isset($request['BILL_QTY']) ? $request['BILL_QTY'] : 0);
        $freeQty = (isset($request['FREE_QTY']) ? $request['FREE_QTY'] : 0);
        $existingQuery = $pdo->prepare("SELECT * FROM $masterTable WHERE REF_TYPE = ? AND REF_ID = ? AND REF_NO = ? AND VCH_TYPE = ? LIMIT 1");
        $existingQuery->execute([$referenceType, $lineId, $requestKey, $this->module]);
        $existing = $existingQuery->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            $candidate = SaleLinkedReturn::line($source, [], $billQty, $freeQty);
            $existingLineQuery = $pdo->prepare("SELECT QNTY, QNTY_CAL FROM $itemTable WHERE MASTER_ID = ? AND REF_TYPE = ? AND IS_ACTIVE = 1");
            $existingLineQuery->execute([$existing['ID'], $referenceType]);
            $existingLine = $existingLineQuery->fetch(PDO::FETCH_ASSOC);
            $precision = max(0, min(12, (int) $source['UNIT_DECIMAL_SCALE']));
            if (!(int) $existing['IS_ACTIVE'] || !$existingLine
                    || round((float) $existingLine['QNTY'], $precision) !== round($candidate['QNTY'], $precision)
                    || round((float) $existingLine['QNTY_CAL'], $precision) !== round($candidate['QNTY_CAL'], $precision)) {
                throw new DomainException('LINKED_RETURN_REQUEST_CONFLICT');
            }
            return $existing;
        }

        $returnedQuery = $pdo->prepare("SELECT SUM(i.QNTY_BILLED) AS QNTY_BILLED, SUM(i.QNTY_UNBILLED) AS QNTY_UNBILLED,
                    SUM(i.TOTAL_AMOUNT_INCL_TAX) AS TOTAL_AMOUNT_INCL_TAX, SUM(i.TOTAL_AMOUNT_EXCL_TAX) AS TOTAL_AMOUNT_EXCL_TAX
                FROM $itemTable i INNER JOIN $masterTable m ON m.ID = i.MASTER_ID
                WHERE m.REF_TYPE = ? AND m.REF_ID = ? AND m.PARENT_ID = ? AND m.VCH_TYPE = ? AND m.IS_ACTIVE = 1
                    AND i.MODULE_TYPE = ? AND i.REF_TYPE = ? AND i.IS_ACTIVE = 1");
        $returnedQuery->execute([$referenceType, $lineId, $masterId, $this->module, $this->module, $referenceType]);
        $line = SaleLinkedReturn::line($source, $returnedQuery->fetch(PDO::FETCH_ASSOC), $billQty, $freeQty);

        $typeQuery = $pdo->prepare("SELECT ID, GST_LEDGER_ID, VAT_LEDGER_ID FROM " . tableName::T_INV_VOUCHER_TYPES . " WHERE ID = ? AND IS_ACTIVE = 1 FOR UPDATE");
        $typeQuery->execute([voucherGroup::SALE_RETURN]);
        $voucherType = $typeQuery->fetch(PDO::FETCH_ASSOC);
        if (!$voucherType || ($line['TOTAL_TAX'] > 0 && max((int) $voucherType['GST_LEDGER_ID'], (int) $voucherType['VAT_LEDGER_ID']) <= 0)) {
            throw new DomainException('LINKED_RETURN_LEDGER_CONFIG_REQUIRED');
        }
        $sequence = $pdo->prepare("SELECT COALESCE(MAX(SL_NO), 0) FROM $masterTable WHERE FYEAR = ? AND VCH_TYPE = ? FOR UPDATE");
        $sequence->execute([$fyear, $this->module]);
        $number = (int) $sequence->fetchColumn() + 1;
        $voucherNo = $fyear . '/' . $number;
        $now = time();
        $master = [
            'FYEAR' => $fyear, 'VCH_TYPE' => $this->module, 'VCH_GROUP' => voucherGroup::SALE_RETURN,
            'CATEGORY' => $this->module, 'SL_NO' => $number, 'VCH_NO' => $voucherNo, 'LONGDATE' => $now,
            'LEDGER_ID' => $sourceMaster['LEDGER_ID'], 'LEDGER_NAME' => $sourceMaster['LEDGER_NAME'],
            'GODOWN_ID' => $godownId, 'TAX_NAME' => $sourceMaster['TAX_NAME'], 'MODE' => 'CREDIT',
            'PARENT_TYPE' => 'SALE', 'PARENT_ID' => $masterId, 'PARENT_VCH_NO' => $sourceMaster['VCH_NO'],
            'REF_TYPE' => $referenceType, 'REF_ID' => $lineId, 'REF_NO' => $requestKey,
            'REF_AMOUNT' => $line['TOTAL_AMOUNT'], 'RETURN_VCH_AMOUNT' => $line['TOTAL_AMOUNT'],
            'VCH_STATUS' => 'POSTED', 'CREATE_ON' => $now, 'CREATE_BY' => $this->create_by,
            'UPDATE_ON' => $now, 'UPDATE_BY' => $this->create_by, 'IS_ACTIVE' => 1,
        ];
        DbCompanySave::setStrictWritePdo($pdo);
        try {
            $save = new DbCompanySave($this->database, $pdo);
            $returnId = (int) $save->set_table($masterTable)->set_columns($master)->insert(true);
            if (!$returnId) {
                throw new RuntimeException('Return master could not be saved.');
            }
            $line['BATCH_NO'] = $stock['BATCH_NO'];
            $line += [
                'MASTER_ID' => $returnId, 'MODULE_ID' => $returnId, 'MODULE_TYPE' => $this->module,
                'VCH_TYPE' => $this->module, 'VOUCHER_GROUP' => voucherGroup::SALE_RETURN,
                'CATEGORY' => $this->module, 'VCH_NO' => $voucherNo, 'VCH_INV_ID' => $masterId,
                'FYEAR' => $fyear, 'LONGDATE' => $now, 'GODOWN_ID' => $godownId,
                'LEDGER_ID' => $sourceMaster['LEDGER_ID'], 'LEDGER_NAME' => $sourceMaster['LEDGER_NAME'], 'LEDGER_ID_AC' => 23,
                'PARTICULARS' => 'SALE RETURN : ' . $voucherNo, 'DEBIT' => $line['COST_TOTAL_EXCL_TAX'],
                'CREDIT' => 0, 'CRDR' => 'Dr', 'BALANCE' => $line['COST_TOTAL_EXCL_TAX'],
                'CREATE_ON' => $now, 'CREATE_BY' => $this->create_by, 'UPDATE_ON' => $now,
                'UPDATE_BY' => $this->create_by, 'IS_ACTIVE' => 1,
            ];
            if (!$save->set_table($itemTable)->set_columns($line)->insert(true)) {
                throw new RuntimeException('Return item could not be saved.');
            }
            $stockManager = new StockManager($this->database, $this->create_by);
            $stockManager->addStock($source['PRICING_ID'], $line['QNTY_SHIPPED'], 0, $pdo);
            $this->summary_update($returnId);
            $this->summary_ledgers($returnId);

            $returnQuery = $pdo->prepare("SELECT * FROM $masterTable WHERE ID = ?");
            $returnQuery->execute([$returnId]);
            return $returnQuery->fetch(PDO::FETCH_ASSOC);
        } finally {
            DbCompanySave::setStrictWritePdo(null);
        }
    }

    private function linkedReturnSessionAllowed(OpenAuth $auth) {
        return strtoupper((string) $auth->getChannel()) === 'WEB'
                && Session::is_login()
                && (int) Session::getCompanyId() > 0
                && (int) Session::getCompanyId() === (int) $auth->getId()
                && (int) Session::getAppUserId() === (int) $auth->getUid()
                && (int) Session::getUserId() > 0
                && Module::getStatus(Module::RETURNS);
    }

    private function linkedReturnMaster($id) {
        if ((int) $id <= 0) {
            return null;
        }
        $db = new DbCompanyLoader($this->database);
        return $db->select(["*"], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => (int) $id, "VCH_TYPE" => $this->module, "REF_TYPE" => SaleLinkedReturn::REFERENCE_TYPE])
                ->fetchRow();
    }

    private function rejectLinkedReturnEdit($id, $requestedReferenceType = null) {
        if ($requestedReferenceType !== SaleLinkedReturn::REFERENCE_TYPE && !$this->linkedReturnMaster($id)) {
            return false;
        }
        echo json_encode(["SUCCESS" => 0, "MASSAGE" => "LINKED_RETURN_REQUIRES_CANCELLATION", "MESSAGE" => "LINKED_RETURN_REQUIRES_CANCELLATION", "RS" => []]);
        return true;
    }

    private function cancelLinkedReturn(PDO $pdo, array $return, $userId) {
        $masterTable = tableName::T_INV_VOUCHER_MASTER;
        $itemTable = tableName::T_INV_VOUCHER;
        $sourceLock = $pdo->prepare("SELECT ID FROM $masterTable WHERE ID = ? AND VCH_TYPE = 'SALE' FOR UPDATE");
        $sourceLock->execute([$return['PARENT_ID']]);
        $sourceLock->fetchColumn();
        $returnLock = $pdo->prepare("SELECT * FROM $masterTable WHERE ID = ? AND VCH_TYPE = ? AND REF_TYPE = ? FOR UPDATE");
        $returnLock->execute([$return['ID'], $this->module, SaleLinkedReturn::REFERENCE_TYPE]);
        $lockedReturn = $returnLock->fetch(PDO::FETCH_ASSOC);
        if (!$lockedReturn) {
            throw new DomainException('LINKED_RETURN_SOURCE_UNAVAILABLE');
        }
        if (!AccessGuard::canUserAccessGodown($userId, (int) $lockedReturn['GODOWN_ID'], 'CAN_BILL', $this->database, true)) {
            throw new DomainException('UNAUTHORIZED_GODOWN_ACCESS');
        }
        if (!(int) $lockedReturn['IS_ACTIVE']) {
            return $lockedReturn;
        }

        $lineLock = $pdo->prepare("SELECT * FROM $itemTable WHERE MASTER_ID = ? AND MODULE_TYPE = ? AND REF_TYPE = ? AND IS_ACTIVE = 1 FOR UPDATE");
        $lineLock->execute([$lockedReturn['ID'], $this->module, SaleLinkedReturn::REFERENCE_TYPE]);
        $line = $lineLock->fetch(PDO::FETCH_ASSOC);
        $stockManager = new StockManager($this->database, $userId);
        if (!$line || !$stockManager->revertStockAddition($line['PRICING_ID'], (float) $line['QNTY_BILLED'] + (float) $line['QNTY_UNBILLED'], $pdo)) {
            throw new DomainException('LINKED_RETURN_SOURCE_UNAVAILABLE');
        }

        $now = time();
        $disableItems = $pdo->prepare("UPDATE $itemTable SET IS_ACTIVE = 0, UPDATE_ON = ?, UPDATE_BY = ?
                WHERE IS_ACTIVE = 1 AND ((MASTER_ID = ? AND MODULE_TYPE = ?) OR ID IN (?, ?, ?))");
        $disableItems->execute([$now, $userId, $lockedReturn['ID'], $this->module, $lockedReturn['ACID_PARTY'], $lockedReturn['ACID_ACCOUNT'], $lockedReturn['ACID_TAX']]);
        $disableMaster = $pdo->prepare("UPDATE $masterTable SET IS_ACTIVE = 0, VCH_STATUS = 'CANCELLED', UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ?");
        $disableMaster->execute([$now, $userId, $lockedReturn['ID']]);
        $lockedReturn['IS_ACTIVE'] = 0;
        $lockedReturn['VCH_STATUS'] = 'CANCELLED';
        return $lockedReturn;
    }

    public function sale_return() {
        // Set API headers
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();
        $this->create_by = $auth->getUid();

        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);

        $ledgerName = $data["LEDGER_NAME"];
        $Fy = $data["FYEAR"];
        $lead_id = isset($data["LEAD_ID"]) ? $data["LEAD_ID"] : 0;
        $client_id = isset($data["CLIENT_ID"]) ? $data["LEAD_ID"] : 0;
        unset($data["FYEAR"]);
        unset($data["LEDGER_NAME"]);
        unset($data["LEAD_ID"]);
        unset($data["CLIENT_ID"]);


        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {

            if ($data !== null) {

                $masterId = $data['MASTER_ID'];
                if ($this->rejectLinkedReturnEdit($masterId)) {
                    return;
                }

                if ($masterId == 0) {
                    $db_loaderxxx = new DbCompanyLoader($this->database);
                    $datxxxa = $db_loaderxxx->select([" MAX(SL_NO) AS SL_NO "], tableName::T_INV_VOUCHER_MASTER)
                            ->where(["FYEAR" => $auth->getFy(), "VCH_TYPE" => $this->module])
                            ->fetchRow();

                    $master = array();
                    $master["FYEAR"] = $auth->getFy();
                    $master["VCH_TYPE"] = "SALE RETURN";
                    $master["VCH_GROUP"] = voucherGroup::SALE_RETURN;
                    $master["SL_NO"] = $datxxxa["SL_NO"] + 1;
                    $master["CATEGORY"] = "SALE RETURN";
                    $master["VCH_NO"] = $master["FYEAR"] . "/" . $master["SL_NO"];
                    $master["LONGDATE"] = $data["LONGDATE"];
                    $master["LEDGER_NAME"] = $ledgerName;
                    $master["LEDGER_ID"] = $data["LEDGER_ID"];
                    $master["UPDATE_ON"] = time();
                    $master["CREATE_ON"] = time();
                    $master["CREATE_BY"] = $this->create_by;
                    $master["UPDATE_BY"] = $this->create_by;
                    $isGodownEnabled = settings::isGodownEnabled();
                    if ($isGodownEnabled) {
                        $godownId = intval(isset($data["GODOWN_ID"]) ? $data["GODOWN_ID"] : 0);
                        if ($godownId <= 0 && class_exists('Session')) {
                            $godownId = Session::getActiveGodownId();
                        }
                        if ($godownId <= 0) {
                            $response["SUCCESS"] = 0;
                            $response["MASSAGE"] = "GODOWN_REQUIRED";
                            echo json_encode($response);
                            return;
                        }
                    } else {
                        $godownId = 1;
                    }
                    $data["GODOWN_ID"] = $godownId;
                    $master["GODOWN_ID"] = $godownId;
                    $master["LEAD_ID"] = $lead_id;
                    $master["CLIENT_ID"] = $client_id;


                    $db = new DbCompanySave($this->database);
                    $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();

                    if ($success > 0) {
                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["ID" => $success])
                                ->fetchRow();

                        $stockMgr = new StockManager($this->database, $this->create_by);
                        $invId = isset($data["ITEM_ID"]) ? $data["ITEM_ID"] : (isset($data["INV_ID"]) ? $data["INV_ID"] : 0);
                        $pricingRow = $stockMgr->resolveOrCreateStockPrice($invId, $godownId, isset($data["BATCH_NO"]) ? $data["BATCH_NO"] : '');
                        if ($pricingRow && isset($pricingRow["ID"])) {
                            $data["PRICING_ID"] = $pricingRow["ID"];
                            $stockMgr->addStock($pricingRow["ID"], $data["QNTY_BILLED"]);
                        }

                        $data["MODULE_TYPE"] = $this->module;
                        $data["MODULE_ID"] = $success;
                        $data["LEDGER_ID"] = $data["LEDGER_ID"];
                        $data["LEDGER_ID_AC"] = 23;
                        $data["PARTICULARS"] = "SALE RETURN : " . $data["VCH_NO"];
                        $data["DEBIT"] = $data["COST_TOTAL_EXCL_TAX"];
                        $data["CREDIT"] = 0;
                        $data["CRDR"] = "Dr";
                        $data["BALANCE"] = $data["COST_TOTAL_EXCL_TAX"];
                        $data["MASTER_ID"] = $success;
                        $data["VCH_NO"] = $master["VCH_NO"];
                        $data["IO_TYPE"] = "IN";
                        $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                        $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
                        $data["IS_ACTIVE"] = 1;


                        $dbxx = new DbCompanySave($this->database);
                        $success111 = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();

                        $this->summary_update($success);
                        $this->summary_ledgers($success);

                        $response["SUCCESS"] = $success;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                    }
                } else {

                    $data["LEDGER_ID"] = $data["LEDGER_ID"];
                    $data["MODULE_TYPE"] = $this->module;
                    $data["MODULE_ID"] = $masterId;
                    $data["LEDGER_ID_AC"] = 23;
                    $data["PARTICULARS"] = "SALE RETURN : " . $data["VCH_NO"];
                    $data["DEBIT"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["CREDIT"] = 0;
                    $data["CRDR"] = "Dr";
                    $data["BALANCE"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["VCH_NO"] = $data["VCH_NO"];
                    $data["IO_TYPE"] = "IN";
                    $data["ITEM_CURRENCY"] = Session::getItem_Currency();
                    $data["CONVERSION_RATE"] = Session::getCurrency_Conversion();
                    $data["IS_ACTIVE"] = 1;

                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $datarsdasd = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"]])->order("ID", "DESC")->fetchRow();

                    if ($datarsdasd["ID"] > 0) {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $datarsdasd["ID"]]);
                    } else {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->insert();
                    }

                    $isGodownEnabled = settings::isGodownEnabled();
                    if ($isGodownEnabled) {
                        $godownId = intval(isset($data["GODOWN_ID"]) ? $data["GODOWN_ID"] : 0);
                        if ($godownId <= 0 && class_exists('Session')) {
                            $godownId = Session::getActiveGodownId();
                        }
                        if ($godownId <= 0) {
                            $response["SUCCESS"] = 0;
                            $response["MASSAGE"] = "GODOWN_REQUIRED";
                            echo json_encode($response);
                            return;
                        }
                    } else {
                        $godownId = 1;
                    }
                    $data["GODOWN_ID"] = $godownId;

                    $stockMgr = new StockManager($this->database, $this->create_by);
                    $invId = isset($data["ITEM_ID"]) ? $data["ITEM_ID"] : (isset($data["INV_ID"]) ? $data["INV_ID"] : 0);
                    $pricingRow = $stockMgr->resolveOrCreateStockPrice($invId, $godownId, isset($data["BATCH_NO"]) ? $data["BATCH_NO"] : '');
                    if ($pricingRow && isset($pricingRow["ID"])) {
                        $data["PRICING_ID"] = $pricingRow["ID"];
                        $stockMgr->addStock($pricingRow["ID"], $data["QNTY_BILLED"]);
                    }

                    $db_loader = new DbCompanyLoader($this->database);
                    $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                    ->where(["ID" => $data["MASTER_ID"]])->fetchRow();

                    $this->summary_update($data["MASTER_ID"]);
                    $this->summary_ledgers($data["MASTER_ID"]);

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

    public function summary_update($id) {
        //  Session::apiHeader();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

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
                    "IFNULL(SUM(CASH_DISC_AMOUNT), 0) AS CASH_DISC_AMOUNT",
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
                    "IFNULL(AVG(MARKUP_PERCENTAGE), 0) AS MASTER_MARKUP_PERCENTAGE",
                    "IFNULL(SUM(PROFIT_AMOUNT), 0) AS SUM_PROFIT_AMOUNT",
                        ], tableName::T_INV_VOUCHER)
                ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = 1", [$id, $this->module])
                ->fetchRow();


        $db = new DbCompanySave($this->database);
        $success = $db->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($result)->update(["ID" => $id]);

        $db_loaderxxxxx = new DbCompanyLoader($this->database);
        $dataxxxx = $db_loaderxxxxx->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->where(["ID" => $id])
                ->fetchRow();

        $okx = array();
        $okx["TOTAL_AMOUNT"] = $dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"];
        $okx["GRAND_TOTAL"] = ($dataxxxx["TAXABLE_VALUE"] + $dataxxxx["TAX_AMOUNT"] + $dataxxxx["EXTRA_CHARGE"]) - $dataxxxx["ADJUSTMENT"];
        $dbxxxx = new DbCompanySave($this->database);
        $success = $dbxxxx->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($okx)->update(["ID" => $id]);


        if ($success > 0) {

            $db_loader = new DbCompanyLoader($this->database);
            $data = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => $id])
                    ->fetchRow();

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $data;
        }

        //    echo json_encode($response);
    }

    public function summary_ledgers($id) {

        //  Session::apiHeader();
        $db1sdsad = new DbCompanyLoader($this->database);
        $invMaster = $db1sdsad->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter(" ID = ? ", [$id])
                ->fetchRow();

        $db1sdsadx = new DbCompanyLoader($this->database);
        $typeQuery = $db1sdsadx->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                ->filter(" CATEGORY_NAME = ? ", [$invMaster["VCH_TYPE"]]);
        if ($invMaster["REF_TYPE"] === SaleLinkedReturn::REFERENCE_TYPE) {
            $typeQuery->filter("ID = ? AND IS_ACTIVE = 1", [voucherGroup::SALE_RETURN]);
        }
        $vchType = $typeQuery->fetchRow();


        $data = array();
        $data["MODULE_TYPE"] = $vchType["VOUCHER_NAME"];
        $data["MODULE_ID"] = $id;
        $data["LONGDATE"] = $invMaster["LONGDATE"];
        $data["LEDGER_ID_AC"] = $invMaster["LEDGER_ID"];
        $data["VCH_INV_ID"] = $id;
        $data["VCH_AC_ID"] = 0;
        $data["VOUCHER_GROUP"] = voucherGroup::SALE_RETURN;
        $data["VCH_TYPE"] = voucherNames::SALE_RETURN;
        $data["VCH_NO"] = $invMaster["VCH_NO"];
        $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = 0;
        $data["CREDIT"] = $invMaster["GRAND_TOTAL"];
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
        $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["TAXABLE_VALUE"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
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
            $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = 0;
            $data["CREDIT"] = $invMaster["CASH_DISC_AMOUNT"];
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
        if ($invMaster["REF_TYPE"] === SaleLinkedReturn::REFERENCE_TYPE && (int) $data["LEDGER_ID_AC"] <= 0) {
            $data["LEDGER_ID_AC"] = $vchType["VAT_LEDGER_ID"];
        }
        $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
        $data["DEBIT"] = $invMaster["TAX_AMOUNT"];
        $data["CREDIT"] = 0;
        $data["CRDR"] = "Dr";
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
            $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "Extra Charged on sale return voucher : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $invMaster["EXTRA_CHARGE"];
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Dr";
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
            $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $invMaster["ADJUSTMENT"];
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Dr";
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

    public function update() {
        Session::siteHeader();
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
        $jsonData = file_get_contents("php://input");
        $data = json_decode($jsonData, true);

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();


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
                if ($this->rejectLinkedReturnEdit($masterId)) {
                    return;
                }
                if ($masterId == 0) {
                    
                } else {
                    $data["LEDGER_ID_AC"] = 23;
                    $data["MODULE_TYPE"] = $this->module;
                    $data["MODULE_ID"] = $data["MASTER_ID"];
                    $data["PARTICULARS"] = "SALE RETURN : " . $data["VCH_NO"];
                    $data["DEBIT"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["CREDIT"] = 0;
                    $data["CRDR"] = "Dr";
                    $data["BALANCE"] = $data["COST_TOTAL_EXCL_TAX"];
                    $data["IO_TYPE"] = "IN";
                    $data["ITEM_CURRENCY"] = "INR";
                    $data["CONVERSION_RATE"] = 1;
                    $data["IS_ACTIVE"] = 1;


                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $datarsdasd = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                            ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"], "IS_ACTIVE" => 1])
                            ->fetchRow();


                    if ($datarsdasd["ID"] > 0) {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)
                                ->set_columns($data)
                                ->update(["ID" => $datarsdasd["ID"]]);
                    }
                    $db_stock = new DbCompanyLoader($this->database);
                    $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                            ->where(["ID" => $data["PRICING_ID"]])
                            ->fetchRow();

                    $stock = array();
                    $adjustment = $data["QNTY_BILLED"] - $datarsdasd["QNTY_BILLED"]; // Net change in quantity
                    $stock["INWARD_STOCK"] = $data_stock["INWARD_STOCK"] + $adjustment;
                    $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] + $adjustment;
                    $stock["INWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"]; // Value at purchase price
                    $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"]; // Value at cost price

                    $dbskt = new DbCompanySave($this->database);
                    $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                    if ($successxxx > 0) {
                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                        ->where(["ID" => $data["MASTER_ID"]])->fetchRow();


                        $this->summary_update($data["MASTER_ID"]);
                        $this->summary_ledgers($data["MASTER_ID"]);

                        $response["SUCCESS"] = $success;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                    }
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

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $linkedReturn = $this->linkedReturnMaster($id);
            if ($linkedReturn) {
                if (!$this->linkedReturnSessionAllowed($auth) || !UserSettings::canDelete(UserSettings::SALE_RETURN)) {
                    echo json_encode(["SUCCESS" => -1, "MASSAGE" => "UNAUTHORIZED", "RS" => []]);
                    return;
                }
                try {
                    $result = RmsTransaction::run(DbManager::pdo($this->database), function ($pdo) use ($linkedReturn) {
                        return $this->cancelLinkedReturn($pdo, $linkedReturn, (int) Session::getUserId());
                    });
                    echo json_encode(["SUCCESS" => 1, "MASSAGE" => "TXN_SUCCESS", "RS" => $result]);
                } catch (DomainException $error) {
                    echo json_encode(["SUCCESS" => 0, "MASSAGE" => $error->getMessage(), "RS" => []]);
                } catch (Exception $error) {
                    error_log('Linked sale return could not be cancelled: ' . $error->getMessage());
                    echo json_encode($response);
                } catch (Throwable $error) {
                    error_log('Linked sale return could not be cancelled: ' . $error->getMessage());
                    echo json_encode($response);
                }
                return;
            }


            if ($id > 0) {



                $datax = array();
                $datax["UPDATE_ON"] = time();
                $datax["UPDATE_BY"] = Session::getUserId();
                $datax["IS_ACTIVE"] = 0;

                $db_loaderdasds = new DbCompanyLoader($this->database);
                $itemlist = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])->fetchAll();


                $dbxx1 = new DbCompanySave($this->database);
                $success11 = $dbxx1->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($datax)->update(["ID" => $id]);

                foreach ($itemlist as $data) {

                    $dbxx = new DbCompanySave($this->database);
                    $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($datax)->update(["ID" => $data["ID"]]);

                    $db_stock = new DbCompanyLoader($this->database);
                    $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                            ->where(["ID" => $data["PRICING_ID"]])
                            ->fetchRow();

                    $stock = array();
                    $stock["INWARD_STOCK"] = ($data_stock["INWARD_STOCK"] - $data["QNTY_BILLED"]);
                    $stock["CLOSING_STOCK"] = ($data_stock["CLOSING_STOCK"] - $data["QNTY_BILLED"]);
                    $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                    $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];




                    $dbskt = new DbCompanySave($this->database);
                    $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                    $this->summary_ledgers_delete($data["MASTER_ID"]);
                }




                $db_loader = new DbCompanyLoader($this->database);
                $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                ->where(["ID" => $id])->fetchRow();

                $response["SUCCESS"] = $success;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $datars;
            }
        }

        echo json_encode($response);
    }

    public function item_delete() {


        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->channel = $auth->getChannel();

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
                if ($this->rejectLinkedReturnEdit($masterId)) {
                    return;
                }

                if ($masterId > 0) {


                    $data["LEDGER_ID_AC"] = $data["LEDGER_ID"];
                    $data["VCH_NO"] = $data["VCH_NO"];
                    $data["IO_TYPE"] = "O";
                    $data["ITEM_CURRENCY"] = "INR";
                    $data["IS_ACTIVE"] = 0;


                    $db_loaderdasds = new DbCompanyLoader($this->database);
                    $vch_item_detais = $db_loaderdasds->select([" * "], tableName::T_INV_VOUCHER)
                                    ->where(["MASTER_ID" => $data["MASTER_ID"], "MODULE_TYPE" => $this->module, "ITEM_ID" => $data["ITEM_ID"], "IS_ACTIVE" => 1])->fetchRow();

                    if ($vch_item_detais["ID"] > 0) {
                        $dbxx = new DbCompanySave($this->database);
                        $success = $dbxx->set_table(tableName::T_INV_VOUCHER)->set_columns($data)->update(["ID" => $vch_item_detais["ID"]]);

                        $db_stock = new DbCompanyLoader($this->database);
                        $data_stock = $db_stock->select([" * "], "VIEW_INVENTORY_MASTER")
                                ->where(["ID" => $vch_item_detais["PRICING_ID"]])
                                ->fetchRow();

                        $stock = array();
                        $stock["INWARD_STOCK"] = $data_stock["INWARD_STOCK"] - $vch_item_detais["QNTY_BILLED"];
                        $stock["CLOSING_STOCK"] = $data_stock["CLOSING_STOCK"] - $vch_item_detais["QNTY_BILLED"];
                        $stock["OUTWARD_VALUE"] = $stock["INWARD_STOCK"] * $data_stock["PRICE_WITHOUT_TAX_SU"];
                        $stock["CLOSING_VALUE"] = $stock["CLOSING_STOCK"] * $data_stock["COST_WITHOUT_TAX_SU"];

                        $dbskt = new DbCompanySave($this->database);
                        $successxxx = $dbskt->set_table("INVENTORY_STOCK_PRICE")->set_columns($stock)->update(["ID" => $data_stock["ID"]]);

                        $this->summary_update($data["MASTER_ID"]);
                        $this->summary_ledgers($data["MASTER_ID"]);





                        $db_loader = new DbCompanyLoader($this->database);
                        $datars = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                                        ->where(["ID" => $data["MASTER_ID"]])->fetchRow();


                        $response["SUCCESS"] = $successxxx;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["RS"] = $datars;
                    }
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }

        echo json_encode($response);
    }

    public function summary_ledgers_delete($id) {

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
        $data["VOUCHER_GROUP"] = voucherGroup::SALE_RETURN;
        $data["VCH_TYPE"] = voucherNames::SALE_RETURN;
        $data["VCH_NO"] = $invMaster["VCH_NO"];
        $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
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
        $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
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


        if ($invMaster["CASH_DISC_AMOUNT"] > 0) {

            //Bill Discount
            $data["LEDGER_ID_AC"] = $vchType["DISCOUNT_LEDGER_ID"];
            $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
            $data["DEBIT"] = $invMaster["CASH_DISC_AMOUNT"];
            $data["CREDIT"] = 0;
            $data["CRDR"] = "Cr";
            $data["BALANCE"] = -$invMaster["CASH_DISC_AMOUNT"];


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
        $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
        $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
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
            $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "Extra Charged on sale return voucher : " . $invMaster["VCH_NO"];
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
            $data["PARTICULARS"] = "SALE RETURN : " . $invMaster["VCH_NO"];
            $data["DESCRIPTION"] = "SALE RETURN : " . $invMaster["VCH_NO"];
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
        $data["PARTICULARS"] = "SALE RETURN";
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
        $data["PARTICULARS"] = "SALE RETURN";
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
            $id = $data["ID"];
            if ($this->rejectLinkedReturnEdit($id)) {
                return;
            }
            $percentage = floatval($data["CASH_DISC_PERCENTAGE"]);
            $percentage_divider = $percentage / 100;

            unset($data["ID"]);

            $db_m = new DbCompanyLoader($this->database);
            $master = $db_m->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

            if ($id > 0) {
                $datax = array();
                $datax["UPDATE_ON"] = time();
                $datax["UPDATE_BY"] = $this->userId;

                $db_loader = new DbCompanyLoader($this->database);
                $itemlist = $db_loader->select([" * "], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])->fetchAll();

                foreach ($itemlist as $item) {
                    // Calculate Discount Amounts


                    $discount_amount = round($percentage_divider * $item["TREAD_DISCOUNTED_PRICE"], 6);
                    $discount_amount_with_tax = round($percentage_divider * $item["TREAD_DISCOUNTED_PRICE_INCL_TAX"], 6);
                    $discount_amount_without_tax = round($percentage_divider * $item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"], 6);




                    // Update item data with discount calculations
                    $dataitem = array();
                    $dataitem["CASH_DISC_PERCENTAGE"] = $percentage;
                    $dataitem["CASH_DISC_AMOUNT"] = round($discount_amount * $item["QNTY_BILLED"], 6);

                    // Recalculate Discounted Prices
                    $dataitem["DISCOUNTED_PRICE"] = round($item["TREAD_DISCOUNTED_PRICE"] - $discount_amount, 6);
                    $dataitem["DISC_PRICE_INCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] - $discount_amount_with_tax, 6);
                    $dataitem["DISC_PRICE_EXCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] - $discount_amount_without_tax, 6);
                    $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TREAD_DISC_AMOUNT"] = round($item["TREAD_DISCOUNTED_PRICE"] * ($item["TREAD_DISC_PERCENTAGE"] / 100), 6);
                    // Recalculate Taxes
                    $dataitem["TAX_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["TAX_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);
                    $dataitem["VAT_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["VAT_TAX_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);
                    $dataitem["CESS_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["CESS_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);

                    // Billed and Shipped Amounts
                    $dataitem["BILLED_AMOUNT"] = $dataitem["DISCOUNTED_PRICE"];
                    $dataitem["BILLED_AMOUNT_INCL_TAX"] = $dataitem["DISC_PRICE_INCL_TAX"];
                    $dataitem["BILLED_AMOUNT_EXCL_TAX"] = $dataitem["DISC_PRICE_EXCL_TAX"];

                    $dataitem["SHIPPED_AMOUNT"] = $dataitem["DISCOUNTED_PRICE"];
                    $dataitem["SHIPPED_AMOUNT_INCL_TAX"] = $dataitem["DISC_PRICE_INCL_TAX"];
                    $dataitem["SHIPPED_AMOUNT_EXCL_TAX"] = $dataitem["DISC_PRICE_EXCL_TAX"];

                    // Total Discounts and Tax Amounts
                    $dataitem["TOTAL_CASH_DISC"] = round($discount_amount * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_DISC_AMOUNT"] = round($dataitem["TOTAL_CASH_DISC"] + $item["TOTAL_TREAD_DISC"], 6);
                    $dataitem["TOTAL_TAX_AMOUNT"] = $dataitem["TAX_AMOUNT"];
                    $dataitem["TOTAL_GST_AMOUNT"] = $dataitem["TAX_AMOUNT"];
                    $dataitem["TOTAL_VAT_AMOUNT"] = $dataitem["VAT_AMOUNT"];
                    $dataitem["TOTAL_CESS_AMOUNT"] = $dataitem["CESS_AMOUNT"];



                    $dataitem["TOTAL_TREAD_DISC"] = round($dataitem["TREAD_DISC_AMOUNT"] * $item["QNTY_BILLED"], 6);

                    $dataitem["TOTAL_CASH_DISC_INCL_TAX"] = round(($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] - $dataitem["DISC_PRICE_INCL_TAX"]) * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] = round(($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] - $dataitem["DISC_PRICE_EXCL_TAX"]) * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT"] = round($dataitem["BILLED_AMOUNT_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT_INCL_TAX"] = round($dataitem["BILLED_AMOUNT_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = round($dataitem["BILLED_AMOUNT_EXCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["PROFIT_AMOUNT"] = round(($dataitem["DISCOUNTED_PRICE"] - $item["COST_EXCL_TAX"]) * $item["QNTY_BILLED"], 6);

                    $dataitem["TOTAL_DISC_AMOUNT_INCL_TAX"] = $dataitem["TOTAL_CASH_DISC_INCL_TAX"] + $dataitem["TOTAL_TREAD_DISC_INCL_TAX"];
                    $dataitem["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] + $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"];

                    $dataitem["TOTAL_TAX"] = round($dataitem["TOTAL_TAX_AMOUNT"] + $dataitem["TOTAL_VAT_AMOUNT"] + $dataitem["TOTAL_CESS_AMOUNT"], 6);

                    // Final Amounts

                    $dataitem["UPDATE_ON"] = time();
                    $dataitem["UPDATE_BY"] = $this->userId;



                    // Update Database with New Values
                    $db_save = new DbCompanySave($this->database);
                    $success = $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($dataitem)->update(["ID" => $item["ID"]]);
                }

                // Update Voucher Master Data
                $datax["CASH_DISC_PERCENTAGE"] = $percentage;
                $db_master_update = new DbCompanySave($this->database);
                $success = $db_master_update->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($datax)->update(["ID" => $id]);

                $this->summary_update($id);
                $this->summary_ledgers($id);

                // Handle Success and Update Sales Summary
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
            $id = $data["ID"];
            if ($this->rejectLinkedReturnEdit($id)) {
                return;
            }
            $totalDiscountAmount = floatval($data["CASH_DISC_AMOUNT"]); // total fixed amount
            $CASH_DISC_PERCENTAGE = floatval($data["CASH_DISC_PERCENTAGE"]); // total fixed amount
            unset($data["ID"]);

            $db = new DbCompanyLoader($this->database);
            $master = $db->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

            if ($id > 0) {
                $db_loader = new DbCompanyLoader($this->database);
                $itemlist = $db_loader->select([" * "], tableName::T_INV_VOUCHER)->where(["MASTER_ID" => $id, "MODULE_TYPE" => $this->module, "IS_ACTIVE" => 1])->fetchAll();

                // Calculate total value for proportional discount allocation
                $totalValue = 0;
                foreach ($itemlist as $item) {
                    $totalValue += $item["TREAD_DISCOUNTED_PRICE"] * $item["QNTY_BILLED"];
                }

                foreach ($itemlist as $item) {
                    $itemTotal = $item["TREAD_DISCOUNTED_PRICE"] * $item["QNTY_BILLED"];
                    $allocatedDisc = ($totalValue > 0) ? ($itemTotal / $totalValue) * $totalDiscountAmount : 0;
                    $discPerUnit = $item["QNTY_BILLED"] > 0 ? $allocatedDisc / $item["QNTY_BILLED"] : 0;

                    $dataitem = [];

                    // Basic discount info
                    $dataitem["CASH_DISC_AMOUNT"] = round($allocatedDisc, 6);
                    $dataitem["CASH_DISC_PERCENTAGE"] = round(($discPerUnit / $item["TREAD_DISCOUNTED_PRICE"]) * 100, 6);

                    // Discounted Prices
                    $dataitem["DISCOUNTED_PRICE"] = round($item["TREAD_DISCOUNTED_PRICE"] - $discPerUnit, 6);
                    $dataitem["DISC_PRICE_INCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] - $discPerUnit, 6);
                    $dataitem["DISC_PRICE_EXCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] - $discPerUnit, 6);

                    // Recalculate based on QNTY_BILLED
                    $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_TREAD_DISC_INCL_TAX"] = round($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TREAD_DISC_AMOUNT"] = round($item["TREAD_DISCOUNTED_PRICE"] * ($item["TREAD_DISC_PERCENTAGE"] / 100), 6);
                    $dataitem["TOTAL_TREAD_DISC"] = round($dataitem["TREAD_DISC_AMOUNT"] * $item["QNTY_BILLED"], 6);

                    // Tax Recalculations
                    $dataitem["TAX_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["TAX_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);
                    $dataitem["VAT_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["VAT_TAX_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);
                    $dataitem["CESS_AMOUNT"] = round($dataitem["DISC_PRICE_EXCL_TAX"] * ($item["CESS_PERCENTAGE"] / 100) * $item["QNTY_BILLED"], 6);

                    // Billing & Shipping
                    $dataitem["BILLED_AMOUNT"] = $dataitem["DISCOUNTED_PRICE"];
                    $dataitem["BILLED_AMOUNT_INCL_TAX"] = $dataitem["DISC_PRICE_INCL_TAX"];
                    $dataitem["BILLED_AMOUNT_EXCL_TAX"] = $dataitem["DISC_PRICE_EXCL_TAX"];
                    $dataitem["SHIPPED_AMOUNT"] = $dataitem["DISCOUNTED_PRICE"];
                    $dataitem["SHIPPED_AMOUNT_INCL_TAX"] = $dataitem["DISC_PRICE_INCL_TAX"];
                    $dataitem["SHIPPED_AMOUNT_EXCL_TAX"] = $dataitem["DISC_PRICE_EXCL_TAX"];

                    // Total Discounts and Totals
                    $dataitem["TOTAL_CASH_DISC"] = round($allocatedDisc, 6);
                    $dataitem["TOTAL_DISC_AMOUNT"] = round($dataitem["TOTAL_CASH_DISC"] + $item["TOTAL_TREAD_DISC"], 6);
                    $dataitem["TOTAL_TAX_AMOUNT"] = $dataitem["TAX_AMOUNT"];
                    $dataitem["TOTAL_GST_AMOUNT"] = $dataitem["TAX_AMOUNT"];
                    $dataitem["TOTAL_VAT_AMOUNT"] = $dataitem["VAT_AMOUNT"];
                    $dataitem["TOTAL_CESS_AMOUNT"] = $dataitem["CESS_AMOUNT"];

                    $dataitem["TOTAL_CASH_DISC_INCL_TAX"] = round(($item["TREAD_DISCOUNTED_PRICE_INCL_TAX"] - $dataitem["DISC_PRICE_INCL_TAX"]) * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] = round(($item["TREAD_DISCOUNTED_PRICE_EXCL_TAX"] - $dataitem["DISC_PRICE_EXCL_TAX"]) * $item["QNTY_BILLED"], 6);

                    $dataitem["TOTAL_AMOUNT"] = round($dataitem["BILLED_AMOUNT_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT_INCL_TAX"] = round($dataitem["BILLED_AMOUNT_INCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_AMOUNT_EXCL_TAX"] = round($dataitem["BILLED_AMOUNT_EXCL_TAX"] * $item["QNTY_BILLED"], 6);
                    $dataitem["TOTAL_DISC_AMOUNT_INCL_TAX"] = $dataitem["TOTAL_CASH_DISC_INCL_TAX"] + $dataitem["TOTAL_TREAD_DISC_INCL_TAX"];
                    $dataitem["TOTAL_DISC_AMOUNT_EXCL_TAX"] = $dataitem["TOTAL_CASH_DISC_EXCL_TAX"] + $dataitem["TOTAL_TREAD_DISC_EXCL_TAX"];
                    $dataitem["TOTAL_TAX"] = round($dataitem["TOTAL_TAX_AMOUNT"] + $dataitem["TOTAL_VAT_AMOUNT"] + $dataitem["TOTAL_CESS_AMOUNT"], 6);
                    $dataitem["PROFIT_AMOUNT"] = round(($dataitem["DISCOUNTED_PRICE"] - $item["COST_EXCL_TAX"]) * $item["QNTY_BILLED"], 6);

                    $dataitem["UPDATE_ON"] = time();
                    $dataitem["UPDATE_BY"] = $this->userId;

                    // Save
                    $db_save = new DbCompanySave($this->database);
                    $success = $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($dataitem)->update(["ID" => $item["ID"]]);
                }

                // Update master
                $masterUpdate = [
                    "CASH_DISC_AMOUNT" => $totalDiscountAmount,
                    "CASH_DISC_PERCENTAGE" => $CASH_DISC_PERCENTAGE,
                    "UPDATE_ON" => time(),
                    "UPDATE_BY" => $this->userId
                ];
                $db_master = new DbCompanySave($this->database);
                $db_master->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($masterUpdate)->update(["ID" => $id]);

                $this->summary_update($id);
                $this->summary_ledgers($id);

                $updated = $db->select(["*"], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $updated;
            }
        }

        echo json_encode($response);
    }

    public function update_amount() {
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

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
            $id = $data["ID"];
            if ($this->rejectLinkedReturnEdit($id, (isset($data["REF_TYPE"]) ? $data["REF_TYPE"] : null))) {
                return;
            }
            unset($data["ID"]);

            $db_m = new DbCompanyLoader($this->database);
            $master = $db_m->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id])->fetchRow();

            if ($id > 0) {

                $data["UPDATE_ON"] = time();
                $data["UPDATE_BY"] = Session::getUserId();
                $db_master_update = new DbCompanySave($this->database);
                $success = $db_master_update->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($data)->update(["ID" => $id]);

                $this->summary_update($id);
                $this->summary_ledgers($id);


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
            if ($this->rejectLinkedReturnEdit($id)) {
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
            if ($this->rejectLinkedReturnEdit($master_id)) {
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


        if ($isAuth) {
            if ($this->rejectLinkedReturnEdit($id, (isset($arr["REF_TYPE"]) ? $arr["REF_TYPE"] : null))) {
                return;
            }

            $db2 = new DbCompanySave($this->database);
            $success = $db2->set_table(tableName::T_INV_VOUCHER_MASTER)
                    ->set_columns($arr)
                    ->update(["ID" => $id]);



            if ($success > 0) {
                $db_loader = new DbCompanyLoader($this->database);
                $master = $db_loader->select([" * "], tableName::T_INV_VOUCHER_MASTER)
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
        if ($this->rejectLinkedReturnEdit($id)) {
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
            $updated = $db_m->select(["*"], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => $id])
                    ->fetchRow();

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $updated;
        }

        echo json_encode($response);
    }

}
