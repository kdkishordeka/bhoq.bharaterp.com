<?php

/**
 * Shared decimal-safe RMS pricing primitives.
 *
 * The service intentionally returns field-level values so legacy request
 * handlers can adopt it incrementally without changing their response or
 * persistence contracts.
 */
class RmsCalculationService {

    public static function roundValue($value, $scale = 6) {
        return round(floatval($value), max(0, intval($scale)));
    }

    public static function percentageAmount($base, $percentage, $scale = 2) {
        $base = max(0, floatval($base));
        $percentage = max(0, floatval($percentage));
        return self::roundValue($base * ($percentage / 100), $scale);
    }

    public static function priceRule($regularPrice, $rule = array()) {
        $regularPrice = max(0, self::roundValue($regularPrice, 6));
        $rule = is_array($rule) ? $rule : array();
        $type = strtoupper(trim((string) (isset($rule["DISCOUNT_TYPE"]) ? $rule["DISCOUNT_TYPE"] : "PERCENTAGE")));
        $value = max(0, floatval(isset($rule["DISCOUNT_VALUE"]) ? $rule["DISCOUNT_VALUE"] : 0));
        if ($type === "FIXED_PRICE") {
            return self::roundValue($value, 6);
        }
        if ($type === "AMOUNT") {
            return self::roundValue(max(0, $regularPrice - $value), 6);
        }
        return self::roundValue(max(0, $regularPrice - ($regularPrice * $value / 100)), 6);
    }

