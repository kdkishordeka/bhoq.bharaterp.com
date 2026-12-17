<?php

class budget extends Controller {

    private $database;
    private $userId = 1;

    public function save_budget_master() {

        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $db = new DbCompanySave($this->database);

            // Read Raw JSON
            $data = json_decode(file_get_contents('php://input'), true);

            if (!isset($data['NAME']) || empty($data['ITEMS'])) {
                echo json_encode(["SUCCESS" => 0, "MSG" => "Invalid Data"]);
                return;
            }

            $db = new DbCompanySave($this->database);

            $startStr = $data['FY_START'] . " 00:00:00";
            $endStr = $data['FY_END'] . " 23:59:59";
            // Use User Input or Default? Assuming User Input is Y-m-d
            $start = strtotime($startStr); // Seconds
            $end = strtotime($endStr); // Seconds

            $masterData = [
                "NAME" => $data['NAME'],
                "COST_CENTER_ID" => isset($data['COST_CENTER_ID']) ? $data['COST_CENTER_ID'] : 0,
                "FY_START_DATE" => $start,
                "FY_END_DATE" => $end,
                "STATUS" => 'ACTIVE',
                "LONGDATE" => time()
            ];

            $budgetId = 0;
            if (isset($data['ID']) && $data['ID'] > 0) {
                // Update
                $budgetId = $data['ID'];
                $db->set_table(tableName::BUDGET_MASTER)
                        ->set_columns($masterData)
                        ->update(["ID" => $budgetId]);

                // Clear old allocations
                $db->set_table(tableName::BUDGET_ALLOCATION)->delete(["BUDGET_ID" => $budgetId]);
            } else {
                // Insert
                $budgetId = $db->set_table(tableName::BUDGET_MASTER)
                        ->set_columns($masterData)
                        ->insert();
            }

            if ($budgetId > 0) {
                $items = $data['ITEMS'];
                foreach ($items as $it) {
                    // If Monthly Mode, insert 12 rows? Or 1 row per month?
                    // Logic:
                    // If Monthly: loop monthly array.
                    // If Yearly: insert 1 row.

                    if ($data['MODE'] == 'MONTHLY' && isset($it['MONTHLY'])) {
                        foreach ($it['MONTHLY'] as $idx => $amt) {
                            if ($amt > 0) {
                                // Calculate Period Value
                                // Start Month + idx
                                $mDate = strtotime("+$idx months", $start);
                                $periodVal = date('Y-m', $mDate);

                                $alloc = [
                                    "BUDGET_ID" => $budgetId,
                                    "LEDGER_ID" => $it['LEDGER_ID'],
                                    "COST_CENTER_ID" => $masterData['COST_CENTER_ID'], // Budget level CC? Or Row level? Create UI has Budget Level.
                                    // Actually create.php sends Budget Level CC. But data structure might imply per row?
                                    // Let's stick to Budget Level CC for now as per UI.
                                    "PERIOD_TYPE" => 'MONTHLY',
                                    "PERIOD_VALUE" => $periodVal,
                                    "AMOUNT" => $amt,
                                    "ACTION_ON_EXCEED" => $it['ACTION']
                                ];
                                $db->set_table(tableName::BUDGET_ALLOCATION)->set_columns($alloc)->insert();
                            }
                        }
                    } else {
                        // Yearly
                        $alloc = [
                            "BUDGET_ID" => $budgetId,
                            "LEDGER_ID" => $it['LEDGER_ID'],
                            "COST_CENTER_ID" => $masterData['COST_CENTER_ID'],
                            "PERIOD_TYPE" => 'YEARLY',
                            "PERIOD_VALUE" => date('Y', $start),
                            "AMOUNT" => $it['AMOUNT'], // Total
                            "ACTION_ON_EXCEED" => $it['ACTION']
                        ];
                        $db->set_table(tableName::BUDGET_ALLOCATION)->set_columns($alloc)->insert();
                    }
                }
                echo json_encode(["SUCCESS" => 1]);
            } else {
                echo json_encode(["SUCCESS" => 0, "MSG" => "Failed to Save"]);
            }
        }
    }

    public function get_ledgers_list() {

        error_reporting(E_ALL); // Report all errors, warnings, and notices
        ini_set('display_errors', '1'); // Display errors in the browser
        ini_set('display_startup_errors', '1'); // Display startup errors
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();



        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $q = filter_input(INPUT_POST, 'q');

            if (empty($q)) {
                echo json_encode(["results" => []]);
                return;
            }

            $rows = $db->select(["ID, LEDGER_NAME"], tableName::LEDGER_MASTER)->filter("LEDGER_NAME LIKE ? AND IS_ACTIVE = ?", ["%$q%", 1])->limit(50)->fetchAll();

            $out = [];
            foreach ($rows as $r) {
                $out[] = ["id" => $r['ID'], "text" => $r['LEDGER_NAME']];
            }

            echo json_encode(["results" => $out]);
        }
    }

    public function get_cost_centers_list() {

        error_reporting(E_ALL); // Report all errors, warnings, and notices
        ini_set('display_errors', '1'); // Display errors in the browser
        ini_set('display_startup_errors', '1'); // Display startup errors
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $q = filter_input(INPUT_POST, 'q');

            if (empty($q)) {
                echo json_encode(["results" => []]);
                return;
            }

            $rows = $db->select(["ID, NAME"], tableName::COST_CENTER_MASTER)->filter("NAME LIKE ? AND IS_ACTIVE = ?", ["%$q%", 1])->limit(50)->fetchAll();

            $out = [];
            foreach ($rows as $r) {
                $out[] = ["id" => $r['ID'], "text" => $r['NAME']];
            }

            echo json_encode(["results" => $out]);
        }
    }

    public function get_budget_details() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if ($auth->authCompany()) {
            $id = filter_input(INPUT_POST, 'ID', FILTER_SANITIZE_NUMBER_INT);
            if (!$id) {
                echo json_encode(["SUCCESS" => 0, "MSG" => "Invalid ID"]);
                return;
            }

            $db = new DbCompanyLoader($auth->getDatabase());

            // Master
            $master = $db->select(["*"], tableName::BUDGET_MASTER)
                            ->filter("ID=?", [$id])->fetchRow();

            if (!$master) {
                echo json_encode(["SUCCESS" => 0, "MSG" => "Budget not found"]);
                return;
            }

            // Allocations
            $items = $db->select(["*"], tableName::BUDGET_ALLOCATION)
                            ->filter("BUDGET_ID=?", [$id])->fetchAll();

            // Enrich Items with Ledger Name
            $enrichedItems = [];
            foreach ($items as $it) {
                $l = $db->select(["LEDGER_NAME"], tableName::LEDGER_MASTER)->filter("ID=?", [$it['LEDGER_ID']])->fetchRow();
                $it['LEDGER_NAME'] = $l ? $l['LEDGER_NAME'] : "Unknown";

                // Decode monthly data if monthly
                // DB has separate rows for monthly?
                // Save logic: If Monthly, inserts 12 rows per Ledger?
                // Or 1 row with PERIOD_VALUE?
                // Save Logic (Step 5015):
                // If MONTHLY: loop 12 months, insert 12 rows.
                // UI expects 1 Row per Ledger with "monthly" array.
                // We need to group by Ledger/CC
                $key = $it['LEDGER_ID'] . '_' . $it['COST_CENTER_ID'];

                if (!isset($enrichedItems[$key])) {
                    $enrichedItems[$key] = [
                        "LEDGER_ID" => $it['LEDGER_ID'],
                        "LEDGER_NAME" => $it['LEDGER_NAME'],
                        "COST_CENTER_ID" => $it['COST_CENTER_ID'],
                        "ACTION_ON_EXCEED" => $it['ACTION_ON_EXCEED'],
                        "AMOUNT" => 0, // Total
                        "MONTHLY" => array_fill(0, 12, 0) // Apr-Mar
                    ];
                }

                $enrichedItems[$key]['AMOUNT'] += floatval($it['AMOUNT']);

                if ($it['PERIOD_TYPE'] == 'MONTHLY') {
                    // PERIOD_VALUE is YYYY-MM
                    // Context FY Start is Apr.
                    // We need to map YYYY-MM to index 0-11.
                    // $master['FY_START_DATE'] is seconds.
                    $monthStr = $it['PERIOD_VALUE']; // 2026-04
                    if ($monthStr) {
                        // Simple way: Calculate diff in months from FY Start
                        $fyStart = date('Y-m-01', $master['FY_START_DATE']);
                        $d1 = new DateTime($fyStart);
                        $d2 = new DateTime($monthStr . "-01");
                        $interval = $d1->diff($d2);
                        $months = ($interval->y * 12) + $interval->m;
                        if ($d2 < $d1)
                            $months = -1; // Should not match

                        if ($months >= 0 && $months < 12) {
                            $enrichedItems[$key]['MONTHLY'][$months] = floatval($it['AMOUNT']);
                        }
                    }
                } else {
                    // Yearly - Amount is total
                    // Assuming UI Annual Mode
                }
            }

            echo json_encode([
                "SUCCESS" => 1,
                "data" => [
                    "ID" => $master['ID'],
                    "NAME" => $master['NAME'],
                    "COST_CENTER_ID" => isset($master['COST_CENTER_ID']) ? $master['COST_CENTER_ID'] : (count($items) > 0 ? $items[0]['COST_CENTER_ID'] : 0),
                    "FY_START" => date('Y-m-d', $master['FY_START_DATE'] > 20000000000 ? $master['FY_START_DATE'] / 1000 : $master['FY_START_DATE']),
                    "FY_END" => date('Y-m-d', $master['FY_END_DATE'] > 20000000000 ? $master['FY_END_DATE'] / 1000 : $master['FY_END_DATE']),
                    "MODE" => count($items) > 0 && $items[0]['PERIOD_TYPE'] == 'MONTHLY' ? 'MONTHLY' : 'YEARLY', // Infer mode
                    "ITEMS" => array_values($enrichedItems)
                ]
            ]);
        }
    }

    public function delete_budget() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if ($auth->authCompany()) {
            $id = filter_input(INPUT_POST, 'ID', FILTER_SANITIZE_NUMBER_INT);
            if (!$id) {
                echo json_encode(["SUCCESS" => 0]);
                return;
            }

            $db = new DbCompanySave($auth->getDatabase());

            // Delete Allocations
            $db->set_table(tableName::BUDGET_ALLOCATION)->delete(["BUDGET_ID" => $id]);

            // Delete Master
            $res = $db->set_table(tableName::BUDGET_MASTER)->delete(["ID" => $id]);

            echo json_encode(["SUCCESS" => $res ? 1 : 0]);
        }
    }

    public function get_budget_list() {
        Session::apiHeader();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            echo json_encode(["SUCCESS" => 0, "message" => "Unauthorized"]);
            return;
        }

        $db = new DbCompanyLoader($this->database);

        // Fetch budget masters
        $rows = $db->select(["*"], tableName::BUDGET_MASTER)
                ->order("ID", "DESC")
                ->fetchAll();

        $out = [];

        $totalAllocatedAll = 0;
        $totalSpentAll = 0;
        $activeCount = 0;

        foreach ($rows as $r) {

            /* -------------------------------
             * 1. TOTAL ALLOCATED
             * ------------------------------- */
            $sum = $db->select(["SUM(AMOUNT) AS T"], tableName::BUDGET_ALLOCATION)
                    ->filter("BUDGET_ID = ?", [$r['ID']])
                    ->fetchRow();

            $allocated = isset($sum['T']) ? (float) $sum['T'] : 0;

            /* -------------------------------
             * 2. TOTAL SPENT
             * ------------------------------- */
            $spent = 0;

            if ($allocated > 0) {

                // Get unique ledgers for this budget
                $ledgers = $db->select(["DISTINCT LEDGER_ID"], tableName::BUDGET_ALLOCATION)
                        ->filter("BUDGET_ID = ?", [$r['ID']])
                        ->fetchAll();

                if (!empty($ledgers)) {

                    $lids = array_column($ledgers, 'LEDGER_ID');
                    $ph = implode(',', array_fill(0, count($lids), '?'));

                    $params = array_merge(
                            $lids, [$r['FY_START_DATE'], $r['FY_END_DATE']]
                    );

                    $vRes = $db->select(
                                    ["SUM(DEBIT) - SUM(CREDIT) AS SPENT"], tableName::T_INV_VOUCHER
                            )
                            ->filter(
                                    "LEDGER_ID IN ($ph)
                             AND LONGDATE >= ?
                             AND LONGDATE <= ?
                             AND IS_ACTIVE = 1", $params
                            )
                            ->fetchRow();

                    $spent = isset($vRes['SPENT']) ? max(0, (float) $vRes['SPENT']) : 0;
                }
            }

            /* -------------------------------
             * 3. SUMMARY TOTALS (ACTIVE ONLY)
             * ------------------------------- */
            if ($r['STATUS'] === 'ACTIVE') {
                $totalAllocatedAll += $allocated;
                $totalSpentAll += $spent;
                $activeCount++;
            }

            /* -------------------------------
             * 4. OUTPUT ROW
             * ------------------------------- */
            $out[] = [
                "ID" => $r['ID'],
                "NAME" => $r['NAME'],
                "START" => $r['FY_START_DATE'] ? date('d-M-Y', $r['FY_START_DATE'] > 20000000000 ? $r['FY_START_DATE'] / 1000 : $r['FY_START_DATE']) : '',
                "END" => $r['FY_END_DATE'] ? date('d-M-Y', $r['FY_END_DATE'] > 20000000000 ? $r['FY_END_DATE'] / 1000 : $r['FY_END_DATE']) : '',
                "TOTAL" => number_format($allocated, 2),
                "SPENT" => number_format($spent, 2),
                "STATUS" => $r['STATUS']
            ];
        }

        /* -------------------------------
         * 5. FINAL RESPONSE
         * ------------------------------- */
        echo json_encode([
            "SUCCESS" => 1,
            "data" => $out,
            "summary" => [
                "count" => $activeCount,
                "allocated" => number_format($totalAllocatedAll, 2),
                "spent" => number_format($totalSpentAll, 2),
                "balance" => number_format($totalAllocatedAll - $totalSpentAll, 2)
            ]
        ]);
    }

    public function get_budget_variance() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if ($this->database) {
            $db = new DbCompanyLoader($this->database);
            $budgetId = filter_input(INPUT_POST, 'BUDGET_ID');

            if (!$budgetId) {
                echo json_encode(["SUCCESS" => 0, "MSG" => "Select Budget"]);
                return;
            }

            // Get Budget Info
            $budget = $db->select(["*"], tableName::BUDGET_MASTER)->filter(" ID=? ", [$budgetId])->fetchRow();
            if (!$budget) {
                echo json_encode(["SUCCESS" => 0]);
                return;
            }

            // Get Allocations with Ledger Name
            $allocations = $db->select(["BA.*", "LM.LEDGER_NAME", "CC.NAME as CC_NAME"], tableName::BUDGET_ALLOCATION . " BA")
                    ->leftJoin(tableName::LEDGER_MASTER . " LM", "BA.LEDGER_ID", "LM.ID")
                    ->leftJoin(tableName::COST_CENTER_MASTER . " CC", "BA.COST_CENTER_ID", "CC.ID") // If CC > 0
                    ->filter("BA.BUDGET_ID = ?", [$budgetId])
                    ->fetchAll();

            $out = [];
            $totalBudget = 0;
            $totalActual = 0;

            // Prepare Actuals Query
            // Optimized: Query allocations individually or group by ledger?
            // Since filtering by date range per ledger/cc is specific.

            foreach ($allocations as $a) {
                $limit = floatval($a['AMOUNT']);
                $lid = $a['LEDGER_ID'];
                $cid = $a['COST_CENTER_ID'];
                $res = [];
                // Get Actuals
                $sql = $db->select(["SUM(DEBIT) - SUM(CREDIT) as USED"], tableName::T_INV_VOUCHER)
                        ->filter(" LEDGER_ID = ? AND (LONGDATE >= ? AND LONGDATE <= ?) AND IS_ACTIVE = 1 ", [$lid, $budget['FY_START_DATE'], $budget['FY_END_DATE']])
                        ->fetchRow();

                if ($cid > 0) {
                    $sql = $db->select(["SUM(DEBIT) - SUM(CREDIT) as USED"], tableName::T_INV_VOUCHER)
                            ->filter(" LEDGER_ID = ? AND COST_CENTER_ID = ? AND (LONGDATE >= ? AND LONGDATE <= ?) AND IS_ACTIVE = 1 ", [$lid, $cid, $budget['FY_START_DATE'], $budget['FY_END_DATE']])
                            ->fetchRow();
                }

                $actual = isset($res['USED']) ? floatval($res['USED']) : 0;

                $variance = $actual - $limit;
                $pct = $limit > 0 ? ($actual / $limit) * 100 : 0;

                $status = $actual > $limit ? "OVER" : "UNDER";

                $totalBudget += $limit;
                $totalActual += $actual;

                $ledgerDisplay = $a['LEDGER_NAME'];
                if ($a['PERIOD_TYPE'] == 'MONTHLY') {
                    $ledgerDisplay .= " (" . date('M Y', strtotime($a['PERIOD_VALUE'] . '-01')) . ")";
                }

                $out[] = [
                    "LEDGER" => $ledgerDisplay,
                    "CC" => $cid > 0 ? $a['CC_NAME'] : "All",
                    "BUDGET" => $limit,
                    "ACTUAL" => $actual,
                    "VARIANCE" => $variance,
                    "PCT" => number_format($pct, 1),
                    "STATUS" => $status
                ];
            }

            echo json_encode([
                "SUCCESS" => 1,
                "rows" => $out,
                "summary" => [
                    "total_budget" => $totalBudget,
                    "total_actual" => $totalActual,
                    "net_variance" => $totalActual - $totalBudget
                ]
            ]);
        }
    }

    public function import_csv() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            if (!isset($_FILES['file']) || $_FILES['file']['error'] != 0) {
                echo json_encode(["SUCCESS" => 0, "MSG" => "No file uploaded"]);
                return;
            }

            $db = new DbCompanyLoader($this->database);
            $file = $_FILES['file']['tmp_name'];
            $handle = fopen($file, "r");

            $items = [];
            $notFound = [];
            $row = 0;

            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if ($row++ == 0)
                    continue; // Skip Header

                    
