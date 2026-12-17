<?php

class SaleLineQuantities {

    public static function issued(array $line) {
        $billed = (float) (isset($line['QNTY_BILLED']) ? $line['QNTY_BILLED'] : 0);
        $free = (float) (isset($line['QNTY_UNBILLED']) ? $line['QNTY_UNBILLED'] : 0);
        return $free == 0.0 ? $billed : round($billed + $free, 12);
    }

    public static function normalize(array $line, array $product) {
        $billed = self::quantity(isset($line['QNTY']) ? $line['QNTY'] : null);
        $free = self::quantity(isset($line['FREE_QTY']) ? $line['FREE_QTY'] : 0);
        if ($billed <= 0 || $free < 0) {
            throw new InvalidArgumentException('INVALID_SALE_QUANTITY');
        }

        $scale = max(0, min(12, (int) (isset($product['UNIT_DECIMAL_SCALE']) ? $product['UNIT_DECIMAL_SCALE'] : 0)));
        if (abs($billed - round($billed, $scale)) > 1.0e-12 || abs($free - round($free, $scale)) > 1.0e-12) {
            throw new InvalidArgumentException('INVALID_SALE_QUANTITY_PRECISION');
        }

        $unit = (string) (isset($product['UNIT']) ? $product['UNIT'] : '');
        $alternateUnit = (string) (isset($product['ALT_UNIT']) ? $product['ALT_UNIT'] : '');
        $selectedUnit = (string) (isset($line['QNTY_UNIT']) ? $line['QNTY_UNIT'] : '');
        if ($selectedUnit === '' || ($selectedUnit !== $unit && $selectedUnit !== $alternateUnit)) {
            throw new InvalidArgumentException('INVALID_SALE_QUANTITY_UNIT');
        }

        $conversion = (float) (isset($product['UNIT_CONVERSION']) ? $product['UNIT_CONVERSION'] : 1);
        if ($conversion <= 0 || !is_finite($conversion)) {
            $conversion = 1;
        }
        $factor = $alternateUnit !== '' && $alternateUnit !== $unit && $selectedUnit === $unit ? $conversion : 1;

        $line['UNIT'] = $unit;
        $line['ALT_UNIT'] = $alternateUnit;
        $line['UNIT_CONVERSION'] = $conversion;
        $line['UNIT_DECIMAL_SCALE'] = $scale;
        $line['QNTY'] = $billed;
        $line['QNTY_BILLED'] = $billed * $factor;
        $line['QNTY_UNBILLED'] = $free * $factor;
        $line['QNTY_SHIPPED'] = self::issued($line);
        $line['QNTY_CAL'] = -($billed + $free);
        if (!is_finite($line['QNTY_SHIPPED'])) {
            throw new InvalidArgumentException('INVALID_SALE_QUANTITY');
        }

        $totalInSaleUnit = $billed + $free;
        $line['COST_TOTAL'] = (float) (isset($line['COST']) ? $line['COST'] : 0) * $totalInSaleUnit;
        $line['COST_TOTAL_INCL_TAX'] = (float) (isset($line['COST_INCL_TAX']) ? $line['COST_INCL_TAX'] : 0) * $totalInSaleUnit;
        $line['COST_TOTAL_EXCL_TAX'] = (float) (isset($line['COST_EXCL_TAX']) ? $line['COST_EXCL_TAX'] : 0) * $totalInSaleUnit;
        $revenue = (float) (isset($line['TOTAL_AMOUNT_EXCL_TAX']) ? $line['TOTAL_AMOUNT_EXCL_TAX'] : 0);
        $cost = $line['COST_TOTAL_EXCL_TAX'];
        $line['PROFIT_AMOUNT'] = $revenue - $cost;
        $line['MARGIN_PERCENTAGE'] = $revenue > 0 ? $line['PROFIT_AMOUNT'] * 100 / $revenue : 0;
        $line['MARKUP_PERCENTAGE'] = $cost > 0 ? $line['PROFIT_AMOUNT'] * 100 / $cost : 0;
        return $line;
    }

    private static function quantity($value) {
        if (!is_numeric($value) || !is_finite((float) $value)) {
            throw new InvalidArgumentException('INVALID_SALE_QUANTITY');
        }
        return (float) $value;
    }
}
