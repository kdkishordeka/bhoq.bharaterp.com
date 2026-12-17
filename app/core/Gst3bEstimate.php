<?php

require_once __DIR__ . '/GstBookVouchers.php';

class Gst3bEstimate extends GstBookVouchers {
    const HEADS = ['IGST' => 'IGST', 'CGST' => 'CGST', 'SGST' => 'SGST/UTGST', 'CESS' => 'Cess'];
    const ROWS = [
        'sales' => 'Outward invoices and linked debit notes with GST',
        'sales_returns' => 'Less outward credit notes',
        'net_outward' => 'Net outward GST',
        'other_outward' => 'Outward vouchers with zero GST or recipient reverse charge',
        'purchases' => 'Purchase GST recorded in books',
        'purchase_returns' => 'Less purchase debit notes',
        'net_purchase' => 'Net purchase GST in books',
        'purchase_rcm' => 'Reverse-charge purchases flagged in books',
        'review' => 'Vouchers awaiting review'
    ];
    const TYPES = ['SALE', 'SALE RETURN', 'PURCHASE', 'PURCHASE RETURN', 'DEBIT NOTE', 'CREDIT NOTE'];
    public function summarize($range, $gstin) {
        list($vouchers, $items) = $this->voucherData($range, $gstin, self::TYPES, true);
        return $this->consolidate($vouchers, $items, $gstin);
    }

    private function consolidate($vouchers, $itemsByVoucher, $gstin) {
        $empty = ['COUNT' => 0, 'TAXABLE' => 0, 'RECORDED_TAX' => 0, 'STATE_CESS' => 0] + array_fill_keys(array_keys(self::HEADS), 0);
        $rows = array_fill_keys(array_keys(self::ROWS), $empty);
        $issues = [];
        $omittedOutward = 0;

        foreach ($vouchers as $voucher) {
            $items = isset($itemsByVoucher[$voucher['ID']]) ? $itemsByVoucher[$voucher['ID']] : null;
            $rawTax = self::paise($voucher['TAX_AMOUNT']);
            $taxable = self::paise($voucher['TAXABLE_VALUE']);
            if ($items === null && $rawTax === 0 && $taxable === 0 && self::paise($voucher['GRAND_TOTAL']) === 0) {
                continue;
            }
            $isAccountingNote = in_array($voucher['VCH_TYPE'], ['DEBIT NOTE', 'CREDIT NOTE'], true);
            if ($isAccountingNote && !$voucher['SOURCE_DATE'] && $taxable === 0 && $rawTax === 0 && !$items) {
                continue;
            }
            $outward = in_array($voucher['VCH_TYPE'], ['SALE', 'SALE RETURN'], true) || $isAccountingNote;
            $isReturn = in_array($voucher['VCH_TYPE'], ['SALE RETURN', 'PURCHASE RETURN', 'CREDIT NOTE'], true);
            $sign = $isReturn ? -1 : 1;
            $rcm = self::yes($voucher['IS_GST_RCM']);
            $rcmItems = isset($items['RCM_ITEMS']) ? (int) $items['RCM_ITEMS'] : 0;
            $reason = '';
            if ($isAccountingNote && !$voucher['SOURCE_DATE']) {
                $reason = 'Accounting note needs an outward supply or GST reference.';
            } elseif ($rcmItems > 0 && $rcmItems < (int) $items['ITEM_COUNT']) {
                $reason = 'Mixed reverse-charge and regular items.';
            } elseif ($outward && (!in_array(strtoupper(trim((string) $voucher['EXPORT_TYPE'])), ['', 'N/A', 'NA', 'NONE'], true) ||
                    in_array(strtoupper(trim((string) ($voucher['SUPPLY_TYPE'] ?: $voucher['SOURCE_SUPPLY']))), ['EXPWP', 'EXPWOP', 'SEZWP', 'SEZWOP', 'DEXP'], true))) {
                $reason = 'Export, SEZ or deemed export needs separate return treatment.';
            }
            $rcm = $rcm || $rcmItems > 0;
            $taxes = $this->voucherTaxes($voucher, $items, $gstin, $outward);
            if ($reason === '' && $taxes === null) {
                $reason = 'Recorded GST could not be reconciled by tax head.';
            }

            if ($reason !== '') {
                $bucket = 'review';
                $taxes = [];
                $issues[] = [
                    'type' => $voucher['VCH_TYPE'], 'number' => $voucher['VCH_NO'],
                    'date' => date('Y-m-d', $voucher['LONGDATE']), 'reason' => $reason,
                    'recordedTax' => $sign < 0 ? -abs($rawTax) : $rawTax
                ];
                if ($outward) {
                    $omittedOutward++;
                }
            } elseif ($outward && ($rcm || array_sum(array_intersect_key($taxes, self::HEADS)) === 0)) {
                $bucket = 'other_outward';
            } elseif ($outward) {
                $bucket = $isReturn ? 'sales_returns' : 'sales';
            } elseif ($rcm) {
                $bucket = 'purchase_rcm';
            } else {
                $bucket = $isReturn ? 'purchase_returns' : 'purchases';
            }

            $rows[$bucket]['COUNT']++;
            $rows[$bucket]['TAXABLE'] += $isReturn ? -abs($taxable) : $taxable;
            $rows[$bucket]['RECORDED_TAX'] += $isReturn ? -abs($rawTax) : $rawTax;
            foreach ($taxes as $head => $amount) {
                $rows[$bucket][$head] += $isReturn ? -abs($amount) : $amount;
            }
        }

        foreach ($empty as $key => $zero) {
            $rows['net_outward'][$key] = $rows['sales'][$key] + $rows['sales_returns'][$key];
            $rows['net_purchase'][$key] = $rows['purchases'][$key] + $rows['purchase_returns'][$key];
        }
        return ['rows' => $rows, 'issues' => $issues, 'omittedOutward' => $omittedOutward];
    }

    public static function cashEstimate($outward, $credit, $reverseCharge) {
        $cash = [];
        foreach (self::HEADS as $head => $label) {
            $cash[$head] = max(0, $outward[$head]);
        }
        $used = min($cash['IGST'], $credit['IGST']);
        $cash['IGST'] -= $used;
        $credit['IGST'] -= $used;

        // Apply excess IGST credit where own-head credit would leave a cash balance.
        foreach (['CGST', 'SGST'] as $head) {
            $used = min(max(0, $cash[$head] - $credit[$head]), $credit['IGST']);
            $cash[$head] -= $used;
            $credit['IGST'] -= $used;
        }
        foreach (['CGST', 'SGST'] as $head) {
            $used = min($cash[$head], $credit['IGST']);
            $cash[$head] -= $used;
            $credit['IGST'] -= $used;
        }
        foreach (['CGST', 'SGST'] as $head) {
            $used = min($cash[$head], $credit[$head]);
            $cash[$head] -= $used;
            $cash['IGST'] -= min($cash['IGST'], $credit[$head] - $used);
        }
        $cash['CESS'] -= min($cash['CESS'], $credit['CESS']);
        foreach (self::HEADS as $head => $label) {
            $cash[$head] += $reverseCharge[$head];
        }
        return $cash;
    }
}
