<?php

/**
 * Posts one completed RMS refund as a traceable SALE RETURN voucher.
 *
 * The source sale remains the operational document. This service creates a
 * separate credit-note-style accounting document for each refund event so
 * partial returns never overwrite one another's accounting evidence.
 */
class RmsReturnAccountingService {

    public static function post($pdo, $refundId, $invoiceId, $sourceMaster, $requestedLineItems, $refundAmount, $refundMode, $reason, $userId, $approvedBy) {
        if (!($pdo instanceof PDO) || !$pdo->inTransaction()) {
            throw new RuntimeException("RETURN_ACCOUNTING_TRANSACTION_REQUIRED");
        }

        $refundId = intval($refundId);
        $invoiceId = intval($invoiceId);
        $refundAmount = round(max(0, floatval($refundAmount)), 2);
        if ($refundId <= 0 || $invoiceId <= 0 || $refundAmount <= 0) {
            throw new RuntimeException("RETURN_ACCOUNTING_POST_FAILED");
        }

        $referenceQuery = $pdo->prepare(
                "SELECT REFUND_REFERENCE FROM " . tableName::RMS_REFUNDS . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1"
        );
        $referenceQuery->execute([$refundId]);
        $refundReference = trim(strval($referenceQuery->fetchColumn()));
        if ($refundReference === "") {
            throw new RuntimeException("RETURN_ACCOUNTING_POST_FAILED");
        }

        $lineItems = self::normalizeLineItems($pdo, $invoiceId, $requestedLineItems);
        if (empty($lineItems)) {
            throw new RuntimeException("RETURN_ACCOUNTING_LINES_MISSING");
        }

        $mapping = self::voucherMapping($pdo);
        $partyLedgerId = intval(isset($sourceMaster["LEDGER_ID"]) ? $sourceMaster["LEDGER_ID"] : 0);
        if ($partyLedgerId <= 0) {
            $partyLedgerId = intval(isset($mapping["PARTY_LEDGER_ID"]) ? $mapping["PARTY_LEDGER_ID"] : 0);
        }
        if ($partyLedgerId <= 0) {
            throw new RuntimeException("RETURN_ACCOUNTING_PARTY_LEDGER_MISSING");
        }

        $salesLedgerId = intval(isset($mapping["AC_LEDGER_ID"]) ? $mapping["AC_LEDGER_ID"] : 0);
        $salesLedgerId = $salesLedgerId > 0 ? $salesLedgerId : intval(DefaultLedgers::SALE_ACCOUNT);
        $taxLedgerId = intval(isset($mapping["GST_LEDGER_ID"]) ? $mapping["GST_LEDGER_ID"] : 0);
        if ($taxLedgerId <= 0) {
            $taxLedgerId = intval(isset($mapping["VAT_LEDGER_ID"]) ? $mapping["VAT_LEDGER_ID"] : 0);
        }
        $extraChargeLedgerId = intval(isset($mapping["EXTRA_CHARGE_LEDGER_ID"]) ? $mapping["EXTRA_CHARGE_LEDGER_ID"] : 0);
        $adjustmentLedgerId = intval(isset($mapping["ADJUSTMENT_LEDGER_ID"]) ? $mapping["ADJUSTMENT_LEDGER_ID"] : 0);
        $cashLedgerId = intval(isset($mapping["CASH_LEDGER_ID"]) ? $mapping["CASH_LEDGER_ID"] : 0);
        $bankLedgerId = intval(isset($mapping["BANK_LEDGER_ID"]) ? $mapping["BANK_LEDGER_ID"] : 0);
        $cashLedgerId = $cashLedgerId > 0 ? $cashLedgerId : intval(DefaultLedgers::CASH);
        $bankLedgerId = $bankLedgerId > 0 ? $bankLedgerId : 15;

        $itemTotal = 0.0;
        $taxAmount = 0.0;
        foreach ($lineItems as $line) {
            $itemTotal += floatval($line["TOTAL_AMOUNT_INCL_TAX"]);
            $taxAmount += floatval($line["TAX_AMOUNT"]);
        }
        $itemTotal = round(max(0, $itemTotal), 2);
        $taxAmount = round(max(0, min($itemTotal, $taxAmount)), 2);
        $taxableValue = round(max(0, $itemTotal - $taxAmount), 2);
        $extraCharge = round(max(0, $refundAmount - $itemTotal), 2);
        $adjustment = round(max(0, $itemTotal - $refundAmount), 2);
        $grandTotal = round($taxableValue + $taxAmount + $extraCharge - $adjustment, 2);
        if (abs($grandTotal - $refundAmount) > 0.01) {
            throw new RuntimeException("RETURN_ACCOUNTING_TOTAL_MISMATCH");
        }
        if ($taxAmount > 0 && $taxLedgerId <= 0) {
            throw new RuntimeException("RETURN_ACCOUNTING_TAX_LEDGER_MISSING");
        }
        if ($extraCharge > 0 && $extraChargeLedgerId <= 0) {
            throw new RuntimeException("RETURN_ACCOUNTING_EXTRA_LEDGER_MISSING");
        }
        if ($adjustment > 0 && $adjustmentLedgerId <= 0) {
            throw new RuntimeException("RETURN_ACCOUNTING_ADJUSTMENT_LEDGER_MISSING");
        }

        $fyear = trim(strval(isset($sourceMaster["FYEAR"]) ? $sourceMaster["FYEAR"] : ""));
        if ($fyear === "") {
            $fyear = date("Y");
        }
        $slNo = RmsDocumentSequence::next($pdo, $fyear, voucherGroup::SALE_RETURN, $userId);
        $voucherNo = $fyear . "/" . $slNo;
        $now = time();
        $sourceVoucherNo = trim(strval(isset($sourceMaster["VCH_NO"]) ? $sourceMaster["VCH_NO"] : ""));
        $sourceLedgerName = trim(strval(isset($sourceMaster["LEDGER_NAME"]) ? $sourceMaster["LEDGER_NAME"] : ""));
        $longDate = intval(isset($sourceMaster["LONGDATE"]) ? $sourceMaster["LONGDATE"] : 0);
        $longDate = $longDate > 0 ? $longDate : $now;
        $notes = "RMS refund " . $refundId . " for invoice " . $invoiceId . ": " . trim(strval($reason));

        $masterInsert = $pdo->prepare(
                "INSERT INTO " . tableName::T_INV_VOUCHER_MASTER . "
                 (FYEAR, VCH_GROUP, VCH_TYPE, DOCUMENT_TYPE, TRANSACTION_TYPE, CATEGORY, TAX_NAME,
                  LEDGER_ID, LEDGER_NAME, GODOWN_ID, SL_NO, VCH_NO, LONGDATE, MODE,
                  IS_INCLUSIVE_OF_TAX, PARENT_ID, PARENT_TYPE, PARENT_VCH_NO, REF_TYPE, REF_ID,
                  REF_NO, REF_AMOUNT, ITEM_COUNT, TAXABLE_VALUE, TAX_AMOUNT, TOTAL_AMOUNT,
                  EXTRA_CHARGE, ADJUSTMENT, GRAND_TOTAL, RETURN_VCH_AMOUNT, VCH_STATUS, NOTES,
                  APPROVED_BY, CREATE_ON, CREATE_BY, UPDATE_ON, UPDATE_BY, IS_ACTIVE)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
        );
        $sourceGodownId = intval(isset($sourceMaster["GODOWN_ID"]) ? $sourceMaster["GODOWN_ID"] : 0);
        if (!$masterInsert->execute([
            $fyear, voucherGroup::SALE_RETURN, voucherNames::SALE_RETURN, "SALE_RETURN", "REFUND", "SALE RETURN", trim(strval(isset($sourceMaster["TAX_NAME"]) ? $sourceMaster["TAX_NAME"] : "N/A")),
            $partyLedgerId, $sourceLedgerName, $sourceGodownId, $slNo, $voucherNo, $longDate, strtoupper(trim(strval($refundMode))),
            "YES", $invoiceId, "SALE", $sourceVoucherNo, "RMS_REFUND", $refundId, $refundReference, $refundAmount,
            count($lineItems), $taxableValue, $taxAmount, $itemTotal, $extraCharge, $adjustment, $grandTotal, $refundAmount, "POSTED", $notes,
            intval($approvedBy), $now, intval($userId), $now, intval($userId)
        ])) {
            throw new RuntimeException("RETURN_ACCOUNTING_POST_FAILED");
        }
        $returnVoucherId = intval($pdo->lastInsertId());
        if ($returnVoucherId <= 0) {
            throw new RuntimeException("RETURN_ACCOUNTING_POST_FAILED");
        }

        foreach ($lineItems as $line) {
            self::insertVoucherRow($pdo, [
                "MASTER_ID" => $returnVoucherId,
                "MODULE_TYPE" => voucherNames::SALE_RETURN,
                "MODULE_ID" => $returnVoucherId,
                "LONGDATE" => $longDate,
                "LEDGER_ID" => $partyLedgerId,
                "LEDGER_ID_AC" => 23,
                "LEDGER_NAME" => $sourceLedgerName,
                "VCH_TYPE" => voucherNames::SALE_RETURN,
                "VCH_NO" => $voucherNo,
                "VOUCHER_GROUP" => voucherGroup::SALE_RETURN,
                "CATEGORY" => "SALE RETURN",
                "ITEM_ID" => intval(isset($line["ITEM"]["ITEM_ID"]) ? $line["ITEM"]["ITEM_ID"] : 0),
                "VCH_INV_ID" => $invoiceId,
                "ITEM_NAME" => trim(strval(isset($line["ITEM"]["ITEM_NAME"]) ? $line["ITEM"]["ITEM_NAME"] : "")),
                "FYEAR" => $fyear,
                "PRICING_ID" => intval(isset($line["ITEM"]["PRICING_ID"]) ? $line["ITEM"]["PRICING_ID"] : 0),
                "QNTY_BILLED" => floatval($line["RETURN_QTY"]),
                "IO_TYPE" => "IN",
                "QNTY" => floatval($line["RETURN_QTY"]),
                "QNTY_CAL" => floatval($line["RETURN_QTY"]),
                "QNTY_UNIT" => trim(strval(isset($line["ITEM"]["QNTY_UNIT"]) ? $line["ITEM"]["QNTY_UNIT"] : "")),
                "UNIT" => trim(strval(isset($line["ITEM"]["UNIT"]) ? $line["ITEM"]["UNIT"] : "")),
                "PRICE_INCL_TAX" => floatval($line["UNIT_AMOUNT_INCL_TAX"]),
                "PRICE_EXCL_TAX" => floatval($line["UNIT_AMOUNT_INCL_TAX"]) - (floatval($line["TAX_AMOUNT"]) / max(0.000001, floatval($line["RETURN_QTY"]))),
                "TOTAL_AMOUNT" => floatval($line["TOTAL_AMOUNT_INCL_TAX"]),
                "TOTAL_AMOUNT_INCL_TAX" => floatval($line["TOTAL_AMOUNT_INCL_TAX"]),
                "TOTAL_AMOUNT_EXCL_TAX" => round(max(0, floatval($line["TOTAL_AMOUNT_INCL_TAX"]) - floatval($line["TAX_AMOUNT"])), 6),
                "TOTAL_TAX_AMOUNT" => floatval($line["TAX_AMOUNT"]),
                "TOTAL_TAX" => floatval($line["TAX_AMOUNT"]),
                "TAX_AMOUNT" => floatval($line["TAX_AMOUNT"]),
                "DEBIT" => round(max(0, floatval($line["TOTAL_AMOUNT_INCL_TAX"]) - floatval($line["TAX_AMOUNT"])), 2),
                "CREDIT" => 0,
                "CRDR" => "Dr",
                "BALANCE" => round(max(0, floatval($line["TOTAL_AMOUNT_INCL_TAX"]) - floatval($line["TAX_AMOUNT"])), 2),
                "PARTICULARS" => "SALE RETURN : " . $voucherNo,
                "DESCRIPTION" => "RMS REFUND " . $refundId,
                "CREATE_ON" => $now,
                "CREATE_BY" => intval($userId),
                "UPDATE_ON" => $now,
                "UPDATE_BY" => intval($userId),
                "IS_ACTIVE" => 1
            ]);
        }

        self::insertLedgerRow($pdo, $returnVoucherId, $invoiceId, $voucherNo, $fyear, $longDate, $partyLedgerId, $sourceLedgerName, voucherNames::SALE_RETURN_CREDIT, 0, $refundAmount, "Cr", $now, $userId);
        self::insertLedgerRow($pdo, $returnVoucherId, $invoiceId, $voucherNo, $fyear, $longDate, $partyLedgerId, $sourceLedgerName, voucherNames::SALE_RETURN_DEBIT, $taxableValue, 0, "Dr", $now, $userId, $salesLedgerId);
        if ($taxAmount > 0) {
            self::insertLedgerRow($pdo, $returnVoucherId, $invoiceId, $voucherNo, $fyear, $longDate, $partyLedgerId, $sourceLedgerName, voucherNames::SALE_RETURN_TAX_DEBIT, $taxAmount, 0, "Dr", $now, $userId, $taxLedgerId);
        }
        if ($extraCharge > 0) {
            self::insertLedgerRow($pdo, $returnVoucherId, $invoiceId, $voucherNo, $fyear, $longDate, $partyLedgerId, $sourceLedgerName, voucherNames::SALE_RETURN_DEBIT, $extraCharge, 0, "Dr", $now, $userId, $extraChargeLedgerId);
        }
        if ($adjustment > 0) {
            self::insertLedgerRow($pdo, $returnVoucherId, $invoiceId, $voucherNo, $fyear, $longDate, $partyLedgerId, $sourceLedgerName, voucherNames::SALE_RETURN_RO, 0, $adjustment, "Cr", $now, $userId, $adjustmentLedgerId);
        }

        // The refund is paid in the same business action. Clear the temporary
        // customer credit created by the return note and credit the selected
        // settlement ledger, preserving the payment mode in the source row.
        $settlementLedgerId = strtoupper(trim(strval($refundMode))) === "CASH" ? $cashLedgerId : $bankLedgerId;
        self::insertLedgerRow($pdo, $returnVoucherId, $invoiceId, $voucherNo, $fyear, $longDate, $partyLedgerId, $sourceLedgerName, "REFUND SETTLEMENT", $refundAmount, 0, "Dr", $now, $userId, $partyLedgerId);
        self::insertLedgerRow($pdo, $returnVoucherId, $invoiceId, $voucherNo, $fyear, $longDate, $partyLedgerId, $sourceLedgerName, "REFUND " . strtoupper(trim(strval($refundMode))), 0, $refundAmount, "Cr", $now, $userId, $settlementLedgerId);

        $refundUpdate = $pdo->prepare(
                "UPDATE " . tableName::RMS_REFUNDS . "
                 SET ACCOUNTING_VOUCHER_ID = ?, ACCOUNTING_VOUCHER_NO = ?, ACCOUNTING_STATUS = 'POSTED',
                     ACCOUNTING_POSTED_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?
                 WHERE ID = ? AND IS_ACTIVE = 1"
        );
        if (!$refundUpdate->execute([$returnVoucherId, $voucherNo, $now, $now, intval($userId), $refundId]) || $refundUpdate->rowCount() <= 0) {
            throw new RuntimeException("RETURN_ACCOUNTING_LINK_FAILED");
        }

        return [
            "ACCOUNTING_VOUCHER_ID" => $returnVoucherId,
            "ACCOUNTING_VOUCHER_NO" => $voucherNo,
            "ACCOUNTING_STATUS" => "POSTED",
            "ACCOUNTING_POSTED_ON" => $now
        ];
    }

