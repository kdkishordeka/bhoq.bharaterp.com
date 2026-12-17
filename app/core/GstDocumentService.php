<?php

require_once __DIR__ . '/GstDocumentStatus.php';

final class GstDocumentService {
    private $store;
    private $send;
    private $environment;
    private $gstin;
    private $actor;
    private $provider;
    private $lookupIrnByDocument;

    public function __construct(GstDocumentStore $store, callable $send, $environment, $gstin, $actor, $provider = 'clear', $lookupIrnByDocument = false) {
        $this->store = $store;
        $this->send = $send;
        $this->environment = $environment;
        $this->gstin = $gstin;
        $this->actor = $actor;
        $this->provider = $provider;
        $this->lookupIrnByDocument = $lookupIrnByDocument;
    }

    public function register($kind, $json, $saleId = null) {
        $document = GstDocumentInput::fromJson($json, $kind, $this->gstin, new DateTimeImmutable('today', self::timezone()), $this->provider);
        $action = $kind === 'IRN' ? 'generate_irn' : 'generate_ewb';
        list($row, $operation) = $this->store->transaction(function () use ($document, $action, $saleId) {
            if ($document['kind'] === 'EWB' && $document['document_type'] === 'INV') {
                $identity = [
                    'ENVIRONMENT' => $this->environment, 'GSTIN' => $this->gstin,
                    'FINANCIAL_YEAR' => $document['financial_year'], 'DOCUMENT_TYPE' => 'INV', 'DOCUMENT_KEY' => strtoupper($document['document_number']),
                ];
                if ($this->store->related($identity, 'IRN', true)) {
                    throw new DomainException('Open the invoice record and generate its linked e-way bill.');
                }
            }
            $row = $this->store->reserve($this->environment, $document, null, $this->provider, $saleId);
            return [$row, $this->store->start($row, $action, $this->actor)];
        });
        return $this->submit($row, $operation, $action, $document['payload']);
    }

    public function generateLinked($id, array $input, $saleId = null) {
        $transport = GstDocumentInput::linkedTransport($input);
        $action = 'generate_linked';
        list($row, $operation, $payload) = $this->store->transaction(function () use ($id, $transport, $action, $saleId) {
            $invoice = $this->getLocked($id);
            if ($invoice['KIND'] !== 'IRN' || $invoice['STATUS'] !== 'REGISTERED' || $this->blocked($invoice) || $invoice['DOCUMENT_TYPE'] !== 'INV' || !(int)$invoice['HAS_GOODS']) {
                throw new DomainException('A confirmed goods invoice is required to generate an e-way bill by IRN.');
            }
            if (isset($transport['TransDocDt']) && GstDocumentInput::date($transport['TransDocDt'])->format('Y-m-d') < $invoice['DOCUMENT_DATE']) {
                throw new InvalidArgumentException('The transport document date cannot be earlier than the invoice date.');
            }
            $payload = ['Irn' => $invoice['REFERENCE']] + $transport;
            $document = [
                'kind' => 'EWB', 'gstin' => $this->gstin, 'financial_year' => $invoice['FINANCIAL_YEAR'],
                'document_type' => 'INV', 'document_number' => $invoice['DOCUMENT_NUMBER'], 'document_date' => $invoice['DOCUMENT_DATE'],
                'payload' => $payload, 'has_goods' => true,
            ];
            $row = $this->store->reserve($this->environment, $document, $invoice['ID'], $this->provider, $saleId);
            return [$row, $this->store->start($row, $action, $this->actor), $payload];
        });
        return $this->submit($row, $operation, $action, $payload);
    }