// CSV Format: Ledger Name, Amount, Action (Optional)
                $ledgerName = trim($data[0]);
                $amount = floatval($data[1]);
                $action = isset($data[2]) ? strtoupper(trim($data[2])) : 'WARN';
                if (!in_array($action, ['WARN', 'BLOCK']))
                    $action = 'WARN';

                if ($amount > 0 && !empty($ledgerName)) {
                    // Find Ledger ID (Using Exact or Like)
                    $l = $db->select(["ID", "LEDGER_NAME"], tableName::LEDGER_MASTER)
                            ->filter("LEDGER_NAME LIKE ? AND IS_ACTIVE=1", [$ledgerName])
                            ->fetchRow();

                    if (!$l) {
                        $notFound[] = $ledgerName;
                    } else {
                        // Check if monthly columns exist (col 3 onwards = Apr, May...)
                        $monthlyData = [];
                        if (count($data) >= 14) {
                            // Assuming Col 3=Apr, 4=May... 14=Mar
                            for ($i = 3; $i < 15; $i++) {
                                $monthlyData[] = floatval($data[$i]);
                            }
                        }

                        $items[] = [
                            "id" => $l['ID'],
                            "text" => $l['LEDGER_NAME'],
                            "amount" => $amount,
                            "action" => $action,
                            "monthly" => $monthlyData
                        ];
                    }
                }
            }
            fclose($handle);

            echo json_encode([
                "SUCCESS" => 1,
                "items" => $items,
                "not_found" => count($notFound) > 0 ? $notFound : false
            ]);
        }
    }

}
