<?php
class collections extends Controller {
    private $database = null;

    public function index() {}

    public function save_ptp() {
        Session::apiHeader();
        $auth = new OpenAuth(); 
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED"];

        if ($isAuth) {
            $lid = filter_input(INPUT_POST, 'LID');
            $date = filter_input(INPUT_POST, 'PTP_DATE'); // YYYY-MM-DD
            $note = filter_input(INPUT_POST, 'NOTE');
            
            if($lid && $date) {
                $db = new DbCompanyLoader($this->database);
                
                // Lazy Table Creation
                $sql = "CREATE TABLE IF NOT EXISTS COLLECTION_PTP (
                    ID INT AUTO_INCREMENT PRIMARY KEY,
                    LEDGER_ID INT,
                    PTP_DATE BIGINT,
                    NOTE TEXT,
                    STATUS VARCHAR(20) DEFAULT 'ACTIVE',
                    CREATED_BY INT,
                    CREATED_ON BIGINT,
                    IS_ACTIVE INT DEFAULT 1
                )";
                try {
                    $db->exec($sql);
                } catch(Exception $e) {}

                // Archive old active PTPs for this ledger
                $upd = "UPDATE COLLECTION_PTP SET STATUS = 'REPLACED' WHERE LEDGER_ID = ? AND STATUS = 'ACTIVE'";
                $stmt = $db->prepare($upd);
                $stmt->execute([$lid]);

                // Insert New
                $ts = strtotime($date . " 23:59:59"); // Set to end of day to avoid premature expiry
                
                $ins = "INSERT INTO COLLECTION_PTP (LEDGER_ID, PTP_DATE, NOTE, STATUS, CREATED_BY, CREATED_ON) VALUES (?, ?, ?, 'ACTIVE', ?, ?)";
                $stmt2 = $db->prepare($ins);
                $stmt2->execute([$lid, $ts, $note, Session::getAppUserId(), time()]);
                
                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Promise Recorded";
            }
        }
        echo json_encode($response);
    }

    public function get_priority_list() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            
            // 1. Fetch PTPs
            $ptpMap = [];
            try {
                // Check if table exists implicitly by selecting. 
                // If query fails, catch block handles it.
                $ptps = $db->select(["LEDGER_ID", "PTP_DATE", "NOTE"], "COLLECTION_PTP")
                    ->filter("IS_ACTIVE = 1 AND STATUS = 'ACTIVE'", [])
                    ->fetchAll();
                if($ptps) {
                    foreach($ptps as $p) $ptpMap[$p['LEDGER_ID']] = $p;
                }
            } catch(Exception $e) { }

            // 2. Fetch Bills
            $bills = $db->select([
                "LEDGER_ID_AC",
                "SUM(REF_BALANCE_TOTAL) as TOTAL_DUE",
                "MIN(LONGDATE) as OLDEST_DATE",
                "COUNT(ID) as BILL_COUNT"
            ], tableName::T_INV_VOUCHER)
            ->filter("REF_TYPE = 'New Ref' AND REF_BALANCE_TOTAL > 1 AND IS_ACTIVE = 1 GROUP BY LEDGER_ID_AC", [])
            ->fetchAll();
            
            $priorityList = [];
            
            if ($bills) {
                $lids = array_unique(array_column($bills, 'LEDGER_ID_AC'));
                
                if (!empty($lids)) {
                    $lDb = new DbCompanyLoader($this->database);
                    $ledgers = $lDb->select(["ID", "LEDGER_NAME", "PHONE_NO", "CITY"], tableName::V_LEDGER_LIST)
                        ->filter("ID IN (" . implode(',', $lids) . ")", [])
                        ->fetchAll();
                    
                    $lMap = [];
                    foreach($ledgers as $l) $lMap[$l['ID']] = $l;
                    
                    $now = time();
                    
                    foreach ($bills as $b) {
                        $lid = $b['LEDGER_ID_AC'];
                        if (!isset($lMap[$lid])) continue;
                        
                        // PTP Logic
                        $ptpInfo = null;
                        if(isset($ptpMap[$lid])) {
                            $ptp = $ptpMap[$lid];
                            $ptpDate = floatval($ptp['PTP_DATE']);
                            
                            if ($ptpDate > $now) {
                                continue; // Snooze (Hide)
                            }
                            
                            // It's Today or Broken
                            $ptpInfo = [
                                'DATE' => date('d M Y', $ptpDate),
                                'NOTE' => $ptp['NOTE'],
                                'BROKEN' => ($ptpDate < ($now - 86400)) // Broken if older than 24h ago
                            ];
                        }

                        $details = $lMap[$lid];
                        $totalDue = floatval($b['TOTAL_DUE']);
                        
                        $oldest = floatval($b['OLDEST_DATE']);
                        if ($oldest > 100000000000) $oldest /= 1000;
                        
                        $days = floor(($now - $oldest) / 86400);
                        
                        $riskScore = $totalDue * (1 + ($days / 30));
                        
                        // Boost Risk if PTP Broken
                        if ($ptpInfo && $ptpInfo['BROKEN']) {
                            $riskScore *= 2; 
                        }

                        $status = 'Normal';
                        $statusClass = 'bg-success';
                        
                        if ($days > 90) { $status = 'Critical'; $statusClass = 'bg-danger'; }
                        elseif ($days > 60) { $status = 'Overdue'; $statusClass = 'bg-warning'; }
                        elseif ($days > 30) { $status = 'Late'; $statusClass = 'bg-info'; }
                        
                        if ($ptpInfo) {
                             $status = $ptpInfo['BROKEN'] ? 'Promise Broken' : 'Promise Due';
                             $statusClass = $ptpInfo['BROKEN'] ? 'bg-dark' : 'bg-primary';
                        }
                        
                        $priorityList[] = [
                            'LID' => $lid,
                            'NAME' => $details['LEDGER_NAME'],
                            'PHONE' => $details['PHONE_NO'],
                            'CITY' => $details['CITY'],
                            'TOTAL_DUE' => $totalDue,
                            'BILL_COUNT' => $b['BILL_COUNT'],
                            'OLDEST_DAYS' => max(0, $days),
                            'STATUS' => $status,
                            'STATUS_CLASS' => $statusClass,
                            'RISK_SCORE' => $riskScore,
                            'PTP' => $ptpInfo
                        ];
                    }
                    
                    usort($priorityList, function($a, $b) {
                        return $b['RISK_SCORE'] - $a['RISK_SCORE'];
                    });
                }
            }
            
            $response["SUCCESS"] = 1;
            $response["RS"] = array_slice($priorityList, 0, 100);
            $response["MESSAGE"] = "Data Fetched";
        } else {
             $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }
}
