<?php

require_once __DIR__ . '/GstBookVouchers.php';

class Gstr1Summary extends GstBookVouchers {
    const SECTIONS = [
        'B2B' => ['Business to Business', '4, 6B, 6C'],
        'B2CL' => ['Business to Consumer (Large)', '5'],
        'B2CS' => ['Business to Consumer (Small)', '7'],
        'CDNR' => ['Credit/Debit Notes – Registered', '9B'],
        'CDNUR' => ['Credit/Debit Notes – Unregistered', '9B'],
        'EXP' => ['Exports', '6A'],
        'AT' => ['Advances Received', '11A'],
        'ATADJ' => ['Adjustments to Advances', '11B'],
        'EXEMP' => ['Nil-rated, Exempt and Non-GST Supplies', '8'],
        'HSN' => ['HSN/SAC Summary', '12']
    ];
    const AMOUNTS = ['TAXABLE' => 'Taxable / supply value', 'IGST' => 'IGST', 'CGST' => 'CGST', 'SGST' => 'SGST/UTGST', 'CESS' => 'Cess'];
    const OUTWARD_TYPES = ['SALE', 'SALE RETURN', 'CREDIT NOTE', 'DEBIT NOTE'];
    const EXEMPT_MARKERS = ['EXEMPT', 'EXEMPTED', 'NIL', 'NIL RATED', 'NIL-RATED', 'NON GST', 'NON-GST', 'VAT'];