    public function cancel($id, array $input) {
        $reason = GstDocumentInput::text($input, 'reason');
        $remarks = GstDocumentInput::text($input, 'remarks');
        $reasons = ['1' => 'DUPLICATE', '2' => 'DATA_ENTRY_MISTAKE', '3' => 'ORDER_CANCELLED', '4' => 'OTHERS'];
        if (!isset($reasons[$reason]) || strlen($remarks) < 3 || strlen($remarks) > 50) {
            throw new InvalidArgumentException('Select a reason and enter remarks of 3 to 50 bytes.');
        }
        list($row, $operation, $action, $payload) = $this->store->transaction(function () use ($id, $reason, $remarks, $reasons) {
            $row = $this->getLocked($id);
            if ($row['STATUS'] !== 'REGISTERED' || $this->blocked($row) || self::isPartASlip($row)) {
                throw new DomainException('Only a confirmed registration can be cancelled.');
            }
            $issued = GstDocumentStatus::portalTime($row['ISSUED_AT']);
            if ($issued && ($issued->getTimestamp() + 86400) <= time()) {
                throw new DomainException('The 24-hour portal cancellation window has ended.');
            }
            if ($row['KIND'] === 'IRN') {
                $ewb = $this->store->related($row, 'EWB', true);
                if ($ewb && (in_array($ewb['STATUS'], ['REGISTERED', 'PART_A'], true) || $this->blocked($ewb))) {
                    throw new DomainException('Resolve the related e-way bill or Part A slip before cancelling this IRN.');
                }
                $action = 'cancel_irn';
                $payload = ['irn' => $row['REFERENCE'], 'CnlRsn' => $reason, 'CnlRem' => $remarks];
            } else {
                $action = 'cancel_ewb';
                $payload = ['ewbNo' => $row['REFERENCE'] + 0, 'cancelRsnCode' => $reasons[$reason], 'cancelRmrk' => $remarks];
            }
            return [$row, $this->store->start($row, $action, $this->actor, ['action' => $action]), $action, $payload];
        });
        return $this->submit($row, $operation, $action, $payload);
    }

    public function refresh($id, $reference) {
        list($row, $operation, $action, $payload) = $this->store->transaction(function () use ($id, $reference) {
            $row = $this->getLocked($id);
            if ($this->blocked($row) && empty($row['PENDING_EFFECT'])) {
                $row['LEGACY_PENDING_ACTION'] = $this->store->unresolvedMutation($row);
            }
            $number = $row['REFERENCE'] ?: $reference;
            if ($row['KIND'] === 'IRN') {
                $action = 'fetch_irn';
                if ($number === '' && self::canLookupIrnByDocument($row, $this->lookupIrnByDocument)) {
                    $date = GstDocumentStatus::portalTime($row['DOCUMENT_DATE']);
                    if (!$date) {
                        throw new DomainException('The stored invoice date is invalid. Enter the IRN shown in the portal.');
                    }
                    $payload = [
                        'document_type' => $row['DOCUMENT_TYPE'], 'document_number' => $row['DOCUMENT_NUMBER'],
                        'document_date' => $date->format('d/m/Y'),
                    ];
                } elseif (preg_match('/^[a-f0-9]{64}$/Di', $number)) {
                    $payload = ['irn' => strtolower($number)];
                } else {
                    throw new InvalidArgumentException('Enter the 64-character IRN shown in the portal.');
                }
            } else {
                $action = 'fetch_ewb';
                if (GstDocumentInput::isEwayBillNumber($number)) {
                    $payload = ['ewb_number' => $number];
                } elseif ($number === '' && $row['LINKED_IRN_ID']) {
                    $invoice = $this->store->find($this->environment, $this->gstin, $row['LINKED_IRN_ID']);
                    $payload = ['irn' => GstDocumentInput::text($invoice, 'REFERENCE')];
                    if (!preg_match('/^[a-f0-9]{64}$/D', $payload['irn'])) {
                        throw new DomainException('The linked invoice reference is unavailable. Enter the portal e-way bill number.');
                    }
                } elseif ($number === '' && self::canLookupEwayBillByDocument($row)) {
                    $payload = ['document_number' => $row['DOCUMENT_NUMBER'], 'document_type' => $row['DOCUMENT_TYPE']];
                } else {
                    throw new InvalidArgumentException('Enter the 12- or 14-digit e-way bill number shown in the portal.');
                }
            }
            return [$row, $this->store->start($row, $action, $this->actor), $action, $payload];
        });
        return $this->submit($row, $operation, $action, $payload);
    }

    public static function canLookupIrnByDocument(array $row, $enabled) {
        return $enabled && $row['KIND'] === 'IRN' && $row['PROVIDER'] === 'mygstcafe' && !$row['REFERENCE'] &&
            $row['STATUS'] === 'NEW' && in_array($row['OPERATION_STATE'], ['REVIEW', 'SENDING'], true);
    }

    public static function canLookupEwayBillByDocument(array $row) {
        return $row['KIND'] === 'EWB' && $row['PROVIDER'] === 'mygstcafe' && !$row['REFERENCE'] && !$row['LINKED_IRN_ID'] &&
            $row['STATUS'] === 'NEW' && in_array($row['OPERATION_STATE'], ['REVIEW', 'SENDING'], true);
    }

