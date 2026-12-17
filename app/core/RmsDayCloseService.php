<?php

/**
 * Controlled RMS day-close snapshot service.
 */
class RmsDayCloseService {

    public static function snapshot($database, $closeDate) {
        $date = self::validDate($closeDate);
        $from = strtotime($date . " 00:00:00");
        $to = strtotime($date . " 23:59:59");
        $db = new DbCompanyLoader($database);

        $sales = $db->select(array(
                    "COUNT(ID) AS INVOICE_COUNT",
                    "COALESCE(SUM(GRAND_TOTAL), 0) AS SALE_TOTAL",
                    "COALESCE(SUM(RECEIPT_TO_CASH), 0) AS CASH_TOTAL",
                    "COALESCE(SUM(RECEIPT_TO_BANK), 0) AS BANK_TOTAL",
                    "COALESCE(SUM(RECEIPT_TO_GIFT_CARD), 0) AS GIFT_CARD_TOTAL",
                    "COALESCE(SUM(RECEIPT_TOTAL), 0) AS RECEIPT_TOTAL",
                    "COALESCE(SUM(OUTSTANDING_BALANCE), 0) AS OUTSTANDING_TOTAL",
                    "COALESCE(SUM(CASH_DISC_AMOUNT), 0) AS DISCOUNT_TOTAL",
                    "COALESCE(SUM(TAX_AMOUNT), 0) AS TAX_TOTAL",
                    "COALESCE(SUM(TIP_AMOUNT), 0) AS TIP_TOTAL",
                    "COALESCE(SUM(CASE WHEN TIP_PAYMENT_MODE = 'CASH' THEN TIP_AMOUNT ELSE 0 END), 0) AS CASH_TIP_TOTAL",
                    "COALESCE(SUM(SERVICE_CHARGE_AMOUNT), 0) AS SERVICE_CHARGE_TOTAL"
                        ), tableName::T_INV_VOUCHER_MASTER)
                ->filter(
                        "(VCH_GROUP = ? OR VCH_GROUP = ?) AND IS_ACTIVE = 1 AND (VCH_STATUS IS NULL OR (VCH_STATUS <> ? AND VCH_STATUS <> ? AND VCH_STATUS <> ?)) AND LONGDATE BETWEEN ? AND ?", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, "CANCELLED", "VOID", "REFUNDED", $from, $to)
                )
                ->fetchRow();
        $sales = $sales ? $sales : array();

        $openOrders = $db->select(array("COUNT(ID) AS TOTAL"), tableName::INV_VOUCHER_MASTER_ORDER)
                ->filter(
                        "(VCH_TYPE = ? OR VCH_TYPE = ?) AND VCH_STATUS = ? AND IS_ACTIVE = 1 AND ITEM_COUNT > 0", array("KOT", "SALE", "UNBILLED")
                )
                ->fetchRow();
        $openOrderCount = intval(isset($openOrders["TOTAL"]) ? $openOrders["TOTAL"] : 0);

        $openTables = $db->select(array("COUNT(ID) AS TOTAL"), tableName::TABLES)
                ->filter(
                        "IS_ACTIVE = 1 AND STATUS IN ('OCCUPIED', 'BILL_PRESENTED', 'CHECK_PRESENTED', 'CLEANING')"
                )
                ->fetchRow();
        $openTableCount = intval(isset($openTables["TOTAL"]) ? $openTables["TOTAL"] : 0);

