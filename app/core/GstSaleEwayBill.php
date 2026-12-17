<?php

require_once __DIR__ . '/SaleInvoiceQuantity.php';

final class GstSaleEwayBill {
    public static function lookupPin($pin) {
        if (!is_string($pin) || !preg_match('/^[1-9][0-9]{5}$/D', $pin)) {
            throw new InvalidArgumentException('Enter a six-digit PIN.');
        }
        $contents = @file_get_contents(__DIR__ . '/../../assets/pincodes.json');
        $index = $contents === false ? null : json_decode($contents, true);
        if (!is_array($index) || !$index) {
            throw new RuntimeException('The postal PIN lookup is unavailable.');
        }

        $matches = isset($index[$pin]) ? $index[$pin] : [];
        if (!is_array($matches)) {
            throw new RuntimeException('The postal PIN lookup is unavailable.');
        }
        $circles = [];
        foreach ($matches as $match) {
            $circle = strtolower(GstDocumentInput::text($match, 'circle'));
            if ($circle === '' || GstDocumentInput::text($match, 'division') === '' || GstDocumentInput::text($match, 'office') === '') {
                throw new RuntimeException('The postal PIN lookup is unavailable.');
            }
            $circles[$circle] = true;
        }

        // Only use India Post circles that correspond to one GST state code.
        // https://www.indiapost.gov.in/organisation
        // https://docs.ewaybillgst.gov.in/apidocs/state-code.html
        $statesByCircle = [
            'andhra pradesh' => ['37', 'Andhra Pradesh'],
            'assam' => ['18', 'Assam'],
            'bihar' => ['10', 'Bihar'],
            'chattisgarh' => ['22', 'Chhattisgarh'],
            'chhattisgarh' => ['22', 'Chhattisgarh'],
            'delhi' => ['07', 'Delhi'],
            'haryana' => ['06', 'Haryana'],
            'himachal pradesh' => ['02', 'Himachal Pradesh'],
            'jharkhand' => ['20', 'Jharkhand'],
            'karnataka' => ['29', 'Karnataka'],
            'madhya pradesh' => ['23', 'Madhya Pradesh'],
            'odisha' => ['21', 'Odisha'],
            'rajasthan' => ['08', 'Rajasthan'],
            'telangana' => ['36', 'Telangana'],
            'uttar pradesh' => ['09', 'Uttar Pradesh'],
            'uttarakhand' => ['05', 'Uttarakhand'],
        ];
        $circle = key($circles);
        $state = count($circles) === 1 && isset($statesByCircle[$circle]) ? $statesByCircle[$circle] : ['', ''];

        return ['matches' => array_values($matches), 'stateCode' => $state[0], 'stateName' => $state[1]];
    }

    public static function identity(array $sale, $environment, $gstin) {
        if (empty($sale['LONGDATE'])) {
            throw new InvalidArgumentException('Save the invoice date before generating an e-way bill.');
        }
        $date = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->setTimestamp((int)$sale['LONGDATE']);
        return [
            'ENVIRONMENT' => $environment, 'GSTIN' => $gstin, 'DOCUMENT_TYPE' => 'INV',
            'DOCUMENT_KEY' => strtoupper(GstDocumentInput::text($sale, 'VCH_NO')), 'DOCUMENT_DATE' => $date->format('Y-m-d'),
            'FINANCIAL_YEAR' => (int)$date->format('Y') - ((int)$date->format('n') < 4 ? 1 : 0),
        ];
    }