    public function updatePartB($id, array $input) {
        $mode = GstDocumentInput::text($input, 'TransMode');
        $modes = ['1' => 'ROAD', '2' => 'RAIL', '3' => 'AIR', '4' => 'SHIP'];
        $place = GstDocumentInput::text($input, 'FromPlace');
        $state = GstDocumentInput::text($input, 'FromState');
        $reason = GstDocumentInput::text($input, 'ReasonCode');
        $remarks = GstDocumentInput::text($input, 'ReasonRemark');
        if (!isset($modes[$mode]) || strlen($place) < 2 || strlen($place) > 50 || !preg_match('/^[0-9]{2}$/D', $state) || (int)$state < 1 || (int)$state > 38
            || !in_array($reason, ['FIRST_TIME', 'BREAKDOWN', 'TRANSSHIPMENT', 'OTHERS'], true) || $remarks === '' || strlen($remarks) > 50) {
            throw new InvalidArgumentException('Enter the transport mode, current place and state code, reason and remarks.');
        }
        $transport = GstDocumentInput::linkedTransport($input, true);
        $action = 'part_b';
        list($row, $operation, $payload) = $this->store->transaction(function () use ($id, $transport, $modes, $mode, $place, $state, $reason, $remarks, $action) {
            $row = $this->getLocked($id);
            if ($row['KIND'] !== 'EWB' || !in_array($row['STATUS'], ['REGISTERED', 'PART_A'], true) || $this->blocked($row) ||
                !GstDocumentInput::isEwayBillNumber($row['REFERENCE'])) {
                throw new DomainException('Part B requires an active e-way bill or a confirmed Part A slip.');
            }
            $expires = GstDocumentStatus::portalTime($row['VALID_UNTIL']);
            if ($expires && $expires->getTimestamp() < time()) {
                throw new DomainException('The e-way bill validity has ended.');
            }
            if (isset($transport['TransDocDt']) && GstDocumentInput::date($transport['TransDocDt'])->format('Y-m-d') < $row['DOCUMENT_DATE']) {
                throw new InvalidArgumentException('The transport document date cannot be earlier than the invoice date.');
            }
            $payload = [
                'EwbNumber' => $row['REFERENCE'] + 0, 'FromPlace' => $place, 'FromState' => $state,
                'ReasonCode' => $reason, 'ReasonRemark' => $remarks, 'TransMode' => $modes[$mode],
            ];
            if (isset($transport['VehNo'])) {
                $payload['VehNo'] = $transport['VehNo'];
                $payload['VehicleType'] = $transport['VehType'] === 'R' ? 'REGULAR' : 'ODC';
            }
            $payload += array_intersect_key($transport, array_flip(['TransDocNo', 'TransDocDt']));
            $expected = [
                'action' => $action, 'recorded_at' => time(), 'mode' => $mode,
                'from_place' => $place, 'from_state' => $state,
                'vehicle' => GstDocumentInput::text($payload, 'VehNo'),
                'vehicle_type' => GstDocumentInput::text($transport, 'VehType'),
                'document_number' => GstDocumentInput::text($payload, 'TransDocNo'),
                'document_date' => GstDocumentInput::text($payload, 'TransDocDt'),
            ];
            return [$row, $this->store->start($row, $action, $this->actor, $expected), $payload];
        });
        return $this->submit($row, $operation, $action, $payload);
    }

    public function updateTransporter($id, array $input) {
        $transporter = strtoupper(GstDocumentInput::text($input, 'TransporterId'));
        if (!preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D', $transporter)) {
            throw new InvalidArgumentException('Enter a 15-character transporter GSTIN or TRANSIN.');
        }
        $action = 'update_transporter';
        list($row, $operation) = $this->store->transaction(function () use ($id, $action, $transporter) {
            $row = $this->getLocked($id);
            if ($this->provider !== 'mygstcafe' || !self::canUpdateTransporter($row)) {
                throw new DomainException('Updating the transporter requires an active MyGSTCafe e-way bill with confirmed validity. Refresh the record if needed.');
            }
            $expected = ['action' => $action, 'transporter' => $transporter];
            return [$row, $this->store->start($row, $action, $this->actor, $expected)];
        });
        return $this->submit($row, $operation, $action, ['ewbNo' => $row['REFERENCE'], 'transporterId' => $transporter]);
    }