    private static function normalizeLineItems($pdo, $invoiceId, $requestedLineItems) {
        $lineItems = array();
        if (is_array($requestedLineItems) && !empty($requestedLineItems)) {
            foreach ($requestedLineItems as $line) {
                if (is_array($line) && isset($line["ITEM"])) {
                    $lineItems[] = $line;
                }
            }
        }
        if (!empty($lineItems)) {
            return $lineItems;
        }

        $itemsQuery = $pdo->prepare(
                "SELECT * FROM " . tableName::T_INV_VOUCHER . "
                 WHERE MASTER_ID = ? AND MODULE_TYPE = 'SALE' AND IS_ACTIVE = 1 ORDER BY ID ASC"
        );
        $itemsQuery->execute([intval($invoiceId)]);
        foreach ($itemsQuery->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $billedQty = max(0, floatval(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : (isset($item["QNTY"]) ? $item["QNTY"] : 0)));
            if ($billedQty <= 0) {
                continue;
            }
            $total = floatval(isset($item["TOTAL_AMOUNT_INCL_TAX"]) ? $item["TOTAL_AMOUNT_INCL_TAX"] : (isset($item["TOTAL_AMOUNT"]) ? $item["TOTAL_AMOUNT"] : 0));
            $tax = floatval(isset($item["TOTAL_TAX_AMOUNT"]) ? $item["TOTAL_TAX_AMOUNT"] : (isset($item["TOTAL_TAX"]) ? $item["TOTAL_TAX"] : (isset($item["TAX_AMOUNT"]) ? $item["TAX_AMOUNT"] : 0)));
            $lineItems[] = [
                "ITEM" => $item,
                "RETURN_QTY" => $billedQty,
                "UNIT_AMOUNT_INCL_TAX" => round($total / $billedQty, 6),
                "TAX_AMOUNT" => round($tax, 6),
                "TOTAL_AMOUNT_INCL_TAX" => round($total, 6)
            ];
        }
        return $lineItems;
    }