    public static function matchesInvoice(array $invoice, array $sale, $buyerGstin, array $lines) {
        $payload = json_decode($invoice['PAYLOAD'], true);
        if (!isset($payload['BuyerDtls'], $payload['ValDtls']['TotInvVal'], $payload['ItemList']) || !is_numeric($payload['ValDtls']['TotInvVal']) ||
            !is_array($payload['ItemList']) || GstDocumentInput::text($payload['BuyerDtls'], 'Gstin') !== $buyerGstin ||
            round((float)$payload['ValDtls']['TotInvVal'], 2) !== round((float)$sale['GRAND_TOTAL'], 2)) {
            return false;
        }
        $savedGoods = $registeredGoods = [];
        foreach ($lines as $line) {
            $hsn = GstDocumentInput::text($line, 'HSN_CODE');
            if (!GstDocumentInput::isHsn($hsn)) {
                return false;
            }
            if (substr($hsn, 0, 2) !== '99') {
                $savedGoods[$hsn] = true;
            }
        }
        foreach ($payload['ItemList'] as $line) {
            if (GstDocumentInput::text($line, 'IsServc') === 'N') {
                $registeredGoods[GstDocumentInput::text($line, 'HsnCd')] = true;
            }
        }
        return $savedGoods && $savedGoods == $registeredGoods;
    }

    public static function isSezSale(array $sale) {
        return in_array(strtoupper(GstDocumentInput::text($sale, 'SUPPLY_TYPE')), ['SEZWP', 'SEZWOP'], true);
    }

    public static function rejectedAttempt(array $bill, array $identity, $saleId, $buyerGstin) {
        if ($bill['KIND'] !== 'EWB' || $bill['PROVIDER'] !== 'mygstcafe' || $bill['STATUS'] !== 'NEW' ||
            $bill['OPERATION_STATE'] !== 'REJECTED' || !empty($bill['LINKED_IRN_ID']) || (string)$bill['SALE_ID'] !== (string)$saleId) {
            return [];
        }
        foreach (['ENVIRONMENT', 'GSTIN', 'DOCUMENT_TYPE', 'DOCUMENT_KEY', 'DOCUMENT_DATE', 'FINANCIAL_YEAR'] as $key) {
            if (GstDocumentInput::text($bill, $key) !== GstDocumentInput::text($identity, $key)) {
                return [];
            }
        }
        $payload = json_decode($bill['PAYLOAD'], true);
        if (GstDocumentInput::text($payload, 'docType') !== 'INV' || GstDocumentInput::text($payload, 'fromGstin') !== $identity['GSTIN'] ||
            GstDocumentInput::text($payload, 'toGstin') !== $buyerGstin || strtoupper(GstDocumentInput::text($payload, 'docNo')) !== $identity['DOCUMENT_KEY']) {
            return [];
        }

        preg_match_all('/(?:^| \| )\[(437|641)\](?=\s|$)/', GstDocumentInput::text($bill, 'MESSAGE'), $codes);
        return [
            'payload' => $payload,
            'dispatchMismatch' => in_array('437', $codes[1], true),
            'sezRequired' => $buyerGstin !== 'URP' && in_array('641', $codes[1], true),
        ];
    }

    public static function retryFields(array $fields, array $attempt) {
        if (!$attempt) {
            return $fields;
        }
        $payload = $attempt['payload'];
        $fieldKeys = [
            'transactionType' => 'transactionType',
            'fromAddress' => 'fromAddr1', 'fromCity' => 'fromPlace', 'fromPin' => 'fromPincode', 'fromState' => 'actFromStateCode',
            'toAddress' => 'toAddr1', 'toCity' => 'toPlace', 'toPin' => 'toPincode', 'toState' => 'actToStateCode',
            'TransMode' => 'transMode', 'Distance' => 'transDistance', 'TransId' => 'transporterId', 'transporterName' => 'transporterName',
            'VehNo' => 'vehicleNo', 'VehType' => 'vehicleType', 'TransDocNo' => 'transDocNo', 'TransDocDt' => 'transDocDate',
        ];
        foreach ($fieldKeys as $field => $key) {
            if (array_key_exists($key, $payload)) {
                $fields[$field] = GstDocumentInput::text($payload, $key);
            }
        }
        $billToState = GstDocumentInput::text($payload, 'toStateCode');
        if ($payload['toGstin'] === 'URP') {
            $fields['buyerState'] = $billToState ?: $fields['buyerState'];
        } elseif ($attempt['sezRequired'] || in_array($billToState, ['96', '99'], true)) {
            $fields['buyerSez'] = '1';
        }
        return $fields;
    }

