<?php

class SaleInvoiceQuantity {
    public static function freeInEnteredUnit(array $line) {
        $freeStock = isset($line['QNTY_UNBILLED']) ? (float) $line['QNTY_UNBILLED'] : 0.0;
        $billedStock = isset($line['QNTY_BILLED']) ? (float) $line['QNTY_BILLED'] : 0.0;
        $billedEntered = isset($line['QNTY']) ? (float) $line['QNTY'] : 0.0;

        if ($freeStock <= 0) {
            return 0.0;
        }
        if ($billedStock > 0 && $billedEntered > 0) {
            return $freeStock * $billedEntered / $billedStock;
        }

        $unit = isset($line['QNTY_UNIT']) ? (string) $line['QNTY_UNIT'] : '';
        $mainUnit = isset($line['UNIT']) ? $line['UNIT'] : '';
        $stockUnit = isset($line['ALT_UNIT']) ? $line['ALT_UNIT'] : '';
        $conversion = isset($line['UNIT_CONVERSION']) ? (float) $line['UNIT_CONVERSION'] : 0.0;
        return $unit !== '' && $unit === $mainUnit && $unit !== $stockUnit && $conversion > 0
            ? $freeStock / $conversion
            : $freeStock;
    }

    public static function invoiceCell(array $line, $stockUnit = false) {
        $quantityField = $stockUnit ? 'QNTY_BILLED' : 'QNTY';
        $unitField = $stockUnit ? 'ALT_UNIT' : 'QNTY_UNIT';
        $quantity = isset($line[$quantityField]) ? $line[$quantityField] : '';
        $unit = isset($line[$unitField]) ? $line[$unitField] : '';
        $freeStock = isset($line['QNTY_UNBILLED']) ? (float) $line['QNTY_UNBILLED'] : 0.0;
        $free = $stockUnit ? $freeStock : self::freeInEnteredUnit($line);
        $billed = htmlspecialchars(trim($quantity . ' ' . $unit), ENT_QUOTES, 'UTF-8');
        if ($free <= 0) {
            return $billed;
        }

        $freeQuantity = rtrim(rtrim(number_format($free, 12, '.', ''), '0'), '.');
        $freeText = htmlspecialchars(trim($freeQuantity . ' ' . $unit), ENT_QUOTES, 'UTF-8');
        return 'Bill Qty ' . $billed . '<br>Free Qty ' . $freeText;
    }

    public static function gstUnit(array $line, array $units = []) {
        $selectedUnit = isset($line['QNTY_UNIT']) ? trim((string) $line['QNTY_UNIT']) : '';
        $mainUnit = isset($line['UNIT']) ? trim((string) $line['UNIT']) : '';
        $unit = strtoupper($selectedUnit ?: $mainUnit);
        $unit = isset($units[$unit]) ? $units[$unit] : $unit;
        $aliases = ['NO' => 'NOS', 'NUMBER' => 'NOS', 'NUMBERS' => 'NOS', 'KG' => 'KGS', 'G' => 'GMS', 'L' => 'LTR',
            'M' => 'MTR', 'BT' => 'BTL', 'CM' => 'CMS', 'DZ' => 'DOZ', 'PKT' => 'PAC', 'ML' => 'MLT', 'KM' => 'KME', 'MTRS' => 'MTR'];
        return isset($aliases[$unit]) ? $aliases[$unit] : $unit;
    }
}