    private static function voucherMapping($pdo) {
        $mapping = array(
            "PARTY_LEDGER_ID" => 1,
            "AC_LEDGER_ID" => intval(DefaultLedgers::SALE_ACCOUNT),
            "GST_LEDGER_ID" => 0,
            "VAT_LEDGER_ID" => 6,
            "EXTRA_CHARGE_LEDGER_ID" => 8,
            "ADJUSTMENT_LEDGER_ID" => 10,
            "CASH_LEDGER_ID" => intval(DefaultLedgers::CASH),
            "BANK_LEDGER_ID" => 15
        );
        try {
            $query = $pdo->query(
                    "SELECT * FROM " . tableName::T_INV_VOUCHER_TYPES . "
                     WHERE CATEGORY_NAME = 'SALE RETURN' AND IS_ACTIVE = 1 LIMIT 1"
            );
            $row = $query->fetch(PDO::FETCH_ASSOC);
            if (is_array($row)) {
                foreach ($mapping as $key => $fallback) {
                    if (isset($row[$key]) && intval($row[$key]) > 0) {
                        $mapping[$key] = intval($row[$key]);
                    }
                }
            }
        } catch (Throwable $exception) {
            // The defaults preserve a usable accounting path on older tenant
            // databases while the migration/schema gate remains authoritative.
        }
        return $mapping;
    }