    public function extendValidity($id, array $input) {
        $payload = self::extensionPayload($input);
        $action = 'extend_validity';
        list($row, $operation) = $this->store->transaction(function () use ($id, $payload, $action) {
            $row = $this->getLocked($id);
            if ($this->provider !== 'mygstcafe' || !self::canExtendValidity($row)) {
                throw new DomainException('Validity can be extended from 8 hours before expiry to 8 hours after expiry for an eligible MyGSTCafe e-way bill. Refresh the record to check its validity.');
            }
            $original = json_decode($row['PAYLOAD'], true);
            $distance = (int)(GstDocumentInput::text($original, 'transDistance') ?: GstDocumentInput::text($original, 'Distance'));
            if ($distance > 0 && $payload['remainingDistance'] > $distance) {
                throw new InvalidArgumentException('Remaining distance cannot exceed the distance in the original e-way bill.');
            }
            if ($payload['transDocDate'] !== '' && GstDocumentInput::date($payload['transDocDate'])->format('Y-m-d') < $row['DOCUMENT_DATE']) {
                throw new InvalidArgumentException('The transport document date cannot be earlier than the invoice date.');
            }
            $expected = ['action' => $action, 'previous_validity' => $row['VALID_UNTIL']];
            return [$row, $this->store->start($row, $action, $this->actor, $expected)];
        });
        return $this->submit($row, $operation, $action, ['ewbNo' => $row['REFERENCE'] + 0] + $payload);
    }

    public static function canUpdateTransporter(array $row) {
        $validity = self::managedValidity($row);
        return $validity && $row['STATUS'] === 'REGISTERED' && $validity->getTimestamp() > time();
    }

    public static function canExtendValidity(array $row) {
        $validity = self::managedValidity($row);
        $now = time();
        $issued = GstDocumentStatus::portalTime(GstDocumentInput::text($row, 'ISSUED_AT'));
        return $validity && in_array($row['STATUS'], ['REGISTERED', 'EXPIRED'], true) &&
            abs($now - $validity->getTimestamp()) <= 8 * 3600 && (!$issued || $now < $issued->getTimestamp() + 360 * 86400);
    }

    private static function managedValidity(array $row) {
        if ($row['KIND'] !== 'EWB' || $row['PROVIDER'] !== 'mygstcafe' || !GstDocumentInput::isEwayBillNumber($row['REFERENCE']) ||
            in_array($row['OPERATION_STATE'], ['SENDING', 'REVIEW'], true)) {
            return null;
        }
        return GstDocumentStatus::portalTime($row['VALID_UNTIL'] ?? null, true);
    }

    public static function extensionReasons() {
        return [1 => 'Natural calamity', 2 => 'Law and order situation', 4 => 'Transshipment', 5 => 'Accident', 99 => 'Other'];
    }

