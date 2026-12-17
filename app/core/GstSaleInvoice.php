<?php

require_once __DIR__ . '/SaleInvoiceQuantity.php';

final class GstSaleInvoice {
    public static function payload(array $sale, array $items, array $buyer, array $seller, $gstin, array $units) {
        list(, $issues, $payload) = self::prepare($sale, $items, $buyer, $seller, $gstin, $units);
        if ($issues) {
            throw new InvalidArgumentException($issues[0]);
        }
        return $payload;
    }

    public static function readiness(array $sale, array $items, array $buyer, array $seller, $gstin, array $units) {
        list($supported, $issues, $payload) = self::prepare($sale, $items, $buyer, $seller, $gstin, $units);
        if (!$issues) {
            try {
                GstDocumentInput::fromJson(GstDocumentInput::encodeJson($payload), 'IRN', $gstin, new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata')), 'mygstcafe');
            } catch (InvalidArgumentException $error) {
                $issues[] = $error->getMessage();
            } catch (UnexpectedValueException $error) {
                $issues[] = 'Review the saved invoice text before generating the e-invoice.';
            }
        }
        return ['supported' => $supported, 'issues' => $issues];
    }

    private static function prepare(array $sale, array $items, array $buyer, array $seller, $gstin, array $units) {
        $read = function ($key) use ($sale) { return GstDocumentInput::text($sale, $key); };
        $documentType = $read('DOCUMENT_TYPE');
        $supplyType = $read('SUPPLY_TYPE');
        if (!in_array($documentType, ['', 'INV'], true) || !in_array($supplyType, ['', 'B2B'], true) || GstSaleEwayBill::isSezSale($sale) ||
            $read('DISPATCH_FROM_ADDRESS') !== '' || $read('DISPATCH_FROM_ADDRESS1') !== '' || $read('SHIP_TO_ADDRESS') !== '' || $read('SHIP_TO_ADDRESS1') !== '') {
            return [false, ['Sales issuance currently supports standard domestic B2B invoices.'], null];
        }
        $issues = [];
        $buyerGstin = strtoupper($read('BUYER_GSTN') ?: GstDocumentInput::text($buyer, 'GSTN'));
        $buyerState = substr($buyerGstin, 0, 2);
        $supply = $read('GST_PLACE_OF_SUPPLY');
        $place = $supply === '' ? $buyerState : substr($supply, 0, 2);
        $validSeller = is_string($gstin) && preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D', $gstin);
        if (!$validSeller) {
            $issues[] = 'Set up a seller GSTIN for the e-invoice.';
        }
        if (!GstDocumentInput::isGstin($buyerGstin) || $buyerGstin === $gstin) {
            $issues[] = 'Save a valid registered buyer GSTIN for the e-invoice.';
        }
        $validPlace = preg_match('/^[0-9]{2}$/D', $place);
        if (!$validPlace) {
            $issues[] = 'Save a valid GST place of supply.';
        }
        $number = $read('VCH_NO');
        if (!preg_match('~^[A-Z1-9][A-Z0-9/-]{0,15}$~Di', $number)) {
            $issues[] = 'Save a valid invoice number of up to 16 letters, digits, slashes or hyphens, starting with a letter or nonzero digit.';
        }
        $invoiceDate = '';
        if (empty($sale['LONGDATE'])) {
            $issues[] = 'Save the invoice date.';
        } else {
            $identity = GstSaleEwayBill::identity($sale, '', $gstin);
            $invoiceDate = implode('/', array_reverse(explode('-', $identity['DOCUMENT_DATE'])));
            try {
                if (GstDocumentInput::date($invoiceDate) > new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata'))) {
                    $issues[] = 'Use an invoice date on or before today.';
                }
            } catch (InvalidArgumentException $error) {
                $issues[] = 'Save a valid invoice date.';
            }
        }
        $salesIGST = $validSeller && $place !== substr($gstin, 0, 2);
        if ($validSeller && $validPlace && (($read('TAX_NAME') === 'IGST' && !$salesIGST) ||
            ($salesIGST && (float)$read('TOTAL_CGST_VALUE') + (float)$read('TOTAL_SGST_VALUE') > 0))) {
            $issues[] = 'The saved GST split must match the place of supply.';
        }
        $buyerDetails = [
            'Gstin' => $buyerGstin, 'Stcd' => $buyerState, 'Pos' => $place,
            'LglNm' => $read('BUYER_NAME') ?: $read('LEDGER_NAME') ?: GstDocumentInput::text($buyer, 'LEDGER_NAME'),
            'Addr1' => $read('BUYER_ADDRESS1') ?: GstDocumentInput::text($buyer, 'ADDRESS'),
            'Loc' => $read('BUYER_LOCATION') ?: GstDocumentInput::text($buyer, 'CITY'),
            'Pin' => $read('BUYER_PINCODE') ?: GstDocumentInput::text($buyer, 'ZIP'),
        ];
        self::addressIssues($buyerDetails, 'buyer', $issues);
        self::addressIssues($seller, 'seller', $issues);
        $totals = ['AssVal' => 0, 'CgstVal' => 0, 'SgstVal' => 0, 'IgstVal' => 0, 'CesVal' => 0, 'StCesVal' => 0];
        $lines = [];
        $lineNumber = 0;
        foreach ($items as $item) {
            $line = self::line($item, ++$lineNumber, $units, $salesIGST, $issues);
            if ($line === null) {
                continue;
            }
            $lines[] = $line;
            foreach (['AssVal' => 'AssAmt', 'CgstVal' => 'CgstAmt', 'SgstVal' => 'SgstAmt', 'IgstVal' => 'IgstAmt', 'CesVal' => 'CesAmt', 'StCesVal' => 'StateCesAmt'] as $total => $amount) {
                $totals[$total] += $line[$amount];
            }
        }
        $invoiceTotal = round((float)$read('GRAND_TOTAL'), 2);
        $roundOff = round((float)$read('ROUND_OFF'), 2);
        $other = round((float)$read('EXTRA_CHARGE'), 2);
        $difference = abs(round(array_sum($totals) + $roundOff + $other, 2) - $invoiceTotal);
        if (!$items) {
            $issues[] = 'Save at least one invoice line.';
        }
        if ($invoiceTotal <= 0) {
            $issues[] = 'Save a positive invoice total.';
        } elseif ($lines && count($lines) === count($items) && $difference > 0.051) {
            $issues[] = 'Review the saved item totals, discounts, tax and rounding before generating the e-invoice.';
        }
        if ($issues) {
            return [true, $issues, null];
        }
        $buyerDetails['Pin'] = (int)$buyerDetails['Pin'];
        $seller['Pin'] = (int)GstDocumentInput::text($seller, 'Pin');
        return [true, [], [
            'Version' => '1.1',
            'TranDtls' => ['TaxSch' => 'GST', 'SupTyp' => 'B2B'],
            'DocDtls' => ['Typ' => 'INV', 'No' => $number, 'Dt' => $invoiceDate],
            'SellerDtls' => $seller + ['Gstin' => $gstin, 'Stcd' => substr($gstin, 0, 2)],
            'BuyerDtls' => $buyerDetails,
            'ItemList' => $lines,
            'ValDtls' => array_map(function ($amount) { return round($amount, 2); }, $totals) + [
                'RndOffAmt' => $roundOff, 'OthChrg' => $other, 'TotInvVal' => $invoiceTotal,
            ],
        ]];
    }

    private static function addressIssues(array $address, $party, array &$issues) {
        foreach (['LglNm' => 'legal name', 'Addr1' => 'billing address', 'Loc' => 'city'] as $field => $label) {
            if (GstDocumentInput::text($address, $field) === '') {
                $issues[] = 'Save the ' . $party . ' ' . $label . '.';
            }
        }
        if (!preg_match('/^[1-9][0-9]{5}$/D', GstDocumentInput::text($address, 'Pin'))) {
            $issues[] = 'Save a valid six-digit ' . $party . ' PIN.';
        }
    }

    private static function line(array $item, $number, array $units, $isIgst, array &$issues) {
        $read = function ($key) use ($item) { return GstDocumentInput::text($item, $key); };
        $hsn = $read('HSN_CODE');
        $service = substr($hsn, 0, 2) === '99';
        $quantity = round((float)$read('QNTY'), 3);
        $unit = GstSaleEwayBill::itemUnit($item, $units);
        $price = round((float)$read('PRICE_EXCL_TAX'), 3);
        $gross = round($quantity * $price, 2);
        $taxable = round((float)$read('TOTAL_AMOUNT_EXCL_TAX'), 2);
        $tax = round((float)$read('TOTAL_GST_AMOUNT'), 2);
        $rate = round((float)($read('GST_PERCENTAGE') ?: $read('TAX_PERCENTAGE')), 2);
        $existingIssues = count($issues);
        if (!GstDocumentInput::isHsn($hsn)) {
            $issues[] = 'Save a valid HSN or SAC for invoice line ' . $number . '.';
        } elseif (!$service && !GstDocumentInput::isEwayBillUnit($unit)) {
            $issues[] = 'Set a GST unit for invoice line ' . $number . '.';
        }
        if ($quantity <= 0) {
            $issues[] = 'Save a positive quantity for invoice line ' . $number . '.';
        }
        if ($taxable < 0 || $gross < $taxable) {
            $issues[] = 'Review the saved price and taxable amount for invoice line ' . $number . '.';
        }
        if (abs($taxable * $rate / 100 - $tax) > 0.051 || (float)$read('TOTAL_VAT_AMOUNT') > 0) {
            $issues[] = 'Review the saved GST amounts for invoice line ' . $number . '.';
        }
        if ($existingIssues !== count($issues)) {
            return null;
        }
        $cess = round((float)$read('TOTAL_CESS_AMOUNT'), 2);
        $stateCess = round((float)$read('TOTAL_STATE_CESS_VALUE'), 2);
        $central = $isIgst ? 0 : round($tax / 2, 2);
        $line = [
            'SlNo' => (string)$number, 'PrdDesc' => $read('ITEM_NAME'), 'HsnCd' => $hsn, 'IsServc' => $service ? 'Y' : 'N',
            'Qty' => $quantity, 'Unit' => GstDocumentInput::isEwayBillUnit($unit) ? $unit : 'OTH',
            'UnitPrice' => $price, 'TotAmt' => $gross, 'Discount' => round($gross - $taxable, 2), 'AssAmt' => $taxable,
            'GstRt' => $rate, 'IgstAmt' => $isIgst ? $tax : 0, 'CgstAmt' => $central, 'SgstAmt' => $isIgst ? 0 : round($tax - $central, 2),
            'CesRt' => (float)$read('CESS_PERCENTAGE'), 'CesAmt' => $cess, 'StateCesAmt' => $stateCess,
            'TotItemVal' => round($taxable + $tax + $cess + $stateCess, 2),
        ];
        $freeQuantity = round(SaleInvoiceQuantity::freeInEnteredUnit($item), 3);
        if ($freeQuantity > 0) {
            $line['FreeQty'] = $freeQuantity;
        }
        return $line;
    }
}
