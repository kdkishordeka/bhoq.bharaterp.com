<?php

class inventory_reports extends Controller {

    const STATEMENT_QUANTITY = "CASE WHEN VCH_TYPE IN ('SALE', 'SALE RETURN') AND QNTY_UNBILLED > 0 THEN COALESCE(QNTY_BILLED, 0) + QNTY_UNBILLED ELSE QNTY_BILLED END";

    
    private $database = NULL;
    private $channel = "web";
    private $userId = 1;

    public function index() {
        
    }

    public function current_stock() {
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
            $db = new DbCompanyLoader($this->database);

            $jsonData = file_get_contents("php://input");
            $arr = json_decode($jsonData, true);

            $draw = isset($arr['draw']) ? intval($arr['draw']) : 0;
            $limit = isset($arr["length"]) ? max(1, (int) $arr["length"]) : 25;
            $offset = isset($arr["start"]) ? max(0, (int) $arr["start"]) : 0;
            $searchValue = isset($arr["search"]["value"]) ? trim($arr["search"]["value"]) : "";

            if (!settings::isGodownEnabled()) {
                $totRow = $db->select(["COUNT(ID) AS TOTAL"], tableName::V_INVENTORY_MASTER)->where(["GODOWN_ID" => 1])->fetchRow();
                $response["recordsTotal"] = $totRow ? intval($totRow["TOTAL"]) : 0;
            } else {
                $row = $db->count("ID", tableName::V_INVENTORY_MASTER)->fetchRow();
                $response["recordsTotal"] = $row ? intval($row["TOTAL"]) : 0;
            }

            // Build dynamic filters
            $filters = [];
            $params = [];

            if (!empty($searchValue)) {
                $filters[] = "( ITEM_NAME LIKE ? OR ITEM_CODE LIKE ? )";
                $params[] = "%" . $searchValue . "%";
                $params[] = "%" . $searchValue . "%";
            }

            if (!settings::isGodownEnabled()) {
                $filters[] = "GODOWN_ID = 1";
            } else {
                $godownId = isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0;
                if ($godownId > 0) {
                    $filters[] = "GODOWN_ID = ?";
                    $params[] = $godownId;
                }
            }

            $filterCountQuary = $db->select(["COUNT(ID) AS TOTAL", "SUM(OPENING_STOCK) AS OPENING_STOCK", "SUM(INWARD_STOCK) AS INWARD_STOCK", "SUM(OUTWARD_STOCK) AS OUTWARD_STOCK", "SUM(CLOSING_STOCK) AS CLOSING_STOCK"], tableName::V_INVENTORY_MASTER);
            if (count($filters) > 0) {
                $filterCountQuary->filter(implode(" AND ", $filters), $params);
            }
            $fCount = $filterCountQuary->fetchRow();

            $response["recordsFiltered"] = $fCount["TOTAL"];
            $response["total_count"] = array(intval($fCount["TOTAL"]), intval($fCount["OPENING_STOCK"]), intval($fCount["INWARD_STOCK"]), intval($fCount["OUTWARD_STOCK"]), intval($fCount["CLOSING_STOCK"]));

            $dbQuery = $db->select([
                "ID",
                "INV_ID",
                "ITEM_CODE",
                "SHORT_CODE",
                "ITEM_NAME",
                "IMAGE",
                "GROUP_NAME",
                "CATEGORY_NAME",
                "BRAND_NAME",
                "PACKING",
                "UNIT",
                "ALT_UNIT",
                "UNIT_CONVERSION",
                "OPENING_STOCK",
                "OPENING_VALUE",
                "INWARD_STOCK",
                "INWARD_VALUE",
                "OUTWARD_STOCK",
                "OUTWARD_VALUE",
                "CLOSING_STOCK",
                "CLOSING_VALUE",
                "MRP",
                "MRP_SU",
                "COST_WITH_TAX_SU",
                "COST_WITHOUT_TAX_SU",
                "PRICE_WITH_TAX_SU",
                "PRICE_WITHOUT_TAX_SU"
                    ], tableName::V_INVENTORY_MASTER);
            if (count($filters) > 0) {
                $dbQuery->filter(implode(" AND ", $filters), $params);
            }
            $rows = $dbQuery->order("ID", "ASC")
                    ->limit($limit)
                    ->offset($offset)
                    ->fetchAll();

            $response["draw"] = $draw;
            $response["data"] = $rows;
        } else {
            $response = [
                "draw" => 0,
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "data" => [],
                "error" => "Unauthorized",
            ];
        }
        // Return JSON response
        header('Content-Type: application/json');
        echo json_encode($response);
    }

    public function closing_stock() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $longdate = Dates::get_last_millis($arr["END_DATE"]);
            $db = new DbCompanyLoader($this->database);
            $closingFilters = [];
            $closingParams = [];
            if (!settings::isGodownEnabled()) {
                $closingFilters[] = "GODOWN_ID = 1";
            } else {
                $godownId = isset($arr["GODOWN_ID"]) ? intval($arr["GODOWN_ID"]) : 0;
                if ($godownId > 0) {
                    $closingFilters[] = "GODOWN_ID = ?";
                    $closingParams[] = $godownId;
                }
            }

            $closingQuery = $db->select([
                        "ID",
                        "INV_ID",
                        "ITEM_CODE",
                        "SHORT_CODE",
                        "ITEM_NAME",
                        "IMAGE",
                        "GROUP_NAME",
                        "CATEGORY_NAME",
                        "BRAND_NAME",
                        "PACKING",
                        "UNIT",
                        "ALT_UNIT",
                        "UNIT_CONVERSION",
                        "OPENING_STOCK",
                        "OPENING_VALUE",
                        "INWARD_STOCK",
                        "INWARD_VALUE",
                        "OUTWARD_STOCK",
                        "OUTWARD_VALUE",
                        "CLOSING_STOCK",
                        "CLOSING_VALUE",
                        "MRP",
                        "MRP_SU",
                        "COST_WITH_TAX_SU",
                        "COST_WITHOUT_TAX_SU",
                        "PRICE_WITH_TAX_SU",
                        "PRICE_WITHOUT_TAX_SU"
                            ], tableName::V_INVENTORY_MASTER);
            if (count($closingFilters) > 0) {
                $closingQuery->filter(implode(" AND ", $closingFilters), $closingParams);
            }
            $rows = $closingQuery->fetchAll();
            if (count($rows) > 0) {
                for ($index = 0; $index < count($rows); $index++) {
                    $in_out_array = $this->load_inward_outward_by_id($rows[$index]["ID"], $longdate);
                    $rows[$index]["INWARD_STOCK"] = $in_out_array["INWARD_STOCK"];
                    $rows[$index]["OUTWARD_STOCK"] = $in_out_array["OUTWARD_STOCK"];
                    $rows[$index]["CLOSING_STOCK"] = $rows[$index]["OPENING_STOCK"] + $rows[$index]["INWARD_STOCK"] - $rows[$index]["OUTWARD_STOCK"];
                }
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

    private function load_inward_outward_by_id($pId, $longDate) {
        $respArray = [
            "INWARD_STOCK" => 0,
            "OUTWARD_STOCK" => 0,
        ];

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select([
                    "IO_TYPE",
                "SUM(CASE WHEN QNTY_SHIPPED > 0 THEN QNTY_SHIPPED ELSE QNTY_BILLED END) AS QNTY_BILLED"], tableName::T_INV_VOUCHER)
                ->filter("PRICING_ID = ? AND LONGDATE < ? AND IS_ACTIVE = ?", [$pId, $longDate, 1])
                ->groupBy("IO_TYPE")
                ->fetchAll();

        foreach ($rows as $row) {
            if ($row["IO_TYPE"] === "IN") {
                $respArray["INWARD_STOCK"] += (float) $row["QNTY_BILLED"];
            } elseif ($row["IO_TYPE"] === "O") {
                $respArray["OUTWARD_STOCK"] += (float) $row["QNTY_BILLED"];
            }
        }

        return $respArray;
    }

    public function inventory_statement() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $start_date = Dates::get_first_millis($arr["START_DATE"]);
            $end_date = Dates::get_last_millis($arr["END_DATE"]);

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_INVENTORY_MASTER)->fetchAll();
            if (count($rows) > 0) {
                for ($index = 0; $index < count($rows); $index++) {
                    $rows[$index] = $this->load_opening_stock($rows[$index], $start_date);
                    $rows[$index] = $this->load_inward_outward_stock($rows[$index], $start_date, $end_date);
                }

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

    private function load_opening_stock($item, $start_date) {
        $opening_stock = $item["OPENING_STOCK"];

        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["IO_TYPE", "SUM(" . self::STATEMENT_QUANTITY . ") AS MOVEMENT_QTY"], tableName::T_INV_VOUCHER)
                ->filter("( PRICING_ID = ? AND LONGDATE < ? ) AND IS_ACTIVE = ?", [$item["ID"], $start_date, 1])
                ->groupBy("IO_TYPE")
                ->fetchAll();
        if (count($rows) > 0) {
            foreach ($rows as $row) {
                if ($row["IO_TYPE"] === "IN") {
                    $opening_stock += $row["MOVEMENT_QTY"];
                }
                if ($row["IO_TYPE"] === "O") {
                    $opening_stock -= $row["MOVEMENT_QTY"];
                }
            }
            $item["OPENING_STOCK"] = $opening_stock;
        }
        return $item;
    }

    private function load_inward_outward_stock($item, $start_date, $end_date) {
        $db = new DbCompanyLoader($this->database);
        $rows = $db->select(["IO_TYPE", "SUM(" . self::STATEMENT_QUANTITY . ") AS MOVEMENT_QTY", "SUM(TOTAL_AMOUNT) AS TOTAL_AMOUNT"], tableName::T_INV_VOUCHER)
                ->filter("( LONGDATE >= ? AND LONGDATE <= ? ) AND PRICING_ID = ? AND IS_ACTIVE = ?", [$start_date, $end_date, $item["ID"], 1])
                ->groupBy("IO_TYPE")
                ->fetchAll();
        $item["INWARD_STOCK"] = 0;
        $item["INWARD_VALUE"] = 0;
        $item["OUTWARD_STOCK"] = 0;
        $item["OUTWARD_VALUE"] = 0;

        if (count($rows) > 0) {
            foreach ($rows as $row) {
                if ($row["IO_TYPE"] === "IN") {
                    $item["INWARD_STOCK"] = $row["MOVEMENT_QTY"];
                    $item["INWARD_VALUE"] = $row["TOTAL_AMOUNT"];
                }
                if ($row["IO_TYPE"] === "O") {
                    $item["OUTWARD_STOCK"] = $row["MOVEMENT_QTY"];
                    $item["OUTWARD_VALUE"] = $row["TOTAL_AMOUNT"];
                }
            }
        }
        $item["CLOSING_STOCK"] = $item["OPENING_STOCK"] + $item["INWARD_STOCK"] - $item["OUTWARD_STOCK"];
        $item["CLOSING_VALUE"] = $item["CLOSING_STOCK"] * $item["PRICE_WITHOUT_TAX_SU"];

        return $item;
    }

    public function inventory_margin_list() {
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
            $rows = $db->select([" * "], tableName::V_INVENTORY_MASTER)->fetchAll();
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

    public function inventory_near_expiry() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input = filter_input_array(INPUT_POST);
            $input = $input ? $input : array();

            // Window mode: "30" | "60" | "90" | "180" | "custom"
            $window       = isset($input['WINDOW'])       ? intval($input['WINDOW'])       : 30;
            $customFrom   = isset($input['CUSTOM_FROM'])  ? trim($input['CUSTOM_FROM'])    : '';
            $customTo     = isset($input['CUSTOM_TO'])    ? trim($input['CUSTOM_TO'])      : '';
            $category     = isset($input['CATEGORY_NAME'])? trim($input['CATEGORY_NAME'])  : '';
            $brand        = isset($input['BRAND_NAME'])   ? trim($input['BRAND_NAME'])     : '';
            $includeExpired = isset($input['INCLUDE_EXPIRED']) && $input['INCLUDE_EXPIRED'] === '1';

            $db  = new DbCompanyLoader($this->database);
            $now = time();

            try {
                $table = tableName::V_INVENTORY_MASTER;

                // Build date window in Unix seconds
                if (!empty($customFrom) && !empty($customTo)) {
                    $dateFrom = strtotime($customFrom . ' 00:00:00');
                    $dateTo   = strtotime($customTo   . ' 23:59:59');
                } else {
                    $days     = max(1, intval($window));
                    $dateFrom = $includeExpired ? 0 : $now;
                    $dateTo   = $now + ($days * 86400);
                }

                $extraWhere = '';
                if ($dateFrom > 0) {
                    $extraWhere .= " AND vm.EXP_DATE >= $dateFrom";
                } else {
                    // include expired: show anything not yet beyond window
                    $extraWhere .= " AND vm.EXP_DATE > 0";
                }
                $extraWhere .= " AND vm.EXP_DATE <= $dateTo";

                if (!$includeExpired) {
                    // always exclude items already expired when flag is off
                    $extraWhere .= " AND vm.EXP_DATE > $now";
                }

                if (!empty($category)) {
                    $extraWhere .= " AND vm.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND vm.BRAND_NAME = '" . addslashes($brand) . "'";
                }

                $sql = "SELECT vm.*
                        FROM $table vm
                        WHERE vm.EXP_DATE IS NOT NULL
                          AND vm.EXP_DATE != 0
                          AND vm.IS_ACTIVE = 1
                          $extraWhere
                        ORDER BY vm.EXP_DATE ASC
                        LIMIT 500";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // Enrich rows
                $totalItems      = 0;
                $totalValue      = 0;
                $criticalCount   = 0;   // ≤ 7 days
                $warningCount    = 0;   // 8–30 days
                $expiredCount    = 0;

                $enriched = array();
                foreach ($rows as $row) {
                    $expTs   = intval(isset($row['EXP_DATE']) ? $row['EXP_DATE'] : 0);
                    $mfgTs   = intval(isset($row['MFG_DATE']) ? $row['MFG_DATE'] : 0);
                    $stock   = floatval(isset($row['CLOSING_STOCK']) ? $row['CLOSING_STOCK'] : 0);

                    // Best price
                    if (!empty($row['COST_WITH_TAX']) && floatval($row['COST_WITH_TAX']) > 0) {
                        $price = floatval($row['COST_WITH_TAX']);
                    } elseif (!empty($row['LAST_PURCHASE_PRICE']) && floatval($row['LAST_PURCHASE_PRICE']) > 0) {
                        $price = floatval($row['LAST_PURCHASE_PRICE']);
                    } elseif (!empty($row['MRP']) && floatval($row['MRP']) > 0) {
                        $price = floatval($row['MRP']);
                    } else {
                        $price = 0;
                    }

                    $stockValue = round($stock * $price, 2);
                    $daysLeft   = (int) round(($expTs - $now) / 86400);  // negative = expired

                    // Urgency tier
                    if ($daysLeft < 0) {
                        $urgency = 'EXPIRED';
                        $expiredCount++;
                    } elseif ($daysLeft <= 7) {
                        $urgency = 'CRITICAL';
                        $criticalCount++;
                    } elseif ($daysLeft <= 30) {
                        $urgency = 'WARNING';
                        $warningCount++;
                    } else {
                        $urgency = 'OK';
                    }

                    // Shelf life %
                    $shelfPct = null;
                    if ($mfgTs > 0 && $expTs > $mfgTs) {
                        $totalLife = $expTs - $mfgTs;
                        $usedLife  = $now  - $mfgTs;
                        $shelfPct  = min(100, max(0, round(($usedLife / $totalLife) * 100)));
                    }

                    $row['DAYS_LEFT']      = $daysLeft;
                    $row['URGENCY']        = $urgency;
                    $row['STOCK_VALUE']    = $stockValue;
                    $row['COST_PRICE']     = $price;
                    $row['SHELF_LIFE_PCT'] = $shelfPct;
                    $row['UOM']            = isset($row['UNIT']) ? $row['UNIT'] : '';

                    $totalValue += $stockValue;
                    $totalItems++;
                    $enriched[] = $row;
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $enriched;
                $response["SUMMARY"] = array(
                    "TOTAL_ITEMS"    => $totalItems,
                    "CRITICAL_COUNT" => $criticalCount,
                    "WARNING_COUNT"  => $warningCount,
                    "EXPIRED_COUNT"  => $expiredCount,
                    "TOTAL_VALUE"    => round($totalValue, 2),
                );
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }


    public function batch_stock() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => [], "SUMMARY" => []];

        if ($isAuth) {
            $input      = filter_input_array(INPUT_POST);
            $batchNo    = isset($input['BATCH_NO'])       ? trim($input['BATCH_NO'])       : '';
            $batchMode  = isset($input['BATCH_MODE'])     ? trim($input['BATCH_MODE'])     : 'batch';
            $category   = isset($input['CATEGORY_NAME'])  ? trim($input['CATEGORY_NAME'])  : '';
            $brand      = isset($input['BRAND_NAME'])     ? trim($input['BRAND_NAME'])     : '';
            $expiryFrom = isset($input['EXPIRY_FROM'])    ? trim($input['EXPIRY_FROM'])    : '';
            $expiryTo   = isset($input['EXPIRY_TO'])      ? trim($input['EXPIRY_TO'])      : '';

            $db = new DbCompanyLoader($this->database);
            try {
                // Base filter — IS_ACTIVE=1
                $filterStr = "IS_ACTIVE = ?";
                $params    = array(1);

                // Batch mode filter
                if ($batchMode === 'batch') {
                    $filterStr .= " AND BATCH_NO IS NOT NULL AND BATCH_NO != ''";
                } elseif ($batchMode === 'nobatch') {
                    $filterStr .= " AND (BATCH_NO IS NULL OR BATCH_NO = '')";
                }
                // 'all' = no extra batch condition

                if (!empty($batchNo)) {
                    $filterStr .= " AND BATCH_NO LIKE ?";
                    $params[]   = "%" . $batchNo . "%";
                }
                if (!empty($category)) {
                    $filterStr .= " AND CATEGORY_NAME = ?";
                    $params[]   = $category;
                }
                if (!empty($brand)) {
                    $filterStr .= " AND BRAND_NAME = ?";
                    $params[]   = $brand;
                }
                if (!empty($expiryFrom)) {
                    $filterStr .= " AND EXP_DATE >= ?";
                    $params[]   = strtotime($expiryFrom);
                }
                if (!empty($expiryTo)) {
                    $filterStr .= " AND EXP_DATE <= ?";
                    $params[]   = strtotime($expiryTo . ' 23:59:59');
                }

                $rows = $db->select(array(" * "), tableName::V_INVENTORY_MASTER)
                           ->filter($filterStr, $params)
                           ->limit(500)
                           ->fetchAll();


                if (!is_array($rows)) $rows = [];

                // Build summary stats
                $now                 = time();
                $nearExpiryThreshold = $now + (30 * 86400);
                $totalValue          = 0;
                $expiredCount        = 0;
                $nearExpCount        = 0;

                foreach ($rows as $row) {
                    $stock = isset($row['CLOSING_STOCK']) ? floatval($row['CLOSING_STOCK']) : 0;
                    if (isset($row['COST_WITHOUT_TAX_SU']) && $row['COST_WITHOUT_TAX_SU'] != '') {
                        $price = floatval($row['COST_WITHOUT_TAX_SU']);
                    } elseif (isset($row['PURCHASE_PRICE']) && $row['PURCHASE_PRICE'] != '') {
                        $price = floatval($row['PURCHASE_PRICE']);
                    } else {
                        $price = 0;
                    }
                    $totalValue += $stock * $price;

                    $expDate = isset($row['EXP_DATE']) ? intval($row['EXP_DATE']) : 0;
                    if ($expDate > 0) {
                        if ($expDate < $now) {
                            $expiredCount++;
                        } elseif ($expDate <= $nearExpiryThreshold) {
                            $nearExpCount++;
                        }
                    }
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $rows;
                $response["SUMMARY"] = [
                    "TOTAL_BATCHES"     => count($rows),
                    "TOTAL_VALUE"       => round($totalValue, 2),
                    "EXPIRED_COUNT"     => $expiredCount,
                    "NEAR_EXPIRY_COUNT" => $nearExpCount,
                ];
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function batch_stock_filters() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "CATEGORIES" => array(), "BRANDS" => array());

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            try {
                // Get distinct categories that have active items
                $catRows = $db->select(array("DISTINCT CATEGORY_NAME"), tableName::V_INVENTORY_MASTER)
                              ->filter("IS_ACTIVE = ? AND CATEGORY_NAME IS NOT NULL AND CATEGORY_NAME != ''", array(1))
                              ->order("CATEGORY_NAME", "ASC")
                              ->fetchAll();

                // Get distinct brands that have active items
                $brandRows = $db->select(array("DISTINCT BRAND_NAME"), tableName::V_INVENTORY_MASTER)
                                ->filter("IS_ACTIVE = ? AND BRAND_NAME IS NOT NULL AND BRAND_NAME != ''", array(1))
                                ->order("BRAND_NAME", "ASC")
                                ->fetchAll();

                $categories = array();
                if (is_array($catRows)) {
                    foreach ($catRows as $r) {
                        $categories[] = $r['CATEGORY_NAME'];
                    }
                }

                $brands = array();
                if (is_array($brandRows)) {
                    foreach ($brandRows as $r) {
                        $brands[] = $r['BRAND_NAME'];
                    }
                }

                $response["SUCCESS"]    = 1;
                $response["MESSAGE"]    = "Data Fetched";
                $response["CATEGORIES"] = $categories;
                $response["BRANDS"]     = $brands;
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function dump_stock() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input    = filter_input_array(INPUT_POST);
            $duration = isset($input['DURATION'])      ? trim($input['DURATION'])      : '90';  // days
            $category = isset($input['CATEGORY_NAME']) ? trim($input['CATEGORY_NAME']) : '';
            $brand    = isset($input['BRAND_NAME'])    ? trim($input['BRAND_NAME'])    : '';

            $db = new DbCompanyLoader($this->database);
            try {
                $now   = time();
                $table = tableName::V_INVENTORY_MASTER;
                $voucherTable = tableName::T_INV_VOUCHER;

                // Calculate cutoff timestamp based on duration preset
                if ($duration === 'never') {
                    $checkTimestamp = $now; // will use HAVING LAST_SALE_DATE IS NULL only
                } else {
                    $days = intval($duration);
                    if ($days <= 0) $days = 90;
                    $checkTimestamp = $now - ($days * 86400);
                }

                // Build optional WHERE conditions for category/brand
                $extraWhere = '';
                if (!empty($category)) {
                    $extraWhere .= " AND im.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND im.BRAND_NAME = '" . addslashes($brand) . "'";
                }

                // Build the SQL — two strategies:
                // 1. "never" = items with NO sale record at all (LEFT JOIN + WHERE NULL)
                // 2. duration = items whose last sale was older than N days (derived table + HAVING)

                if ($duration === 'never') {
                    // LEFT JOIN is the correct/reliable way to find items with NO sales at all
                    $sql = "SELECT im.*,
                                NULL AS LAST_SALE_DATE,
                                'NEVER' AS IDLE_STATUS,
                                NULL AS DAYS_IDLE
                            FROM $table im
                            LEFT JOIN $voucherTable iv
                                ON iv.PRICING_ID = im.ID AND iv.VCH_TYPE = 'SALE' AND iv.IS_ACTIVE = 1
                            WHERE im.CLOSING_STOCK > 0 AND im.IS_ACTIVE = 1
                            $extraWhere
                            AND iv.ID IS NULL
                            ORDER BY im.ITEM_NAME ASC
                            LIMIT 500";

                    $rows = $db->setQuery($sql)->fetchAll();
                    if (!is_array($rows)) $rows = array();

                    // For never-sold, all rows are NEVER status — compute value only
                    $totalValue = 0;
                    foreach ($rows as &$row) {
                        $stock = floatval(isset($row['CLOSING_STOCK']) ? $row['CLOSING_STOCK'] : 0);
                        if (isset($row['COST_WITHOUT_TAX_SU']) && $row['COST_WITHOUT_TAX_SU'] != '') {
                            $price = floatval($row['COST_WITHOUT_TAX_SU']);
                        } elseif (isset($row['PURCHASE_PRICE']) && $row['PURCHASE_PRICE'] != '') {
                            $price = floatval($row['PURCHASE_PRICE']);
                        } else {
                            $price = 0;
                        }
                        $totalValue += $stock * $price;
                    }
                    unset($row);

                    $response["SUCCESS"] = 1;
                    $response["MESSAGE"] = "Data Fetched";
                    $response["RS"]      = $rows;
                    $response["SUMMARY"] = array(
                        "TOTAL_ITEMS"   => count($rows),
                        "TOTAL_VALUE"   => round($totalValue, 2),
                        "NEVER_SOLD"    => count($rows),
                        "AVG_IDLE_DAYS" => 0,
                    );

                } else {
                    // Derived table so ORDER BY / HAVING can reference LAST_SALE_DATE alias
                    $havingClause = "HAVING (LAST_SALE_DATE < $checkTimestamp OR LAST_SALE_DATE IS NULL)";

                    $sql = "SELECT * FROM (
                                SELECT im.*,
                                    (SELECT MAX(LONGDATE) FROM $voucherTable iv
                                     WHERE iv.PRICING_ID = im.ID AND iv.VCH_TYPE = 'SALE' AND iv.IS_ACTIVE = 1
                                    ) AS LAST_SALE_DATE
                                FROM $table im
                                WHERE im.CLOSING_STOCK > 0 AND im.IS_ACTIVE = 1
                                $extraWhere
                            ) AS sub
                            $havingClause
                            ORDER BY LAST_SALE_DATE ASC
                            LIMIT 500";

                    $rows = $db->setQuery($sql)->fetchAll();
                    if (!is_array($rows)) $rows = array();

                    // Enrich rows with DAYS_IDLE + IDLE_STATUS + compute summary
                    $totalValue     = 0;
                    $neverSoldCount = 0;
                    $totalIdleDays  = 0;
                    $idleCount      = 0;

                    foreach ($rows as &$row) {
                        $stock = floatval(isset($row['CLOSING_STOCK']) ? $row['CLOSING_STOCK'] : 0);
                        if (isset($row['COST_WITHOUT_TAX_SU']) && $row['COST_WITHOUT_TAX_SU'] != '') {
                            $price = floatval($row['COST_WITHOUT_TAX_SU']);
                        } elseif (isset($row['PURCHASE_PRICE']) && $row['PURCHASE_PRICE'] != '') {
                            $price = floatval($row['PURCHASE_PRICE']);
                        } else {
                            $price = 0;
                        }
                        $totalValue += $stock * $price;

                        $lastSale = isset($row['LAST_SALE_DATE']) ? intval($row['LAST_SALE_DATE']) : 0;
                        if ($lastSale > 0) {
                            $daysIdle = intval(($now - $lastSale) / 86400);
                            $row['DAYS_IDLE']   = $daysIdle;
                            $row['IDLE_STATUS'] = ($daysIdle >= 180) ? 'DEAD' : 'SLOW';
                            $totalIdleDays += $daysIdle;
                            $idleCount++;
                        } else {
                            $row['DAYS_IDLE']   = null;
                            $row['IDLE_STATUS'] = 'NEVER';
                            $neverSoldCount++;
                        }
                    }
                    unset($row);

                    $avgIdleDays = ($idleCount > 0) ? round($totalIdleDays / $idleCount) : 0;

                    $response["SUCCESS"] = 1;
                    $response["MESSAGE"] = "Data Fetched";
                    $response["RS"]      = $rows;
                    $response["SUMMARY"] = array(
                        "TOTAL_ITEMS"   => count($rows),
                        "TOTAL_VALUE"   => round($totalValue, 2),
                        "NEVER_SOLD"    => $neverSoldCount,
                        "AVG_IDLE_DAYS" => $avgIdleDays,
                    );
                }

            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }


    public function hold_ban_stock() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input    = filter_input_array(INPUT_POST);
            $category = isset($input['CATEGORY_NAME']) ? trim($input['CATEGORY_NAME']) : '';
            $brand    = isset($input['BRAND_NAME'])    ? trim($input['BRAND_NAME'])    : '';
            $filter   = isset($input['STATUS_FILTER']) ? trim($input['STATUS_FILTER']) : 'all'; // all | hold | banned

            $db = new DbCompanyLoader($this->database);
            try {
                // Use V_INVENTORY_MASTER which already joins price/category info
                // IS_ACTIVE = 0 means item is banned/inactive
                // IS_PRICE_ACTIVE = 0 (or PRICE_IS_ACTIVE) means price is on hold
                // We want items where either the item OR its price is inactive
                $table = tableName::V_INVENTORY_MASTER;
                $spTable = tableName::T_INVENTORY_STOCK_PRICE;
                $imTable = tableName::T_INVENTORY_MASTER;

                // Build extra WHERE for category/brand
                $extraWhere = '';
                if (!empty($category)) {
                    $extraWhere .= " AND vm.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND vm.BRAND_NAME = '" . addslashes($brand) . "'";
                }

                // Status filter
                $statusWhere = '';
                if ($filter === 'hold') {
                    // Price is inactive but item is active
                    $statusWhere = "AND vm.IS_ACTIVE = 1 AND sp.IS_ACTIVE = 0";
                } elseif ($filter === 'banned') {
                    // Item itself is inactive
                    $statusWhere = "AND vm.IS_ACTIVE = 0";
                } else {
                    // All — either item or price is inactive
                    $statusWhere = "AND (vm.IS_ACTIVE = 0 OR sp.IS_ACTIVE = 0)";
                }

                $sql = "SELECT vm.*,
                            sp.IS_ACTIVE AS PRICE_ACTIVE,
                            sp.ID AS PRICE_ID
                        FROM $table vm
                        LEFT JOIN $spTable sp ON sp.INV_ID = vm.ID AND sp.IS_ACTIVE IS NOT NULL
                        WHERE 1=1
                        $statusWhere
                        $extraWhere
                        ORDER BY vm.ITEM_NAME ASC
                        LIMIT 500";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // Deduplicate by ID (LEFT JOIN can produce multiple rows per item)
                $seen     = array();
                $filtered = array();
                foreach ($rows as $row) {
                    $id = isset($row['ID']) ? $row['ID'] : '';
                    if (!isset($seen[$id])) {
                        $seen[$id] = true;
                        $filtered[] = $row;
                    }
                }
                $rows = $filtered;

                // Enrich rows + compute summary
                $totalValue  = 0;
                $holdCount   = 0;
                $bannedCount = 0;

                foreach ($rows as &$row) {
                    $stock = floatval(isset($row['CLOSING_STOCK']) ? $row['CLOSING_STOCK'] : 0);
                    if (isset($row['COST_WITHOUT_TAX_SU']) && $row['COST_WITHOUT_TAX_SU'] != '') {
                        $price = floatval($row['COST_WITHOUT_TAX_SU']);
                    } elseif (isset($row['PURCHASE_PRICE']) && $row['PURCHASE_PRICE'] != '') {
                        $price = floatval($row['PURCHASE_PRICE']);
                    } else {
                        $price = 0;
                    }
                    $totalValue += $stock * $price;

                    // Determine hold status
                    $itemActive  = intval(isset($row['IS_ACTIVE'])    ? $row['IS_ACTIVE']    : 1);
                    $priceActive = intval(isset($row['PRICE_ACTIVE']) ? $row['PRICE_ACTIVE'] : 1);

                    if ($itemActive == 0) {
                        $row['HOLD_STATUS'] = 'BANNED';
                        $bannedCount++;
                    } else {
                        $row['HOLD_STATUS'] = 'HOLD';
                        $holdCount++;
                    }
                }
                unset($row);

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $rows;
                $response["SUMMARY"] = array(
                    "TOTAL_ITEMS"  => count($rows),
                    "HOLD_COUNT"   => $holdCount,
                    "BANNED_COUNT" => $bannedCount,
                    "TOTAL_VALUE"  => round($totalValue, 2),
                );
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    
    public function min_level_stock() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input    = filter_input_array(INPUT_POST);
            $category = isset($input['CATEGORY_NAME']) ? trim($input['CATEGORY_NAME']) : '';
            $brand    = isset($input['BRAND_NAME'])    ? trim($input['BRAND_NAME'])    : '';
            $urgency  = isset($input['URGENCY'])       ? trim($input['URGENCY'])       : 'all'; // all | critical | warning

            $db = new DbCompanyLoader($this->database);
            try {
                $table        = tableName::V_INVENTORY_MASTER;
                $voucherTable = tableName::T_INV_VOUCHER;
                $now          = time();
                $days90ago    = $now - (90 * 86400);

                $extraWhere = '';
                if (!empty($category)) {
                    $extraWhere .= " AND vm.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND vm.BRAND_NAME = '" . addslashes($brand) . "'";
                }

                // Urgency filter — applied after enrichment via PHP (CLOSING_STOCK = 0 = CRITICAL)
                // We fetch all and filter in PHP so we can compute URGENCY first

                $sql = "SELECT vm.*,
                            (SELECT MAX(iv.LONGDATE) FROM $voucherTable iv
                             WHERE iv.PRICING_ID = vm.ID AND iv.VCH_TYPE = 'PURCHASE' AND iv.IS_ACTIVE = 1
                            ) AS LAST_PURCHASE_DATE,
                            (SELECT COALESCE(SUM(iv2.QNTY_BILLED), 0) FROM $voucherTable iv2
                             WHERE iv2.PRICING_ID = vm.ID AND iv2.VCH_TYPE = 'SALE'
                               AND iv2.IS_ACTIVE = 1 AND iv2.LONGDATE >= $days90ago
                            ) AS SALES_QTY_90D
                        FROM $table vm
                        WHERE vm.CLOSING_STOCK <= vm.ROL_QNTY
                          AND vm.ROL_QNTY > 0
                          AND vm.IS_ACTIVE = 1
                          $extraWhere
                        ORDER BY (vm.ROL_QNTY - vm.CLOSING_STOCK) DESC
                        LIMIT 500";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // Enrich rows
                $totalShortageQty   = 0;
                $totalShortageValue = 0;
                $totalReorderValue  = 0;
                $criticalCount      = 0;

                $enriched = array();
                foreach ($rows as $row) {
                    $minLevel = floatval(isset($row['ROL_QNTY'])     ? $row['ROL_QNTY']     : 0);
                    $maxLevel = floatval(isset($row['ROL_MAX_QNTY']) ? $row['ROL_MAX_QNTY'] : 0);
                    $stock    = floatval(isset($row['CLOSING_STOCK']) ? $row['CLOSING_STOCK'] : 0);
                    $shortage = max(0, $minLevel - $stock);

                    // Reorder qty = ROL_MAX_QNTY - current stock (if set), else shortage
                    $reorderQty = ($maxLevel > 0) ? max(0, $maxLevel - $stock) : $shortage;

                    if (isset($row['COST_WITHOUT_TAX_SU']) && $row['COST_WITHOUT_TAX_SU'] != '') {
                        $price = floatval($row['COST_WITHOUT_TAX_SU']);
                    } elseif (isset($row['LAST_PURCHASE_PRICE']) && $row['LAST_PURCHASE_PRICE'] != '') {
                        $price = floatval($row['LAST_PURCHASE_PRICE']);
                    } else {
                        $price = 0;
                    }

                    // Avg daily sales (last 90 days)
                    $salesQty90    = floatval(isset($row['SALES_QTY_90D']) ? $row['SALES_QTY_90D'] : 0);
                    $avgDailySales = ($salesQty90 > 0) ? round($salesQty90 / 90, 2) : 0;

                    // Days of stock remaining
                    if ($avgDailySales > 0 && $stock > 0) {
                        $daysRemaining = round($stock / $avgDailySales);
                    } elseif ($stock <= 0) {
                        $daysRemaining = 0;
                    } else {
                        $daysRemaining = null; // no sales data
                    }

                    // Urgency
                    if ($stock <= 0) {
                        $urgencyStatus = 'CRITICAL';
                        $criticalCount++;
                    } else {
                        $urgencyStatus = 'WARNING';
                    }

                    // Apply urgency filter
                    if ($urgency === 'critical' && $urgencyStatus !== 'CRITICAL') continue;
                    if ($urgency === 'warning'  && $urgencyStatus !== 'WARNING')  continue;

                    $row['MIN_LEVEL']       = $minLevel;
                    $row['MAX_LEVEL']       = $maxLevel;
                    $row['SHORTAGE']        = $shortage;
                    $row['SHORTAGE_VALUE']  = round($shortage * $price, 2);
                    $row['REORDER_QTY']     = $reorderQty;
                    $row['REORDER_VALUE']   = round($reorderQty * $price, 2);
                    $row['AVG_DAILY_SALES'] = $avgDailySales;
                    $row['DAYS_REMAINING']  = $daysRemaining;
                    $row['URGENCY']         = $urgencyStatus;
                    $row['UOM']             = isset($row['UNIT']) ? $row['UNIT'] : '';

                    $totalShortageQty   += $shortage;
                    $totalShortageValue += $shortage * $price;
                    $totalReorderValue  += $reorderQty * $price;

                    $enriched[] = $row;
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $enriched;
                $response["SUMMARY"] = array(
                    "TOTAL_ITEMS"          => count($enriched),
                    "CRITICAL_COUNT"       => $criticalCount,
                    "TOTAL_SHORTAGE_QTY"   => round($totalShortageQty, 2),
                    "TOTAL_SHORTAGE_VALUE" => round($totalShortageValue, 2),
                    "TOTAL_REORDER_VALUE"  => round($totalReorderValue, 2),
                );
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }


    public function max_level_stock() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input    = filter_input_array(INPUT_POST);
            $category = isset($input['CATEGORY_NAME']) ? trim($input['CATEGORY_NAME']) : '';
            $brand    = isset($input['BRAND_NAME'])    ? trim($input['BRAND_NAME'])    : '';

            $db = new DbCompanyLoader($this->database);
            try {
                $table        = tableName::V_INVENTORY_MASTER;
                $voucherTable = tableName::T_INV_VOUCHER;
                $now          = time();
                $days90ago    = $now - (90 * 86400);

                $extraWhere = '';
                if (!empty($category)) {
                    $extraWhere .= " AND vm.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND vm.BRAND_NAME = '" . addslashes($brand) . "'";
                }

                $sql = "SELECT vm.*,
                            (SELECT MAX(iv.LONGDATE) FROM $voucherTable iv
                             WHERE iv.PRICING_ID = vm.ID AND iv.VCH_TYPE = 'SALE' AND iv.IS_ACTIVE = 1
                            ) AS LAST_SALE_DATE,
                            (SELECT COALESCE(SUM(iv2.QNTY_BILLED), 0) FROM $voucherTable iv2
                             WHERE iv2.PRICING_ID = vm.ID AND iv2.VCH_TYPE = 'SALE'
                               AND iv2.IS_ACTIVE = 1 AND iv2.LONGDATE >= $days90ago
                            ) AS SALES_QTY_90D
                        FROM $table vm
                        WHERE vm.CLOSING_STOCK >= vm.ROL_MAX_QNTY
                          AND vm.ROL_MAX_QNTY > 0
                          AND vm.IS_ACTIVE = 1
                          $extraWhere
                        ORDER BY (vm.CLOSING_STOCK - vm.ROL_MAX_QNTY) DESC
                        LIMIT 500";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // Enrich rows + compute summary
                $totalExcessQty   = 0;
                $totalExcessValue = 0;
                $slowMovingCount  = 0; // no sales in 90 days

                $enriched = array();
                foreach ($rows as $row) {
                    $maxLevel = floatval(isset($row['ROL_MAX_QNTY']) ? $row['ROL_MAX_QNTY'] : 0);
                    $minLevel = floatval(isset($row['ROL_QNTY'])     ? $row['ROL_QNTY']     : 0);
                    $stock    = floatval(isset($row['CLOSING_STOCK']) ? $row['CLOSING_STOCK'] : 0);
                    $excess   = max(0, $stock - $maxLevel);

                    if (isset($row['COST_WITHOUT_TAX_SU']) && $row['COST_WITHOUT_TAX_SU'] != '') {
                        $price = floatval($row['COST_WITHOUT_TAX_SU']);
                    } elseif (isset($row['LAST_PURCHASE_PRICE']) && $row['LAST_PURCHASE_PRICE'] != '') {
                        $price = floatval($row['LAST_PURCHASE_PRICE']);
                    } else {
                        $price = 0;
                    }

                    // Avg daily sales (last 90 days)
                    $salesQty90    = floatval(isset($row['SALES_QTY_90D']) ? $row['SALES_QTY_90D'] : 0);
                    $avgDailySales = ($salesQty90 > 0) ? round($salesQty90 / 90, 2) : 0;

                    // Days to clear excess stock
                    if ($avgDailySales > 0) {
                        $daysToClear = round($excess / $avgDailySales);
                    } else {
                        $daysToClear = null; // no sales — can't estimate
                        $slowMovingCount++;
                    }

                    $row['MIN_LEVEL']       = $minLevel;
                    $row['MAX_LEVEL']       = $maxLevel;
                    $row['EXCESS_QTY']      = $excess;
                    $row['EXCESS_VALUE']    = round($excess * $price, 2);
                    $row['AVG_DAILY_SALES'] = $avgDailySales;
                    $row['DAYS_TO_CLEAR']   = $daysToClear;
                    $row['UOM']             = isset($row['UNIT']) ? $row['UNIT'] : '';

                    $totalExcessQty   += $excess;
                    $totalExcessValue += $excess * $price;

                    $enriched[] = $row;
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $enriched;
                $response["SUMMARY"] = array(
                    "TOTAL_ITEMS"       => count($enriched),
                    "SLOW_MOVING"       => $slowMovingCount,
                    "TOTAL_EXCESS_QTY"  => round($totalExcessQty, 2),
                    "TOTAL_EXCESS_VALUE"=> round($totalExcessValue, 2),
                );
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }


    public function expiry_item() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input    = filter_input_array(INPUT_POST);
            $category = isset($input['CATEGORY_NAME']) ? trim($input['CATEGORY_NAME']) : '';
            $brand    = isset($input['BRAND_NAME'])    ? trim($input['BRAND_NAME'])    : '';
            // EXPIRY_VIEW: "EXPIRED" | "NEAR_30" | "NEAR_60" | "NEAR_90" | "ALL"
            $expiryView = isset($input['EXPIRY_VIEW']) ? trim($input['EXPIRY_VIEW']) : 'EXPIRED';
            // STOCK_FILTER: "with_stock" | "all"
            $stockFilter = isset($input['STOCK_FILTER']) ? trim($input['STOCK_FILTER']) : 'with_stock';

            $db = new DbCompanyLoader($this->database);
            try {
                $table = tableName::V_INVENTORY_MASTER;
                $now   = time();

                // Build expiry window
                if ($expiryView === 'NEAR_30') {
                    $dateMin = $now;
                    $dateMax = $now + (30 * 86400);
                } elseif ($expiryView === 'NEAR_60') {
                    $dateMin = $now;
                    $dateMax = $now + (60 * 86400);
                } elseif ($expiryView === 'NEAR_90') {
                    $dateMin = $now;
                    $dateMax = $now + (90 * 86400);
                } elseif ($expiryView === 'ALL') {
                    // All with an EXP_DATE set up to 90 days ahead
                    $dateMin = 0;
                    $dateMax = $now + (90 * 86400);
                } else {
                    // Default: EXPIRED only
                    $dateMin = 0;
                    $dateMax = $now;
                }

                $extraWhere = '';
                if ($dateMin > 0) {
                    $extraWhere .= " AND vm.EXP_DATE >= $dateMin";
                }
                $extraWhere .= " AND vm.EXP_DATE <= $dateMax";

                if ($stockFilter === 'with_stock') {
                    $extraWhere .= " AND vm.CLOSING_STOCK > 0";
                }
                if (!empty($category)) {
                    $extraWhere .= " AND vm.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND vm.BRAND_NAME = '" . addslashes($brand) . "'";
                }

                $sql = "SELECT vm.*
                        FROM $table vm
                        WHERE vm.EXP_DATE IS NOT NULL
                          AND vm.EXP_DATE != 0
                          AND vm.IS_ACTIVE = 1
                          $extraWhere
                        ORDER BY vm.EXP_DATE ASC
                        LIMIT 500";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // Enrich + summary
                $expiredCount     = 0;
                $nearExpiryCount  = 0;
                $expiredValue     = 0;
                $nearExpiryValue  = 0;
                $zeroStockCount   = 0;

                $enriched = array();
                foreach ($rows as $row) {
                    $expDate  = intval(isset($row['EXP_DATE']) ? $row['EXP_DATE'] : 0);
                    $mfgDate  = intval(isset($row['MFG_DATE']) ? $row['MFG_DATE'] : 0);
                    $stock    = floatval(isset($row['CLOSING_STOCK']) ? $row['CLOSING_STOCK'] : 0);

                    // Price: prefer cost with tax
                    if (!empty($row['COST_WITH_TAX']) && floatval($row['COST_WITH_TAX']) > 0) {
                        $price = floatval($row['COST_WITH_TAX']);
                    } elseif (!empty($row['LAST_PURCHASE_PRICE']) && floatval($row['LAST_PURCHASE_PRICE']) > 0) {
                        $price = floatval($row['LAST_PURCHASE_PRICE']);
                    } elseif (!empty($row['MRP']) && floatval($row['MRP']) > 0) {
                        $price = floatval($row['MRP']);
                    } else {
                        $price = 0;
                    }

                    $stockValue = round($stock * $price, 2);

                    // Days diff: negative = days left until expiry, positive = days past expiry
                    $daysDiff   = (int) round(($now - $expDate) / 86400);

                    // Shelf life used %
                    $shelfLifePct = null;
                    if ($mfgDate > 0 && $expDate > $mfgDate) {
                        $totalLife    = $expDate - $mfgDate;
                        $usedLife     = $now - $mfgDate;
                        $shelfLifePct = min(100, max(0, round(($usedLife / $totalLife) * 100)));
                    }

                    // Expiry status
                    if ($daysDiff > 0) {
                        $status = 'EXPIRED';
                        $expiredCount++;
                        $expiredValue += $stockValue;
                    } elseif ($daysDiff >= -30) {
                        $status = 'NEAR_30';
                        $nearExpiryCount++;
                        $nearExpiryValue += $stockValue;
                    } elseif ($daysDiff >= -60) {
                        $status = 'NEAR_60';
                        $nearExpiryCount++;
                        $nearExpiryValue += $stockValue;
                    } else {
                        $status = 'NEAR_90';
                        $nearExpiryCount++;
                        $nearExpiryValue += $stockValue;
                    }

                    if ($stock <= 0) $zeroStockCount++;

                    $row['DAYS_DIFF']       = $daysDiff;   // +ve = expired N days ago, -ve = N days left
                    $row['EXPIRY_STATUS']   = $status;
                    $row['STOCK_VALUE']     = $stockValue;
                    $row['COST_PRICE']      = $price;
                    $row['SHELF_LIFE_PCT']  = $shelfLifePct;
                    $row['UOM']             = isset($row['UNIT']) ? $row['UNIT'] : '';

                    $enriched[] = $row;
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $enriched;
                $response["SUMMARY"] = array(
                    "TOTAL_ITEMS"       => count($enriched),
                    "EXPIRED_COUNT"     => $expiredCount,
                    "NEAR_EXPIRY_COUNT" => $nearExpiryCount,
                    "ZERO_STOCK_COUNT"  => $zeroStockCount,
                    "EXPIRED_VALUE"     => round($expiredValue, 2),
                    "NEAR_EXPIRY_VALUE" => round($nearExpiryValue, 2),
                );
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function stock_life_statement() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => [], "SUMMARY" => []];

        if ($isAuth) {
            $input      = filter_input_array(INPUT_POST) ?: [];
            $category   = isset($input['CATEGORY_NAME']) ? trim($input['CATEGORY_NAME']) : '';
            $brand      = isset($input['BRAND_NAME'])    ? trim($input['BRAND_NAME'])    : '';
            $withStock  = isset($input['WITH_STOCK'])    && $input['WITH_STOCK'] === '1';
            $tierFilter = isset($input['TIER'])          ? trim($input['TIER'])          : '';  // EXPIRED|CRITICAL|NEAR|GOOD

            $db  = new DbCompanyLoader($this->database);
            $now = time();

            try {
                $table      = tableName::V_INVENTORY_MASTER;
                $extraWhere = '';

                if (!empty($category)) {
                    $extraWhere .= " AND vm.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND vm.BRAND_NAME = '" . addslashes($brand) . "'";
                }
                if ($withStock) {
                    $extraWhere .= " AND vm.CLOSING_STOCK > 0";
                }
                if (!empty($tierFilter)) {
                    switch ($tierFilter) {
                        case 'EXPIRED':  $extraWhere .= " AND vm.EXP_DATE > 0 AND vm.EXP_DATE < $now"; break;
                        case 'CRITICAL': $extraWhere .= " AND vm.EXP_DATE >= $now AND vm.EXP_DATE < " . ($now + 30*86400); break;
                        case 'NEAR':     $extraWhere .= " AND vm.EXP_DATE >= " . ($now + 30*86400) . " AND vm.EXP_DATE < " . ($now + 90*86400); break;
                        case 'GOOD':     $extraWhere .= " AND vm.EXP_DATE >= " . ($now + 90*86400); break;
                    }
                }

                // Order: expired first, then nearest expiry
                $sql = "SELECT vm.*
                        FROM $table vm
                        WHERE vm.EXP_DATE IS NOT NULL
                          AND vm.EXP_DATE > 0
                          AND vm.IS_ACTIVE = 1
                          $extraWhere
                        ORDER BY vm.EXP_DATE ASC
                        LIMIT 500";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = [];

                // Enrich
                $totalExpired  = 0;
                $totalCritical = 0;
                $totalNear     = 0;
                $totalGood     = 0;
                $totalValue    = 0.0;

                $enriched = [];
                foreach ($rows as $row) {
                    $expTs  = intval(isset($row['EXP_DATE'])     ? $row['EXP_DATE']     : 0);
                    $mfgTs  = intval(isset($row['MFG_DATE'])     ? $row['MFG_DATE']     : 0);
                    $stock  = floatval(isset($row['CLOSING_STOCK']) ? $row['CLOSING_STOCK'] : 0);

                    // Price cascade
                    $price = 0;
                    foreach (['COST_WITH_TAX','LAST_PURCHASE_PRICE','MRP'] as $col) {
                        if (!empty($row[$col]) && floatval($row[$col]) > 0) {
                            $price = floatval($row[$col]);
                            break;
                        }
                    }

                    $stockValue = round($stock * $price, 2);
                    $daysLeft   = $expTs > 0 ? (int) round(($expTs - $now) / 86400) : null;

                    // Life tier
                    if ($daysLeft === null)      { $tier = 'NONE'; }
                    elseif ($daysLeft < 0)       { $tier = 'EXPIRED';  $totalExpired++;  }
                    elseif ($daysLeft < 30)      { $tier = 'CRITICAL'; $totalCritical++; }
                    elseif ($daysLeft < 90)      { $tier = 'NEAR';     $totalNear++;     }
                    else                         { $tier = 'GOOD';     $totalGood++;     }

                    // Shelf life %
                    $shelfPct = null;
                    if ($mfgTs > 0 && $expTs > $mfgTs) {
                        $totalLife = $expTs - $mfgTs;
                        $usedLife  = $now  - $mfgTs;
                        $shelfPct  = min(100, max(0, round(($usedLife / $totalLife) * 100)));
                    }

                    $totalValue += $stockValue;

                    $row['DAYS_LEFT']      = $daysLeft;
                    $row['LIFE_TIER']      = $tier;
                    $row['STOCK_VALUE']    = $stockValue;
                    $row['COST_PRICE']     = $price;
                    $row['SHELF_LIFE_PCT'] = $shelfPct;
                    $row['UOM']            = isset($row['UNIT']) ? $row['UNIT'] : '';

                    $enriched[] = $row;
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $enriched;
                $response["SUMMARY"] = [
                    "TOTAL_ITEMS"    => count($enriched),
                    "EXPIRED_COUNT"  => $totalExpired,
                    "CRITICAL_COUNT" => $totalCritical,
                    "NEAR_COUNT"     => $totalNear,
                    "GOOD_COUNT"     => $totalGood,
                    "TOTAL_VALUE"    => round($totalValue, 2),
                ];
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }


    public function batch_purchase_type() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input     = filter_input_array(INPUT_POST);
            $input     = $input ? $input : array();
            $category  = isset($input['CATEGORY_NAME']) ? trim($input['CATEGORY_NAME']) : '';
            $brand     = isset($input['BRAND_NAME'])    ? trim($input['BRAND_NAME'])    : '';
            $taxType   = isset($input['TAX_TYPE'])      ? trim($input['TAX_TYPE'])      : '';
            $withStock = isset($input['WITH_STOCK'])    && $input['WITH_STOCK'] === '1';
            $search    = isset($input['SEARCH'])        ? trim($input['SEARCH'])        : '';

            $db  = new DbCompanyLoader($this->database);
            $now = time();

            try {
                $table      = tableName::V_INVENTORY_MASTER;
                $extraWhere = '';

                // Batch-tracked only
                $extraWhere .= " AND vm.BATCH_NO IS NOT NULL AND vm.BATCH_NO != ''";

                if (!empty($category)) {
                    $extraWhere .= " AND vm.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND vm.BRAND_NAME = '" . addslashes($brand) . "'";
                }
                if (!empty($taxType)) {
                    $extraWhere .= " AND vm.TAX_TYPE = '" . addslashes($taxType) . "'";
                }
                if ($withStock) {
                    $extraWhere .= " AND vm.CLOSING_STOCK > 0";
                }
                if (!empty($search)) {
                    $s = addslashes($search);
                    $extraWhere .= " AND (vm.ITEM_NAME LIKE '%$s%' OR vm.BATCH_NO LIKE '%$s%' OR vm.ITEM_CODE LIKE '%$s%')";
                }

                $sql = "SELECT vm.*
                        FROM $table vm
                        WHERE vm.IS_ACTIVE = 1
                          $extraWhere
                        ORDER BY vm.TAX_TYPE ASC, vm.CATEGORY_NAME ASC, vm.ITEM_NAME ASC
                        LIMIT 500";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // Summary accumulators by TAX_TYPE
                $totalItems  = 0;
                $totalValue  = 0.0;
                $byTaxType   = array();   // [ 'GST' => ['count'=>N,'value'=>V], ... ]

                $enriched = array();
                foreach ($rows as $row) {
                    $stock  = floatval(isset($row['CLOSING_STOCK'])    ? $row['CLOSING_STOCK']    : 0);
                    $mrp    = floatval(isset($row['MRP'])              ? $row['MRP']              : 0);
                    $expTs  = intval(isset($row['EXP_DATE'])           ? $row['EXP_DATE']         : 0);
                    $mfgTs  = intval(isset($row['MFG_DATE'])           ? $row['MFG_DATE']         : 0);

                    // Price cascade
                    $cost = 0;
                    foreach (array('COST_WITH_TAX','LAST_PURCHASE_PRICE','MRP') as $col) {
                        if (!empty($row[$col]) && floatval($row[$col]) > 0) {
                            $cost = floatval($row[$col]);
                            break;
                        }
                    }

                    $stockValue = round($stock * $cost, 2);

                    // Margin %
                    $marginPct = null;
                    if ($cost > 0 && $mrp > 0 && $mrp > $cost) {
                        $marginPct = round((($mrp - $cost) / $mrp) * 100, 1);
                    }

                    // Expiry status
                    $daysLeft = null;
                    $expStatus = 'NO_DATE';
                    if ($expTs > 0) {
                        $daysLeft  = (int) round(($expTs - $now) / 86400);
                        if ($daysLeft < 0)   $expStatus = 'EXPIRED';
                        elseif ($daysLeft < 30)  $expStatus = 'CRITICAL';
                        elseif ($daysLeft < 90)  $expStatus = 'NEAR';
                        else                 $expStatus = 'GOOD';
                    }

                    // Shelf life %
                    $shelfPct = null;
                    if ($mfgTs > 0 && $expTs > $mfgTs) {
                        $totalLife = $expTs - $mfgTs;
                        $usedLife  = $now  - $mfgTs;
                        $shelfPct  = min(100, max(0, round(($usedLife / $totalLife) * 100)));
                    }

                    // Tax type label
                    $rawTax = isset($row['TAX_TYPE']) ? strtoupper(trim($row['TAX_TYPE'])) : '';
                    if ($rawTax === '' || $rawTax === 'NONE') {
                        $purchaseLabel = 'No Tax';
                    } elseif (strpos($rawTax, 'GST') !== false) {
                        $purchaseLabel = 'GST';
                    } elseif (strpos($rawTax, 'VAT') !== false) {
                        $purchaseLabel = 'VAT';
                    } else {
                        $purchaseLabel = $rawTax !== '' ? $rawTax : 'Standard';
                    }

                    // Accumulate by tax type
                    if (!isset($byTaxType[$purchaseLabel])) {
                        $byTaxType[$purchaseLabel] = array('count' => 0, 'value' => 0.0);
                    }
                    $byTaxType[$purchaseLabel]['count']++;
                    $byTaxType[$purchaseLabel]['value'] += $stockValue;

                    $totalItems++;
                    $totalValue += $stockValue;

                    $row['COST_PRICE']     = $cost;
                    $row['STOCK_VALUE']    = $stockValue;
                    $row['MARGIN_PCT']     = $marginPct;
                    $row['DAYS_LEFT']      = $daysLeft;
                    $row['EXP_STATUS']     = $expStatus;
                    $row['SHELF_LIFE_PCT'] = $shelfPct;
                    $row['PURCHASE_LABEL'] = $purchaseLabel;
                    $row['UOM']            = isset($row['UNIT']) ? $row['UNIT'] : '';

                    $enriched[] = $row;
                }

                // Round by-tax values
                foreach ($byTaxType as $k => $v) {
                    $byTaxType[$k]['value'] = round($v['value'], 2);
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $enriched;
                $response["SUMMARY"] = array(
                    "TOTAL_ITEMS"  => $totalItems,
                    "TOTAL_VALUE"  => round($totalValue, 2),
                    "BY_TAX_TYPE"  => $byTaxType,
                );
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    
    public function product_list_by_seller() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            try {
                $post           = filter_input_array(INPUT_POST) ?: array();
                $sellerFilter   = isset($post['SELLER_NAME'])    ? trim($post['SELLER_NAME'])    : '';
                $categoryFilter = isset($post['CATEGORY_NAME'])  ? trim($post['CATEGORY_NAME'])  : '';
                $brandFilter    = isset($post['BRAND_NAME'])     ? trim($post['BRAND_NAME'])     : '';

                // Tables
                $vchItem = tableName::T_INV_VOUCHER;      // INV_VOUCHER_ITEM
                $ledger  = tableName::T_LEDGER_MASTER;    // LEDGER_MASTER
                $invMstr = tableName::T_INVENTORY_MASTER; // INVENTORY_MASTER
                $invStk  = tableName::T_INVENTORY_STOCK_PRICE; // INVENTORY_STOCK_PRICE

                // ── PART 1: Purchased items (one row per item x seller) ──────
                $conditions = array("IVI.VCH_TYPE = 'PURCHASE'", "IVI.IS_ACTIVE = 1", "IVI.ITEM_ID > 0", "IM.IS_ACTIVE = 1");
                $params     = array();

                if ($sellerFilter !== '') {
                    $conditions[] = "LM.LEDGER_NAME = ?";
                    $params[]     = $sellerFilter;
                }
                if ($categoryFilter !== '') {
                    $conditions[] = "IM.CATEGORY_NAME = ?";
                    $params[]     = $categoryFilter;
                }
                if ($brandFilter !== '') {
                    $conditions[] = "IM.BRAND_NAME = ?";
                    $params[]     = $brandFilter;
                }

                $where1   = implode(" AND ", $conditions);
                $stockSub = "COALESCE((SELECT SUM(ISP.CLOSING_STOCK) FROM $invStk ISP WHERE ISP.INV_ID = IM.ID AND ISP.IS_ACTIVE = 1), 0)";

                $sqlPart1 = "SELECT
                    IM.ID          AS ITEM_ID,
                    IM.ITEM_CODE,
                    IM.ITEM_NAME,
                    IM.CATEGORY_NAME,
                    IM.BRAND_NAME,
                    IM.UNIT,
                    IVI.LEDGER_ID                   AS SELLER_ID,
                    LM.LEDGER_NAME                  AS SELLER_NAME,
                    COUNT(DISTINCT IVI.MASTER_ID)   AS INVOICE_COUNT,
                    SUM(IVI.QNTY)                   AS TOTAL_QTY_PURCHASED,
                    SUM(IVI.BILLED_AMOUNT_EXCL_TAX) AS TOTAL_PURCHASE_VALUE,
                    SUM(IVI.TAX_AMOUNT)             AS TOTAL_TAX,
                    SUM(IVI.TOTAL_AMOUNT)           AS TOTAL_AMOUNT,
                    MAX(IVI.LONGDATE)               AS LAST_PURCHASE_DATE,
                    $stockSub                       AS CURRENT_STOCK,
                    'PURCHASED'                     AS ITEM_STATUS
                FROM $vchItem IVI
                INNER JOIN $ledger  LM ON LM.ID = IVI.LEDGER_ID
                INNER JOIN $invMstr IM ON IM.ID  = IVI.ITEM_ID
                WHERE $where1
                GROUP BY IM.ID, IVI.LEDGER_ID";

                // ── PART 2: Items NEVER purchased (skip when seller filter active) ─
                $sqlPart2  = '';
                $params2   = array();

                if ($sellerFilter === '') {
                    $cond2 = array(
                        "IM.IS_ACTIVE = 1",
                        "IM.ID NOT IN (SELECT DISTINCT ITEM_ID FROM $vchItem WHERE VCH_TYPE = 'PURCHASE' AND IS_ACTIVE = 1 AND ITEM_ID > 0)"
                    );
                    if ($categoryFilter !== '') { $cond2[] = "IM.CATEGORY_NAME = ?"; $params2[] = $categoryFilter; }
                    if ($brandFilter    !== '') { $cond2[] = "IM.BRAND_NAME = ?";    $params2[] = $brandFilter; }

                    $where2    = implode(" AND ", $cond2);
                    $stockSub2 = "COALESCE((SELECT SUM(ISP.CLOSING_STOCK) FROM $invStk ISP WHERE ISP.INV_ID = IM.ID AND ISP.IS_ACTIVE = 1), 0)";

                    $sqlPart2 = " UNION ALL
                    SELECT
                        IM.ID AS ITEM_ID, IM.ITEM_CODE, IM.ITEM_NAME,
                        IM.CATEGORY_NAME, IM.BRAND_NAME, IM.UNIT,
                        NULL AS SELLER_ID,
                        NULL AS SELLER_NAME,
                        0    AS INVOICE_COUNT,
                        0    AS TOTAL_QTY_PURCHASED,
                        0    AS TOTAL_PURCHASE_VALUE,
                        0    AS TOTAL_TAX,
                        0    AS TOTAL_AMOUNT,
                        NULL AS LAST_PURCHASE_DATE,
                        $stockSub2   AS CURRENT_STOCK,
                        'NEW'        AS ITEM_STATUS
                    FROM $invMstr IM
                    WHERE $where2
                    ORDER BY SELLER_NAME ASC, ITEM_NAME ASC";
                } else {
                    $sqlPart1 .= " ORDER BY LM.LEDGER_NAME ASC, IM.ITEM_NAME ASC";
                }

                $rows = $db->setQuery($sqlPart1 . $sqlPart2, array_merge($params, $params2))->fetchAll();

                // Build per-seller summary
                $bySeller  = array();
                $newCount  = 0;
                $totalVal  = 0.0;

                foreach ($rows as $r) {
                    if ($r['ITEM_STATUS'] === 'NEW') {
                        $newCount++;
                        continue;
                    }
                    $name = $r['SELLER_NAME'] ? $r['SELLER_NAME'] : 'Unknown';
                    if (!isset($bySeller[$name])) {
                        $bySeller[$name] = array('ITEM_COUNT' => 0, 'INVOICE_COUNT' => 0, 'TOTAL_VALUE' => 0.0);
                    }
                    $bySeller[$name]['ITEM_COUNT']++;
                    $bySeller[$name]['INVOICE_COUNT'] += intval($r['INVOICE_COUNT']);
                    $bySeller[$name]['TOTAL_VALUE']   += floatval($r['TOTAL_AMOUNT']);
                    $totalVal += floatval($r['TOTAL_AMOUNT']);
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = array_values($rows);
                $response["SUMMARY"] = array(
                    "TOTAL_ITEMS"     => count($rows),
                    "TOTAL_SELLERS"   => count($bySeller),
                    "TOTAL_PUR_VALUE" => round($totalVal, 2),
                    "TOTAL_NEW_ITEMS" => $newCount,
                    "BY_SELLER"       => $bySeller,
                );
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function mnf_company_summary() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "SUMMARY" => array());

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            try {
                $table = tableName::V_INVENTORY_MASTER;

                // Count total active products
                $totalRow = $db->setQuery("SELECT COUNT(*) AS CNT FROM $table WHERE IS_ACTIVE = 1")->fetchRow();
                $total    = isset($totalRow['CNT']) ? intval($totalRow['CNT']) : 0;

                // Count assigned (MNF_ID is set and > 0)
                $assignedRow = $db->setQuery("SELECT COUNT(*) AS CNT FROM $table WHERE IS_ACTIVE = 1 AND MNF_ID IS NOT NULL AND MNF_ID > 0")->fetchRow();
                $assigned    = isset($assignedRow['CNT']) ? intval($assignedRow['CNT']) : 0;

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["SUMMARY"] = array(
                    "TOTAL"      => $total,
                    "ASSIGNED"   => $assigned,
                    "UNASSIGNED" => $total - $assigned,
                );
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    /* ══════════════════════════════════════════════════════
       GST / Tax Summary Report
       Groups purchase & sale voucher lines by HSN + GST slab.
       Pattern: same as dump_stock / inventory_near_expiry.
       – setQuery($sql)->fetchAll()  (no params array)
       – addslashes() for inline string filters
       – filter_input_array(INPUT_POST) for reading POST
    ══════════════════════════════════════════════════════ */
    public function gst_tax_summary() {
        Session::apiHeader();
        $auth    = new OpenAuth();
        $isAuth  = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input       = filter_input_array(INPUT_POST);
            $input       = $input ? $input : array();

            $vchType     = isset($input['VCH_TYPE'])       ? trim($input['VCH_TYPE'])       : '';
            $dateFrom    = isset($input['DATE_FROM'])       ? trim($input['DATE_FROM'])       : '';
            $dateTo      = isset($input['DATE_TO'])         ? trim($input['DATE_TO'])         : '';
            $category    = isset($input['CATEGORY_NAME'])   ? trim($input['CATEGORY_NAME'])   : '';
            $brand       = isset($input['BRAND_NAME'])      ? trim($input['BRAND_NAME'])      : '';
            $hsnCode     = isset($input['HSN_CODE'])        ? trim($input['HSN_CODE'])        : '';

            $db       = new DbCompanyLoader($this->database);
            $vchTbl   = tableName::T_INV_VOUCHER;        // INV_VOUCHER_ITEM
            $invTbl   = tableName::T_INVENTORY_MASTER;   // INVENTORY_MASTER

            try {
                // ── Extra WHERE (appended inline, same as dump_stock) ─
                $extraWhere = '';

                // Voucher type filter
                if (!empty($vchType)) {
                    $extraWhere .= " AND IVI.VCH_TYPE = '" . addslashes($vchType) . "'";
                } else {
                    $extraWhere .= " AND IVI.VCH_TYPE IN ('PURCHASE','SALE')";
                }

                // Date range — LONGDATE is stored as Unix timestamp (seconds)
                if (!empty($dateFrom)) {
                    $extraWhere .= " AND IVI.LONGDATE >= " . intval(strtotime($dateFrom . ' 00:00:00'));
                }
                if (!empty($dateTo)) {
                    $extraWhere .= " AND IVI.LONGDATE <= " . intval(strtotime($dateTo . ' 23:59:59'));
                }

                // Inventory filters via JOIN
                if (!empty($category)) {
                    $extraWhere .= " AND IM.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND IM.BRAND_NAME = '" . addslashes($brand) . "'";
                }
                if (!empty($hsnCode)) {
                    $extraWhere .= " AND IVI.HSN_CODE LIKE '%" . addslashes($hsnCode) . "%'";
                }

                // ── Main query ─────────────────────────────────────────
                $sql = "SELECT
                    COALESCE(NULLIF(IVI.HSN_CODE,''), 'NO HSN') AS HSN_CODE,
                    IVI.VCH_TYPE,
                    IVI.GST_PERCENTAGE,
                    IVI.TAX_TYPE,
                    COUNT(DISTINCT IVI.MASTER_ID)       AS INVOICE_COUNT,
                    COUNT(IVI.ID)                       AS LINE_COUNT,
                    SUM(IVI.QNTY)                       AS TOTAL_QTY,
                    SUM(IVI.BILLED_AMOUNT_EXCL_TAX)     AS TAXABLE_VALUE,
                    SUM(IVI.CGST_AMOUNT)                AS CGST_AMT,
                    SUM(IVI.SGST_AMOUNT)                AS SGST_AMT,
                    SUM(IVI.IGST_AMOUNT)                AS IGST_AMT,
                    SUM(IVI.VAT_AMOUNT)                 AS VAT_AMT,
                    SUM(IVI.CESS_AMOUNT)                AS CESS_AMT,
                    SUM(IVI.TAX_AMOUNT)                 AS TOTAL_TAX,
                    SUM(IVI.TOTAL_AMOUNT)               AS TOTAL_AMOUNT
                FROM $vchTbl IVI
                INNER JOIN $invTbl IM ON IM.ID = IVI.ITEM_ID
                WHERE IVI.IS_ACTIVE = 1
                  AND IVI.ITEM_ID > 0
                  $extraWhere
                GROUP BY IVI.HSN_CODE, IVI.VCH_TYPE, IVI.GST_PERCENTAGE
                ORDER BY IVI.GST_PERCENTAGE ASC, HSN_CODE ASC";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // ── Compute summary ────────────────────────────────────
                $grandTaxable = 0;
                $grandCgst    = 0;
                $grandSgst    = 0;
                $grandIgst    = 0;
                $grandVat     = 0;
                $grandCess    = 0;
                $grandTax     = 0;
                $grandTotal   = 0;
                $bySlab       = array();
                $byVchType    = array(
                    'PURCHASE' => array('TAXABLE' => 0, 'TAX' => 0, 'TOTAL' => 0),
                    'SALE'     => array('TAXABLE' => 0, 'TAX' => 0, 'TOTAL' => 0)
                );

                foreach ($rows as $r) {
                    $taxable = floatval(isset($r['TAXABLE_VALUE']) ? $r['TAXABLE_VALUE'] : 0);
                    $tax     = floatval(isset($r['TOTAL_TAX'])     ? $r['TOTAL_TAX']     : 0);
                    $total   = floatval(isset($r['TOTAL_AMOUNT'])  ? $r['TOTAL_AMOUNT']  : 0);
                    $cgst    = floatval(isset($r['CGST_AMT'])      ? $r['CGST_AMT']      : 0);
                    $sgst    = floatval(isset($r['SGST_AMT'])      ? $r['SGST_AMT']      : 0);
                    $igst    = floatval(isset($r['IGST_AMT'])      ? $r['IGST_AMT']      : 0);
                    $vat     = floatval(isset($r['VAT_AMT'])       ? $r['VAT_AMT']       : 0);
                    $cess    = floatval(isset($r['CESS_AMT'])      ? $r['CESS_AMT']      : 0);
                    $slab    = ($r['GST_PERCENTAGE'] !== null) ? floatval($r['GST_PERCENTAGE']) . '%' : '0%';
                    $vt      = isset($r['VCH_TYPE']) ? $r['VCH_TYPE'] : '';

                    $grandTaxable += $taxable;
                    $grandCgst    += $cgst;
                    $grandSgst    += $sgst;
                    $grandIgst    += $igst;
                    $grandVat     += $vat;
                    $grandCess    += $cess;
                    $grandTax     += $tax;
                    $grandTotal   += $total;

                    if (!isset($bySlab[$slab])) {
                        $bySlab[$slab] = array(
                            'TAXABLE' => 0, 'CGST' => 0, 'SGST' => 0, 'IGST' => 0,
                            'VAT' => 0, 'CESS' => 0, 'TAX' => 0, 'TOTAL' => 0, 'LINES' => 0
                        );
                    }
                    $bySlab[$slab]['TAXABLE'] += $taxable;
                    $bySlab[$slab]['CGST']    += $cgst;
                    $bySlab[$slab]['SGST']    += $sgst;
                    $bySlab[$slab]['IGST']    += $igst;
                    $bySlab[$slab]['VAT']     += $vat;
                    $bySlab[$slab]['CESS']    += $cess;
                    $bySlab[$slab]['TAX']     += $tax;
                    $bySlab[$slab]['TOTAL']   += $total;
                    $bySlab[$slab]['LINES']   += intval(isset($r['LINE_COUNT']) ? $r['LINE_COUNT'] : 0);

                    if (isset($byVchType[$vt])) {
                        $byVchType[$vt]['TAXABLE'] += $taxable;
                        $byVchType[$vt]['TAX']     += $tax;
                        $byVchType[$vt]['TOTAL']   += $total;
                    }
                }

                $hsnList = array();
                foreach ($rows as $r) {
                    $hsnList[] = isset($r['HSN_CODE']) ? $r['HSN_CODE'] : '';
                }
                $uniqueHsn = count(array_unique($hsnList));

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $rows;
                $response["SUMMARY"] = array(
                    "GRAND_TAXABLE" => round($grandTaxable, 2),
                    "GRAND_CGST"    => round($grandCgst,    2),
                    "GRAND_SGST"    => round($grandSgst,    2),
                    "GRAND_IGST"    => round($grandIgst,    2),
                    "GRAND_VAT"     => round($grandVat,     2),
                    "GRAND_CESS"    => round($grandCess,    2),
                    "GRAND_TAX"     => round($grandTax,     2),
                    "GRAND_TOTAL"   => round($grandTotal,   2),
                    "BY_SLAB"       => $bySlab,
                    "BY_VCH_TYPE"   => $byVchType,
                    "TOTAL_HSN"     => $uniqueHsn,
                );

            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    /* ══════════════════════════════════════════════════════
       ABC Analysis Report
       A = top 70% of consumption value  (tight control)
       B = next 20% of consumption value (medium control)
       C = bottom 10%                    (loose control)
       Based on: purchase OR sale voucher value in a date range.
    ══════════════════════════════════════════════════════ */
    public function abc_analysis() {
        Session::apiHeader();
        $auth    = new OpenAuth();
        $isAuth  = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input    = filter_input_array(INPUT_POST);
            $input    = $input ? $input : array();

            $vchType  = isset($input['VCH_TYPE'])      ? trim($input['VCH_TYPE'])      : 'PURCHASE'; // PURCHASE | SALE
            $dateFrom = isset($input['DATE_FROM'])      ? trim($input['DATE_FROM'])      : '';
            $dateTo   = isset($input['DATE_TO'])        ? trim($input['DATE_TO'])        : '';
            $category = isset($input['CATEGORY_NAME'])  ? trim($input['CATEGORY_NAME'])  : '';
            $brand    = isset($input['BRAND_NAME'])     ? trim($input['BRAND_NAME'])     : '';
            // Thresholds (default 70/90 = A 70%, B 20%, C 10%)
            $threshA  = isset($input['THRESH_A'])       ? floatval($input['THRESH_A'])   : 70.0;
            $threshB  = isset($input['THRESH_B'])       ? floatval($input['THRESH_B'])   : 90.0;

            $db      = new DbCompanyLoader($this->database);
            $vchTbl  = tableName::T_INV_VOUCHER;
            $invTbl  = tableName::V_INVENTORY_MASTER;

            try {
                // ── Build WHERE ────────────────────────────────────────
                $extraWhere = " AND IVI.VCH_TYPE = '" . addslashes($vchType) . "'";

                if (!empty($dateFrom)) {
                    $extraWhere .= " AND IVI.LONGDATE >= " . intval(strtotime($dateFrom . ' 00:00:00'));
                }
                if (!empty($dateTo)) {
                    $extraWhere .= " AND IVI.LONGDATE <= " . intval(strtotime($dateTo . ' 23:59:59'));
                }
                if (!empty($category)) {
                    $extraWhere .= " AND IM.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND IM.BRAND_NAME = '" . addslashes($brand) . "'";
                }

                // ── Main aggregation query ─────────────────────────────
                // One row per item — total consumption value + qty
                $sql = "SELECT
                    IVI.ITEM_ID,
                    IVI.ITEM_NAME,
                    IVI.ITEM_CODE,
                    IM.CATEGORY_NAME,
                    IM.BRAND_NAME,
                    IM.PACKING,
                    IM.UNIT,
                    IM.HSN_CODE,
                    IM.CLOSING_STOCK,
                    SUM(IVI.QNTY)             AS TOTAL_QTY,
                    SUM(IVI.TOTAL_AMOUNT)     AS TOTAL_VALUE,
                    COUNT(DISTINCT IVI.MASTER_ID) AS TXN_COUNT
                FROM $vchTbl IVI
                INNER JOIN $invTbl IM ON IM.ID = IVI.ITEM_ID
                WHERE IVI.IS_ACTIVE = 1
                  AND IVI.ITEM_ID > 0
                  $extraWhere
                GROUP BY IVI.ITEM_ID
                ORDER BY TOTAL_VALUE DESC";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // ── Compute grand total value ──────────────────────────
                $grandTotal = 0.0;
                foreach ($rows as $r) {
                    $grandTotal += floatval(isset($r['TOTAL_VALUE']) ? $r['TOTAL_VALUE'] : 0);
                }

                // ── Assign ABC category ────────────────────────────────
                $cumulative  = 0.0;
                $rank        = 0;
                $countA = $countB = $countC = 0;
                $valueA = $valueB = $valueC = 0.0;
                $qtyA   = $qtyB   = $qtyC   = 0.0;

                $enriched = array();
                foreach ($rows as $r) {
                    $rank++;
                    $val     = floatval(isset($r['TOTAL_VALUE']) ? $r['TOTAL_VALUE'] : 0);
                    $cumPct  = ($grandTotal > 0) ? (($cumulative + $val) / $grandTotal * 100) : 0;
                    $cumulative += $val;
                    $selfPct = ($grandTotal > 0) ? ($val / $grandTotal * 100) : 0;

                    if ($cumPct <= $threshA) {
                        $cat = 'A';
                        $countA++;
                        $valueA += $val;
                        $qtyA   += floatval(isset($r['TOTAL_QTY']) ? $r['TOTAL_QTY'] : 0);
                    } elseif ($cumPct <= $threshB) {
                        $cat = 'B';
                        $countB++;
                        $valueB += $val;
                        $qtyB   += floatval(isset($r['TOTAL_QTY']) ? $r['TOTAL_QTY'] : 0);
                    } else {
                        $cat = 'C';
                        $countC++;
                        $valueC += $val;
                        $qtyC   += floatval(isset($r['TOTAL_QTY']) ? $r['TOTAL_QTY'] : 0);
                    }

                    $r['RANK']          = $rank;
                    $r['ABC_CATEGORY']  = $cat;
                    $r['VALUE_PCT']     = round($selfPct, 2);
                    $r['CUMULATIVE_PCT']= round($cumPct,  2);
                    $r['TOTAL_VALUE']   = round($val, 2);
                    $r['TOTAL_QTY']     = round(floatval(isset($r['TOTAL_QTY']) ? $r['TOTAL_QTY'] : 0), 2);
                    $enriched[] = $r;
                }

                $totalItems = count($enriched);

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $enriched;
                $response["SUMMARY"] = array(
                    "GRAND_VALUE"   => round($grandTotal, 2),
                    "TOTAL_ITEMS"   => $totalItems,
                    "VCH_TYPE"      => $vchType,
                    "THRESH_A"      => $threshA,
                    "THRESH_B"      => $threshB,
                    "A" => array(
                        "COUNT" => $countA,
                        "VALUE" => round($valueA, 2),
                        "QTY"   => round($qtyA, 2),
                        "ITEMS_PCT" => $totalItems > 0 ? round($countA / $totalItems * 100, 1) : 0,
                        "VALUE_PCT" => $grandTotal > 0 ? round($valueA / $grandTotal * 100, 1) : 0,
                    ),
                    "B" => array(
                        "COUNT" => $countB,
                        "VALUE" => round($valueB, 2),
                        "QTY"   => round($qtyB, 2),
                        "ITEMS_PCT" => $totalItems > 0 ? round($countB / $totalItems * 100, 1) : 0,
                        "VALUE_PCT" => $grandTotal > 0 ? round($valueB / $grandTotal * 100, 1) : 0,
                    ),
                    "C" => array(
                        "COUNT" => $countC,
                        "VALUE" => round($valueC, 2),
                        "QTY"   => round($qtyC, 2),
                        "ITEMS_PCT" => $totalItems > 0 ? round($countC / $totalItems * 100, 1) : 0,
                        "VALUE_PCT" => $grandTotal > 0 ? round($valueC / $grandTotal * 100, 1) : 0,
                    ),
                );

            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    /* ══════════════════════════════════════════════════════
       Distributor-wise Purchase Summary
       Groups INV_VOUCHER_MASTER by LEDGER_ID for VCH_TYPE=PURCHASE
       Returns one row per distributor with aggregated totals.
    ══════════════════════════════════════════════════════ */
    public function distributor_purchase_summary() {
        Session::apiHeader();
        $auth    = new OpenAuth();
        $isAuth  = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input    = filter_input_array(INPUT_POST);
            $input    = $input ? $input : array();

            $dateFrom = isset($input['DATE_FROM']) ? trim($input['DATE_FROM']) : '';
            $dateTo   = isset($input['DATE_TO'])   ? trim($input['DATE_TO'])   : '';
            $vchType  = isset($input['VCH_TYPE'])  ? trim($input['VCH_TYPE'])  : 'PURCHASE'; // PURCHASE | SALE

            $db      = new DbCompanyLoader($this->database);
            $mstTbl  = tableName::T_INV_VOUCHER_MASTER;

            try {
                $startDate = !empty($dateFrom) ? intval(strtotime($dateFrom . ' 00:00:00')) : 0;
                $endDate   = !empty($dateTo)   ? intval(strtotime($dateTo   . ' 23:59:59')) : intval(time());

                // ── Party-wise aggregated summary ──────────────────────
                $rows = $db->select([
                    "LEDGER_ID",
                    "LEDGER_NAME",
                    "COUNT(ID)                                AS INVOICE_COUNT",
                    "COALESCE(SUM(TOTAL_QNTY),         0)    AS TOTAL_QTY",
                    "COALESCE(SUM(SUM_ITEM_TOTAL),     0)    AS ITEM_TOTAL",
                    "COALESCE(SUM(TOTAL_DISC_AMOUNT),  0)    AS TOTAL_DISC",
                    "COALESCE(SUM(ADJUSTMENT),         0)    AS ADJUSTMENT",
                    "COALESCE(SUM(GRAND_TOTAL),        0)    AS GRAND_TOTAL",
                    "MAX(LONGDATE)                            AS LAST_PURCHASE_DATE",
                    "MIN(LONGDATE)                            AS FIRST_PURCHASE_DATE",
                ], $mstTbl)
                ->filter(
                    "(LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?",
                    [$startDate, $endDate, $vchType, 1]
                )
                ->groupBy("LEDGER_ID")
                ->order("GRAND_TOTAL", "DESC")
                ->fetchAll();

                if (!is_array($rows)) $rows = array();

                // ── Grand totals ───────────────────────────────────────
                $grandTotal    = 0;
                $grandQty      = 0;
                $grandDisc     = 0;
                $grandRebate   = 0;
                $grandInvCount = 0;

                foreach ($rows as $r) {
                    $grandTotal    += floatval(isset($r['GRAND_TOTAL'])     ? $r['GRAND_TOTAL']    : 0);
                    $grandQty      += floatval(isset($r['TOTAL_QTY'])       ? $r['TOTAL_QTY']      : 0);
                    $grandDisc     += floatval(isset($r['TOTAL_DISC'])      ? $r['TOTAL_DISC']     : 0);
                    $grandInvCount += intval(isset($r['INVOICE_COUNT'])     ? $r['INVOICE_COUNT']  : 0);
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $rows;
                $response["SUMMARY"] = array(
                    "GRAND_TOTAL"       => round($grandTotal,  2),
                    "GRAND_QTY"         => round($grandQty,    2),
                    "GRAND_DISC"        => round($grandDisc,   2),
                    "TOTAL_PARTIES"     => count($rows),
                    "TOTAL_INVOICES"    => $grandInvCount,
                    "VCH_TYPE"          => $vchType,
                );

            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    /* ══════════════════════════════════════════════════════
       Distributor Drilldown — invoice list for one party
       POST: LEDGER_ID, DATE_FROM, DATE_TO, VCH_TYPE
    ══════════════════════════════════════════════════════ */
    public function distributor_purchase_invoices() {
        Session::apiHeader();
        $auth    = new OpenAuth();
        $isAuth  = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array());

        if ($isAuth) {
            $input     = filter_input_array(INPUT_POST);
            $input     = $input ? $input : array();

            $ledgerId  = isset($input['LEDGER_ID']) ? intval($input['LEDGER_ID']) : 0;
            $dateFrom  = isset($input['DATE_FROM']) ? trim($input['DATE_FROM'])   : '';
            $dateTo    = isset($input['DATE_TO'])   ? trim($input['DATE_TO'])     : '';
            $vchType   = isset($input['VCH_TYPE'])  ? trim($input['VCH_TYPE'])    : 'PURCHASE';

            $db      = new DbCompanyLoader($this->database);
            $mstTbl  = tableName::T_INV_VOUCHER_MASTER;

            try {
                $startDate = !empty($dateFrom) ? intval(strtotime($dateFrom . ' 00:00:00')) : 0;
                $endDate   = !empty($dateTo)   ? intval(strtotime($dateTo   . ' 23:59:59')) : intval(time());

                $rows = $db->select([
                    "ID",
                    "VCH_NO          AS VOUCHER_NO",
                    "LONGDATE", "LEDGER_ID", "LEDGER_NAME",
                    "COALESCE(TOTAL_QNTY,        0) AS TOTAL_QTY",
                    "COALESCE(SUM_ITEM_TOTAL,    0) AS ITEM_TOTAL",
                    "COALESCE(TOTAL_DISC_AMOUNT, 0) AS TOTAL_DISC",
                    "COALESCE(ADJUSTMENT,        0) AS ADJUSTMENT",
                    "GRAND_TOTAL",
                    "COALESCE(ORDER_NO, '')         AS ORDER_NO",
                ], $mstTbl)
                ->filter(
                    "LEDGER_ID = ? AND (LONGDATE >= ? AND LONGDATE <= ?) AND VCH_TYPE = ? AND IS_ACTIVE = ?",
                    [$ledgerId, $startDate, $endDate, $vchType, 1]
                )
                ->order("LONGDATE", "DESC")
                ->fetchAll();

                if (!is_array($rows)) $rows = array();

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $rows;

            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    /* ══════════════════════════════════════════════════════
       Batch Traceability
       POST: BATCH_NO (required), ITEM_ID (optional)
       Returns every transaction (PURCHASE / SALE / PURCHASE RETURN /
       SALE RETURN) that contains the given batch number, plus a
       summary of purchased, sold, returned, and closing stock.
    ══════════════════════════════════════════════════════ */
    public function batch_traceability() {
        Session::apiHeader();
        $auth    = new OpenAuth();
        $isAuth  = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input   = filter_input_array(INPUT_POST);
            $input   = $input ? $input : array();

            $batchNo = isset($input['BATCH_NO']) ? trim($input['BATCH_NO']) : '';
            $itemId  = isset($input['ITEM_ID'])  ? intval($input['ITEM_ID']) : 0;

            if (empty($batchNo)) {
                $response["MESSAGE"] = "BATCH_NO is required";
                echo json_encode($response);
                return;
            }

            $db     = new DbCompanyLoader($this->database);
            $vchTbl = tableName::T_INV_VOUCHER;        // INV_VOUCHER_ITEM
            $mstTbl = tableName::T_INV_VOUCHER_MASTER; // INV_VOUCHER_MASTER
            $invTbl = tableName::V_INVENTORY_MASTER;   // VIEW_INVENTORY_MASTER

            try {
                $batchSafe = addslashes($batchNo);
                $itemWhere = ($itemId > 0) ? " AND IVI.ITEM_ID = " . intval($itemId) : '';

                // ── Full transaction trail for this batch ──────────────
                $sql = "SELECT
                    IVI.ID              AS LINE_ID,
                    IVI.MASTER_ID,
                    VM.VCH_NO           AS VOUCHER_NO,
                    IVI.VCH_TYPE,
                    IVI.LONGDATE,
                    IVI.ITEM_ID,
                    IVI.ITEM_NAME,
                    IVI.ITEM_CODE,
                    IVI.BATCH_NO,
                    IVI.MNF_DATE,
                    IVI.EXP_DATE,
                    COALESCE(IVI.MRP, 0)                    AS MRP,
                    COALESCE(IVI.QNTY, 0)                   AS QNTY,
                    COALESCE(IVI.QNTY_UNBILLED, 0)              AS FREE_QNTY,
                    COALESCE(IVI.BILLED_AMOUNT_EXCL_TAX, 0) AS TAXABLE_VALUE,
                    COALESCE(IVI.TAX_AMOUNT, 0)             AS TAX_AMOUNT,
                    COALESCE(IVI.TOTAL_AMOUNT, 0)           AS TOTAL_AMOUNT,
                    IVI.LEDGER_ID,
                    VM.LEDGER_NAME,
                    COALESCE(VM.ORDER_NO, '')               AS ORDER_NO
                FROM $vchTbl IVI
                INNER JOIN $mstTbl VM ON VM.ID = IVI.MASTER_ID
                WHERE IVI.IS_ACTIVE = 1
                  AND IVI.BATCH_NO LIKE '%$batchSafe%'
                  $itemWhere
                ORDER BY IVI.LONGDATE ASC, IVI.VCH_TYPE ASC";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // ── Aggregate ──────────────────────────────────────────
                $purchasedQty = 0.0; $soldQty = 0.0;
                $purRetQty    = 0.0; $salRetQty = 0.0;
                $purchaseVal  = 0.0; $saleVal = 0.0;
                $itemSet      = array(); $partySet = array();
                $firstDate    = null; $lastDate = null;
                $expDate      = null; $mfgDate  = null; $mrp = 0.0;

                foreach ($rows as $r) {
                    $qty  = floatval(isset($r['QNTY']) ? $r['QNTY'] : 0);
                    $fqty = floatval(isset($r['FREE_QNTY']) ? $r['FREE_QNTY'] : 0);
                    $val  = floatval(isset($r['TOTAL_AMOUNT']) ? $r['TOTAL_AMOUNT'] : 0);
                    $vt   = strtoupper(trim(isset($r['VCH_TYPE']) ? $r['VCH_TYPE'] : ''));
                    $ld   = intval(isset($r['LONGDATE']) ? $r['LONGDATE'] : 0);

                    if (!empty($r['ITEM_ID']))   $itemSet[$r['ITEM_ID']]    = isset($r['ITEM_NAME']) ? $r['ITEM_NAME'] : '';
                    if (!empty($r['LEDGER_ID'])) $partySet[$r['LEDGER_ID']] = isset($r['LEDGER_NAME']) ? $r['LEDGER_NAME'] : '';

                    if ($ld > 0) {
                        if ($firstDate === null || $ld < $firstDate) $firstDate = $ld;
                        if ($lastDate  === null || $ld > $lastDate)  $lastDate  = $ld;
                    }
                    if (!$expDate && !empty($r['EXP_DATE'])) $expDate = intval($r['EXP_DATE']);
                    if (!$mfgDate && !empty($r['MNF_DATE'])) $mfgDate = intval($r['MNF_DATE']);
                    $tempMrp = isset($r['MRP']) ? floatval($r['MRP']) : 0;
                    if (!$mrp && $tempMrp > 0) $mrp = $tempMrp;

                    if ($vt === 'PURCHASE') {
                        $purchasedQty += $qty + $fqty;  $purchaseVal += $val;
                    } elseif ($vt === 'SALE') {
                        $soldQty += $qty + $fqty;        $saleVal += $val;
                    } elseif (strpos($vt, 'PURCHASE') !== false && strpos($vt, 'RETURN') !== false) {
                        $purRetQty += $qty + $fqty;
                    } elseif (strpos($vt, 'SALE') !== false && strpos($vt, 'RETURN') !== false) {
                        $salRetQty += $qty + $fqty;
                    }
                }

                // ── Closing stock for this batch ───────────────────────
                $closingStock = 0.0;
                $stockRow = $db->setQuery(
                    "SELECT COALESCE(SUM(CLOSING_STOCK), 0) AS CS
                     FROM $invTbl
                     WHERE IS_ACTIVE = 1 AND BATCH_NO LIKE '%$batchSafe%'"
                )->fetchRow();
                if ($stockRow) $closingStock = floatval($stockRow['CS']);

                // Expiry status
                $now = time(); $expStatus = 'NO_DATE'; $daysLeft = null;
                if ($expDate > 0) {
                    $daysLeft  = (int) round(($expDate - $now) / 86400);
                    $expStatus = $daysLeft < 0 ? 'EXPIRED' : ($daysLeft < 30 ? 'CRITICAL' : ($daysLeft < 90 ? 'NEAR' : 'GOOD'));
                }

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $rows;
                $response["SUMMARY"] = array(
                    "BATCH_NO"       => $batchNo,
                    "TOTAL_LINES"    => count($rows),
                    "UNIQUE_ITEMS"   => count($itemSet),
                    "UNIQUE_PARTIES" => count($partySet),
                    "ITEM_LIST"      => $itemSet,
                    "PURCHASED_QTY"  => round($purchasedQty, 2),
                    "SOLD_QTY"       => round($soldQty,      2),
                    "PUR_RETURN_QTY" => round($purRetQty,    2),
                    "SAL_RETURN_QTY" => round($salRetQty,    2),
                    "CLOSING_STOCK"  => round($closingStock,  2),
                    "PURCHASE_VALUE" => round($purchaseVal,  2),
                    "SALE_VALUE"     => round($saleVal,      2),
                    "MRP"            => round($mrp, 2),
                    "EXP_DATE"       => $expDate,
                    "MFG_DATE"       => $mfgDate,
                    "EXP_STATUS"     => $expStatus,
                    "DAYS_LEFT"      => $daysLeft,
                    "FIRST_TXN_DATE" => $firstDate,
                    "LAST_TXN_DATE"  => $lastDate,
                );

            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    /* ══════════════════════════════════════════════════════
       Item Profitability Report
       Aggregates sales for a given date range by ITEM_ID.
       Calculates avg selling price, reads unit cost from
       V_INVENTORY_MASTER, and computes gross profit & margin %.
    ══════════════════════════════════════════════════════ */
    public function item_profitability_report() {
        Session::apiHeader();
        $auth    = new OpenAuth();
        $isAuth  = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array("SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => array(), "SUMMARY" => array());

        if ($isAuth) {
            $input    = filter_input_array(INPUT_POST);
            $input    = $input ? $input : array();

            $dateFrom = isset($input['DATE_FROM']) ? trim($input['DATE_FROM']) : '';
            $dateTo   = isset($input['DATE_TO'])   ? trim($input['DATE_TO'])   : '';
            $category = isset($input['CATEGORY_NAME']) ? trim($input['CATEGORY_NAME']) : '';
            $brand    = isset($input['BRAND_NAME'])    ? trim($input['BRAND_NAME'])    : '';

            $db     = new DbCompanyLoader($this->database);
            $vchTbl = tableName::T_INV_VOUCHER;      // INV_VOUCHER_ITEM
            $invTbl = tableName::V_INVENTORY_MASTER; // VIEW_INVENTORY_MASTER

            try {
                // ── Build WHERE ────────────────────────────────────────
                $extraWhere = " AND IVI.VCH_TYPE = 'SALE'"; // Profitability usually based on sales

                if (!empty($dateFrom)) {
                    $extraWhere .= " AND IVI.LONGDATE >= " . intval(strtotime($dateFrom . ' 00:00:00'));
                }
                if (!empty($dateTo)) {
                    $extraWhere .= " AND IVI.LONGDATE <= " . intval(strtotime($dateTo . ' 23:59:59'));
                }
                if (!empty($category)) {
                    $extraWhere .= " AND IM.CATEGORY_NAME = '" . addslashes($category) . "'";
                }
                if (!empty($brand)) {
                    $extraWhere .= " AND IM.BRAND_NAME = '" . addslashes($brand) . "'";
                }

                // ── Main aggregation query ─────────────────────────────
                $sql = "SELECT
                    IVI.ITEM_ID,
                    IVI.ITEM_NAME,
                    IVI.ITEM_CODE,
                    IM.CATEGORY_NAME,
                    IM.BRAND_NAME,
                    IM.COST_WITHOUT_TAX_SU,
                    IM.PRICE_WITH_TAX_SU,
                    SUM(IVI.QNTY)                   AS TOTAL_QTY,
                    SUM(IVI.QNTY_UNBILLED)          AS TOTAL_FREE_QTY,
                    SUM(IVI.BILLED_AMOUNT_EXCL_TAX) AS TOTAL_TAXABLE_SALE,
                    SUM(IVI.TOTAL_AMOUNT)           AS TOTAL_SALE,
                    COUNT(DISTINCT IVI.MASTER_ID)   AS INVOICE_COUNT
                FROM $vchTbl IVI
                INNER JOIN $invTbl IM ON IM.ID = IVI.ITEM_ID
                WHERE IVI.IS_ACTIVE = 1
                  AND IVI.ITEM_ID > 0
                  $extraWhere
                GROUP BY IVI.ITEM_ID
                ORDER BY TOTAL_SALE DESC";

                $rows = $db->setQuery($sql)->fetchAll();
                if (!is_array($rows)) $rows = array();

                // ── Process Rows & Compute Margin ──────────────────────
                $grandQty      = 0.0;
                $grandSaleVal  = 0.0;
                $grandCostVal  = 0.0;
                $grandProfit   = 0.0;
                
                $enriched = array();
                foreach ($rows as $r) {
                    $qty      = floatval(isset($r['TOTAL_QTY']) ? $r['TOTAL_QTY'] : 0);
                    $freeQty  = floatval(isset($r['TOTAL_FREE_QTY']) ? $r['TOTAL_FREE_QTY'] : 0);
                    $totalQty = $qty + $freeQty;
                    $saleVal  = floatval(isset($r['TOTAL_SALE']) ? $r['TOTAL_SALE'] : 0);

                    // Average selling price per unit
                    $avgSalePrice = ($totalQty > 0) ? ($saleVal / $totalQty) : 0;

                    // Determine unit cost (prefer COST_WITHOUT_TAX_SU, fallback to PURCHASE_PRICE)
                    $cost1 = floatval(isset($r['COST_WITHOUT_TAX_SU']) ? $r['COST_WITHOUT_TAX_SU'] : 0);
                    $cost2 = floatval(isset($r['PRICE_WITH_TAX_SU'])      ? $r['PRICE_WITH_TAX_SU']      : 0);
                    $unitCost = ($cost1 > 0) ? $cost1 : $cost2;

                    // Total cost & profit for this item
                    $costVal = $totalQty * $unitCost;
                    $profit  = $saleVal - $costVal;
                    $margin  = ($saleVal > 0) ? ($profit / $saleVal) * 100 : 0;

                    $grandQty     += $totalQty;
                    $grandSaleVal += $saleVal;
                    $grandCostVal += $costVal;
                    $grandProfit  += $profit;

                    $r['TOTAL_QTY']      = round($totalQty, 2);
                    $r['TOTAL_SALE']     = round($saleVal, 2);
                    $r['UNIT_COST']      = round($unitCost, 2);
                    $r['TOTAL_COST']     = round($costVal, 2);
                    $r['GROSS_PROFIT']   = round($profit, 2);
                    $r['MARGIN_PCT']     = round($margin, 2);
                    $r['AVG_SALE_PRICE'] = round($avgSalePrice, 2);

                    $enriched[] = $r;
                }

                $grandMargin = ($grandSaleVal > 0) ? ($grandProfit / $grandSaleVal) * 100 : 0;

                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Data Fetched";
                $response["RS"]      = $enriched;
                $response["SUMMARY"] = array(
                    "TOTAL_ITEMS"  => count($enriched),
                    "GRAND_QTY"    => round($grandQty, 2),
                    "GRAND_SALE"   => round($grandSaleVal, 2),
                    "GRAND_COST"   => round($grandCostVal, 2),
                    "GRAND_PROFIT" => round($grandProfit, 2),
                    "GRAND_MARGIN" => round($grandMargin, 2)
                );

            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }
}