    public function summarize($range, $gstin, $advances) {
        list($vouchers, $itemTotals) = $this->voucherData($range, $gstin, self::OUTWARD_TYPES, true);
        $lines = $this->lineGroups($range, $gstin);
        $empty = ['COUNT' => 0] + array_fill_keys(array_keys(self::AMOUNTS), 0);
        $rows = array_fill_keys(array_keys(self::SECTIONS), $empty);
        $rows['AT'] = isset($advances['AT']) ? $advances['AT'] : null;
        $rows['ATADJ'] = isset($advances['ATADJ']) ? $advances['ATADJ'] : null;
        $hsn = [];
        $issues = [];

        foreach ($vouchers as $voucher) {
            $id = $voucher['ID'];
            $isNote = $voucher['VCH_TYPE'] !== 'SALE';
            $sign = in_array($voucher['VCH_TYPE'], ['SALE RETURN', 'CREDIT NOTE'], true) ? -1 : 1;
            $taxable = self::paise($voucher['TAXABLE_VALUE']);
            $items = isset($lines[$id]) ? $lines[$id] : [];
            $gross = self::paise($voucher['GRAND_TOTAL']);
            $tax = self::paise($voucher['TAX_AMOUNT']);
            if (!$items && $taxable === 0 && $gross === 0 && $tax === 0) {
                continue;
            }
            $savedBuyer = $voucher['BUYER_GSTN'];
            if ($isNote && trim((string) $savedBuyer) === '' && $voucher['SOURCE_GSTIN'] !== null) {
                $savedBuyer = $voucher['SOURCE_GSTIN'];
            }
            $buyer = strtoupper(trim((string) ($savedBuyer !== null ? $savedBuyer : $voucher['PARTY_GSTIN'])));
            if (in_array($buyer, ['URP', 'NA', 'N/A', 'UNREGISTERED', '-'], true) ||
                    ($voucher['BUYER_GSTN'] === null && in_array(strtoupper(trim((string) $voucher['IS_GST_REGISTERED'])), ['NO', 'N'], true))) {
                $buyer = '';
            }
            $classification = $this->supplyClassification($voucher);
            if ($voucher['SOURCE_DATE'] && $classification === '') {
                $classification = $this->supplyClassification(['SUPPLY_TYPE' => $voucher['SOURCE_SUPPLY'], 'EXPORT_TYPE' => $voucher['SOURCE_EXPORT']]);
            }
            $registered = preg_match('/^\d{2}[A-Z0-9]{13}$/D', $buyer) === 1;
            $totals = isset($itemTotals[$id]) ? $itemTotals[$id] : null;
            $rcmItems = isset($totals['RCM_ITEMS']) ? (int) $totals['RCM_ITEMS'] : 0;
            $taxes = $this->voucherTaxes($voucher, $totals, $gstin, true);
            $reason = '';
            if ($isNote && $voucher['VCH_TYPE'] !== 'SALE RETURN' && !$voucher['SOURCE_DATE']) {
                $reason = 'Accounting note needs an outward supply or GST reference.';
            } elseif ($buyer !== '' && !$registered && $classification !== 'export') {
                $reason = 'Check the recipient GSTIN/UIN.';
            } elseif ($classification === 'review') {
                $reason = 'Check the export supply classification.';
            } elseif ($taxes === null) {
                $reason = 'The GST amounts could not be reconciled by tax head.';
            }
            if ($reason !== '') {
                $this->issue($issues, $voucher, $reason);
                continue;
            }

            $exempt = 0;
            $hasExempt = false;
            if ($classification === '' && !self::yes($voucher['IS_GST_RCM'])) {
                foreach ($items as $line) {
                    if ((in_array(strtoupper(trim((string) $line['TAX_TYPE'])), self::EXEMPT_MARKERS, true) ||
                         in_array(strtoupper(trim((string) $line['TAX_CLASS'])), self::EXEMPT_MARKERS, true)) &&
                        self::paise($line['GST']) === 0 && self::paise($line['CESS']) === 0) {
                        $exempt += self::paise($line['TAXABLE']);
                        $hasExempt = true;
                    }
                }
                if (!$hasExempt && in_array(strtoupper(trim((string) $voucher['TAX_NAME'])), self::EXEMPT_MARKERS, true) &&
                        $taxes['IGST'] + $taxes['CGST'] + $taxes['SGST'] + $taxes['CESS'] === 0) {
                    $exempt = $taxable;
                    $hasExempt = true;
                }
            }
            if ($hasExempt) {
                $this->add($rows['EXEMP'], ['TAXABLE' => $exempt], $sign);
            }

            $section = null;
            $taxHeads = array_intersect_key($taxes, self::AMOUNTS);
            $netTaxable = $taxable - $exempt;
            if ($classification === 'export') {
                $section = $isNote ? 'CDNUR' : 'EXP';
            } elseif ($classification === 'registered' && !$registered) {
                $this->issue($issues, $voucher, 'A registered GSTIN is needed for the marked supply.');
            } elseif (!$netTaxable && $hasExempt && array_sum($taxHeads) === 0) {
                // This voucher is covered by EXEMP.
            } elseif ($classification !== 'registered' && array_sum($taxHeads) === 0 && !self::yes($voucher['IS_GST_RCM']) &&
                    $rcmItems === 0 &&
                    !array_filter($items, static function ($line) { return (float) $line['RATE'] > 0; })) {
                $this->issue($issues, $voucher, 'Check whether the zero-tax supply is exempt, nil-rated or outside GST.');
            } elseif ($registered) {
                $section = $isNote ? 'CDNR' : 'B2B';
            } else {
                $section = $this->consumerSection($voucher, $gstin, $taxes, $isNote);
                if ($section === null) {
                    $this->issue($issues, $voucher, 'Check the place of supply or link the original consumer invoice.');
                }
            }
            if ($section !== null) {
                $this->add($rows[$section], ['TAXABLE' => $netTaxable] + $taxHeads, $sign);
            }
            if ($section !== null || $hasExempt) {
                $lineTax = self::paise(array_sum(array_column($items, 'GST'))) + self::paise(array_sum(array_column($items, 'CESS')));
                if ($items && abs($lineTax - array_sum($taxHeads)) > 2) {
                    $this->issue($issues, $voucher, 'HSN line tax differs from the voucher tax.');
                }
                $this->addHsn($hsn, $issues, $voucher, $items, $registered && $classification !== 'export' ? 'B2B' : 'B2C', $sign);
            }
        }

        ksort($hsn, SORT_NATURAL);
        $hsn = array_values($hsn);
        $rows['HSN'] = ['COUNT' => count($hsn), 'TAXABLE' => array_sum(array_column($hsn, 'TAXABLE')),
            'GST_TOTAL' => array_sum(array_column($hsn, 'GST_TOTAL'))];
        return compact('rows', 'hsn', 'issues');
    }

    private function supplyClassification($voucher) {
        $supply = strtoupper(trim((string) $voucher['SUPPLY_TYPE']));
        $export = strtoupper(trim((string) $voucher['EXPORT_TYPE']));
        if (in_array($supply, ['SEZWP', 'SEZWOP', 'DEXP'], true)) {
            return 'registered';
        }
        if (in_array($supply, ['EXPWP', 'EXPWOP'], true) ||
                in_array($export, ['EXPWP', 'EXPWOP', 'WITH PAYMENT', 'WITHOUT PAYMENT', 'EXPORT', 'WPAY', 'WOPAY', 'WP', 'WOP'], true)) {
            return 'export';
        }
        return in_array($export, ['', 'NA', 'N/A', 'NONE'], true) ? '' : 'review';
    }