    private static function insertLedgerRow($pdo, $masterId, $invoiceId, $voucherNo, $fyear, $longDate, $partyLedgerId, $ledgerName, $vchType, $debit, $credit, $crdr, $now, $userId, $ledgerId = 0) {
        $ledgerId = intval($ledgerId) > 0 ? intval($ledgerId) : intval($partyLedgerId);
        self::insertVoucherRow($pdo, [
            "MASTER_ID" => intval($masterId),
            "MODULE_TYPE" => voucherNames::SALE_RETURN,
            "MODULE_ID" => intval($masterId),
            "LONGDATE" => intval($longDate),
            "LEDGER_ID" => intval($partyLedgerId),
            "LEDGER_ID_AC" => $ledgerId,
            "LEDGER_NAME" => $ledgerName,
            "VCH_TYPE" => $vchType,
            "VCH_NO" => $voucherNo,
            "VOUCHER_GROUP" => voucherGroup::SALE_RETURN,
            "CATEGORY" => "SALE RETURN",
            "ITEM_ID" => 0,
            "VCH_INV_ID" => intval($invoiceId),
            "ITEM_NAME" => "",
            "FYEAR" => $fyear,
            "PRICING_ID" => 0,
            "QNTY_BILLED" => 0,
            "IO_TYPE" => "",
            "QNTY" => 0,
            "QNTY_CAL" => 0,
            "QNTY_UNIT" => "",
            "UNIT" => "",
            "PRICE_INCL_TAX" => 0,
            "PRICE_EXCL_TAX" => 0,
            "TOTAL_AMOUNT" => 0,
            "TOTAL_AMOUNT_INCL_TAX" => 0,
            "TOTAL_AMOUNT_EXCL_TAX" => 0,
            "TOTAL_TAX_AMOUNT" => 0,
            "TOTAL_TAX" => 0,
            "TAX_AMOUNT" => 0,
            "DEBIT" => round(floatval($debit), 2),
            "CREDIT" => round(floatval($credit), 2),
            "CRDR" => $crdr,
            "BALANCE" => round(floatval($debit) - floatval($credit), 2),
            "PARTICULARS" => "SALE RETURN : " . $voucherNo,
            "DESCRIPTION" => $vchType . " / RMS REFUND",
            "CREATE_ON" => $now,
            "CREATE_BY" => intval($userId),
            "UPDATE_ON" => $now,
            "UPDATE_BY" => intval($userId),
            "IS_ACTIVE" => 1
        ]);
    }

