<?php

final class GstDocumentInput {
    const MAX_JSON_BYTES = 500000;

    public static function fromJson($json, $kind, $gstin, DateTimeImmutable $today, $provider = 'clear') {
        if (!is_string($json) || strlen($json) > self::MAX_JSON_BYTES) {
            throw new InvalidArgumentException('The document JSON must be 500 KB or smaller.');
        }
        if (strncmp($json, "\xEF\xBB\xBF", 3) === 0) {
            $json = substr($json, 3);
        }
        $managedEwayBill = $kind === 'EWB' && $provider === 'mygstcafe';
        $payload = json_decode($json, true, 48, JSON_BIGINT_AS_STRING);
        if ($managedEwayBill && json_last_error() !== JSON_ERROR_NONE) {
            // Skip quoted JSON strings so copied formatting never changes field values.
            $pasteFormatting = <<<'REGEX'
~"(?:[^"\\]++|\\.)*+"(*SKIP)(*FAIL)|\*\*null\*\*|\xC2\xA0|\xE2\x80\xAF~s
REGEX;
            $cleaned = preg_replace_callback($pasteFormatting, function ($match) {
                return $match[0] === '**null**' ? 'null' : ' ';
            }, $json);
            if (is_string($cleaned) && $cleaned !== $json) {
                $json = $cleaned;
                $payload = json_decode($json, true, 48, JSON_BIGINT_AS_STRING);
            }
        }
        if (!is_array($payload) || !$payload || substr(ltrim($json), 0, 1) !== '{') {
            throw new InvalidArgumentException('Provide one JSON document object.');
        }

        if ($managedEwayBill) {
            return self::managedEwayBill($payload, $gstin, $today);
        }

        $seller = isset($payload['SellerDtls']) ? $payload['SellerDtls'] : [];
        $buyer = isset($payload['BuyerDtls']) ? $payload['BuyerDtls'] : [];
        $transaction = isset($payload['TranDtls']) ? $payload['TranDtls'] : [];
        $supply = self::text($transaction, 'SupTyp');
        $reverse = $kind === 'IRN' && $provider === 'mygstcafe' && in_array($supply, ['RCMDOM', 'RCMIMP'], true);
        $party = $reverse ? $buyer : $seller;
        $partyLabel = $reverse ? 'Buyer' : 'Seller';
        if (self::text($party, 'Gstin') !== $gstin) {
            throw new InvalidArgumentException($partyLabel . ' GSTIN must match the registration selected in the register.');
        }
        foreach (['LglNm', 'Addr1', 'Loc', 'Stcd'] as $field) {
            self::requiredText($party, $field, $partyLabel . 'Dtls.' . $field);
        }
        if (!preg_match('/^[1-9][0-9]{5}$/D', self::text($party, 'Pin')) || substr($gstin, 0, 2) !== self::text($party, 'Stcd')) {
            throw new InvalidArgumentException($partyLabel . ' PIN and GSTIN state code are required.');
        }

        if ($kind === 'IRN') {
            $document = isset($payload['DocDtls']) ? $payload['DocDtls'] : [];
            $type = self::text($document, 'Typ');
            $number = self::text($document, 'No');
            $date = self::text($document, 'Dt');
            if (self::text($payload, 'Version') !== '1.1' || self::text($transaction, 'TaxSch') !== 'GST' || (!$reverse && !in_array($supply, ['B2B', 'SEZWP', 'SEZWOP', 'EXPWP', 'EXPWOP', 'DEXP'], true))) {
                throw new InvalidArgumentException('Use the GST e-invoice 1.1 schema and an eligible supply type.');
            }
            if (isset($payload['EwbDtls'])) {
                throw new InvalidArgumentException('Remove EwbDtls and generate the linked e-way bill from the registered IRN.');
            }
            $buyerGstin = self::text($buyer, 'Gstin');
            $export = in_array($supply, ['EXPWP', 'EXPWOP'], true);
            if (!$reverse && (($export && $buyerGstin !== 'URP') || (!$export && !self::isGstin($buyerGstin)))) {
                throw new InvalidArgumentException('Buyer GSTIN must match the selected supply type.');
            }
            $totals = isset($payload['ValDtls']) ? $payload['ValDtls'] : [];
            self::amount($totals, 'AssVal');
            self::amount($totals, 'TotInvVal');
            $types = ['INV', 'CRN', 'DBN'];
        } elseif ($kind === 'EWB') {
            $type = self::text($payload, 'DocumentType');
            $number = self::text($payload, 'DocumentNumber');
            $date = self::text($payload, 'DocumentDate');
            if (strtoupper(self::text($payload, 'SupplyType')) !== 'OUTWARD') {
                throw new InvalidArgumentException('Standalone generation requires an outward movement document.');
            }
            self::requiredText($payload, 'SubSupplyType', 'SubSupplyType');
            self::requiredText($payload, 'TransactionType', 'TransactionType');
            self::requiredText($buyer, 'Gstin', 'BuyerDtls.Gstin');
            self::amount($payload, 'TotalInvoiceAmount');
            $types = ['INV', 'BOS', 'CHL', 'OTH'];
        } else {
            throw new InvalidArgumentException('Select e-invoice or standalone e-way bill.');
        }

        $items = isset($payload['ItemList']) ? $payload['ItemList'] : null;
        if (!is_array($items) || !$items || array_keys($items) !== range(0, count($items) - 1)) {
            throw new InvalidArgumentException('ItemList must contain document lines.');
        }
        $hasGoods = false;
        foreach ($items as $item) {
            if (!preg_match('/^(?:[0-9]{4}|[0-9]{6}|[0-9]{8})$/D', self::text($item, 'HsnCd'))) {
                throw new InvalidArgumentException('Every line needs a valid HSN or SAC format.');
            }
            self::amount($item, 'AssAmt');
            if ($kind === 'IRN') {
                $service = self::text($item, 'IsServc');
                if (!in_array($service, ['Y', 'N'], true)) {
                    throw new InvalidArgumentException('Set IsServc to Y or N on each e-invoice line.');
                }
                $hasGoods = $hasGoods || $service === 'N';
            } else {
                self::amount($item, 'Qty');
                self::requiredText($item, 'Unit', 'ItemList.Unit');
                $hasGoods = true;
            }
        }

        return self::document($kind, $gstin, $type, $types, $number, $date, $today, $payload, $hasGoods);
    }

    private static function managedEwayBill(array $payload, $gstin, DateTimeImmutable $today) {
        if (!isset($payload['docType'], $payload['docNo'], $payload['docDate'])) {
            throw new InvalidArgumentException('Use MyGSTCafe e-way bill JSON with docType, docNo, docDate and itemList.');
        }
        if (self::text($payload, 'fromGstin') !== $gstin) {
            throw new InvalidArgumentException('Sender GSTIN must match the registration selected in the register.');
        }
        if (self::text($payload, 'supplyType') !== 'O') {
            throw new InvalidArgumentException('Standalone generation requires an outward movement document.');
        }
        foreach (['subSupplyType', 'toGstin'] as $field) {
            self::requiredText($payload, $field, $field);
        }
        if (!in_array(self::text($payload, 'transactionType'), ['1', '2', '3', '4'], true)) {
            throw new InvalidArgumentException('transactionType must be 1, 2, 3, or 4.');
        }
        if (array_key_exists('transDistance', $payload)) {
            $distance = self::text($payload, 'transDistance');
            if (!preg_match('/^[0-9]{1,4}$/D', $distance) || (int)$distance > 4000) {
                throw new InvalidArgumentException('transDistance must be a whole number from 0 to 4000 km.');
            }
        }
        self::amount($payload, 'totInvValue');
        $items = isset($payload['itemList']) ? $payload['itemList'] : null;
        if (!is_array($items) || !$items || count($items) > 250 || array_keys($items) !== range(0, count($items) - 1)) {
            throw new InvalidArgumentException('itemList must contain 1 to 250 e-way bill lines.');
        }
        $hasGoods = false;
        foreach ($items as $item) {
            $hsn = self::text($item, 'hsnCode');
            if (isset($item['hsnCode']) && is_int($item['hsnCode']) && in_array(strlen($hsn), [3, 5, 7], true)) {
                $hsn = '0' . $hsn;
            }
            if (!self::isHsn($hsn)) {
                throw new InvalidArgumentException('Every line needs a valid HSN code.');
            }
            $goods = substr($hsn, 0, 2) !== '99';
            $hasGoods = $hasGoods || $goods;
            self::amount($item, 'taxableAmount');
            if ($goods || isset($item['quantity']) || isset($item['qtyUnit'])) {
                self::amount($item, 'quantity');
                if (!self::isEwayBillUnit(self::text($item, 'qtyUnit'))) {
                    throw new InvalidArgumentException('Use a GST unit quantity code in itemList.qtyUnit.');
                }
            }
        }
        if (!$hasGoods) {
            throw new InvalidArgumentException('At least one goods line with an HSN is required.');
        }
        $document = self::document('EWB', $gstin, self::text($payload, 'docType'), ['INV', 'BIL', 'BOE', 'CHL', 'OTH'], self::text($payload, 'docNo'), self::text($payload, 'docDate'), $today, $payload, true);
        $document['warnings'] = [];
        if (!isset($payload['totalValue'])) {
            $document['warnings'][] = 'totalValue is missing. The E-Way Bill specification uses this field for the sum of the item taxable amounts.';
        }
        if (in_array(self::text($payload, 'toStateCode'), ['96', '99'], true) && self::text($payload, 'toGstin') !== 'URP') {
            $document['warnings'][] = 'Confirm that the bill-to GSTIN belongs to an SEZ unit when using toStateCode 96 or 99. Keep the actual delivery state in actToStateCode.';
        }
        return $document;
    }

    private static function document($kind, $gstin, $type, array $types, $number, $date, DateTimeImmutable $today, array $payload, $hasGoods) {
        if (!in_array($type, $types, true) || !preg_match('~^[A-Z1-9][A-Z0-9/-]{0,15}$~Di', $number)) {
            throw new InvalidArgumentException('Check the document type and number. Use up to 16 letters, digits, slashes or hyphens.');
        }
        $documentDate = self::date($date);
        if ($documentDate > $today || ($kind === 'EWB' && $documentDate < $today->modify('-180 days'))) {
            throw new InvalidArgumentException('The document date is outside the allowed period.');
        }
        return [
            'kind' => $kind, 'gstin' => $gstin, 'document_type' => $type,
            'document_number' => $number, 'document_date' => $documentDate->format('Y-m-d'),
            'financial_year' => (int)$documentDate->format('Y') - ((int)$documentDate->format('n') < 4 ? 1 : 0),
            'payload' => $payload, 'has_goods' => $hasGoods,
        ];
    }

    public static function linkedTransport(array $input, $partBUpdate = false, $autoDistance = false) {
        $mode = self::text($input, 'TransMode');
        $distance = self::text($input, 'Distance');
        $transporter = strtoupper(self::text($input, 'TransId'));
        $vehicle = strtoupper(self::text($input, 'VehNo'));
        $vehicleType = self::text($input, 'VehType');
        $transportDocument = self::text($input, 'TransDocNo');
        $transportDate = self::text($input, 'TransDocDt');
        if ($autoDistance && $distance === '') {
            $distance = '0';
        }
        if ((!$partBUpdate && (!preg_match('/^[0-9]{1,4}$/D', $distance) || (int)$distance > 4000 || (!$autoDistance && (int)$distance === 0))) ||
            !in_array($mode, ['', '1', '2', '3', '4'], true)) {
            throw new InvalidArgumentException($autoDistance ? 'Select a transport mode and enter a distance up to 4,000 km, or leave the distance blank for the portal to calculate.' :
                'Select a transport mode and provide a distance from 1 to 4,000 km.');
        }
        if (($transporter !== '' || $mode === '') && !preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D', $transporter)) {
            throw new InvalidArgumentException('Enter a valid transporter ID. It is required for Part A.');
        }
        if ($mode === '1' && (!preg_match('/^[A-Z0-9]{4,20}$/D', $vehicle) || !in_array($vehicleType, ['R', 'O'], true))) {
            throw new InvalidArgumentException('Road transport requires a vehicle number and vehicle type.');
        }
        if ($mode === '' && ($transportDocument !== '' || $transportDate !== '')) {
            throw new InvalidArgumentException('Leave the transport document fields blank for Part A.');
        }
        if (($mode !== '' && $mode !== '1') || $transportDocument !== '' || $transportDate !== '') {
            if (!preg_match('~^[A-Z0-9/-]{1,15}$~Di', $transportDocument)) {
                throw new InvalidArgumentException('Enter a valid transport document number.');
            }
            self::date($transportDate);
        }

        return array_filter([
            'TransMode' => $mode, 'Distance' => (int)$distance, 'TransId' => $transporter,
            'VehNo' => $mode === '1' ? $vehicle : '', 'VehType' => $mode === '1' ? $vehicleType : '',
            'TransDocNo' => $transportDocument, 'TransDocDt' => $transportDate,
        ], function ($value) { return $value !== ''; });
    }

    public static function isGstin($value) {
        return is_string($value) && preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][A-Z0-9]Z[A-Z0-9]$/D', $value);
    }

    public static function isHsn($value) {
        return preg_match('/^(?!00)(?:[0-9]{4}|[0-9]{6}|[0-9]{8})$/D', $value);
    }

    public static function isEwayBillUnit($value) {
        // Codes published in the E-Way Bill master list.
        return in_array($value, [
            'BAG', 'BAL', 'BDL', 'BKL', 'BOU', 'BOX', 'BTL', 'BUN', 'CAN', 'CBM', 'CCM', 'CMS', 'CTN', 'DOZ',
            'DRM', 'GGK', 'GMS', 'GRS', 'GYD', 'KGS', 'KLR', 'KME', 'LTR', 'MTR', 'MLT', 'MTS', 'NOS', 'OTH',
            'PAC', 'PCS', 'PRS', 'QTL', 'ROL', 'SET', 'SQF', 'SQM', 'SQY', 'TBS', 'TGM', 'THD', 'TON', 'TUB', 'UGS', 'UNT', 'YDS',
        ], true);
    }

    public static function isEwayBillNumber($value) {
        return (is_string($value) || is_int($value)) && preg_match('/^[1-9][0-9]{11}(?:[0-9]{2})?$/D', (string)$value);
    }

    public static function ewayBillStatus($value) {
        $states = [
            'ACT' => 'REGISTERED', 'ACTIVE' => 'REGISTERED', 'GENERATED' => 'REGISTERED', 'REGISTERED' => 'REGISTERED',
            'CNL' => 'CANCELLED', 'CANCELLED' => 'CANCELLED', 'EXPIRED' => 'EXPIRED',
            'DIS' => 'DISCARDED', 'DISCARDED' => 'DISCARDED', 'PART_A' => 'PART_A', 'PART A' => 'PART_A',
        ];
        $value = strtoupper(trim($value));
        return isset($states[$value]) ? $states[$value] : '';
    }

    public static function text($source, $key) {
        $value = is_array($source) && isset($source[$key]) ? $source[$key] : '';
        return is_string($value) || is_int($value) ? trim((string)$value) : '';
    }

    public static function encodeJson(array $payload) {
        $json = json_encode($payload);
        if ($json === false) {
            throw new UnexpectedValueException('The GST document could not be encoded as JSON.');
        }
        return $json;
    }

    public static function date($value) {
        $date = DateTimeImmutable::createFromFormat('!d/m/Y', $value, new DateTimeZone('Asia/Kolkata'));
        if (!$date || $date->format('d/m/Y') !== $value || (int)$date->format('Y') < 2017) {
            throw new InvalidArgumentException('Use a valid date in DD/MM/YYYY format.');
        }
        return $date;
    }

    private static function requiredText($source, $key, $label) {
        if (self::text($source, $key) === '') {
            throw new InvalidArgumentException($label . ' is required.');
        }
    }

    private static function amount($source, $key) {
        $value = is_array($source) && isset($source[$key]) ? $source[$key] : null;
        if (!is_numeric($value) || !is_finite((float)$value) || $value < 0) {
            throw new InvalidArgumentException($key . ' must be a non-negative number.');
        }
    }
}