        $voided = $db->select(array(
                    "COUNT(ID) AS VOID_BILL_COUNT",
                    "COALESCE(SUM(GRAND_TOTAL), 0) AS VOID_BILL_TOTAL"
                        ), tableName::T_INV_VOUCHER_MASTER)
                ->filter(
                        "(VCH_GROUP = ? OR VCH_GROUP = ?) AND CANCELLED_ON BETWEEN ? AND ? AND (VCH_STATUS = ? OR VCH_STATUS = ? OR IS_ACTIVE = 0)", array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, $from, $to, "VOID", "CANCELLED")
                )
                ->fetchRow();
        $voided = $voided ? $voided : array();

        $refundModeTotals = array();
        $refundLedgerCount = 0;
        $refundLedgerTotal = 0.0;
        $refundCount = 0;
        $refundTotal = 0.0;
        $refundedMasters = $db->select(array("ID", "RETURN_VCH_AMOUNT"), tableName::T_INV_VOUCHER_MASTER)
                ->filter(
                        "(VCH_GROUP = ? OR VCH_GROUP = ?) AND VCH_STATUS IN (?, ?) AND RETURN_ADJUSTED_ON BETWEEN ? AND ?",
                        array(voucherGroup::SALE, voucherGroup::COUNTER_SALE, "REFUNDED", "PARTIALLY_REFUNDED", $from, $to)
                )
                ->fetchAll();
        $refundedMasters = is_array($refundedMasters) ? $refundedMasters : array();
        $masterIds = array();
        foreach ($refundedMasters as $refundedMaster) {
            $masterIds[] = intval($refundedMaster["ID"]);
        }
        $ledgerByInvoice = array();
        if ((new TableMigrator($database))->tableExists(tableName::RMS_REFUNDS) && !empty($masterIds)) {
            $masterPlaceholders = implode(",", array_fill(0, count($masterIds), "?"));
            $refundRows = $db->select(array("INVOICE_ID", "REFUND_MODE", "REFUND_AMOUNT", "REFUNDED_ON"), tableName::RMS_REFUNDS)
                    ->filter("INVOICE_ID IN (" . $masterPlaceholders . ") AND STATUS = ? AND IS_ACTIVE = 1", array_merge($masterIds, array("COMPLETED")))
                    ->fetchAll();
            foreach (is_array($refundRows) ? $refundRows : array() as $refundRow) {
                $refundInvoiceId = intval(isset($refundRow["INVOICE_ID"]) ? $refundRow["INVOICE_ID"] : 0);
                if (!isset($ledgerByInvoice[$refundInvoiceId])) {
                    $ledgerByInvoice[$refundInvoiceId] = array();
                }
                $ledgerByInvoice[$refundInvoiceId][] = $refundRow;
            }
        }
        foreach ($refundedMasters as $refundedMaster) {
            $refundInvoiceId = intval($refundedMaster["ID"]);
            if (isset($ledgerByInvoice[$refundInvoiceId])) {
                foreach ($ledgerByInvoice[$refundInvoiceId] as $refundRow) {
                    $refundedOn = intval(isset($refundRow["REFUNDED_ON"]) ? $refundRow["REFUNDED_ON"] : 0);
                    if ($refundedOn < $from || $refundedOn > $to) {
                        continue;
                    }
                    $mode = strtoupper(trim(isset($refundRow["REFUND_MODE"]) ? $refundRow["REFUND_MODE"] : "OTHER"));
                    $mode = $mode !== "" ? $mode : "OTHER";
                    $amount = round(max(0, floatval(isset($refundRow["REFUND_AMOUNT"]) ? $refundRow["REFUND_AMOUNT"] : 0)), 2);
                    if (!isset($refundModeTotals[$mode])) {
                        $refundModeTotals[$mode] = 0.0;
                    }
                    $refundModeTotals[$mode] += $amount;
                    $refundLedgerCount++;
                    $refundLedgerTotal += $amount;
                    $refundCount++;
                    $refundTotal += $amount;
                }
                continue;
            }
            $refundCount++;
            $refundTotal += round(max(0, floatval(isset($refundedMaster["RETURN_VCH_AMOUNT"]) ? $refundedMaster["RETURN_VCH_AMOUNT"] : 0)), 2);
        }
        foreach ($refundModeTotals as $mode => $amount) {
            $refundModeTotals[$mode] = round($amount, 2);
        }
        $refundCashTotal = isset($refundModeTotals["CASH"]) ? floatval($refundModeTotals["CASH"]) : 0.0;

        $expenseTotal = 0.0;
        $cashExpenseTotal = 0.0;
        if ((new TableMigrator($database))->tableExists(tableName::RMS_EXPENSES)) {
            $expenses = $db->select(array("PAYMENT_MODE", "AMOUNT"), tableName::RMS_EXPENSES)
                    ->filter("IS_ACTIVE = 1 AND EXPENSE_DATE BETWEEN ? AND ?", array($from, $to))
                    ->fetchAll();
            foreach (is_array($expenses) ? $expenses : array() as $expense) {
                $amount = floatval(isset($expense["AMOUNT"]) ? $expense["AMOUNT"] : 0);
                $expenseTotal += $amount;
                if (strtoupper(trim(isset($expense["PAYMENT_MODE"]) ? $expense["PAYMENT_MODE"] : "")) === "CASH") {
                    $cashExpenseTotal += $amount;
                }
            }
        }

        $summary = array(
            "INVOICE_COUNT" => intval(isset($sales["INVOICE_COUNT"]) ? $sales["INVOICE_COUNT"] : 0),
            "SALE_TOTAL" => round(floatval(isset($sales["SALE_TOTAL"]) ? $sales["SALE_TOTAL"] : 0), 2),
            "CASH_TOTAL" => round(floatval(isset($sales["CASH_TOTAL"]) ? $sales["CASH_TOTAL"] : 0), 2),
            "BANK_TOTAL" => round(floatval(isset($sales["BANK_TOTAL"]) ? $sales["BANK_TOTAL"] : 0), 2),
            "GIFT_CARD_TOTAL" => round(floatval(isset($sales["GIFT_CARD_TOTAL"]) ? $sales["GIFT_CARD_TOTAL"] : 0), 2),
            "RECEIPT_TOTAL" => round(floatval(isset($sales["RECEIPT_TOTAL"]) ? $sales["RECEIPT_TOTAL"] : 0), 2),
            "OUTSTANDING_TOTAL" => round(floatval(isset($sales["OUTSTANDING_TOTAL"]) ? $sales["OUTSTANDING_TOTAL"] : 0), 2),
            "DISCOUNT_TOTAL" => round(floatval(isset($sales["DISCOUNT_TOTAL"]) ? $sales["DISCOUNT_TOTAL"] : 0), 2),
            "TAX_TOTAL" => round(floatval(isset($sales["TAX_TOTAL"]) ? $sales["TAX_TOTAL"] : 0), 2),
            "TIP_TOTAL" => round(floatval(isset($sales["TIP_TOTAL"]) ? $sales["TIP_TOTAL"] : 0), 2),
            "CASH_TIP_TOTAL" => round(floatval(isset($sales["CASH_TIP_TOTAL"]) ? $sales["CASH_TIP_TOTAL"] : 0), 2),
            "SERVICE_CHARGE_TOTAL" => round(floatval(isset($sales["SERVICE_CHARGE_TOTAL"]) ? $sales["SERVICE_CHARGE_TOTAL"] : 0), 2),
            "EXPENSE_TOTAL" => round($expenseTotal, 2),
            "CASH_EXPENSE_TOTAL" => round($cashExpenseTotal, 2),
            "REFUND_COUNT" => $refundCount,
            "REFUND_TOTAL" => round($refundTotal, 2),
            "REFUND_LEDGER_COUNT" => $refundLedgerCount,
            "REFUND_LEDGER_TOTAL" => round($refundLedgerTotal, 2),
            "REFUND_MODE_TOTALS" => $refundModeTotals,
            "REFUND_CASH_TOTAL" => round($refundCashTotal, 2),
            "NET_CASH_TOTAL" => round(
                    floatval(isset($sales["CASH_TOTAL"]) ? $sales["CASH_TOTAL"] : 0) + floatval(isset($sales["CASH_TIP_TOTAL"]) ? $sales["CASH_TIP_TOTAL"] : 0) - $refundCashTotal - $cashExpenseTotal, 2
            ),
            "NET_COLLECTION_AFTER_EXPENSE" => round(
                    floatval(isset($sales["RECEIPT_TOTAL"]) ? $sales["RECEIPT_TOTAL"] : 0) + floatval(isset($sales["TIP_TOTAL"]) ? $sales["TIP_TOTAL"] : 0) - $refundTotal - $expenseTotal, 2
            ),
            "VOID_BILL_COUNT" => intval(isset($voided["VOID_BILL_COUNT"]) ? $voided["VOID_BILL_COUNT"] : 0),
            "VOID_BILL_TOTAL" => round(floatval(isset($voided["VOID_BILL_TOTAL"]) ? $voided["VOID_BILL_TOTAL"] : 0), 2),
            "OPEN_ORDER_COUNT" => $openOrderCount,
            "OPEN_TABLE_COUNT" => $openTableCount
        );

        $warnings = array();
        if ($openOrderCount > 0) {
            $warnings[] = $openOrderCount . " unbilled KOT/order records remain open";
        }
        if ($openTableCount > 0) {
            $warnings[] = $openTableCount . " tables remain occupied, bill-presented, cleaning, or in check-presented state";
        }
        if ($summary["OUTSTANDING_TOTAL"] > 0) {
            $warnings[] = "Outstanding balance " . $summary["OUTSTANDING_TOTAL"];
        }
        $summary["WARNINGS"] = $warnings;
        return array(
            "CLOSE_DATE" => $date,
            "FROM" => $from,
            "TO" => $to,
            "SUMMARY" => $summary,
            "WARNINGS" => $warnings
        );
    }

    public static function close($database, $closeDate, $actorId, $allowWarnings = false, $reason = "") {
        $snapshot = self::snapshot($database, $closeDate);
        if (!$allowWarnings && count($snapshot["WARNINGS"]) > 0) {
            return array(
                "SUCCESS" => 0,
                "MESSAGE" => "OPEN_OPERATIONS_REMAIN",
                "SNAPSHOT" => $snapshot
            );
        }

        $migrator = new TableMigrator($database);
        if (!$migrator->tableExists(tableName::RMS_DAY_CLOSURES)) {
            return array("SUCCESS" => 0, "MESSAGE" => "DAY_CLOSE_MIGRATION_REQUIRED");
        }

        $pdo = $migrator->pdo();
        $result = array();
        RmsTransaction::run($pdo, function ($pdo) use (&$result, $snapshot, $actorId, $reason, $database) {
            $lock = $pdo->prepare("SELECT * FROM " . tableName::RMS_DAY_CLOSURES . " WHERE CLOSE_DATE = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $lock->execute(array($snapshot["CLOSE_DATE"]));
            $existing = $lock->fetch(PDO::FETCH_ASSOC);
            if ($existing && strtoupper(trim($existing["STATUS"])) === "CLOSED") {
                $result = array("SUCCESS" => intval($existing["ID"]), "MESSAGE" => "DAY_ALREADY_CLOSED", "RS" => $existing, "SNAPSHOT" => $snapshot);
                return;
            }

            $summary = $snapshot["SUMMARY"];
            $now = time();
            $columns = array(
                "CLOSE_DATE" => $snapshot["CLOSE_DATE"],
                "STATUS" => "CLOSED",
                "SNAPSHOT_JSON" => json_encode(
                        array_merge($snapshot, array("REASON" => trim(strval($reason)))), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                ),
                "OPEN_ORDER_COUNT" => intval($summary["OPEN_ORDER_COUNT"]),
                "OPEN_TABLE_COUNT" => intval($summary["OPEN_TABLE_COUNT"]),
                "CASH_TOTAL" => floatval($summary["CASH_TOTAL"]),
                "BANK_TOTAL" => floatval($summary["BANK_TOTAL"]),
                "EXPENSE_TOTAL" => floatval($summary["EXPENSE_TOTAL"]),
                "CLOSED_ON" => $now,
                "CLOSED_BY" => intval($actorId),
                "CREATE_ON" => $now,
                "CREATE_BY" => intval($actorId),
                "UPDATE_ON" => $now,
                "UPDATE_BY" => intval($actorId),
                "IS_ACTIVE" => 1
            );
            if ($existing) {
                $update = $pdo->prepare(
                        "UPDATE " . tableName::RMS_DAY_CLOSURES . "
                         SET STATUS = ?, SNAPSHOT_JSON = ?, OPEN_ORDER_COUNT = ?, OPEN_TABLE_COUNT = ?, CASH_TOTAL = ?, BANK_TOTAL = ?, EXPENSE_TOTAL = ?, CLOSED_ON = ?, CLOSED_BY = ?, UPDATE_ON = ?, UPDATE_BY = ?, REOPEN_REASON = ''
                         WHERE ID = ? AND IS_ACTIVE = 1"
                );
                $update->execute(array(
                    $columns["STATUS"], $columns["SNAPSHOT_JSON"], $columns["OPEN_ORDER_COUNT"], $columns["OPEN_TABLE_COUNT"],
                    $columns["CASH_TOTAL"], $columns["BANK_TOTAL"], $columns["EXPENSE_TOTAL"], $columns["CLOSED_ON"],
                    $columns["CLOSED_BY"], $columns["UPDATE_ON"], $columns["UPDATE_BY"], intval($existing["ID"])
                ));
                $id = intval($existing["ID"]);
            } else {
                $insert = $pdo->prepare(
                        "INSERT INTO " . tableName::RMS_DAY_CLOSURES . "
                         (CLOSE_DATE, STATUS, SNAPSHOT_JSON, OPEN_ORDER_COUNT, OPEN_TABLE_COUNT, CASH_TOTAL, BANK_TOTAL, EXPENSE_TOTAL, CLOSED_ON, CLOSED_BY, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
                );
                $insert->execute(array(
                    $columns["CLOSE_DATE"], $columns["STATUS"], $columns["SNAPSHOT_JSON"], $columns["OPEN_ORDER_COUNT"],
                    $columns["OPEN_TABLE_COUNT"], $columns["CASH_TOTAL"], $columns["BANK_TOTAL"], $columns["EXPENSE_TOTAL"],
                    $columns["CLOSED_ON"], $columns["CLOSED_BY"], $columns["CREATE_ON"], $columns["CREATE_BY"],
                    $columns["UPDATE_ON"], $columns["UPDATE_BY"]
                ));
                $id = intval($pdo->lastInsertId());
            }
            $approvalId = RmsApprovalStore::recordOrThrow(
                    $database,
                    "DAY_CLOSE",
                    "DAY_CLOSE",
                    $id,
                    $reason,
                    intval($actorId),
                    intval($actorId),
                    "APPROVED",
                    $pdo
            );
            $approvedSnapshot = array_merge($snapshot, array(
                "REASON" => trim(strval($reason)),
                "APPROVAL_ID" => intval($approvalId),
                "APPROVED_BY" => intval($actorId)
            ));
            $snapshotUpdate = $pdo->prepare(
                    "UPDATE " . tableName::RMS_DAY_CLOSURES . " SET SNAPSHOT_JSON = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1"
            );
            if (!$snapshotUpdate->execute(array(
                json_encode($approvedSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                time(),
                intval($actorId),
                intval($id)
            )) || $snapshotUpdate->rowCount() <= 0) {
                throw new RuntimeException("DAY_CLOSE_SNAPSHOT_UPDATE_FAILED");
            }
            $result = array(
                "SUCCESS" => $id,
                "MESSAGE" => "DAY_CLOSED",
                "RS" => array_merge($columns, array("APPROVAL_ID" => intval($approvalId), "APPROVED_BY" => intval($actorId))),
                "SNAPSHOT" => $approvedSnapshot
            );
        });
        return $result;
    }

    public static function reopen($database, $closeDate, $actorId, $reason) {
        $date = self::validDate($closeDate);
        $reason = trim(strval($reason));
        if ($reason === "") {
            return array("SUCCESS" => 0, "MESSAGE" => "REOPEN_REASON_REQUIRED");
        }

        $migrator = new TableMigrator($database);
        if (!$migrator->tableExists(tableName::RMS_DAY_CLOSURES)) {
            return array("SUCCESS" => 0, "MESSAGE" => "DAY_CLOSE_MIGRATION_REQUIRED");
        }
        $pdo = $migrator->pdo();
        $result = array("SUCCESS" => 0, "MESSAGE" => "DAY_CLOSE_NOT_FOUND");
        RmsTransaction::run($pdo, function ($pdo) use (&$result, $date, $actorId, $reason, $database) {
            $lock = $pdo->prepare("SELECT ID, STATUS FROM " . tableName::RMS_DAY_CLOSURES . " WHERE CLOSE_DATE = ? AND IS_ACTIVE = 1 FOR UPDATE");
            $lock->execute(array($date));
            $row = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return;
            }
            $update = $pdo->prepare(
                    "UPDATE " . tableName::RMS_DAY_CLOSURES . " SET STATUS = 'REOPENED', REOPEN_REASON = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND IS_ACTIVE = 1"
            );
            if (!$update->execute(array($reason, time(), intval($actorId), intval($row["ID"]))) || $update->rowCount() <= 0) {
                throw new RuntimeException("DAY_REOPEN_FAILED");
            }
            $approvalId = RmsApprovalStore::recordOrThrow(
                    $database,
                    "DAY_CLOSE_REOPEN",
                    "DAY_CLOSE",
                    intval($row["ID"]),
                    $reason,
                    intval($actorId),
                    intval($actorId),
                    "APPROVED",
                    $pdo
            );
            $result = array("SUCCESS" => intval($row["ID"]), "MESSAGE" => "DAY_REOPENED", "APPROVAL_ID" => intval($approvalId));
        });
        return $result;
    }

    private static function validDate($value) {
        $value = trim(strval($value));
        $date = DateTime::createFromFormat("Y-m-d", $value);
        if (!$date || $date->format("Y-m-d") !== $value) {
            throw new InvalidArgumentException("INVALID_CLOSE_DATE");
        }
        return $value;
    }

}
