<?php

class SaleLinkedReturn {
    const REFERENCE_TYPE = 'SALE LINE RETURN';

    public static function line(array $source, array $returned, $billQty, $freeQty) {
        $billedEntered = (float) $source['QNTY'];
        $billedStock = (float) $source['QNTY_BILLED'];
        $freeStock = (float) $source['QNTY_UNBILLED'];
        if ($billedEntered <= 0 || $billedStock <= 0 || $freeStock <= 0) {
            throw new DomainException('LINKED_RETURN_SOURCE_UNAVAILABLE');
        }

        $billQty = self::quantity($billQty, $source);
        $freeQty = self::quantity($freeQty, $source);
        if ($billQty + $freeQty <= 0) {
            throw new DomainException('INVALID_LINKED_RETURN_QUANTITY');
        }
        $factor = $billedStock / $billedEntered;
        $returnBilled = $billQty * $factor;
        $returnFree = $freeQty * $factor;
        $newBilled = (float) (isset($returned['QNTY_BILLED']) ? $returned['QNTY_BILLED'] : 0) + $returnBilled;
        $newFree = (float) (isset($returned['QNTY_UNBILLED']) ? $returned['QNTY_UNBILLED'] : 0) + $returnFree;
        $exceedsBilled = round($newBilled / $factor, 12) > round($billedEntered, 12);
        $exceedsFree = round($newFree / $factor, 12) > round($freeStock / $factor, 12);
        if ($exceedsBilled || $exceedsFree) {
            throw new DomainException('LINKED_RETURN_QUANTITY_EXCEEDED');
        }

        $fields = [
            'BATCH_NO', 'ITEM_ID', 'ITEM_CODE', 'ITEM_NAME', 'HSN_CODE', 'GST_UQC', 'PRICING_ID',
            'QNTY_UNIT', 'UNIT', 'ALT_UNIT', 'UNIT_CONVERSION', 'UNIT_DECIMAL_SCALE', 'ITEM_CURRENCY',
            'CONVERSION_RATE', 'TAX_NAME', 'TAX_CLASS', 'TAX_TYPE', 'TAX_CAL_TYPE', 'IS_INCLUSIVE_OF_TAX',
            'TAX_PERCENTAGE', 'GST_PERCENTAGE', 'VAT_TAX_PERCENTAGE', 'CESS_PERCENTAGE',
            'COST', 'COST_INCL_TAX', 'COST_EXCL_TAX',
        ];
        $line = array_intersect_key($source, array_fill_keys($fields, true));
        $line += [
            'QNTY' => $billQty,
            'QNTY_BILLED' => $returnBilled,
            'QNTY_UNBILLED' => $returnFree,
            'QNTY_SHIPPED' => $returnBilled + $returnFree,
            'QNTY_CAL' => $billQty + $freeQty,
            'IO_TYPE' => 'IN',
            'REF_TYPE' => self::REFERENCE_TYPE,
            'REF_NO' => (string) $source['ID'],
        ];

        $billedRatio = min(1.0, $newBilled / $billedStock);
        $gross = self::credit($source, $returned, 'TOTAL_AMOUNT_INCL_TAX', $billQty, $billedRatio);
        $taxable = min($gross, self::credit($source, $returned, 'TOTAL_AMOUNT_EXCL_TAX', $billQty, $billedRatio));
        $tax = round($gross - $taxable, 2);
        $line += [
            'PRICE' => $billQty > 0 ? $gross / $billQty : 0,
            'PRICE_INCL_TAX' => $billQty > 0 ? $gross / $billQty : 0,
            'PRICE_EXCL_TAX' => $billQty > 0 ? $taxable / $billQty : 0,
            'ITEM_TOTAL' => $gross,
            'ITEM_TOTAL_INCL_TAX' => $gross,
            'ITEM_TOTAL_EXCL_TAX' => $taxable,
            'BILLED_AMOUNT' => $gross,
            'BILLED_AMOUNT_INCL_TAX' => $gross,
            'BILLED_AMOUNT_EXCL_TAX' => $taxable,
            'TOTAL_AMOUNT' => $gross,
            'TOTAL_AMOUNT_INCL_TAX' => $gross,
            'TOTAL_AMOUNT_EXCL_TAX' => $taxable,
            'TAX_AMOUNT' => $tax,
            'TOTAL_TAX_AMOUNT' => $tax,
            'TOTAL_TAX' => $tax,
            'COST_TOTAL' => (float) (isset($source['COST']) ? $source['COST'] : 0) * ($billQty + $freeQty),
            'COST_TOTAL_INCL_TAX' => (float) (isset($source['COST_INCL_TAX']) ? $source['COST_INCL_TAX'] : 0) * ($billQty + $freeQty),
            'COST_TOTAL_EXCL_TAX' => (float) (isset($source['COST_EXCL_TAX']) ? $source['COST_EXCL_TAX'] : 0) * ($billQty + $freeQty),
        ];
        foreach (['TOTAL_GST_AMOUNT', 'TOTAL_VAT_AMOUNT', 'TOTAL_CGST_VALUE', 'TOTAL_SGST_VALUE', 'TOTAL_IGST_VALUE', 'TOTAL_CESS_AMOUNT', 'TOTAL_STATE_CESS_VALUE'] as $field) {
            $line[$field] = round((float) (isset($source[$field]) ? $source[$field] : 0) * $billQty / $billedEntered, 6);
        }

        return $line;
    }

    private static function quantity($value, array $source) {
        $scale = max(0, min(12, (int) (isset($source['UNIT_DECIMAL_SCALE']) ? $source['UNIT_DECIMAL_SCALE'] : 0)));
        if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0
                || abs((float) $value - round((float) $value, $scale)) > 1e-12) {
            throw new DomainException('INVALID_LINKED_RETURN_QUANTITY');
        }

        return round((float) $value, $scale);
    }

    private static function credit(array $source, array $returned, $field, $billedQty, $billedRatio) {
        if ($billedQty === 0.0) {
            return 0;
        }

        return max(0, round(round((float) (isset($source[$field]) ? $source[$field] : 0) * $billedRatio, 2) - (float) (isset($returned[$field]) ? $returned[$field] : 0), 2));
    }
}