    /**
     * Resolve one pricing-scheme rule from canonical item attributes.
     * Client-submitted discount values are intentionally not involved here.
     */
    public static function pricingSchemeDiscount($item, $scheme = array(), $rules = array()) {
        $item = is_array($item) ? $item : array();
        $scheme = is_array($scheme) ? $scheme : array();
        $rules = is_array($rules) ? $rules : array();

        $pricingId = intval(isset($item["PRICING_ID"]) ? $item["PRICING_ID"] : 0);
        $itemId = intval(isset($item["ITEM_ID"]) ? $item["ITEM_ID"] : 0);
        $categoryId = intval(isset($item["RMS_CATEGORY_ID"]) ? $item["RMS_CATEGORY_ID"] : (isset($item["CATEGORY_ID"]) ? $item["CATEGORY_ID"] : 0));
        $subcategoryId = intval(isset($item["RMS_SUBCATEGORY_ID"]) ? $item["RMS_SUBCATEGORY_ID"] : (isset($item["SUBCATEGORY_ID"]) ? $item["SUBCATEGORY_ID"] : (isset($item["GROUP_ID"]) ? $item["GROUP_ID"] : 0)));
        $itemName = strtolower(trim((string) (isset($item["ITEM_NAME"]) ? $item["ITEM_NAME"] : "")));
        $brandName = strtolower(trim((string) (isset($item["RMS_BRAND_NAME"]) ? $item["RMS_BRAND_NAME"] : (isset($item["BRAND_NAME"]) ? $item["BRAND_NAME"] : ""))));
        $qty = max(0, self::roundValue(isset($item["QNTY_BILLED"]) ? $item["QNTY_BILLED"] : (isset($item["QNTY"]) ? $item["QNTY"] : 0), 6));
        $priceExcl = max(0, self::roundValue(isset($item["PRICE_EXCL_TAX"]) ? $item["PRICE_EXCL_TAX"] : 0, 6));
        $mrp = max(0, self::roundValue(isset($item["MRP"]) ? $item["MRP"] : 0, 6));
        $costExcl = max(0, self::roundValue(isset($item["COST_EXCL_TAX"]) ? $item["COST_EXCL_TAX"] : 0, 6));

        $matchedRule = null;
        $matchRule = function ($rule, $applyOn) use ($pricingId, $itemId, $categoryId, $subcategoryId, $itemName, $brandName) {
            $ruleApplyOn = strtoupper(trim((string) (isset($rule["APPLY_ON"]) ? $rule["APPLY_ON"] : "")));
            if ($applyOn === "ITEM") {
                $rulePricingId = intval(isset($rule["PRICING_ID"]) ? $rule["PRICING_ID"] : 0);
                $ruleItemId = intval(isset($rule["ITEM_ID"]) ? $rule["ITEM_ID"] : 0);
                return in_array($ruleApplyOn, array("ITEM", "PRICING_ID"), true) || ($rulePricingId > 0 && $rulePricingId === $pricingId) || ($ruleItemId > 0 && $ruleItemId === $itemId) ? (($rulePricingId > 0 && $rulePricingId === $pricingId) || ($ruleItemId > 0 && $ruleItemId === $itemId)) : false;
            }
            if ($applyOn === "ALL") {
                return in_array($ruleApplyOn, array("ALL", "ALL_ITEMS"), true);
            }
            if ($ruleApplyOn !== $applyOn) {
                return false;
            }
            if ($applyOn === "SUBCATEGORY") {
                return intval(isset($rule["SUBCATEGORY_ID"]) ? $rule["SUBCATEGORY_ID"] : 0) === $subcategoryId && $subcategoryId > 0;
            }
            if ($applyOn === "CATEGORY") {
                return intval(isset($rule["CATEGORY_ID"]) ? $rule["CATEGORY_ID"] : 0) === $categoryId && $categoryId > 0;
            }
            if ($applyOn === "BRAND") {
                $ruleBrand = strtolower(trim((string) (isset($rule["BRAND_NAME"]) ? $rule["BRAND_NAME"] : "")));
                return $ruleBrand !== "" && ($brandName !== "" && (strpos($brandName, $ruleBrand) !== false || strpos($itemName, $ruleBrand) !== false));
            }
            return false;
        };

        foreach (array("ITEM", "SUBCATEGORY", "CATEGORY", "BRAND", "ALL") as $applyOn) {
            foreach ($rules as $rule) {
                if ($matchRule($rule, $applyOn)) {
                    $matchedRule = $rule;
                    break 2;
                }
            }
        }

        $ruleApplied = false;
        $discountType = strtoupper(trim((string) (isset($scheme["CALCULATION_METHOD"]) ? $scheme["CALCULATION_METHOD"] : "PERCENTAGE_BASE")));
        $discountValue = 0.0;
        $minMarginFloor = 0.0;
        if ($matchedRule) {
            $minQty = max(1, intval(isset($matchedRule["MIN_QTY_SLAB"]) ? $matchedRule["MIN_QTY_SLAB"] : 1));
            if ($qty >= $minQty) {
                $ruleApplied = true;
                $discountType = strtoupper(trim((string) (isset($matchedRule["DISCOUNT_TYPE"]) ? $matchedRule["DISCOUNT_TYPE"] : $discountType)));
                $discountValue = max(0, floatval(isset($matchedRule["DISCOUNT_VALUE"]) ? $matchedRule["DISCOUNT_VALUE"] : 0));
                $minMarginFloor = max(0, min(99.99, floatval(isset($matchedRule["MIN_MARGIN_FLOOR"]) ? $matchedRule["MIN_MARGIN_FLOOR"] : 0)));
            }
        } elseif (floatval(isset($scheme["FALLBACK_DISCOUNT"]) ? $scheme["FALLBACK_DISCOUNT"] : 0) > 0) {
            $discountValue = max(0, floatval($scheme["FALLBACK_DISCOUNT"]));
            $ruleApplied = true;
        }

        $unitDiscount = 0.0;
        if ($ruleApplied && $priceExcl > 0) {
            if (in_array($discountType, array("FIXED_PRICE", "FIXED"), true)) {
                $unitDiscount = $priceExcl - $discountValue;
            } elseif ($discountType === "COST_PLUS") {
                $unitDiscount = $priceExcl - ($costExcl * (1 + ($discountValue / 100)));
            } elseif (in_array($discountType, array("PERCENTAGE_MRP", "MRP_PERCENTAGE"), true)) {
                $unitDiscount = $mrp * ($discountValue / 100);
            } elseif (in_array($discountType, array("AMOUNT", "AMOUNT_OFF"), true)) {
                $unitDiscount = $discountValue;
            } else {
                $unitDiscount = $priceExcl * ($discountValue / 100);
            }
        }

        if ($minMarginFloor > 0 && $costExcl > 0 && $priceExcl > 0) {
            $minimumSellPrice = $costExcl / max(0.0001, 1 - ($minMarginFloor / 100));
            $unitDiscount = min($unitDiscount, max(0, $priceExcl - $minimumSellPrice));
        }
        $maxSchemePercentage = max(0, min(100, floatval(isset($scheme["MAX_DISCOUNT_PERCENT"]) ? $scheme["MAX_DISCOUNT_PERCENT"] : 0)));
        if ($maxSchemePercentage > 0) {
            $unitDiscount = min($unitDiscount, $priceExcl * ($maxSchemePercentage / 100));
        }
        $unitDiscount = max(0, min($priceExcl, self::roundValue($unitDiscount, 6)));
        $discountPercentage = $priceExcl > 0 ? self::roundValue(($unitDiscount / $priceExcl) * 100, 6) : 0.0;

        return array(
            "UNIT_DISCOUNT_EXCL_TAX" => $unitDiscount,
            "DISCOUNT_PERCENTAGE" => $discountPercentage,
            "TOTAL_DISCOUNT_EXCL_TAX" => self::roundValue($unitDiscount * $qty, 6),
            "RULE_APPLIED" => $ruleApplied,
            "MATCHED_RULE_ID" => intval($matchedRule && isset($matchedRule["ID"]) ? $matchedRule["ID"] : 0),
            "MATCHED_RULE" => $matchedRule
        );
    }