    public static function validateRetry(array $attempt, array $payload) {
        if (!$attempt) {
            return;
        }
        $previous = $attempt['payload'];
        if ($attempt['dispatchMismatch'] &&
            (int)GstDocumentInput::text($previous, 'fromPincode') === (int)$payload['fromPincode'] &&
            (int)GstDocumentInput::text($previous, 'actFromStateCode') === (int)$payload['actFromStateCode']) {
            throw new InvalidArgumentException('MyGSTCafe rejected this dispatch PIN and state combination. Enter the PIN and state of the actual dispatch address.');
        }
        if ($attempt['sezRequired'] && (int)$payload['toStateCode'] !== 99) {
            throw new InvalidArgumentException('MyGSTCafe identified this GSTIN as an SEZ buyer. Select the SEZ buyer option and keep the actual delivery state.');
        }
    }

    public static function review(array $sale, array $lines, array $units, $sellerName, $buyerGstin, $buyerName, $linked) {
        $summary = $issues = [];
        if (!$lines) {
            $issues[] = 'Save at least one invoice line before generating an E-Way Bill.';
        }
        if ((float)GstDocumentInput::text($sale, 'GRAND_TOTAL') <= 0) {
            $issues[] = 'Save a positive invoice total.';
        }
        if (!preg_match('~^[A-Z1-9][A-Z0-9/-]{0,15}$~Di', GstDocumentInput::text($sale, 'VCH_NO'))) {
            $issues[] = 'The invoice number must use up to 16 letters, digits, slashes or hyphens and start with a letter or a nonzero digit.';
        }
        if (empty($sale['LONGDATE'])) {
            $issues[] = 'Save the invoice date before generating an e-way bill.';
        } else {
            $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata'));
            $date = $today->setTimestamp((int)$sale['LONGDATE'])->format('Y-m-d');
            if ($date > $today->format('Y-m-d') || $date < $today->modify('-180 days')->format('Y-m-d')) {
                $issues[] = 'The invoice date must be within the last 180 days.';
            }
        }
        if (!$linked) {
            if (count($lines) > 250) {
                $issues[] = 'An E-Way Bill supports up to 250 invoice lines.';
            }
            if ($sellerName === '' || $buyerName === '') {
                $issues[] = 'Save the seller and buyer names in the company and sale records.';
            }
            if ($buyerGstin === 'URP' && self::isSezSale($sale)) {
                $issues[] = 'Save the SEZ buyer GSTIN on the sale.';
            } elseif ($buyerGstin !== 'URP' && !GstDocumentInput::isGstin($buyerGstin)) {
                $issues[] = 'Correct the saved buyer GSTIN.';
            }
        }
        $hasGoods = false;
        foreach ($lines as $line) {
            $hsn = GstDocumentInput::text($line, 'HSN_CODE');
            $hasGoods = $hasGoods || (GstDocumentInput::isHsn($hsn) && substr($hsn, 0, 2) !== '99');
            $summary[] = [
                'name' => GstDocumentInput::text($line, 'ITEM_NAME'), 'hsn' => $hsn,
                'quantity' => self::issuedQuantity($line), 'unit' => self::itemUnit($line, $units),
                'taxable' => round((float)GstDocumentInput::text($line, 'TOTAL_AMOUNT_EXCL_TAX'), 2),
            ];
            if (!$linked) {
                try {
                    self::item($line, $units, false);
                } catch (InvalidArgumentException $error) {
                    $issues[] = $error->getMessage();
                }
            }
        }
        if (!$linked && $lines && !$hasGoods) {
            $issues[] = 'The sale must include at least one goods line with a valid HSN.';
        }
        return [$summary, array_values(array_unique($issues))];
    }