    private static function insertVoucherRow($pdo, $row) {
        $columns = [
            "MASTER_ID", "MODULE_TYPE", "MODULE_ID", "LONGDATE", "LEDGER_ID", "LEDGER_ID_AC", "LEDGER_NAME",
            "VCH_TYPE", "VCH_NO", "VOUCHER_GROUP", "CATEGORY", "ITEM_ID", "VCH_INV_ID", "ITEM_NAME", "FYEAR",
            "PRICING_ID", "QNTY_BILLED", "IO_TYPE", "QNTY", "QNTY_CAL", "QNTY_UNIT", "UNIT", "PRICE_INCL_TAX",
            "PRICE_EXCL_TAX", "TOTAL_AMOUNT", "TOTAL_AMOUNT_INCL_TAX", "TOTAL_AMOUNT_EXCL_TAX", "TOTAL_TAX_AMOUNT",
            "TOTAL_TAX", "TAX_AMOUNT", "DEBIT", "CREDIT", "CRDR", "BALANCE", "PARTICULARS", "DESCRIPTION",
            "CREATE_ON", "CREATE_BY", "UPDATE_ON", "UPDATE_BY", "IS_ACTIVE"
        ];
        $placeholders = implode(", ", array_fill(0, count($columns), "?"));
        $values = array();
        foreach ($columns as $column) {
            $values[] = isset($row[$column]) ? $row[$column] : 0;
        }
        $stmt = $pdo->prepare(
                "INSERT INTO " . tableName::T_INV_VOUCHER . " (" . implode(", ", $columns) . ") VALUES (" . $placeholders . ")"
        );
        if (!$stmt->execute($values)) {
            throw new RuntimeException("RETURN_ACCOUNTING_POST_FAILED");
        }
    }
}