    public static function roundOrderTotal($rawTotal, $roundRule = "NONE") {
        $roundRule = strtoupper(trim(strval($roundRule)));
        if (!in_array($roundRule, array("UP", "DOWN", "NEAREST"), true)) {
            return self::roundValue($rawTotal, 2);
        }

        // Normalize to the stored amount precision before crossing a whole-unit boundary.
        $rawTotal = self::roundValue($rawTotal);
        if ($roundRule === "UP") {
            return ceil($rawTotal);
        }
        if ($roundRule === "DOWN") {
            return floor($rawTotal);
        }
        return round($rawTotal);
    }

    public static function taxRates($taxPercentage = 0, $gstPercentage = 0, $vatPercentage = 0, $cessPercentage = 0) {
        $tax = max(0, self::roundValue($taxPercentage, 6));
        $gst = max(0, self::roundValue($gstPercentage, 6));
        $vat = max(0, self::roundValue($vatPercentage, 6));
        $cess = max(0, self::roundValue($cessPercentage, 6));
        // Stock prices can store the statutory rate in both the generic and specific fields.
        if ($tax > 0 && ($tax == $gst || $tax == $vat)) {
            $tax = 0.0;
        }
        return array($tax, $gst, $vat, $cess);
    }

    public static function taxBreakdown($priceExclTax, $taxPercentage = 0, $vatPercentage = 0, $cessPercentage = 0, $gstPercentage = 0) {
        $base = max(0, self::roundValue($priceExclTax, 6));
        list($taxRate, $gstRate, $vatRate, $cessRate) = self::taxRates($taxPercentage, $gstPercentage, $vatPercentage, $cessPercentage);
        $tax = self::percentageAmount($base, $taxRate, 6);
        $gst = self::percentageAmount($base, $gstRate, 6);
        $vat = self::percentageAmount($base, $vatRate, 6);
        $cess = self::percentageAmount($base, $cessRate, 6);
        return array(
            "TAX_AMOUNT" => $tax,
            "GST_AMOUNT" => $gst,
            "CGST_AMOUNT" => self::roundValue($gst / 2, 6),
            "SGST_AMOUNT" => self::roundValue($gst / 2, 6),
            "IGST_AMOUNT" => $gst,
            "VAT_AMOUNT" => $vat,
            "CESS_AMOUNT" => $cess,
            "TOTAL_TAX" => self::roundValue($tax + $gst + $vat + $cess, 6),
            "PRICE_INCL_TAX" => self::roundValue($base + $tax + $gst + $vat + $cess, 6)
        );
    }