    public static function readiness(array $sale, array $lines, array $units, array $identity, array $fields, $sellerName, $buyerGstin, $buyerName, $linked) {
        list(, $issues) = self::review($sale, $lines, $units, $sellerName, $buyerGstin, $buyerName, $linked);
        if (!$linked) {
            self::standaloneDetails($sale, $identity, $fields, $sellerName, $buyerGstin, $buyerName, $issues);
        }
        try {
            self::transportForDocument($fields, GstDocumentInput::text($identity, 'DOCUMENT_DATE'), !$linked);
        } catch (InvalidArgumentException $error) {
            $issues[] = $error->getMessage();
        }
        return array_values(array_unique($issues));
    }

    private static function transportForDocument(array $input, $documentDate, $autoDistance) {
        $transport = GstDocumentInput::linkedTransport($input, false, $autoDistance);
        if ($documentDate !== '' && isset($transport['TransDocDt']) && GstDocumentInput::date($transport['TransDocDt'])->format('Y-m-d') < $documentDate) {
            throw new InvalidArgumentException('The transport document date cannot be earlier than the invoice date.');
        }
        return $transport;
    }

    private static function standaloneDetails(array $sale, array $identity, array $input, $sellerName, $buyerGstin, $buyerName, array &$issues) {
        $read = function ($key) use ($input) { return GstDocumentInput::text($input, $key); };
        $from = self::location($input, 'from', 'dispatch', $issues);
        $to = self::location($input, 'to', 'delivery', $issues);
        $fromState = (int)substr(GstDocumentInput::text($identity, 'GSTIN'), 0, 2);
        $billingState = $buyerGstin === 'URP' ? $read('buyerState') : substr($buyerGstin, 0, 2);
        $buyerState = (int)$billingState;
        $isSez = self::isSezSale($sale) || $read('buyerSez') === '1';
        if ($isSez && $buyerGstin === 'URP') {
            $issues[] = 'Save the SEZ buyer GSTIN on the sale.';
        }
        $validBilling = preg_match('/^[0-9]{1,2}$/D', $billingState) && $buyerState >= 1 && $buyerState <= 38 &&
            ($buyerGstin === 'URP' || GstDocumentInput::isGstin($buyerGstin));
        if (!$validBilling) {
            $issues[] = 'Check the buyer GSTIN and billing state on the sale.';
        }
        if ($sellerName === '' || $buyerName === '') {
            $issues[] = 'Save the seller and buyer names in the company and sale records.';
        }
        $transaction = $read('transactionType');
        if (!in_array($transaction, ['1', '2', '3', '4'], true)) {
            $issues[] = 'Select the transaction type for this dispatch and delivery.';
        } else {
            if ($from && $fromState && $from['state'] !== $fromState && !in_array($transaction, ['3', '4'], true)) {
                $issues[] = 'Choose Bill from / Dispatch from or the combined option when dispatch is in a different state from the seller GSTIN.';
            }
            if ($to && $validBilling && $to['state'] !== $buyerState && !in_array($transaction, ['2', '4'], true)) {
                $issues[] = 'Choose Bill to / Ship to or the combined option when delivery is in a different state from the buyer registration.';
            }
        }
        $isIgst = $isSez || (float)GstDocumentInput::text($sale, 'TOTAL_IGST_VALUE') > 0 || GstDocumentInput::text($sale, 'IGST_ON_INTRA') === 'Y' ||
            ($fromState > 0 && $fromState !== $buyerState);
        if ($validBilling && $isIgst && ((float)GstDocumentInput::text($sale, 'TOTAL_CGST_VALUE') > 0 || (float)GstDocumentInput::text($sale, 'TOTAL_SGST_VALUE') > 0)) {
            $issues[] = 'The billing states and the GST amounts on this sale do not agree.';
        }
        return [$from, $to, $fromState, $buyerState, $isSez, $transaction, $isIgst];
    }

