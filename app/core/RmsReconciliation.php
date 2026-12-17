<?php

/**
 * Read-only RMS consistency checks for support and day-close diagnostics.
 */
class RmsReconciliation {

    public static function run($database) {
        $migrator = new TableMigrator($database);
        $requiredTables = array(
            tableName::INV_VOUCHER_MASTER_ORDER,
            tableName::INV_VOUCHER_ITEM_ORDER,
            tableName::TABLES,
            tableName::T_INV_VOUCHER_MASTER,
            tableName::T_INV_VOUCHER
        );
        $missing = array();
        foreach ($requiredTables as $table) {
            if (!$migrator->tableExists($table)) {
                $missing[] = $table;
            }
        }
        if (count($missing) > 0) {
            return array(
                "SUCCESS" => 0,
                "MESSAGE" => "REQUIRED_TABLES_MISSING",
                "ISSUES" => array(array(
                    "CODE" => "MISSING_TABLE",
                    "TABLES" => $missing
                ))
            );
        }

        $pdo = $migrator->pdo();
        $issues = array();
        self::appendRows($issues, "MASTER_WITHOUT_ITEMS", $pdo->query(
                "SELECT m.ID, m.VCH_NO, m.TABLE_ID, m.ITEM_COUNT
                 FROM " . tableName::INV_VOUCHER_MASTER_ORDER . " m
                 LEFT JOIN " . tableName::INV_VOUCHER_ITEM_ORDER . " i
                   ON i.MASTER_ID = m.ID AND i.IS_ACTIVE = 1
                 WHERE m.IS_ACTIVE = 1
                   AND m.VCH_STATUS = 'UNBILLED'
                 GROUP BY m.ID, m.VCH_NO, m.TABLE_ID, m.ITEM_COUNT
                 HAVING COUNT(i.ID) = 0 AND m.ITEM_COUNT > 0
                 ORDER BY m.ID DESC
                 LIMIT 500"
        )->fetchAll(PDO::FETCH_ASSOC));

        self::appendRows($issues, "ITEM_WITHOUT_ACTIVE_MASTER", $pdo->query(
                "SELECT i.ID, i.MASTER_ID, i.ITEM_NAME
                 FROM " . tableName::INV_VOUCHER_ITEM_ORDER . " i
                 LEFT JOIN " . tableName::INV_VOUCHER_MASTER_ORDER . " m ON m.ID = i.MASTER_ID
                 WHERE i.IS_ACTIVE = 1
                   AND (m.ID IS NULL OR m.IS_ACTIVE <> 1)
                 ORDER BY i.ID DESC
                 LIMIT 500"
        )->fetchAll(PDO::FETCH_ASSOC));

        self::appendRows($issues, "TABLE_SUMMARY_MISMATCH", $pdo->query(
                "SELECT t.ID, t.TABLE_NAME, t.STATUS, t.CURRENT_BILLING_AMOUNT,
                        COALESCE(SUM(m.GRAND_TOTAL), 0) AS EXPECTED_BILLING_AMOUNT,
                        COUNT(m.ID) AS ACTIVE_ORDER_COUNT
                 FROM TABLES t
                 LEFT JOIN " . tableName::INV_VOUCHER_MASTER_ORDER . " m
                   ON m.TABLE_ID = t.ID
                  AND (m.VCH_TYPE = 'KOT' OR m.VCH_TYPE = 'SALE')
                  AND m.VCH_STATUS = 'UNBILLED'
                  AND m.IS_ACTIVE = 1
                  AND m.ITEM_COUNT > 0
                 WHERE t.IS_ACTIVE = 1
                 GROUP BY t.ID, t.TABLE_NAME, t.STATUS, t.CURRENT_BILLING_AMOUNT
                 HAVING ABS(COALESCE(t.CURRENT_BILLING_AMOUNT, 0) - COALESCE(SUM(m.GRAND_TOTAL), 0)) > 0.01
                 ORDER BY t.ID DESC
                 LIMIT 500"
        )->fetchAll(PDO::FETCH_ASSOC));

        self::appendRows($issues, "OCCUPIED_TABLE_WITHOUT_ORDER", $pdo->query(
                "SELECT t.ID, t.TABLE_NAME, t.STATUS, t.CURRENT_ORDER_ID
                 FROM TABLES t
                 LEFT JOIN " . tableName::INV_VOUCHER_MASTER_ORDER . " m
                   ON m.TABLE_ID = t.ID
                  AND (m.VCH_TYPE = 'KOT' OR m.VCH_TYPE = 'SALE')
                  AND m.VCH_STATUS = 'UNBILLED'
                  AND m.IS_ACTIVE = 1
                  AND m.ITEM_COUNT > 0
                 WHERE t.IS_ACTIVE = 1
                   AND t.STATUS IN ('OCCUPIED', 'BILL_PRESENTED')
                 GROUP BY t.ID, t.TABLE_NAME, t.STATUS, t.CURRENT_ORDER_ID
                 HAVING COUNT(m.ID) = 0
                 ORDER BY t.ID DESC
                 LIMIT 500"
        )->fetchAll(PDO::FETCH_ASSOC));

        self::appendRows($issues, "KOT_TOTAL_MISMATCH", $pdo->query(
                "SELECT m.ID, m.VCH_NO, m.GRAND_TOTAL,
                        ROUND(COALESCE(SUM(i.TOTAL_AMOUNT), 0) + COALESCE(m.EXTRA_CHARGE, 0) - COALESCE(m.ADJUSTMENT, 0), 2) AS EXPECTED_GRAND_TOTAL,
                        COUNT(i.ID) AS ACTIVE_ITEM_COUNT
                 FROM " . tableName::INV_VOUCHER_MASTER_ORDER . " m
                 LEFT JOIN " . tableName::INV_VOUCHER_ITEM_ORDER . " i
                   ON i.MASTER_ID = m.ID AND i.MODULE_TYPE = 'KOT' AND i.IS_ACTIVE = 1
                 WHERE m.IS_ACTIVE = 1 AND m.VCH_TYPE = 'KOT'
                 GROUP BY m.ID, m.VCH_NO, m.GRAND_TOTAL, m.EXTRA_CHARGE, m.ADJUSTMENT
                 HAVING ABS(COALESCE(m.GRAND_TOTAL, 0) - (COALESCE(SUM(i.TOTAL_AMOUNT), 0) + COALESCE(m.EXTRA_CHARGE, 0) - COALESCE(m.ADJUSTMENT, 0))) > 0.01
                 ORDER BY m.ID DESC
                 LIMIT 500"
        )->fetchAll(PDO::FETCH_ASSOC));

        self::appendRows($issues, "SALE_PAYMENT_MISMATCH", $pdo->query(
                "SELECT ID, VCH_NO, GRAND_TOTAL, RECEIPT_TOTAL, OUTSTANDING_BALANCE,
                        ROUND(COALESCE(RECEIPT_TO_CASH, 0) + COALESCE(RECEIPT_TO_BANK, 0) + COALESCE(RECEIPT_TO_GIFT_CARD, 0), 2) AS PAYMENT_MODE_TOTAL,
                        ROUND(COALESCE(GRAND_TOTAL, 0) - COALESCE(RECEIPT_TOTAL, 0) - COALESCE(OUTSTANDING_BALANCE, 0), 2) AS BALANCE_DIFFERENCE
                 FROM " . tableName::T_INV_VOUCHER_MASTER . "
                 WHERE IS_ACTIVE = 1
                   AND (VCH_GROUP = 'SALE' OR VCH_GROUP = 'COUNTER_SALE' OR VCH_TYPE = 'SALE')
                   AND (VCH_STATUS IS NULL OR (VCH_STATUS <> 'VOID' AND VCH_STATUS <> 'REFUNDED'))
                   AND (ABS(COALESCE(GRAND_TOTAL, 0) - COALESCE(RECEIPT_TOTAL, 0) - COALESCE(OUTSTANDING_BALANCE, 0)) > 0.01
                        OR ABS(COALESCE(RECEIPT_TOTAL, 0) - (COALESCE(RECEIPT_TO_CASH, 0) + COALESCE(RECEIPT_TO_BANK, 0) + COALESCE(RECEIPT_TO_GIFT_CARD, 0))) > 0.01)
                 ORDER BY ID DESC
                 LIMIT 500"
        )->fetchAll(PDO::FETCH_ASSOC));

        if ($migrator->tableExists(tableName::RMS_REFUNDS)) {
            self::appendRows($issues, "REFUND_LEDGER_MASTER_MISMATCH", $pdo->query(
                    "SELECT MAX(r.ID) AS ID, r.INVOICE_ID, MAX(r.REFUND_REFERENCE) AS REFUND_REFERENCE,
                            MAX(r.REFUND_MODE) AS REFUND_MODE, ROUND(SUM(r.REFUND_AMOUNT), 2) AS LEDGER_REFUND_AMOUNT,
                            m.VCH_STATUS, m.RETURN_VCH_AMOUNT
                     FROM " . tableName::RMS_REFUNDS . " r
                     LEFT JOIN " . tableName::T_INV_VOUCHER_MASTER . " m ON m.ID = r.INVOICE_ID
                     WHERE r.IS_ACTIVE = 1 AND r.STATUS = 'COMPLETED'
                     GROUP BY r.INVOICE_ID, m.ID, m.VCH_STATUS, m.RETURN_VCH_AMOUNT
                     HAVING m.ID IS NULL
                         OR UPPER(COALESCE(m.VCH_STATUS, '')) NOT IN ('REFUNDED', 'PARTIALLY_REFUNDED')
                         OR ABS(COALESCE(m.RETURN_VCH_AMOUNT, 0) - COALESCE(SUM(r.REFUND_AMOUNT), 0)) > 0.01
                     ORDER BY MAX(r.ID) DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            self::appendRows($issues, "REFUNDED_INVOICE_WITHOUT_LEDGER", $pdo->query(
                    "SELECT m.ID, m.VCH_NO, m.RETURN_VCH_AMOUNT, m.RETURN_ADJUSTED_ON, m.VCH_STATUS,
                            COALESCE(r.LEDGER_REFUND_AMOUNT, 0) AS LEDGER_REFUND_AMOUNT
                     FROM " . tableName::T_INV_VOUCHER_MASTER . " m
                     LEFT JOIN (
                         SELECT INVOICE_ID, SUM(REFUND_AMOUNT) AS LEDGER_REFUND_AMOUNT
                         FROM " . tableName::RMS_REFUNDS . "
                         WHERE IS_ACTIVE = 1 AND STATUS = 'COMPLETED'
                         GROUP BY INVOICE_ID
                     ) r ON r.INVOICE_ID = m.ID
                     WHERE m.IS_ACTIVE = 1
                       AND UPPER(COALESCE(m.VCH_STATUS, '')) IN ('REFUNDED', 'PARTIALLY_REFUNDED')
                       AND COALESCE(m.RETURN_VCH_AMOUNT, 0) > 0
                       AND (r.LEDGER_REFUND_AMOUNT IS NULL OR ABS(COALESCE(m.RETURN_VCH_AMOUNT, 0) - r.LEDGER_REFUND_AMOUNT) > 0.01)
                     ORDER BY m.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            $refundColumns = array_map("strtoupper", $migrator->getColumns(tableName::RMS_REFUNDS));
            if (in_array("ACCOUNTING_VOUCHER_ID", $refundColumns, true)
                    && in_array("ACCOUNTING_STATUS", $refundColumns, true)) {
                self::appendRows($issues, "REFUND_ACCOUNTING_VOUCHER_MISSING", $pdo->query(
                        "SELECT r.ID, r.INVOICE_ID, r.REFUND_REFERENCE, r.REFUND_AMOUNT,
                                r.ACCOUNTING_STATUS, r.ACCOUNTING_VOUCHER_ID
                         FROM " . tableName::RMS_REFUNDS . " r
                         LEFT JOIN " . tableName::T_INV_VOUCHER_MASTER . " rv
                           ON rv.ID = r.ACCOUNTING_VOUCHER_ID
                          AND rv.IS_ACTIVE = 1
                          AND UPPER(COALESCE(rv.VCH_TYPE, '')) = 'SALE RETURN'
                          AND rv.PARENT_ID = r.INVOICE_ID
                         WHERE r.IS_ACTIVE = 1 AND r.STATUS = 'COMPLETED'
                           AND UPPER(COALESCE(r.ACCOUNTING_STATUS, '')) <> 'LEGACY'
                           AND (UPPER(COALESCE(r.ACCOUNTING_STATUS, '')) <> 'POSTED' OR rv.ID IS NULL)
                         ORDER BY r.ID DESC
                         LIMIT 500"
                )->fetchAll(PDO::FETCH_ASSOC));

                self::appendRows($issues, "REFUND_ACCOUNTING_UNBALANCED", $pdo->query(
                        "SELECT r.ID, r.INVOICE_ID, r.REFUND_REFERENCE, r.ACCOUNTING_VOUCHER_ID,
                                ROUND(COALESCE(v.TOTAL_DEBIT, 0), 2) AS TOTAL_DEBIT,
                                ROUND(COALESCE(v.TOTAL_CREDIT, 0), 2) AS TOTAL_CREDIT
                         FROM " . tableName::RMS_REFUNDS . " r
                         INNER JOIN " . tableName::T_INV_VOUCHER_MASTER . " rv
                           ON rv.ID = r.ACCOUNTING_VOUCHER_ID AND rv.IS_ACTIVE = 1
                         LEFT JOIN (
                             SELECT MASTER_ID, SUM(DEBIT) AS TOTAL_DEBIT, SUM(CREDIT) AS TOTAL_CREDIT
                             FROM " . tableName::T_INV_VOUCHER . "
                             WHERE IS_ACTIVE = 1 AND MODULE_TYPE = 'SALE RETURN' AND ITEM_ID = 0 AND COALESCE(QNTY_BILLED, 0) = 0
                             GROUP BY MASTER_ID
                         ) v ON v.MASTER_ID = rv.ID
                         WHERE r.IS_ACTIVE = 1 AND r.STATUS = 'COMPLETED'
                           AND UPPER(COALESCE(r.ACCOUNTING_STATUS, '')) = 'POSTED'
                           AND (v.MASTER_ID IS NULL OR ABS(COALESCE(v.TOTAL_DEBIT, 0) - COALESCE(v.TOTAL_CREDIT, 0)) > 0.01)
                         ORDER BY r.ID DESC
                         LIMIT 500"
                )->fetchAll(PDO::FETCH_ASSOC));
            }
        }

        if ($migrator->tableExists(tableName::RMS_DAY_CLOSURES)
                && $migrator->tableExists(tableName::RMS_MANAGER_APPROVALS)) {
            self::appendRows($issues, "DAY_CLOSE_APPROVAL_MISSING", $pdo->query(
                    "SELECT c.ID, c.CLOSE_DATE, c.STATUS, c.CLOSED_BY
                     FROM " . tableName::RMS_DAY_CLOSURES . " c
                     LEFT JOIN " . tableName::RMS_MANAGER_APPROVALS . " a
                       ON a.ENTITY_TYPE = 'DAY_CLOSE'
                      AND a.ENTITY_ID = c.ID
                      AND a.ACTION_CODE = 'DAY_CLOSE'
                      AND a.STATUS = 'APPROVED'
                      AND a.IS_ACTIVE = 1
                     WHERE c.IS_ACTIVE = 1
                       AND UPPER(COALESCE(c.STATUS, '')) = 'CLOSED'
                       AND a.ID IS NULL
                     ORDER BY c.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            self::appendRows($issues, "DAY_REOPEN_APPROVAL_MISSING", $pdo->query(
                    "SELECT c.ID, c.CLOSE_DATE, c.STATUS, c.REOPEN_REASON
                     FROM " . tableName::RMS_DAY_CLOSURES . " c
                     LEFT JOIN " . tableName::RMS_MANAGER_APPROVALS . " a
                       ON a.ENTITY_TYPE = 'DAY_CLOSE'
                      AND a.ENTITY_ID = c.ID
                      AND a.ACTION_CODE = 'DAY_CLOSE_REOPEN'
                      AND a.STATUS = 'APPROVED'
                      AND a.IS_ACTIVE = 1
                     WHERE c.IS_ACTIVE = 1
                       AND UPPER(COALESCE(c.STATUS, '')) = 'REOPENED'
                       AND TRIM(COALESCE(c.REOPEN_REASON, '')) <> ''
                       AND a.ID IS NULL
                     ORDER BY c.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));
        }

        if ($migrator->tableExists(tableName::RMS_REFUNDS) && $migrator->tableExists(tableName::RMS_REFUND_ITEMS)) {
            self::appendRows($issues, "PARTIAL_REFUND_WITHOUT_ITEMS", $pdo->query(
                    "SELECT r.ID, r.INVOICE_ID, r.REFUND_REFERENCE, r.REFUND_AMOUNT
                     FROM " . tableName::RMS_REFUNDS . " r
                     LEFT JOIN " . tableName::RMS_REFUND_ITEMS . " ri
                       ON ri.REFUND_ID = r.ID AND ri.IS_ACTIVE = 1
                     WHERE r.IS_ACTIVE = 1 AND r.STATUS = 'COMPLETED' AND UPPER(COALESCE(r.REFUND_TYPE, '')) = 'PARTIAL'
                     GROUP BY r.ID, r.INVOICE_ID, r.REFUND_REFERENCE, r.REFUND_AMOUNT
                     HAVING COUNT(ri.ID) = 0
                     ORDER BY r.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            self::appendRows($issues, "RETURN_ITEM_WITHOUT_REFUND", $pdo->query(
                    "SELECT ri.ID, ri.REFUND_ID, ri.INVOICE_ID, ri.INVOICE_ITEM_ID, ri.RETURN_QTY
                     FROM " . tableName::RMS_REFUND_ITEMS . " ri
                     LEFT JOIN " . tableName::RMS_REFUNDS . " r
                       ON r.ID = ri.REFUND_ID AND r.IS_ACTIVE = 1 AND r.STATUS = 'COMPLETED'
                     WHERE ri.IS_ACTIVE = 1 AND r.ID IS NULL
                     ORDER BY ri.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            self::appendRows($issues, "RETURN_ITEM_MASTER_MISMATCH", $pdo->query(
                    "SELECT ri.ID, ri.REFUND_ID, ri.INVOICE_ID, ri.INVOICE_ITEM_ID, i.MASTER_ID AS ACTUAL_MASTER_ID
                     FROM " . tableName::RMS_REFUND_ITEMS . " ri
                     LEFT JOIN " . tableName::T_INV_VOUCHER . " i ON i.ID = ri.INVOICE_ITEM_ID
                     LEFT JOIN " . tableName::T_INV_VOUCHER_MASTER . " m ON m.ID = ri.INVOICE_ID
                     WHERE ri.IS_ACTIVE = 1
                       AND (i.ID IS NULL OR m.ID IS NULL OR i.MASTER_ID <> ri.INVOICE_ID)
                     ORDER BY ri.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            self::appendRows($issues, "RETURN_QTY_EXCEEDS_BILLED", $pdo->query(
                    "SELECT ri.INVOICE_ID, ri.INVOICE_ITEM_ID,
                            ROUND(SUM(ri.RETURN_QTY), 6) AS RETURNED_QTY,
                            ROUND(COALESCE(i.QNTY_BILLED, i.QNTY), 6) AS BILLED_QTY
                     FROM " . tableName::RMS_REFUND_ITEMS . " ri
                     INNER JOIN " . tableName::RMS_REFUNDS . " r
                       ON r.ID = ri.REFUND_ID AND r.IS_ACTIVE = 1 AND r.STATUS = 'COMPLETED'
                     INNER JOIN " . tableName::T_INV_VOUCHER . " i ON i.ID = ri.INVOICE_ITEM_ID
                     WHERE ri.IS_ACTIVE = 1
                     GROUP BY ri.INVOICE_ID, ri.INVOICE_ITEM_ID, i.QNTY_BILLED, i.QNTY
                     HAVING SUM(ri.RETURN_QTY) > COALESCE(i.QNTY_BILLED, i.QNTY) + 0.000001
                     ORDER BY ri.INVOICE_ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            self::appendRows($issues, "RETURN_ITEM_AMOUNT_MISMATCH", $pdo->query(
                    "SELECT r.ID, r.INVOICE_ID, r.REFUND_REFERENCE, ROUND(r.REFUND_AMOUNT, 2) AS REFUND_AMOUNT,
                            ROUND(COALESCE(SUM(ri.TOTAL_AMOUNT_INCL_TAX), 0), 2) AS ITEM_RETURN_AMOUNT
                     FROM " . tableName::RMS_REFUNDS . " r
                     INNER JOIN " . tableName::RMS_REFUND_ITEMS . " ri
                       ON ri.REFUND_ID = r.ID AND ri.IS_ACTIVE = 1
                     WHERE r.IS_ACTIVE = 1 AND r.STATUS = 'COMPLETED'
                     GROUP BY r.ID, r.INVOICE_ID, r.REFUND_REFERENCE, r.REFUND_AMOUNT
                     HAVING ABS(COALESCE(r.REFUND_AMOUNT, 0) - COALESCE(SUM(ri.TOTAL_AMOUNT_INCL_TAX), 0)) > 0.01
                     ORDER BY r.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));
        }

        if ($migrator->tableExists(tableName::T_RMS_RECIPE_STOCK_MOVEMENTS)) {
            self::appendRows($issues, "ORPHAN_RECIPE_MOVEMENT", $pdo->query(
                    "SELECT r.ID, r.SALE_MASTER_ID, r.SALE_ITEM_ID, r.RAW_ITEM_NAME, r.QNTY, r.DIRECTION
                     FROM " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . " r
                     LEFT JOIN " . tableName::T_INV_VOUCHER_MASTER . " m ON m.ID = r.SALE_MASTER_ID
                     LEFT JOIN " . tableName::T_INV_VOUCHER . " i ON i.ID = r.SALE_ITEM_ID
                     WHERE r.IS_ACTIVE = 1 AND r.DIRECTION IN ('OUT', 'IN')
                       AND (m.ID IS NULL OR i.ID IS NULL OR i.MASTER_ID <> r.SALE_MASTER_ID)
                     ORDER BY r.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            self::appendRows($issues, "VOID_SALE_STOCK_NOT_REVERSED", $pdo->query(
                    "SELECT m.ID, m.VCH_NO, COUNT(r.ID) AS UNREVERSED_MOVEMENT_COUNT
                     FROM " . tableName::T_INV_VOUCHER_MASTER . " m
                     INNER JOIN " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . " r
                       ON r.SALE_MASTER_ID = m.ID
                      AND r.DIRECTION = 'OUT' AND r.IS_ACTIVE = 1 AND r.IS_REVERSED = 0
                     WHERE UPPER(COALESCE(m.VCH_STATUS, '')) = 'VOID'
                     GROUP BY m.ID, m.VCH_NO
                     ORDER BY m.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            self::appendRows($issues, "ACTIVE_SALE_STOCK_ALREADY_REVERSED", $pdo->query(
                    "SELECT m.ID, m.VCH_NO, COUNT(r.ID) AS REVERSED_MOVEMENT_COUNT
                     FROM " . tableName::T_INV_VOUCHER_MASTER . " m
                     INNER JOIN " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . " r
                       ON r.SALE_MASTER_ID = m.ID
                      AND r.DIRECTION = 'OUT' AND r.IS_ACTIVE = 1 AND r.IS_REVERSED = 1
                     WHERE m.IS_ACTIVE = 1
                       AND (m.VCH_STATUS IS NULL OR UPPER(m.VCH_STATUS) NOT IN ('VOID', 'REFUNDED', 'PARTIALLY_REFUNDED'))
                     GROUP BY m.ID, m.VCH_NO
                     ORDER BY m.ID DESC
                     LIMIT 500"
            )->fetchAll(PDO::FETCH_ASSOC));

            if ($migrator->tableExists(tableName::T_PRODUCTION_BOM_MASTER)
                    && $migrator->tableExists(tableName::T_PRODUCTION_BOM_ITEMS)) {
                self::appendRows($issues, "SALE_RECIPE_MOVEMENT_MISSING", $pdo->query(
                        "SELECT m.ID, m.VCH_NO, COUNT(DISTINCT i.ID) AS RECIPE_ITEM_COUNT
                         FROM " . tableName::T_INV_VOUCHER_MASTER . " m
                         INNER JOIN " . tableName::T_INV_VOUCHER . " i
                           ON i.MASTER_ID = m.ID AND i.MODULE_TYPE = 'SALE' AND i.IS_ACTIVE = 1
                         INNER JOIN " . tableName::T_PRODUCTION_BOM_MASTER . " b
                           ON b.FINISHED_PRICING_ID = i.PRICING_ID
                          AND b.STATUS = 'ACTIVE' AND b.IS_CURRENT = 1 AND b.IS_ACTIVE = 1
                         INNER JOIN " . tableName::T_PRODUCTION_BOM_ITEMS . " bi
                           ON bi.BOM_ID = b.ID AND bi.IS_ACTIVE = 1
                         LEFT JOIN " . tableName::T_RMS_RECIPE_STOCK_MOVEMENTS . " r
                           ON r.SALE_MASTER_ID = m.ID AND r.DIRECTION = 'OUT' AND r.IS_ACTIVE = 1
                         WHERE m.IS_ACTIVE = 1
                           AND (m.VCH_STATUS IS NULL OR UPPER(m.VCH_STATUS) NOT IN ('VOID', 'REFUNDED', 'PARTIALLY_REFUNDED'))
                         GROUP BY m.ID, m.VCH_NO
                         HAVING COUNT(DISTINCT r.ID) = 0
                         ORDER BY m.ID DESC
                         LIMIT 500"
                )->fetchAll(PDO::FETCH_ASSOC));

            }
        }

        return array(
            "SUCCESS" => count($issues) === 0 ? 1 : 0,
            "MESSAGE" => count($issues) === 0 ? "RECONCILIATION_CLEAN" : "RECONCILIATION_ISSUES_FOUND",
            "ISSUE_COUNT" => count($issues),
            "ISSUES" => $issues,
            "READ_ONLY" => 1
        );
    }

    private static function appendRows(&$issues, $code, $rows) {
        foreach (is_array($rows) ? $rows : array() as $row) {
            $issues[] = array("CODE" => $code, "ROW" => $row);
        }
    }
}