    public static function exclusiveFromInclusive($priceInclTax, $taxRate = 0) {
        $priceInclTax = max(0, floatval($priceInclTax));
        $taxRate = max(0, floatval($taxRate));
        if ($taxRate <= 0) {
            return self::roundValue($priceInclTax, 6);
        }
        return self::roundValue($priceInclTax / (1 + ($taxRate / 100)), 6);
    }

    /**
     * Split tax already included in a selling price into the legacy RMS
     * component fields. A supplied exclusive price is respected when the
     * inventory view already carries one; otherwise it is derived from the
     * combined configured rate.
     */
    public static function inclusiveTaxBreakdown($priceInclTax, $taxPercentage = 0, $gstPercentage = 0, $vatPercentage = 0, $cessPercentage = 0, $priceExclTax = null) {
        $priceInclTax = max(0, self::roundValue($priceInclTax, 6));
        list($taxPercentage, $gstPercentage, $vatPercentage, $cessPercentage) = self::taxRates($taxPercentage, $gstPercentage, $vatPercentage, $cessPercentage);
        $totalRate = $taxPercentage + $gstPercentage + $vatPercentage + $cessPercentage;
        $priceExclTax = $priceExclTax === null ? self::exclusiveFromInclusive($priceInclTax, $totalRate) : max(0, self::roundValue($priceExclTax, 6));
        $includedTax = max(0, self::roundValue($priceInclTax - $priceExclTax, 6));
        $share = function ($rate) use ($includedTax, $totalRate) {
            return $totalRate > 0 ? self::roundValue($includedTax * (floatval($rate) / $totalRate), 6) : 0.0;
        };
        $tax = $share($taxPercentage);
        $gst = $share($gstPercentage);
        $vat = $share($vatPercentage);
        $cess = $share($cessPercentage);
        return array(
            "PRICE_INCL_TAX" => $priceInclTax,
            "PRICE_EXCL_TAX" => $priceExclTax,
            "TAX_AMOUNT" => $tax,
            "GST_AMOUNT" => $gst,
            "CGST_AMOUNT" => self::roundValue($gst / 2, 6),
            "SGST_AMOUNT" => self::roundValue($gst / 2, 6),
            "IGST_AMOUNT" => $gst,
            "VAT_AMOUNT" => $vat,
            "CESS_AMOUNT" => $cess,
            "TOTAL_TAX" => self::roundValue($tax + $gst + $vat + $cess, 6)
        );
    }