    private static function extensionPayload(array $input) {
        $read = function ($key) use ($input) { return GstDocumentInput::text($input, $key); };
        $place = $read('FromPlace');
        $state = $read('FromState');
        $pin = $read('FromPincode');
        $distance = $read('RemainingDistance');
        $reason = $read('ExtensionReason');
        $remarks = $read('ExtensionRemarks');
        $mode = $read('TransMode');
        $reasons = self::extensionReasons();
        if (strlen($place) < 2 || strlen($place) > 50 || !preg_match('/^[0-9]{2}$/D', $state) || (int)$state < 1 || (int)$state > 38 ||
            !preg_match('/^[1-9][0-9]{5}$/D', $pin) || !preg_match('/^[0-9]{1,4}$/D', $distance) || (int)$distance > 4000) {
            throw new InvalidArgumentException('Enter the current place, two-digit state code, six-digit PIN and remaining distance in kilometres.');
        }
        if (!isset($reasons[$reason]) || strlen($remarks) < 3 || strlen($remarks) > 100 || !in_array($mode, ['1', '2', '3', '4', '5'], true)) {
            throw new InvalidArgumentException('Select the transport mode and extension reason, and enter 3 to 100 characters of remarks.');
        }
        $inTransit = $mode === '5';
        $vehicle = $mode === '1' ? strtoupper($read('VehNo')) : '';
        $transportDocument = $inTransit ? '' : $read('TransDocNo');
        $transportDate = $inTransit ? '' : $read('TransDocDt');
        $transitType = $inTransit ? $read('TransitType') : '';
        if ($mode === '1' && !preg_match('/^[A-Z0-9]{7,15}$/D', $vehicle)) {
            throw new InvalidArgumentException('Enter a valid road vehicle number.');
        }
        if (!$inTransit && ($mode !== '1' || $transportDocument !== '' || $transportDate !== '')) {
            if (!preg_match('~^[A-Z0-9/-]{1,15}$~Di', $transportDocument)) {
                throw new InvalidArgumentException('Enter a valid transport document number.');
            }
            GstDocumentInput::date($transportDate);
        }
        if ($inTransit && !in_array($transitType, ['R', 'W', 'O'], true)) {
            throw new InvalidArgumentException('Select where the consignment is being held in transit.');
        }
        $payload = [
            'vehicleNo' => $vehicle, 'fromPlace' => $place, 'fromState' => (int)$state, 'fromPincode' => (int)$pin,
            'remainingDistance' => (int)$distance, 'transMode' => $mode, 'transDocNo' => $transportDocument,
            'transDocDate' => $transportDate, 'extnRsnCode' => (int)$reason, 'extnRemarks' => $remarks,
            'consignmentStatus' => $inTransit ? 'T' : 'M', 'transitType' => $transitType,
        ];
        if ($inTransit) {
            foreach (['addressLine1', 'addressLine2', 'addressLine3'] as $field) {
                $address = $read($field);
                if (strlen($address) > 120) {
                    throw new InvalidArgumentException('Use up to 120 characters per address line.');
                }
                $payload[$field] = $address;
            }
        }
        return $payload;
    }

    private function submit(array $row, $operation, $action, array $payload) {
        $lookup = in_array($action, ['fetch_irn', 'fetch_ewb'], true);
        $result = ['outcome' => 'UNKNOWN', 'message' => 'The provider outcome could not be confirmed. Check the portal before proceeding.'];
        try {
            $result = call_user_func($this->send, $action, $this->gstin, $payload);
        } catch (Exception $error) {
            // PHP 5.6 reports provider exceptions through Exception.
        } catch (Throwable $error) {
            // Keep the same reconciliation behavior for runtime errors on newer PHP versions.
        }
        if ($result['outcome'] === 'CONFIRMED' && !$this->matches($row, $action, $payload, $result)) {
            $result = ['outcome' => 'UNKNOWN', 'message' => 'The provider result could not be matched to this document. Verify the registration in the portal.'];
        }
        if ($result['outcome'] === 'CONFIRMED' && $row['KIND'] === 'EWB' && in_array($result['status'], ['REGISTERED', 'PART_A'], true)) {
            $hasValidity = GstDocumentStatus::portalTime(GstDocumentInput::text($result, 'valid_until')) !== null;
            $isNewEwayBill = ($action === 'generate_linked' || ($action === 'generate_ewb' && $row['PROVIDER'] === 'mygstcafe')) && GstDocumentStatus::partARequest($payload);
            if (!$hasValidity && $action === 'part_b' && ($result['status'] === 'PART_A' || self::isPartASlip($row))) {
                $result = ['outcome' => 'UNKNOWN', 'message' => 'The provider has not confirmed validity after Part B. Refresh the e-way bill before dispatch.'];
            } elseif (!$hasValidity && ($isNewEwayBill || ($action === 'fetch_ewb' && $row['STATUS'] === 'NEW' && GstDocumentStatus::storedPartARequest($row)))) {
                $result['status'] = 'PART_A';
            } elseif (self::isPartASlip($row)) {
                if (!$hasValidity) {
                    $result['status'] = 'PART_A';
                } elseif ($action === 'part_b' && GstDocumentStatus::portalTime(GstDocumentInput::text($result, 'updated_at'))) {
                    $result['issued_at'] = $result['updated_at'];
                }
            }
        }
        if ($lookup && $result['outcome'] === 'CONFIRMED' && !self::matchesPendingEffect($row, $result)) {
            $result = ['outcome' => 'UNKNOWN', 'message' => 'The provider found the document but did not confirm the pending change. Verify the change in the portal before proceeding.'];
        }
        $this->store->finish($row, $operation, $result, $lookup);
        return (int)$row['ID'];
    }