    public static function payload(array $sale, array $lines, array $units, array $identity, array $input, $sellerName, $buyerGstin, $buyerName) {
        $read = function ($key) use ($input) { return GstDocumentInput::text($input, $key); };
        $issues = [];
        list($from, $to, $fromState, $buyerState, $isSez, $transaction, $isIgst) = self::standaloneDetails($sale, $identity, $input, $sellerName, $buyerGstin, $buyerName, $issues);
        if ($issues) {
            throw new InvalidArgumentException($issues[0]);
        }
        $transport = self::transportForDocument($input, $identity['DOCUMENT_DATE'], true);
        $items = [];
        $totalValue = $totalTax = $totalCess = 0.0;
        foreach ($lines as $line) {
            $item = self::item($line, $units, $isIgst);
            $items[] = $item;
            $totalValue += $item['taxableAmount'];
            $totalTax += (float)$line['TOTAL_TAX_AMOUNT'];
            $totalCess += (float)$line['TOTAL_CESS_AMOUNT'];
        }
        if (!$items) {
            throw new InvalidArgumentException('This sale needs at least one goods line.');
        }
        $cgst = $isIgst ? 0 : round($totalTax / 2, 2);
        $sgst = $isIgst ? 0 : round($totalTax / 2, 2);
        $igst = $isIgst ? round($totalTax, 2) : 0;
        $grandTotal = round((float)$sale['GRAND_TOTAL'], 2);
        if ($grandTotal <= 0) {
            throw new InvalidArgumentException('Save a positive invoice total before generating an e-way bill.');
        }
        $route = function ($key) use ($transport) { return GstDocumentInput::text($transport, $key); };
        return [
            'supplyType' => 'O', 'subSupplyType' => '1', 'subSupplyDesc' => '', 'docType' => 'INV',
            'docNo' => GstDocumentInput::text($sale, 'VCH_NO'), 'docDate' => implode('/', array_reverse(explode('-', $identity['DOCUMENT_DATE']))),
            'fromGstin' => $identity['GSTIN'], 'fromTrdName' => $sellerName, 'fromAddr1' => $from['address'], 'fromAddr2' => '',
            'fromPlace' => $from['city'], 'fromPincode' => $from['pin'], 'fromStateCode' => $fromState, 'actFromStateCode' => $from['state'],
            'toGstin' => $buyerGstin, 'toTrdName' => $buyerName, 'toAddr1' => $to['address'], 'toAddr2' => '',
            'toPlace' => $to['city'], 'toPincode' => $to['pin'], 'toStateCode' => $isSez ? 99 : $buyerState, 'actToStateCode' => $to['state'],
            'transactionType' => (int)$transaction, 'totalValue' => round($totalValue, 2), 'totInvValue' => $grandTotal,
            'cgstValue' => $cgst, 'sgstValue' => $sgst, 'igstValue' => $igst, 'cessValue' => round($totalCess, 2),
            'cessNonAdvolValue' => 0, 'otherValue' => round($grandTotal - $totalValue - $cgst - $sgst - $igst - round($totalCess, 2), 2),
            'transporterId' => $route('TransId'), 'transporterName' => $read('transporterName'),
            'transDistance' => $route('Distance'), 'transMode' => $route('TransMode'),
            'vehicleNo' => $route('VehNo'), 'vehicleType' => $route('VehType'),
            'transDocNo' => $route('TransDocNo'), 'transDocDate' => $route('TransDocDt'), 'itemList' => $items,
        ];
    }

