<?php

final class GstDocumentMyGstCafeGateway {
    private $client;

    public function __construct(mygstcafe $client) {
        $this->client = $client;
    }

    public function send($action, $gstin, array $payload) {
        try {
            switch ($action) {
                case 'generate_irn':
                    $response = $this->client->generateIrn($payload);
                    break;
                case 'generate_ewb':
                    $response = $this->client->generateEwayBill($payload);
                    break;
                case 'generate_linked':
                    $response = $this->client->generateEwayBillByIrn($payload);
                    break;
                case 'fetch_irn':
                    if (isset($payload['document_type'], $payload['document_number'], $payload['document_date'])) {
                        return $this->fetchIrnByDocument($payload);
                    }
                    $response = $this->client->getIrnDetails($payload['irn']);
                    break;
                case 'fetch_ewb':
                    if (isset($payload['document_number'], $payload['document_type'])) {
                        return $this->fetchEwayBillByDocument($payload);
                    }
                    $response = isset($payload['ewb_number']) ? $this->client->getManagedEwayBill($payload['ewb_number']) : $this->client->getEwayBillByIrn($payload['irn']);
                    break;
                case 'cancel_irn':
                    $response = $this->client->cancelIrn($payload['irn'], $payload['CnlRsn'], $payload['CnlRem']);
                    break;
                case 'cancel_ewb':
                    $reasons = ['DUPLICATE' => 1, 'ORDER_CANCELLED' => 2, 'DATA_ENTRY_MISTAKE' => 3, 'OTHERS' => 4];
                    $payload['cancelRsnCode'] = $reasons[$payload['cancelRsnCode']];
                    $response = $this->client->cancelManagedEwayBill($payload);
                    break;
                case 'part_b':
                    $modes = ['ROAD' => '1', 'RAIL' => '2', 'AIR' => '3', 'SHIP' => '4'];
                    $reasons = ['FIRST_TIME' => '4', 'BREAKDOWN' => '1', 'TRANSSHIPMENT' => '2', 'OTHERS' => '3'];
                    $response = $this->client->updateManagedEwayBillPartB([
                        'ewbNo' => $payload['EwbNumber'], 'fromPlace' => $payload['FromPlace'], 'fromState' => (int)$payload['FromState'],
                        'reasonCode' => $reasons[$payload['ReasonCode']], 'reasonRem' => $payload['ReasonRemark'], 'transMode' => $modes[$payload['TransMode']],
                        'vehicleNo' => GstDocumentInput::text($payload, 'VehNo'), 'vehicleType' => GstDocumentInput::text($payload, 'VehicleType') === 'ODC' ? 'O' : 'R',
                        'transDocNo' => GstDocumentInput::text($payload, 'TransDocNo'), 'transDocDate' => GstDocumentInput::text($payload, 'TransDocDt'),
                    ]);
                    break;
                case 'update_transporter':
                    $response = $this->client->updateManagedEwayBillTransporter($payload);
                    break;
                case 'extend_validity':
                    $response = $this->client->extendManagedEwayBillValidity($payload);
                    break;
                default:
                    throw new LogicException('Unknown MyGSTCafe document action.');
            }
        } catch (InvalidArgumentException $error) {
            return ['outcome' => 'REJECTED', 'message' => $error->getMessage()];
        }
        return self::readResult($action, $payload, $response);
    }

    private function fetchIrnByDocument(array $payload) {
        $response = $this->client->getIrnByDocument($payload['document_type'], $payload['document_number'], $payload['document_date']);
        $lookup = self::readResult('fetch_irn', $payload, $response);
        if ($lookup['outcome'] !== 'CONFIRMED' || $lookup['signed_qr'] !== '') {
            return $lookup;
        }
        $response = $this->client->getIrnDetails($lookup['reference']);
        $details = self::readResult('fetch_irn', ['irn' => $lookup['reference']], $response);
        if ($details['outcome'] === 'CONFIRMED' && $details['reference'] !== $lookup['reference']) {
            return ['outcome' => 'UNKNOWN', 'message' => 'MyGSTCafe returned details for a different IRN. Verify the registration in the portal.'];
        }
        return $details;
    }

    private function fetchEwayBillByDocument(array $payload) {
        $response = $this->client->getManagedEwayBillByDocument($payload['document_number'], $payload['document_type']);
        $lookup = self::readResult('fetch_ewb', $payload, $response);
        if ($lookup['outcome'] !== 'CONFIRMED') {
            return $lookup;
        }
        // The document lookup returns a bill number without enough information to match the saved document.
        $response = $this->client->getManagedEwayBill($lookup['reference']);
        $details = self::readResult('fetch_ewb', $payload, $response);
        if ($details['outcome'] === 'CONFIRMED' && $details['reference'] !== $lookup['reference']) {
            return ['outcome' => 'UNKNOWN', 'message' => 'MyGSTCafe returned details for a different e-way bill. Check the bill number in the portal.'];
        }
        return $details;
    }

