<?php

class inventory extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = [
            "draw" => 1,
            "recordsTotal" => 0,
            "recordsFiltered" => 0,
            "data" => []
        ];

        if ($isAuth) {
            // Read JSON POST data
            $jsonData = file_get_contents("php://input");
            $arr = json_decode($jsonData, true);

            $limit = isset($arr["length"]) ? max(1, (int) $arr["length"]) : 25;
            $offset = isset($arr["start"]) ? max(0, (int) $arr["start"]) : 0;
            $searchValue = isset($arr["search"]["value"]) ? trim($arr["search"]["value"]) : "";


            $categoryId = isset($arr["category_id"]) && $arr["category_id"] !== "" ? $arr["category_id"] : null;
            $subcategory_id = isset($arr["subcategory_id"]) && $arr["subcategory_id"] !== "" ? $arr["subcategory_id"] : null;
            $brand_id = isset($arr["brand_id"]) && $arr["brand_id"] !== "" ? $arr["brand_id"] : null;
            $mnf_id = isset($arr["mnf_id"]) && $arr["mnf_id"] !== "" ? $arr["mnf_id"] : null;
            $godownId = isset($arr["godown_id"]) ? intval($arr["godown_id"]) : (isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0);


            $db1 = new DbCompanyLoader($this->database);

            // Base query for total count
            $query = $db1->select(["COUNT(ID) AS TOTAL"], tableName::V_INVENTORY_MASTER);
            if (!empty($searchValue)) {
                $query->filter("( ITEM_NAME LIKE ? OR ITEM_CODE = ? )", ["$searchValue%", $searchValue]);
            }
            if ($categoryId) {
                $query->filter("GROUP_ID = ?", [$categoryId]);
            }
            if ($subcategory_id) {
                $query->filter("CATEGORY_ID = ?", [$subcategory_id]);
            }
            if ($brand_id) {
                $query->filter("BRAND_ID = ?", [$brand_id]);
            }
            if ($mnf_id) {
                $query->filter("MNF_ID = ?", [$mnf_id]);
            }

            try {
                $uId = $this->userId ?: (Session::is_login() ? Session::getUserId() : 0);
                if ($uId > 0 && class_exists('Session') && !Session::isAdmin()) {
                    $locs = Session::LocationList($uId);
                    if (!empty($locs)) {
                        $allowedGids = array_map('intval', array_column($locs, 'ID'));
                        if (!empty($allowedGids)) {
                            $placeholders = implode(',', array_fill(0, count($allowedGids), '?'));
                            $query->filter("GODOWN_ID IN ($placeholders)", $allowedGids);
                        }
                    }
                }
            } catch (Exception $e) {
                
            }


            $count = $query->fetchRow();

            // Fetch filtered data
            $db = new DbCompanyLoader($this->database);
            $queryData = $db->select([" * "], tableName::V_INVENTORY_MASTER);
            if (!empty($searchValue)) {
                $queryData->filter("( ITEM_NAME LIKE ? OR ITEM_CODE = ? )", ["$searchValue%", $searchValue]);
            }
            if ($categoryId) {
                $queryData->filter("GROUP_ID = ?", [$categoryId]);
            }
            if ($subcategory_id) {
                $queryData->filter("CATEGORY_ID = ?", [$subcategory_id]);
            }
            if ($brand_id) {
                $queryData->filter("BRAND_ID = ?", [$brand_id]);
            }
            if ($mnf_id) {
                $queryData->filter("MNF_ID = ?", [$mnf_id]);
            }
            try {
                $uId = $this->userId ?: (Session::is_login() ? Session::getUserId() : 0);
                if ($uId > 0 && class_exists('Session') && !Session::isAdmin()) {
                    $locs = Session::LocationList($uId);
                    if (!empty($locs)) {
                        $allowedGids = array_map('intval', array_column($locs, 'ID'));
                        if (!empty($allowedGids)) {
                            $placeholders = implode(',', array_fill(0, count($allowedGids), '?'));
                            $queryData->filter("GODOWN_ID IN ($placeholders)", $allowedGids);
                        }
                    }
                }
            } catch (Exception $e) {
                
            }

            $rows = $queryData->order("ID", "DESC")
                            ->limit($limit)
                            ->offset($offset)->fetchAll();

            $response = [
                "draw" => isset($arr["draw"]) ? (int) $arr["draw"] : 1,
                "recordsTotal" => ($count && isset($count["TOTAL"])) ? (int) $count["TOTAL"] : 0,
                "recordsFiltered" => ($count && isset($count["TOTAL"])) ? (int) $count["TOTAL"] : 0,
                "data" => $rows
            ];
        }

        echo json_encode($response);
    }

    public function category_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_CATEGORY)->where(["TYPE" => "CATEGORY"])->fetchAll();
            if (count($rows) > 0) {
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

    public function category_form_submit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanySave($this->database);
            $id = $arr["ID"];
            unset($arr["ID"]);
            if ($id > 0) {
                $arr["UPDATE_ON"] = time();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table(tableName::T_INVENTORY_CATEGORY)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = time();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table(tableName::T_INVENTORY_CATEGORY)->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function category_image() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $array = array();
            $array["ID"] = $_POST["ID"];
            $array["COM_ID"] = $auth->getId();
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = tableName::T_INVENTORY_CATEGORY;
            $array["IMAGE"] = $_POST['image'];

            $iu = new Image_Upload($array);
            $result = $iu->upload();
            if (intval($result["STATUS"]) > 0) {
                $db = new DbCompanySave($this->database);
                $ok = $db->set_table($array["TABLE_NAME"])->set_columns([$array["COL_NAME"] => $result["DATA"]])->update(["ID" => $array["ID"]]);
                if ($ok > 0) {
                    $response["SUCCESS"] = $result["STATUS"];
                    $response["MASSAGE"] = $result["DATA"];
                }
            } else {
                $response["SUCCESS"] = $result["STATUS"];
                $response["MASSAGE"] = $result["DATA"];
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sub_category_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_CATEGORY)->where(["TYPE" => "SUB CATEGORY"])->fetchAll();
            if (count($rows) > 0) {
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

    public function warehouse_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_GODOWN)->fetchAll();
            if (count($rows) > 0) {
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

    public function warehouse_form_submit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table(tableName::T_INVENTORY_GODOWN)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table(tableName::T_INVENTORY_GODOWN)->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function switch_active_godown() {
        Session::apiHeader();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED"];
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $isAuth ? $auth->getDatabase() : (Session::is_login() ? Config::getDatabase() : null);
        $userId = $isAuth ? intval($auth->getUid()) : (Session::is_login() ? intval(Session::getUserId()) : 1);

        if ($isAuth || Session::is_login()) {
            if (!$database) {
                $database = Config::getDatabase();
            }
            $godownId = intval(filter_input(INPUT_POST, "GODOWN_ID"));
            if ($godownId > 0) {
                if (class_exists('AccessGuard') && !AccessGuard::canUserAccessGodown($userId, $godownId, 'CAN_VIEW', $database)) {
                    $response["SUCCESS"] = -1;
                    $response["MESSAGE"] = "UNAUTHORIZED_GODOWN_ACCESS";
                    echo json_encode($response);
                    return;
                }
                $db = new DbCompanyLoader($database);
                $godown = $db->select(["ID", "GODOWN_NAME"], tableName::T_INVENTORY_GODOWN)
                        ->where(["ID" => $godownId, "IS_ACTIVE" => 1])
                        ->fetchRow();
                if ($godown && isset($godown["ID"])) {
                    Session::setActiveGodownId($godown["ID"], $godown["GODOWN_NAME"]);
                    $response["SUCCESS"] = 1;
                    $response["MESSAGE"] = "GODOWN_SWITCHED";
                    $response["ACTIVE_GODOWN_ID"] = intval($godown["ID"]);
                    $response["ACTIVE_GODOWN_NAME"] = $godown["GODOWN_NAME"];
                }
            }
        }
        echo json_encode($response);
    }

    public function get_user_godowns() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $isAuth ? $auth->getDatabase() : (Session::is_login() ? Config::getDatabase() : null);

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth && !Session::is_login()) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $targetUserId = intval(filter_input(INPUT_POST, "TARGET_USER_ID"));
        if ($targetUserId <= 0) {
            $targetUserId = intval(filter_input(INPUT_GET, "TARGET_USER_ID"));
        }
        if ($targetUserId <= 0) {
            $response["MESSAGE"] = "USER_ID_REQUIRED";
            echo json_encode($response);
            return;
        }

        try {
            $pdo = null;
            if (class_exists('DbManager') && method_exists('DbManager', 'pdo')) {
                try {
                    $pdo = DbManager::pdo($database);
                } catch (\Throwable $ex) {
                    
                }
            }
            if (!$pdo) {
                $dbLoader = new DbCompanyLoader($database);
                $pdo = method_exists($dbLoader, 'getPdo') ? $dbLoader->getPdo() : $dbLoader->pdo();
            }
            if (class_exists('AccessGuard') && method_exists('AccessGuard', 'ensureUserGodownMappingTable')) {
                AccessGuard::ensureUserGodownMappingTable($pdo);
            }

            $stmtGodowns = $pdo->query("SELECT * FROM " . tableName::T_INVENTORY_GODOWN . " WHERE IS_ACTIVE = 1 ORDER BY ID ASC");
            $allGodowns = $stmtGodowns ? $stmtGodowns->fetchAll(PDO::FETCH_ASSOC) : [];

            $stmtMap = $pdo->prepare("SELECT * FROM " . tableName::T_USER_GODOWN_MAPPING . " WHERE USER_ID = ?");
            $stmtMap->execute([$targetUserId]);
            $mappings = $stmtMap->fetchAll(PDO::FETCH_ASSOC);

            $mapByGodown = [];
            foreach ($mappings as $m) {
                $mapByGodown[intval($m["GODOWN_ID"])] = $m;
            }

            $hasAnyMapping = !empty($mappings);
            $results = [];
            foreach ($allGodowns as $g) {
                $gid = intval($g["ID"]);
                $isMapped = isset($mapByGodown[$gid]);
                $results[] = [
                    "GODOWN_ID" => $gid,
                    "GODOWN_NAME" => isset($g["GODOWN_NAME"]) ? $g["GODOWN_NAME"] : "Godown " . $gid,
                    "GODOWN_CODE" => isset($g["GODOWN_CODE"]) ? $g["GODOWN_CODE"] : "",
                    "GODOWN_TYPE" => isset($g["GODOWN_TYPE"]) ? $g["GODOWN_TYPE"] : "WAREHOUSE",
                    "CAN_VIEW" => $isMapped ? intval($mapByGodown[$gid]["CAN_VIEW"]) : ($hasAnyMapping ? 0 : 1),
                    "CAN_BILL" => $isMapped ? intval($mapByGodown[$gid]["CAN_BILL"]) : ($hasAnyMapping ? 0 : 1),
                    "CAN_TRANSFER" => $isMapped ? intval($mapByGodown[$gid]["CAN_TRANSFER"]) : 0,
                    "CAN_ADJUST" => $isMapped ? intval($mapByGodown[$gid]["CAN_ADJUST"]) : 0,
                    "IS_DEFAULT" => $isMapped ? intval($mapByGodown[$gid]["IS_DEFAULT"]) : (isset($g["IS_DEFAULT"]) ? intval($g["IS_DEFAULT"]) : ($gid === 1 ? 1 : 0)),
                ];
            }

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $results;
        } catch (Exception $e) {
            $response["MESSAGE"] = $e->getMessage();
        }
        echo json_encode($response);
    }

    public function save_user_godowns() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $isAuth ? $auth->getDatabase() : (Session::is_login() ? Config::getDatabase() : null);
        $currentUid = $isAuth ? intval($auth->getUid()) : (Session::is_login() ? intval(Session::getUserId()) : 1);

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED"];
        if (!$isAuth && !Session::is_login()) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $targetUserId = intval(filter_input(INPUT_POST, "TARGET_USER_ID"));
        $mappingsRaw = filter_input(INPUT_POST, "MAPPINGS");
        $mappings = json_decode($mappingsRaw, true);

        if ($targetUserId <= 0) {
            $response["MESSAGE"] = "USER_ID_REQUIRED";
            echo json_encode($response);
            return;
        }
        if (!is_array($mappings)) {
            $response["MESSAGE"] = "INVALID_MAPPINGS_DATA";
            echo json_encode($response);
            return;
        }

        try {
            $pdo = null;
            if (class_exists('DbManager') && method_exists('DbManager', 'pdo')) {
                try {
                    $pdo = DbManager::pdo($database);
                } catch (\Throwable $ex) {
                    
                }
            }
            if (!$pdo) {
                $dbLoader = new DbCompanyLoader($database);
                $pdo = method_exists($dbLoader, 'getPdo') ? $dbLoader->getPdo() : $dbLoader->pdo();
            }
            if (class_exists('AccessGuard') && method_exists('AccessGuard', 'ensureUserGodownMappingTable')) {
                AccessGuard::ensureUserGodownMappingTable($pdo);
            }

            $pdo->beginTransaction();

            $delStmt = $pdo->prepare("DELETE FROM " . tableName::T_USER_GODOWN_MAPPING . " WHERE USER_ID = ?");
            $delStmt->execute([$targetUserId]);

            $insStmt = $pdo->prepare("INSERT INTO " . tableName::T_USER_GODOWN_MAPPING . "
                (USER_ID, GODOWN_ID, CAN_VIEW, CAN_BILL, CAN_TRANSFER, CAN_ADJUST, IS_DEFAULT, CREATE_ON, CREATE_BY)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $now = time();
            foreach ($mappings as $m) {
                $gid = intval($m["GODOWN_ID"]);
                if ($gid <= 0)
                    continue;
                $canView = !empty($m["CAN_VIEW"]) ? 1 : 0;
                $canBill = !empty($m["CAN_BILL"]) ? 1 : 0;
                $canTransfer = !empty($m["CAN_TRANSFER"]) ? 1 : 0;
                $canAdjust = !empty($m["CAN_ADJUST"]) ? 1 : 0;
                $isDefault = !empty($m["IS_DEFAULT"]) ? 1 : 0;

                $insStmt->execute([
                    $targetUserId,
                    $gid,
                    $canView,
                    $canBill,
                    $canTransfer,
                    $canAdjust,
                    $isDefault,
                    $now,
                    $currentUid
                ]);
            }

            $pdo->commit();
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "USER_GODOWNS_SAVED";
        } catch (Exception $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $response["MESSAGE"] = $e->getMessage();
        }
        echo json_encode($response);
    }

    public function check_reorder_levels() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $database = $isAuth ? $auth->getDatabase() : (Session::is_login() ? Config::getDatabase() : null);
        $userId = $isAuth ? intval($auth->getUid()) : (Session::is_login() ? intval(Session::getUserId()) : 1);

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth && !Session::is_login()) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        try {
            $pdo = null;
            if (class_exists('DbManager') && method_exists('DbManager', 'pdo')) {
                try {
                    $pdo = DbManager::pdo($database);
                } catch (\Throwable $ex) {
                    
                }
            }
            if (!$pdo) {
                $dbLoader = new DbCompanyLoader($database);
                $pdo = method_exists($dbLoader, 'getPdo') ? $dbLoader->getPdo() : $dbLoader->pdo();
            }

            $godownId = intval(filter_input(INPUT_POST, "GODOWN_ID"));
            $autoDraft = intval(filter_input(INPUT_POST, "AUTO_DRAFT_INDENT"));

            $sql = "SELECT isp.ID AS PRICING_ID, isp.INV_ID, isp.GODOWN_ID, isp.BATCH_NO,
                           isp.CLOSING_STOCK, COALESCE(isp.MIN_STOCK_LEVEL, 0) AS MIN_STOCK_LEVEL,
                           COALESCE(isp.REORDER_QTY, 0) AS REORDER_QTY,
                           im.ITEM_NAME, im.ITEM_CODE, im.BAR_CODE,
                           g.GODOWN_NAME, g.GODOWN_CODE
                    FROM " . tableName::T_INVENTORY_STOCK_PRICE . " isp
                    JOIN " . tableName::T_INVENTORY_MASTER . " im ON im.ID = isp.INV_ID
                    JOIN " . tableName::T_INVENTORY_GODOWN . " g ON g.ID = isp.GODOWN_ID
                    WHERE isp.IS_ACTIVE = 1 AND COALESCE(isp.MIN_STOCK_LEVEL, 0) > 0 
                      AND isp.CLOSING_STOCK <= isp.MIN_STOCK_LEVEL";
            $params = [];
            if ($godownId > 0) {
                $sql .= " AND isp.GODOWN_ID = ?";
                $params[] = $godownId;
            }
            $sql .= " ORDER BY g.GODOWN_NAME ASC, im.ITEM_NAME ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $draftedIndents = [];
            if ($autoDraft === 1 && !empty($items)) {
                $byGodown = [];
                foreach ($items as $it) {
                    $gid = intval($it["GODOWN_ID"]);
                    if ($gid === 1)
                        continue; // Main godown doesn't indent to itself
                    $byGodown[$gid][] = $it;
                }

                foreach ($byGodown as $destGodownId => $gItems) {
                    $indentNo = "IND-AUTO-" . date('Ym') . "-" . rand(1000, 9999);
                    $now = time();
                    $insReq = $pdo->prepare("INSERT INTO " . tableName::T_INV_GODOWN_TRANSFER_REQUEST . "
                        (INDENT_NO, REQUEST_DATE, FROM_GODOWN_ID, TO_GODOWN_ID, STATUS, REMARKS, CREATE_ON, CREATE_BY)
                        VALUES (?, ?, 1, ?, 'PENDING', 'Automated Reorder Trigger', ?, ?)");
                    $insReq->execute([$indentNo, $now, $destGodownId, $now, $userId]);
                    $reqId = intval($pdo->lastInsertId());

                    $insItem = $pdo->prepare("INSERT INTO " . tableName::T_INV_GODOWN_TRANSFER_ITEMS . "
                        (TRANSFER_REQUEST_ID, INV_ID, BATCH_NO, REQUEST_QTY, STATUS)
                        VALUES (?, ?, ?, ?, 'PENDING')");

                    foreach ($gItems as $gi) {
                        $reqQty = floatval($gi["REORDER_QTY"]) > 0 ? floatval($gi["REORDER_QTY"]) : (floatval($gi["MIN_STOCK_LEVEL"]) - floatval($gi["CLOSING_STOCK"]) + 10);
                        $insItem->execute([$reqId, intval($gi["INV_ID"]), $gi["BATCH_NO"], $reqQty]);
                    }
                    $draftedIndents[] = ["INDENT_ID" => $reqId, "INDENT_NO" => $indentNo, "TO_GODOWN_ID" => $destGodownId, "ITEMS_COUNT" => count($gItems)];
                }
            }

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["TOTAL_LOW_STOCK"] = count($items);
            $response["RS"] = $items;
            $response["DRAFTED_INDENTS"] = $draftedIndents;
        } catch (Exception $e) {
            $response["MESSAGE"] = $e->getMessage();
        }

        echo json_encode($response);
    }

    public function unit_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_UNITS)->order("ID", "DESC")->fetchAll();
            if (count($rows) > 0) {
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

    public function unit_form_submit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);

            if (isset($arr["CONVERSION"]) && $arr["CONVERSION"] === '') {
                $arr["CONVERSION"] = 0;
            }
            if (isset($arr["DECIMAL_SCALE"]) && $arr["DECIMAL_SCALE"] === '') {
                $arr["DECIMAL_SCALE"] = 0;
            }

            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table(tableName::T_INVENTORY_UNITS)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table(tableName::T_INVENTORY_UNITS)->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function brand_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_BRANDS)->order("ID", "DESC")->fetchAll();
            if (count($rows) > 0) {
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

    public function submit_brand_form() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table(tableName::T_INVENTORY_BRANDS)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table(tableName::T_INVENTORY_BRANDS)->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function fetch_inventory_salt_data() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_SALT)->order("ID", "DESC")->fetchAll();
            if (count($rows) > 0) {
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

    public function submit_salt_form() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table(tableName::T_INVENTORY_SALT)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table(tableName::T_INVENTORY_SALT)->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function delete_salt() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $id = isset($_POST["ID"]) ? intval($_POST["ID"]) : 0;
            if ($id > 0) {
                $db = new DbCompanySave($this->database);
                $columns = [
                    "IS_ACTIVE" => 0,
                    "UPDATE_ON" => Dates::get_current_millis(),
                    "UPDATE_BY" => $this->userId
                ];
                $up = $db->set_table(tableName::T_INVENTORY_SALT)->set_columns($columns)->update(["ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function deactivate_salt($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_SALT)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function activate_salt($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_SALT)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function brand_image() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $array = array();
            $array["ID"] = $_POST["ID"];
            $array["COM_ID"] = $auth->getId();
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = tableName::T_INVENTORY_BRANDS;
            $array["IMAGE"] = $_POST['IMAGE'];

            $iu = new Image_Upload($array);
            $result = $iu->upload();
            if (intval($result["STATUS"]) > 0) {
                $db = new DbCompanySave($this->database);
                $ok = $db->set_table($array["TABLE_NAME"])->set_columns([$array["COL_NAME"] => $result["DATA"]])->update(["ID" => $array["ID"]]);
                if ($ok > 0) {
                    $response["SUCCESS"] = $result["STATUS"];
                    $response["MASSAGE"] = $result["DATA"];
                }
            } else {
                $response["SUCCESS"] = $result["STATUS"];
                $response["MASSAGE"] = $result["DATA"];
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function tax_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_STATUTORY_MASTER)->order("ID", "DESC")->fetchAll();
            if (count($rows) > 0) {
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

    public function tax_form_submit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_ON"] = Dates::get_current_millis();
                $arr["UPDATE_BY"] = $this->userId;
                $update = $db->set_table(tableName::T_STATUTORY_MASTER)->set_columns($arr)->update(["ID" => $id]);
                if ($update > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = Dates::get_current_millis();
                $arr["CREATE_BY"] = $this->userId;
                $save = $db->set_table(tableName::T_STATUTORY_MASTER)->set_columns($arr)->insert();
                if ($save > 0) {
                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function deactivate_category($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_CATEGORY)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function activate_category($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_CATEGORY)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function deactivate_unit($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_UNITS)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function activate_unit($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_UNITS)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function deactivate_brand($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_BRANDS)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function activate_brand($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_BRANDS)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function deactivate_tax($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_STATUTORY_MASTER)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function activate_tax($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_STATUTORY_MASTER)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function deactivate_warehouse($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_GODOWN)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function activate_warehouse($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_INVENTORY_GODOWN)->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function load_color_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "TYPE_LIST")->where(["TYPE_GROUP" => "COLOR_LIST"])->order("ID", "DESC")->fetchAll();
            if (count($rows) > 0) {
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

    public function deactivate_color($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table("TYPE_LIST")->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function activate_color($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table("TYPE_LIST")->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function load_size_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "TYPE_LIST")->where(["TYPE_GROUP" => "SIZE_LIST"])->order("ID", "DESC")->fetchAll();
            if (count($rows) > 0) {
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

    public function deactivate_size($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 0
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table("TYPE_LIST")->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function activate_size($id) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $columns = array(
                "UPDATE_ON" => Dates::get_current_millis(),
                "UPDATE_BY" => $this->userId,
                "IS_ACTIVE" => 1
            );

            $db = new DbCompanySave($this->database);
            $up = $db->set_table("TYPE_LIST")->set_columns($columns)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function submit_color_form() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_ON"] = time();
                $arr["UPDATE_BY"] = $this->userId;
                $up = $db->set_table("TYPE_LIST")->set_columns($arr)->update(["ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = time();
                $arr["CREATE_BY"] = $this->userId;
                $sv = $db->set_table("TYPE_LIST")->set_columns($arr)->insert();
                if ($sv > 0) {
                    $response["SUCCESS"] = $sv;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function submit_size_form() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);
            if ($id > 0) {
                $arr["UPDATE_ON"] = time();
                $arr["UPDATE_BY"] = $this->userId;
                $up = $db->set_table("TYPE_LIST")->set_columns($arr)->update(["ID" => $id]);
                if ($up > 0) {
                    $response["SUCCESS"] = $id;
                    $response["MASSAGE"] = "TXN_UPDATED";
                }
            } else {
                $arr["CREATE_ON"] = time();
                $arr["CREATE_BY"] = $this->userId;
                $sv = $db->set_table("TYPE_LIST")->set_columns($arr)->insert();
                if ($sv > 0) {
                    $response["SUCCESS"] = $sv;
                    $response["MASSAGE"] = "TXN_INSERTED";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function warehouse_image() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $array = array();
            $array["ID"] = $_POST["ID"];
            $array["COM_ID"] = $auth->getId();
            $array["COL_NAME"] = "IMAGE";
            $array["TABLE_NAME"] = tableName::T_INVENTORY_GODOWN;
            $array["IMAGE"] = $_POST['image'];

            $iu = new Image_Upload($array);
            $result = $iu->upload();
            if (intval($result["STATUS"]) > 0) {
                $db = new DbCompanySave($this->database);
                $ok = $db->set_table($array["TABLE_NAME"])->set_columns([$array["COL_NAME"] => $result["DATA"]])->update(["ID" => $array["ID"]]);
                if ($ok > 0) {
                    $response["SUCCESS"] = $result["STATUS"];
                    $response["MASSAGE"] = $result["DATA"];
                }
            } else {
                $response["SUCCESS"] = $result["STATUS"];
                $response["MASSAGE"] = $result["DATA"];
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