    private static function location(array $input, $prefix, $label, array &$issues) {
        $address = GstDocumentInput::text($input, $prefix . 'Address');
        $city = GstDocumentInput::text($input, $prefix . 'City');
        $pin = GstDocumentInput::text($input, $prefix . 'Pin');
        $state = GstDocumentInput::text($input, $prefix . 'State');
        $existingIssues = count($issues);
        if ($address === '' || strlen($address) > 120) {
            $issues[] = 'Enter the ' . $label . ' address using up to 120 characters.';
        }
        if ($city === '' || strlen($city) > 50) {
            $issues[] = 'Enter the ' . $label . ' city using up to 50 characters.';
        }
        if (!preg_match('/^[1-9][0-9]{5}$/D', $pin)) {
            $issues[] = 'Enter the six-digit ' . $label . ' PIN.';
        }
        if (!preg_match('/^[0-9]{1,2}$/D', $state) || (int)$state < 1 || (int)$state > 38) {
            $issues[] = 'Select the ' . $label . ' state.';
        }
        if (count($issues) !== $existingIssues) {
            return null;
        }
        return ['address' => $address, 'city' => $city, 'pin' => (int)$pin, 'state' => (int)$state];
    }

    private static function item(array $line, array $units, $isIgst) {
        $name = GstDocumentInput::text($line, 'ITEM_NAME');
        $hsn = GstDocumentInput::text($line, 'HSN_CODE');
        if (!GstDocumentInput::isHsn($hsn)) {
            throw new InvalidArgumentException('Enter a valid HSN code for ' . $name . ' and save the sale.');
        }
        if ($name === '') {
            throw new InvalidArgumentException('Save the item name on every sale line.');
        }
        $goods = substr($hsn, 0, 2) !== '99';
        $quantity = self::issuedQuantity($line);
        $unit = self::itemUnit($line, $units);
        if ($goods && ($quantity <= 0 || !GstDocumentInput::isEwayBillUnit($unit))) {
            throw new InvalidArgumentException('Check the shipped quantity and set a GST unit for ' . $name . '.');
        }
        $taxable = round((float)$line['TOTAL_AMOUNT_EXCL_TAX'], 2);
        $rate = round((float)$line['GST_PERCENTAGE'], 2);
        if ($rate === 0.0 && (float)$line['TOTAL_TAX_AMOUNT'] > 0) {
            $rate = round((float)$line['TAX_PERCENTAGE'], 2);
        }
        if ($taxable < 0 || abs($taxable * $rate / 100 - (float)$line['TOTAL_TAX_AMOUNT']) > 0.05) {
            throw new InvalidArgumentException('Review the saved taxable amount and GST rate for ' . $name . '.');
        }
        $item = [
            'productName' => $name, 'productDesc' => $name, 'hsnCode' => (int)$hsn,
            'taxableAmount' => $taxable,
            'cgstRate' => $isIgst ? 0 : $rate / 2, 'sgstRate' => $isIgst ? 0 : $rate / 2,
            'igstRate' => $isIgst ? $rate : 0, 'cessRate' => (float)$line['CESS_PERCENTAGE'], 'cessNonadvol' => 0,
        ];
        if ($goods || ($quantity > 0 && GstDocumentInput::isEwayBillUnit($unit))) {
            $item += ['quantity' => $quantity, 'qtyUnit' => $unit];
        }
        return $item;
    }

    private static function issuedQuantity(array $line) {
        return round((float) ($line['QNTY'] ?? 0) + SaleInvoiceQuantity::freeInEnteredUnit($line), 3);
    }

    public static function itemUnit(array $line, array $units) {
        $unit = strtoupper(GstDocumentInput::text($line, 'QNTY_UNIT') ?: GstDocumentInput::text($line, 'UNIT'));
        $unit = isset($units[$unit]) ? $units[$unit] : $unit;
        $aliases = ['NO' => 'NOS', 'NUMBER' => 'NOS', 'NUMBERS' => 'NOS', 'KG' => 'KGS', 'G' => 'GMS', 'L' => 'LTR',
            'M' => 'MTR', 'BT' => 'BTL', 'CM' => 'CMS', 'DZ' => 'DOZ', 'PKT' => 'PAC', 'ML' => 'MLT', 'KM' => 'KME', 'MTRS' => 'MTR'];
        return isset($aliases[$unit]) ? $aliases[$unit] : $unit;
    }
}