    private function matches(array $row, $action, array $payload, array $result) {
        if ($row['REFERENCE'] && $row['REFERENCE'] !== $result['reference']) {
            return false;
        }
        if ($row['STATUS'] === 'CANCELLED' && $result['status'] !== 'CANCELLED') {
            return false;
        }
        if ($action === 'extend_validity') {
            $previous = GstDocumentStatus::portalTime($row['VALID_UNTIL'] ?? null, true);
            $validUntil = GstDocumentStatus::portalTime(GstDocumentInput::text($result, 'valid_until'), true);
            return $result['status'] === 'REGISTERED' && $previous && $validUntil && $validUntil > $previous && $validUntil->getTimestamp() > time();
        }
        if ($action === 'fetch_irn' && !$row['REFERENCE']) {
            return (!isset($payload['irn']) || $result['reference'] === $payload['irn']) && self::signedQrMatches($row, $result);
        }
        if ($action === 'fetch_ewb' && !$row['REFERENCE']) {
            $dateText = GstDocumentInput::text($result, 'document_date');
            $date = GstDocumentStatus::portalTime($dateText);
            $number = strtoupper(GstDocumentInput::text($result, 'document_number'));
            $type = strtoupper(GstDocumentInput::text($result, 'document_type'));
            $gstin = strtoupper(GstDocumentInput::text($result, 'gstin'));
            if (isset($payload['irn']) && $row['PROVIDER'] === 'mygstcafe') {
                $irn = strtolower(GstDocumentInput::text($result, 'irn'));
                // The authenticated lookup itself is keyed by the registered IRN. Some IRP responses return only the generator and bill details.
                return $gstin === $this->gstin && ($number === '' || $number === $row['DOCUMENT_KEY']) &&
                    ($type === '' || $type === $row['DOCUMENT_TYPE']) &&
                    ($dateText === '' || ($date && $date->format('Y-m-d') === $row['DOCUMENT_DATE'])) &&
                    ($irn === '' || $irn === $payload['irn']);
            }
            return (!isset($payload['ewb_number']) || $result['reference'] === $payload['ewb_number']) &&
                $gstin === $this->gstin && $number === $row['DOCUMENT_KEY'] && $type === $row['DOCUMENT_TYPE'] &&
                $date && $date->format('Y-m-d') === $row['DOCUMENT_DATE'] &&
                (!isset($payload['irn']) || GstDocumentInput::text($result, 'irn') === $payload['irn']);
        }
        return true;
    }

    private static function matchesPendingEffect(array $row, array $result) {
        $pending = GstDocumentInput::text($row, 'PENDING_EFFECT');
        if ($pending === '' && empty($row['LEGACY_PENDING_ACTION'])) {
            return true;
        }
        $expected = $pending === '' ? ['action' => $row['LEGACY_PENDING_ACTION']] : json_decode($pending, true);
        $registered = in_array($result['status'], ['REGISTERED', 'EXPIRED'], true);
        switch (GstDocumentInput::text($expected, 'action')) {
            case 'cancel_irn':
            case 'cancel_ewb':
                return $result['status'] === 'CANCELLED';
            case 'update_transporter':
                $transporter = GstDocumentInput::text($expected, 'transporter');
                return $registered && $transporter !== '' &&
                    strtoupper(GstDocumentInput::text($result, 'transporter')) === $transporter;
            case 'extend_validity':
                $previous = GstDocumentStatus::portalTime(GstDocumentInput::text($expected, 'previous_validity'), true);
                $current = GstDocumentStatus::portalTime(GstDocumentInput::text($result, 'valid_until'), true);
                return $registered && $previous && $current && $current > $previous;
            case 'part_b':
                return $registered && (!self::isPartASlip($row) || GstDocumentStatus::portalTime(GstDocumentInput::text($result, 'valid_until'), true)) &&
                    self::matchesPartB($expected, $result);
            default:
                return false;
        }
    }