    private function consumerSection($voucher, $gstin, $taxes, $isNote) {
        $interstate = null;
        $mode = strtoupper(trim((string) ($voucher['SOURCE_INTERSTATE'] ?: $voucher['IS_INTERSTATE'])));
        if (self::yes($mode)) {
            $interstate = true;
        } elseif (in_array($mode, ['N', 'NO'], true) || self::yes($voucher['IGST_ON_INTRA'])) {
            $interstate = false;
        } elseif (!empty($voucher['SOURCE_PLACE']) || !empty($voucher['GST_PLACE_OF_SUPPLY']) || !empty($voucher['PARTY_STATE'])) {
            $voucher['GST_PLACE_OF_SUPPLY'] = $voucher['SOURCE_PLACE'] ?: $voucher['GST_PLACE_OF_SUPPLY'];
            $interstate = $this->inferInterstate($voucher, $gstin, true);
        } elseif ($taxes['IGST'] !== 0 || $taxes['CGST'] !== 0 || $taxes['SGST'] !== 0) {
            $interstate = $taxes['IGST'] !== 0;
        }
        if ($interstate === false) {
            return 'B2CS';
        }
        if ($isNote && !$voucher['SOURCE_DATE']) {
            return null;
        }
        $date = $voucher['SOURCE_DATE'] ?: $voucher['LONGDATE'];
        $gross = self::paise($isNote ? $voucher['SOURCE_TOTAL'] : $voucher['GRAND_TOTAL']);
        $threshold = date('Y-m', $date) < '2024-08' ? 25000000 : 10000000;
        if ($gross <= $threshold) {
            return 'B2CS';
        }
        return $interstate === true ? ($isNote ? 'CDNUR' : 'B2CL') : null;
    }

    private function lineGroups($range, $gstin) {
        $query = $this->db->select([
            'IV.ID AS VOUCHER_ID', 'TRIM(ITEM.HSN_CODE) AS HSN',
            "COALESCE(NULLIF(TRIM(ITEM.GST_UQC), ''), NULLIF(TRIM(ITEM.QNTY_UNIT), ''), ITEM.UNIT, '') AS UQC",
            'COALESCE(NULLIF(ITEM.GST_PERCENTAGE, 0), ITEM.TAX_PERCENTAGE, 0) AS RATE',
            'ITEM.TAX_TYPE', 'ITEM.TAX_CLASS', 'SUM(ITEM.QNTY_BILLED) AS QUANTITY', 'SUM(ITEM.TOTAL_AMOUNT_EXCL_TAX) AS TAXABLE',
            'SUM(ITEM.TOTAL_TAX_AMOUNT) AS GST', 'SUM(ITEM.TOTAL_CESS_AMOUNT) AS CESS'
        ], tableName::INV_VOUCHER_MASTER . ' IV')->innerJoin(tableName::INV_VOUCHER_ITEM . ' ITEM', 'ITEM.MASTER_ID', 'IV.ID');
        $query = $this->activeItems($this->scope($query, $range, $gstin, self::OUTWARD_TYPES))
                ->groupBy('IV.ID, HSN, UQC, RATE, ITEM.TAX_TYPE, ITEM.TAX_CLASS');
        $lines = [];
        foreach ($this->read($query) as $line) {
            $lines[$line['VOUCHER_ID']][] = $line;
        }
        return $lines;
    }

    private function addHsn(&$hsn, &$issues, $voucher, $lines, $category, $sign) {
        $missing = !$lines;
        foreach ($lines as $line) {
            if (trim((string) $line['HSN']) === '') {
                $missing = true;
                continue;
            }
            $key = implode('|', [$category, $line['HSN'], $line['UQC'], $line['RATE']]);
            if (!isset($hsn[$key])) {
                $hsn[$key] = ['CATEGORY' => $category, 'HSN' => $line['HSN'], 'UQC' => $line['UQC'],
                    'RATE' => $line['RATE'], 'QUANTITY' => 0, 'TAXABLE' => 0, 'GST_TOTAL' => 0, 'CESS' => 0];
            }
            $quantity = (float) $line['QUANTITY'];
            $hsn[$key]['QUANTITY'] += $sign < 0 ? -abs($quantity) : $quantity;
            $value = self::paise($line['TAXABLE']);
            $gst = self::paise($line['GST']) + self::paise($line['CESS']);
            $cess = self::paise($line['CESS']);
            $hsn[$key]['TAXABLE'] += $sign < 0 ? -abs($value) : $value;
            $hsn[$key]['GST_TOTAL'] += $sign < 0 ? -abs($gst) : $gst;
            $hsn[$key]['CESS'] += $sign < 0 ? -abs($cess) : $cess;
        }
        if ($missing) {
            $this->issue($issues, $voucher, 'No HSN/SAC is recorded for one or more lines.');
        }
    }

    private function add(&$row, $values, $sign) {
        $row['COUNT']++;
        foreach ($values as $key => $value) {
            $row[$key] += $sign < 0 ? -abs($value) : $value;
        }
    }

    private function issue(&$issues, $voucher, $reason) {
        $issues[] = ['date' => date('Y-m-d', $voucher['LONGDATE']), 'number' => $voucher['VCH_NO'],
            'type' => $voucher['VCH_TYPE'], 'reason' => $reason];
    }
}