    /**
     * Calculate one RMS item line from canonical unit prices and tax rates.
     * The result mirrors the legacy voucher-item fields so request adapters
     * can replace client-side arithmetic without changing their contracts.
     */
    public static function itemTotals($priceInclTax, $priceExclTax, $quantity = 1, $taxPercentage = 0, $gstPercentage = 0, $vatPercentage = 0, $cessPercentage = 0, $taxMode = "INCLUSIVE", $mrp = 0, $costInclTax = 0, $costExclTax = 0) {
        $quantity = max(0, self::roundValue($quantity, 6));
        $totalRate = array_sum(self::taxRates($taxPercentage, $gstPercentage, $vatPercentage, $cessPercentage));
        $taxMode = strtoupper(trim(strval($taxMode)));
        $isExclusive = in_array($taxMode, array("EXCLUSIVE", "E"), true);

        $priceInclTax = max(0, self::roundValue($priceInclTax, 6));
        $priceExclTax = max(0, self::roundValue($priceExclTax, 6));
        if ($isExclusive) {
            if ($priceExclTax <= 0 && $priceInclTax > 0) {
                $priceExclTax = self::exclusiveFromInclusive($priceInclTax, $totalRate);
            }
            $breakdown = self::taxBreakdown($priceExclTax, $taxPercentage, $vatPercentage, $cessPercentage, $gstPercentage);
        } else {
            if ($priceInclTax <= 0 && $priceExclTax > 0) {
                $priceInclTax = self::roundValue($priceExclTax * (1 + ($totalRate / 100)), 6);
            }
            $breakdown = self::inclusiveTaxBreakdown($priceInclTax, $taxPercentage, $gstPercentage, $vatPercentage, $cessPercentage, $priceExclTax > 0 ? $priceExclTax : null);
            $priceExclTax = $breakdown["PRICE_EXCL_TAX"];
        }
        $priceInclTax = $breakdown["PRICE_INCL_TAX"];
        $tax = $breakdown["TAX_AMOUNT"];
        $gst = $breakdown["GST_AMOUNT"];
        $vat = $breakdown["VAT_AMOUNT"];
        $cess = $breakdown["CESS_AMOUNT"];

        $lineTax = self::roundValue($quantity * $breakdown["TOTAL_TAX"], 6);
        $itemIncl = self::roundValue($quantity * $priceInclTax, 6);
        $itemExcl = self::roundValue($quantity * $priceExclTax, 6);
        $mrp = max(0, self::roundValue($mrp, 6));
        $costInclTax = max(0, self::roundValue($costInclTax, 6));
        $costExclTax = max(0, self::roundValue($costExclTax, 6));
        if ($costExclTax <= 0 && $costInclTax > 0) {
            $costExclTax = self::exclusiveFromInclusive($costInclTax, $totalRate);
        }
        if ($costInclTax <= 0 && $costExclTax > 0) {
            $costInclTax = self::roundValue($costExclTax * (1 + ($totalRate / 100)), 6);
        }

        return array(
            "PRICE" => $isExclusive ? $priceExclTax : $priceInclTax,
            "PRICE_INCL_TAX" => $priceInclTax,
            "PRICE_EXCL_TAX" => $priceExclTax,
            "IS_INCLUSIVE_OF_TAX" => $isExclusive ? "NO" : "YES",
            "TAX_AMOUNT" => $tax,
            "CGST_AMOUNT" => self::roundValue($gst / 2, 6),
            "SGST_AMOUNT" => self::roundValue($gst / 2, 6),
            "IGST_AMOUNT" => $gst,
            "VAT_AMOUNT" => $vat,
            "CESS_AMOUNT" => $cess,
            "CESS_VALUE" => $cess,
            "TOTAL_TAX" => $lineTax,
            "MRP" => $mrp,
            "MRP_TOTAL" => self::roundValue($quantity * $mrp, 6),
            "BILLED_AMOUNT" => $itemIncl,
            "BILLED_AMOUNT_INCL_TAX" => $itemIncl,
            "BILLED_AMOUNT_EXCL_TAX" => $itemExcl,
            "ITEM_TOTAL" => $itemIncl,
            "ITEM_TOTAL_INCL_TAX" => $itemIncl,
            "ITEM_TOTAL_EXCL_TAX" => $itemExcl,
            "TOTAL_TAX_AMOUNT" => $lineTax,
            "TOTAL_CGST_VALUE" => self::roundValue($quantity * ($gst / 2), 6),
            "TOTAL_SGST_VALUE" => self::roundValue($quantity * ($gst / 2), 6),
            "TOTAL_IGST_VALUE" => self::roundValue($quantity * $gst, 6),
            "TOTAL_GST_AMOUNT" => self::roundValue($quantity * $gst, 6),
            "TOTAL_VAT_AMOUNT" => self::roundValue($quantity * $vat, 6),
            "TOTAL_CESS_AMOUNT" => self::roundValue($quantity * $cess, 6),
            "TOTAL_AMOUNT" => $itemIncl,
            "TOTAL_AMOUNT_INCL_TAX" => $itemIncl,
            "TOTAL_AMOUNT_EXCL_TAX" => $itemExcl,
            "COST" => $costInclTax,
            "COST_INCL_TAX" => $costInclTax,
            "COST_EXCL_TAX" => $costExclTax,
            "COST_TOTAL" => self::roundValue($quantity * $costInclTax, 6),
            "COST_TOTAL_INCL_TAX" => self::roundValue($quantity * $costInclTax, 6),
            "COST_TOTAL_EXCL_TAX" => self::roundValue($quantity * $costExclTax, 6)
        );
    }

}
