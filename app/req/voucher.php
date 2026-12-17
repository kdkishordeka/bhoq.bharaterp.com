<?php

class voucher extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        
    }

    public function load_sales_ledger() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_LEDGER_LIST)->where(["NATURE" => "ASSET"])->fetchAll();
            if (count($rows) > 0) {
                $response = array();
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

    public function load_purchase_ledger() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_LEDGER_LIST)->fetchAll();
            if (count($rows) > 0) {
                $response = array();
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

    public function load_search_item_master() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $str = trim((string) filter_input(INPUT_POST, "SEARCH_ITEM_NAME"));
            $godownInput = filter_input(INPUT_POST, "GODOWN_ID");
            $godownId = settings::resolveGodownId($godownInput);
            if ($godownId <= 0) {
                $godownId = class_exists('Session') ? Session::getActiveGodownId() : 1;
            }
            if ($godownId <= 0) {
                $godownId = 1;
            }

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_INVENTORY_MASTER)
                       ->filter(" (ITEM_NAME LIKE ? OR ITEM_CODE LIKE ? ) AND GODOWN_ID = ? AND IS_ACTIVE = ? ", [$str . "%", $str . "%", $godownId, 1])
                       ->fetchAll();

            if (empty($rows)) {
                $candidates = $db->select([" * "], tableName::V_INVENTORY_MASTER)
                                 ->filter(" (ITEM_NAME LIKE ? OR ITEM_CODE LIKE ? ) AND IS_ACTIVE = ? ", [$str . "%", $str . "%", 1])
                                 ->groupBy("INV_ID")
                                 ->fetchAll();
                if (!empty($candidates) && is_array($candidates)) {
                    $stockMgr = new StockManager($this->database, $auth->getUid() ?: 1);
                    $rows = [];
                    foreach ($candidates as $cand) {
                        try {
                            $batch = isset($cand["BATCH_NO"]) ? $cand["BATCH_NO"] : "";
                            $provRow = $stockMgr->resolveOrCreateStockPrice($cand["INV_ID"], $godownId, $batch);
                            if ($provRow && isset($provRow["ID"])) {
                                $cand["ID"] = $provRow["ID"];
                                $cand["PRICING_ID"] = $provRow["ID"];
                                $cand["GODOWN_ID"] = $godownId;
                                $cand["CLOSING_STOCK"] = isset($provRow["CLOSING_STOCK"]) ? $provRow["CLOSING_STOCK"] : 0;
                                $cand["INWARD_STOCK"] = isset($provRow["INWARD_STOCK"]) ? $provRow["INWARD_STOCK"] : 0;
                                $cand["OUTWARD_STOCK"] = isset($provRow["OUTWARD_STOCK"]) ? $provRow["OUTWARD_STOCK"] : 0;
                                $rows[] = $cand;
                            }
                        } catch (\Throwable $ex) {
                            $cand["GODOWN_ID"] = $godownId;
                            $cand["CLOSING_STOCK"] = 0;
                            $rows[] = $cand;
                        }
                    }
                }
            }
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

}