    public static function readResult($action, array $payload, array $response) {
        $unknown = ['outcome' => 'UNKNOWN', 'message' => 'MyGSTCafe did not confirm the outcome. Check the portal or refresh the record before retrying.'];
        if (empty($response['SUCCESS'])) {
            $status = (int)$response['HTTP_STATUS'];
            $providerStatus = isset($response['STATUS_CODE']) ? $response['STATUS_CODE'] : null;
            $providerStatus = is_string($providerStatus) ? strtolower(trim($providerStatus)) : $providerStatus;
            $details = empty($response['ERROR_DETAILS']) ? '' : json_encode($response['ERROR_DETAILS']);
            if (!empty($response['TRANSPORT_ERROR']) || !empty($response['UNCERTAIN_ERROR']) ||
                preg_match('/\b(?:2150|2172|4002)\b|duplicat|already generat|already register|timed? out|try again later/i', $details)) {
                return $unknown;
            }
            if (in_array($status, [400, 401, 403, 422], true) || ($status === 200 && in_array($providerStatus, [0, false, '0', 'false', 'failed', 'failure', 'error', 'rejected'], true))) {
                $message = GstDocumentInput::text($response, 'ERROR');
                return ['outcome' => 'REJECTED', 'message' => $message !== '' && strlen($message) <= 400 ? $message : 'MyGSTCafe rejected the request. Check the document and profile.'];
            }
            return $unknown;
        }

        $data = isset($response['DATA']) && is_array($response['DATA']) ? array_change_key_case($response['DATA'], CASE_LOWER) : [];
        $read = function ($key) use ($data) { return GstDocumentInput::text($data, strtolower($key)); };
        if (in_array($action, ['generate_irn', 'fetch_irn', 'cancel_irn'], true)) {
            $irn = strtolower($read('Irn'));
            if ($action === 'cancel_irn' && $irn === '') {
                $irn = $payload['irn'];
            }
            if (!preg_match('/^[a-f0-9]{64}$/D', $irn)) {
                return $unknown;
            }
            return [
                'outcome' => 'CONFIRMED', 'reference' => $irn,
                'status' => $action === 'cancel_irn' || in_array(strtoupper($read('Status')), ['CNL', 'CANCELLED'], true) ? 'CANCELLED' : 'REGISTERED',
                'issued_at' => $read('AckDt'), 'ack_number' => $read('AckNo'), 'cancelled_at' => $read('CancelDate'),
                'signed_invoice' => $read('SignedInvoice'), 'signed_qr' => $read('SignedQRCode'),
            ];
        }

        $number = $read('EwbNo') ?: ($read('EwbNumber') ?: $read('EwayBillNo'));
        if ($number === '' && $action === 'cancel_ewb') {
            $number = (string)$payload['ewbNo'];
        }
        if ($number === '' && $action === 'part_b') {
            $number = (string)$payload['EwbNumber'];
        }
        if (!GstDocumentInput::isEwayBillNumber($number)) {
            return $unknown;
        }
        $status = GstDocumentInput::ewayBillStatus($read('EwbStatus') ?: $read('Status'));
        $validUntil = $read('EwbValidTill') ?: $read('ValidUpto');
        if ($action === 'update_transporter' || $action === 'extend_validity') {
            if ($number !== (string)$payload['ewbNo'] || ($status !== '' && $status !== 'REGISTERED')) {
                return $unknown;
            }
            if ($action === 'update_transporter') {
                if (strtoupper($read('TransporterId') ?: $read('Transin')) !== $payload['transporterId']) {
                    return $unknown;
                }
                return [
                    'outcome' => 'CONFIRMED', 'reference' => $number, 'status' => 'REGISTERED',
                    'message' => 'The portal confirmed transporter ' . $payload['transporterId'] . '.',
                ];
            }
            return ['outcome' => 'CONFIRMED', 'reference' => $number, 'status' => 'REGISTERED', 'valid_until' => $validUntil];
        }
        $result = [
            'outcome' => 'CONFIRMED', 'reference' => $number,
            'status' => $action === 'cancel_ewb' ? 'CANCELLED' : ($status ?: 'REGISTERED'),
            'issued_at' => $read('EwbDt') ?: ($read('EwbDate') ?: $read('EwayBillDate')), 'valid_until' => $validUntil,
            'updated_at' => $read('UpdatedDate'),
            'cancelled_at' => $read('CancelDate'), 'gstin' => $read('FromGstin') ?: $read('GenGstin'), 'irn' => strtolower($read('Irn')),
            'document_number' => $read('DocNo') ?: $read('DocumentNumber'), 'document_type' => $read('DocType') ?: $read('DocumentType'),
            'document_date' => $read('DocDate') ?: $read('DocumentDate'),
        ];
        if ($action === 'fetch_ewb') {
            $result['transporter'] = $read('TransporterId') ?: $read('Transin');
            foreach (['vehicllistdetails', 'vehiclelistdetails'] as $key) {
                if (isset($data[$key]) && is_array($data[$key]) && $data[$key]) {
                    $result['transport_details'] = $data[$key];
                    break;
                }
            }
        }
        if ($action === 'generate_ewb' && isset($data['alert']) && is_string($data['alert'])) {
            $alert = trim($data['alert']);
            if ($alert !== '' && strlen($alert) <= 400) {
                $result['message'] = $alert;
            }
        }
        return $result;
    }
}