    private static function matchesPartB(array $expected, array $result) {
        if (empty($expected['recorded_at']) || empty($result['transport_details']) || !is_array($result['transport_details'])) {
            return false;
        }
        $latest = 0;
        $matches = false;
        $modeCodes = ['ROAD' => '1', 'RAIL' => '2', 'AIR' => '3', 'SHIP' => '4'];
        $vehicleTypes = ['REGULAR' => 'R', 'ODC' => 'O'];
        foreach ($result['transport_details'] as $details) {
            if (!is_array($details)) {
                continue;
            }
            $details = array_change_key_case($details, CASE_LOWER);
            $read = function ($key) use ($details) { return GstDocumentInput::text($details, $key); };
            $entered = GstDocumentStatus::portalTime($read('entereddate') ?: $read('updateddate'), true);
            if (!$entered || $entered->getTimestamp() < max($latest, $expected['recorded_at'])) {
                continue;
            }
            $mode = strtoupper($read('transmode') ?: $read('transportmode'));
            $mode = isset($modeCodes[$mode]) ? $modeCodes[$mode] : $mode;
            $vehicleType = strtoupper($read('vehicletype') ?: $read('vehtype'));
            $vehicleType = isset($vehicleTypes[$vehicleType]) ? $vehicleTypes[$vehicleType] : $vehicleType;
            $date = GstDocumentStatus::portalTime($read('transdocdate') ?: $read('transdocdt'));
            $agrees = $mode === $expected['mode'] &&
                strcasecmp($read('fromplace'), $expected['from_place']) === 0 && (int)$read('fromstate') === (int)$expected['from_state'] &&
                ($expected['vehicle'] === '' || strtoupper($read('vehicleno') ?: $read('vehno')) === $expected['vehicle']) &&
                ($expected['vehicle_type'] === '' || $vehicleType === $expected['vehicle_type']) &&
                ($expected['document_number'] === '' || strtoupper($read('transdocno')) === strtoupper($expected['document_number'])) &&
                ($expected['document_date'] === '' || ($date && $date->format('d/m/Y') === $expected['document_date']));
            $matches = $latest === $entered->getTimestamp() ? $matches && $agrees : $agrees;
            $latest = $entered->getTimestamp();
        }
        return $matches;
    }

    public static function isPartASlip(array $row) {
        return GstDocumentStatus::isPartASlip($row);
    }

    public static function displayedStatus(array $row) {
        if (self::isPartASlip($row)) {
            return 'PART_A';
        }
        if ($row['KIND'] === 'EWB' && $row['STATUS'] === 'REGISTERED') {
            if (array_key_exists('VALID_UNTIL_AT', $row) && !array_key_exists('PAYLOAD', $row)) {
                $timestamp = $row['VALID_UNTIL_AT'];
            } else {
                $validity = GstDocumentStatus::portalTime($row['VALID_UNTIL'] ?? null, true);
                $timestamp = $validity ? $validity->getTimestamp() : null;
            }
            if ($timestamp !== null && $timestamp < time()) {
                return 'EXPIRED';
            }
        }
        return $row['STATUS'];
    }

    private static function signedQrMatches(array $row, array $result) {
        // The signature comes from the provider. Read its claims only to match the lookup to our local document.
        $segments = explode('.', GstDocumentInput::text($result, 'signed_qr'));
        $raw = count($segments) === 3 ? base64_decode(strtr($segments[1], '-_', '+/'), true) : false;
        $claims = $raw !== false ? json_decode($raw, true) : null;
        $document = isset($claims['data']) ? $claims['data'] : null;
        $document = is_string($document) ? json_decode($document, true) : $document;
        $read = function ($key) use ($document) { return GstDocumentInput::text($document, $key); };
        $date = GstDocumentStatus::portalTime($read('DocDt'));
        $submitted = json_decode($row['PAYLOAD'], true);
        $supply = isset($submitted['TranDtls']['SupTyp']) ? $submitted['TranDtls']['SupTyp'] : '';
        $registrationParty = in_array($supply, ['RCMDOM', 'RCMIMP'], true) ? 'BuyerGstin' : 'SellerGstin';
        return $read($registrationParty) === $row['GSTIN'] && strtoupper($read('DocNo')) === $row['DOCUMENT_KEY'] && $read('DocTyp') === $row['DOCUMENT_TYPE']
            && strtolower($read('Irn')) === $result['reference'] && $date && $date->format('Y-m-d') === $row['DOCUMENT_DATE'];
    }

    private function blocked(array $row) {
        return in_array($row['OPERATION_STATE'], ['SENDING', 'REVIEW'], true);
    }

    private function getLocked($id) {
        $row = $this->store->find($this->environment, $this->gstin, $id, true);
        if (!$row || $row['PROVIDER'] !== $this->provider) {
            throw new DomainException('Document not found for this GSTIN and environment.');
        }
        return $row;
    }

    private static function timezone() {
        return new DateTimeZone('Asia/Kolkata');
    }
}
