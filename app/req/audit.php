<?php

class audit extends Controller {

    private $database = null;

    public function index() {
        
    }

    public function run_full_audit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $issues = [];
            $score = 100;

            // 1. Check Duplicates
            // Groupping by Type, Ledger, Amount, and Date (Day)
            // FROM_UNIXTIME(LONGDATE) converts seconds to Date.
            $dupes = $db->select([
                        "VCH_TYPE",
                        "LEDGER_ID",
                        "TOTAL_AMOUNT",
                        "DATE_FORMAT(FROM_UNIXTIME(LONGDATE), '%Y-%m-%d') as DATE_STR",
                        "COUNT(ID) as CNT",
                        "GROUP_CONCAT(ID) as IDS"
                    ], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("IS_ACTIVE = 1 GROUP BY VCH_TYPE, LEDGER_ID, TOTAL_AMOUNT, DATE_STR HAVING CNT > 1", [])
                    ->fetchAll();

            if ($dupes) {
                foreach ($dupes as $d) {
                    $lName = $this->getLedgerName($d['LEDGER_ID']);
                    $issues[] = [
                        'TYPE' => 'DUPLICATE',
                        'SEVERITY' => 'HIGH',
                        'ICON' => 'copy',
                        'COLOR' => 'danger',
                        'MSG' => "Possible Duplicate {$d['VCH_TYPE']} of ₹{$d['TOTAL_AMOUNT']} for {$lName} on {$d['DATE_STR']}",
                        'IDS' => $d['IDS']
                    ];
                    $score -= 10;
                }
            }

            // 2. High Value Cash Transactions (Income Tax Warning)
            // Section 40A(3) - Cash Expense > 10,000 disallowance. 
            // Section 269ST - Cash Receipt > 200,000 penalty. 
            // We'll warn at 10,000 for safety.
            $cashTxns = $db->select(["ID", "VCH_TYPE", "VCH_NO", "RECEIPT_TO_CASH"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("IS_ACTIVE = 1 AND RECEIPT_TO_CASH > 10000", [])
                    ->fetchAll();

            if ($cashTxns) {
                foreach ($cashTxns as $c) {
                    $issues[] = [
                        'TYPE' => 'COMPLIANCE',
                        'SEVERITY' => 'MEDIUM',
                        'ICON' => 'alert-triangle',
                        'COLOR' => 'warning',
                        'MSG' => "Cash Transaction Exceeds ₹10,000 Limit (₹{$c['RECEIPT_TO_CASH']}) in {$c['VCH_NO']}",
                        'IDS' => $c['ID']
                    ];
                    $score -= 5;
                }
            }

            // 3. Loss Making Sales (Profit < 0)
            $losses = $db->select(["ID", "VCH_NO", "SUM_PROFIT_AMOUNT", "GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 AND SUM_PROFIT_AMOUNT < 0", [])
                    ->fetchAll();

            if ($losses) {
                foreach ($losses as $l) {
                    $lossAmt = abs($l['SUM_PROFIT_AMOUNT']);
                    // Ignore tiny losses (rounding)
                    if ($lossAmt > 1) {
                        $issues[] = [
                            'TYPE' => 'PROFITABILITY',
                            'SEVERITY' => 'MEDIUM',
                            'ICON' => 'trending-down',
                             'COLOR' => 'warning',
                            'MSG' => "Loss Making Sale in {$l['VCH_NO']} (Loss: ₹{$lossAmt})",
                            'IDS' => $l['ID']
                        ];
                        $score -= 2;
                    }
                }
            }

            // 4. Mismatched Dates (Future Dated?)
            $future = $db->select(["ID", "VCH_NO", "LONGDATE"], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("IS_ACTIVE = 1 AND LONGDATE > ?", [time() + 86400]) // More than 24 hours in future
                    ->fetchAll();

            if ($future) {
                foreach ($future as $f) {
                    $issues[] = [
                        'TYPE' => 'DATA_INTEGRITY',
                        'SEVERITY' => 'LOW',
                        'ICON' => 'calendar',
                        'COLOR' => 'info',
                        'MSG' => "Future Dated Voucher found: {$f['VCH_NO']}",
                        'IDS' => $f['ID']
                    ];
                }
            }
            
            // 5. Missing GSTIN on B2B Sales (> 50k)
             $bigSales = $db->select(["ID", "VCH_NO", "LEDGER_ID", "GRAND_TOTAL"], tableName::T_INV_VOUCHER_MASTER)
                ->filter("VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 AND GRAND_TOTAL > 50000", [])
                ->fetchAll();
            
            if ($bigSales) {
                $lids = array_unique(array_column($bigSales, 'LEDGER_ID'));
                if($lids) {
                    $lDb = new DbCompanyLoader($this->database);
                    $ledgers = $lDb->select(["ID", "GSTN"], tableName::V_LEDGER_LIST)
                        ->filter("ID IN (" . implode(',', $lids) . ")", [])
                        ->fetchAll();
                    $gstMap = [];
                    foreach($ledgers as $lg) $gstMap[$lg['ID']] = $lg['GSTN'];
                    
                    foreach($bigSales as $s) {
                        $gst = isset($gstMap[$s['LEDGER_ID']]) ? $gstMap[$s['LEDGER_ID']] : '';
                        if (empty($gst) || strlen($gst) < 5) {
                             $issues[] = [
                                'TYPE' => 'COMPLIANCE',
                                'SEVERITY' => 'HIGH',
                                'ICON' => 'file-alert',
                                'COLOR' => 'danger',
                                'MSG' => "High Value Sale (₹{$s['GRAND_TOTAL']}) to Unregistered Party (No GSTIN) in {$s['VCH_NO']}",
                                'IDS' => $s['ID']
                            ];
                            $score -= 5;
                        }
                    }
                }
            }

            // 6. Missing HSN Codes
            $noHsn = $db->select(["ID", "ITEM_NAME"], tableName::T_INVENTORY_MASTER)
                ->filter("IS_ACTIVE = 1 AND (HSN_CODE IS NULL OR HSN_CODE = '')", [])
                ->fetchAll();
            
            if ($noHsn) {
                foreach ($noHsn as $item) {
                    $issues[] = [
                        'TYPE' => 'MASTER_DATA',
                        'SEVERITY' => 'MEDIUM',
                        'ICON' => 'tag',
                        'COLOR' => 'warning',
                        'MSG' => "Item Missing HSN Code: {$item['ITEM_NAME']}",
                        'IDS' => $item['ID']
                    ];
                    $score -= 1;
                }
            }

            // 7. GST State Mismatch
            $sales = $db->select(["ID", "VCH_NO", "LEDGER_ID", "TAX_NAME"], tableName::T_INV_VOUCHER_MASTER)
                ->filter("VCH_TYPE = 'SALE' AND IS_ACTIVE = 1", [])
                ->fetchAll();
            
            if ($sales) {
                $sellerState = system_settings::getSetting(system_settings::STATE_CODE);
                $lids = array_unique(array_column($sales, 'LEDGER_ID'));
                
                if($lids) {
                    $lDb = new DbCompanyLoader($this->database);
                    $ledgers = $lDb->select(["ID", "STATE_CODE"], tableName::V_LEDGER_LIST)
                        ->filter("ID IN (" . implode(',', $lids) . ")", [])
                        ->fetchAll();
                    $stateMap = [];
                    foreach($ledgers as $l) $stateMap[$l['ID']] = $l['STATE_CODE'];
                    
                    foreach ($sales as $s) {
                        $buyerState = isset($stateMap[$s['LEDGER_ID']]) ? $stateMap[$s['LEDGER_ID']] : '';
                        $taxName = strtoupper($s['TAX_NAME']);
                        
                        // Validate State Codes exist (Length 2)
                        if (strlen($buyerState) == 2 && strlen($sellerState) == 2) {
                            $isInterState = ($buyerState !== $sellerState);
                            
                            if ($isInterState && $taxName !== 'IGST') {
                                $issues[] = [
                                    'TYPE' => 'COMPLIANCE',
                                    'SEVERITY' => 'HIGH',
                                    'ICON' => 'map-pin',
                                    'COLOR' => 'danger',
                                    'MSG' => "Tax Mismatch: Inter-state sale charged as {$taxName} (Should be IGST) in {$s['VCH_NO']}",
                                    'IDS' => $s['ID']
                                ];
                                $score -= 5;
                            } elseif (!$isInterState && $taxName === 'IGST') {
                                 $issues[] = [
                                    'TYPE' => 'COMPLIANCE',
                                    'SEVERITY' => 'HIGH',
                                    'ICON' => 'map-pin',
                                    'COLOR' => 'danger',
                                    'MSG' => "Tax Mismatch: Local sale charged as IGST (Should be GST) in {$s['VCH_NO']}",
                                    'IDS' => $s['ID']
                                ];
                                $score -= 5;
                            }
                        }
                    }
                }
            }



            // 8. Negative Cash Balance
            $cashLedger = $db->select(["ID", "OPENING_BALANCE"], tableName::V_LEDGER_LIST)
                ->filter("LEDGER_NAME = 'Cash'", [])
                ->fetchRow();
            
            if ($cashLedger) {
                $cashId = $cashLedger['ID'];
                $balance = floatval($cashLedger['OPENING_BALANCE']); 
                
                $txns = $db->select(["DEBIT", "CREDIT", "LONGDATE", "ID"], tableName::T_INV_VOUCHER)
                    ->filter("LEDGER_ID_AC = ? AND IS_ACTIVE = 1 ORDER BY LONGDATE ASC, ID ASC", [$cashId])
                    ->fetchAll();
                    
                $negativeDates = [];
                if ($txns) {
                     foreach ($txns as $t) {
                        $dr = floatval($t['DEBIT']);
                        $cr = floatval($t['CREDIT']);
                        $balance += ($dr - $cr); 
                        
                        // Alert if balance drops significantly below zero
                        if ($balance < -10) { 
                             $date = date('Y-m-d', $t['LONGDATE']);
                             if (!isset($negativeDates[$date])) {
                                 $negativeDates[$date] = $balance;
                             } else {
                                 $negativeDates[$date] = min($negativeDates[$date], $balance);
                             }
                        }
                    }
                }

                $count = 0;
                foreach ($negativeDates as $d => $bal) {
                    if ($count++ >= 3) break; 
                    $issues[] = [
                        'TYPE' => 'FINANCIAL_RISK',
                        'SEVERITY' => 'HIGH',
                        'ICON' => 'dollar-sign',
                        'COLOR' => 'danger',
                        'MSG' => "Negative Cash Balance on {$d} (Down to ₹{$bal}). Indicates missing receipts.",
                        'IDS' => $cashId 
                    ];
                    $score -= 10;
                }
            }


            }

            // 9. Expense Anomaly Detection (Spends > 50% of 3-month average)
            $expLedgers = $db->select(["ID", "LEDGER_NAME"], tableName::V_LEDGER_LIST)
                ->filter("(PARENT_GROUP_NAME LIKE '%Expense%' OR LEDGER_NAME LIKE '%Expense%') AND IS_ACTIVE=1", [])
                ->fetchAll();
            
            if ($expLedgers) {
                 $expMap = [];
                 foreach($expLedgers as $el) $expMap[$el['ID']] = $el['LEDGER_NAME'];
                 
                 if (!empty($expMap)) {
                     $ids = implode(',', array_keys($expMap));
                     
                     // 3 Months History
                     $start = strtotime("first day of -3 months");
                     
                     $spends = $db->select([
                         "LEDGER_ID_AC",
                         "DATE_FORMAT(FROM_UNIXTIME(LONGDATE), '%Y-%m') as YM",
                         "SUM(DEBIT) as TOTAL"
                     ], tableName::T_INV_VOUCHER)
                     ->filter("LEDGER_ID_AC IN ($ids) AND LONGDATE >= ? GROUP BY LEDGER_ID_AC, YM", [$start])
                     ->fetchAll();
                     
                     $ledgerData = [];
                     $currentMonth = date('Y-m');
                     
                     if ($spends) {
                         foreach ($spends as $s) {
                             $lid = $s['LEDGER_ID_AC'];
                             $ym = $s['YM'];
                             $amt = floatval($s['TOTAL']);
                             
                             if (!isset($ledgerData[$lid])) $ledgerData[$lid] = ['current' => 0, 'history' => []];
                             
                             if ($ym === $currentMonth) {
                                 $ledgerData[$lid]['current'] += $amt;
                             } else {
                                 $ledgerData[$lid]['history'][] = $amt;
                             }
                         }
                         
                         foreach ($ledgerData as $lid => $d) {
                             // Only analyze if current spend is significant (> 1000)
                             if ($d['current'] > 1000 && !empty($d['history'])) { 
                                 $avg = array_sum($d['history']) / count($d['history']);
                                 
                                 // Check for 50% Spike
                                 if ($avg > 0) {
                                     $ratio = $d['current'] / $avg;
                                     if ($ratio > 1.5) { 
                                         $percent = round(($ratio - 1) * 100);
                                         $lName = isset($expMap[$lid]) ? $expMap[$lid] : 'Unknown';
                                         $issues[] = [
                                             'TYPE' => 'ANOMALY',
                                             'SEVERITY' => 'MEDIUM',
                                             'ICON' => 'activity',
                                             'COLOR' => 'warning',
                                             'MSG' => "Expense Spike: {$lName} is {$percent}% higher this month (₹{$d['current']}) vs avg (₹" . round($avg) . ")",
                                             'IDS' => $lid
                                         ];
                                         $score -= 2;
                                     }
                                 }
                             }
                         }
                     }
                 }


            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "Audit Completed";
            $response["RS"] = ["ISSUES" => $issues, "SCORE" => max(0, $score)];
         
        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function get_trail_logs() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if ($isAuth) {
            $jsonData = file_get_contents("php://input");
            $input = json_decode($jsonData, true);

            $start = isset($input['start']) ? strtotime($input['start'] . ' 00:00:00') : strtotime('today midnight');
            $end = isset($input['end']) ? strtotime($input['end'] . ' 23:59:59') : strtotime('tomorrow midnight') - 1;
            $action = isset($input['action']) ? $input['action'] : '';
            $table = isset($input['table']) ? $input['table'] : '';
            
            $db = new DbCompanyLoader($this->database);
            
            // Build Query
            $sql = "SELECT AT.*, U.NAME as USER_NAME 
                    FROM AUDIT_TRAIL AT 
                    LEFT JOIN USERS U ON AT.USER_ID = U.ID 
                    WHERE AT.CREATE_ON BETWEEN ? AND ?";
            
            $params = [$start, $end];
            
            if (!empty($action)) {
                $sql .= " AND AT.ACTION = ?";
                $params[] = $action;
            }

            if (!empty($table)) {
                $sql .= " AND AT.TABLE_NAME LIKE ?";
                $params[] = "%$table%";
            }
            
            $sql .= " ORDER BY AT.ID DESC LIMIT 100"; // Limit to 100 for performance

            try {
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $response["SUCCESS"] = 1;
                $response["MESSAGE"] = "Logs Fetched";
                $response["RS"] = $logs;
                
            } catch (Exception $e) {
                $response["MESSAGE"] = $e->getMessage();
            }

        } else {
            $response["MESSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    private function getLedgerName($id) {
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(["LEDGER_NAME"], tableName::V_LEDGER_LIST)->filter("ID=?", [$id])->fetchRow();
        return $row ? $row['LEDGER_NAME'] : "Unknown";
    }

}
