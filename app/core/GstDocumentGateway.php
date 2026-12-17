<?php

final class GstDocumentGateway {
    private $host;
    private $token;

    public function __construct($environment, $token) {
        if (!in_array($environment, ['sandbox', 'production'], true) || !is_string($token) || !preg_match('/^[!-~]{1,512}$/D', $token)) {
            throw new InvalidArgumentException('Configure a valid Clear API token for this company and environment.');
        }
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Enable PHP cURL to submit GST documents.');
        }
        $this->host = $environment === 'production' ? 'https://api.clear.in' : 'https://api-sandbox.clear.in';
        $this->token = $token;
    }

    public function send($action, $gstin, array $payload) {
        $routes = [
            'generate_irn' => ['POST', '/einv/v1/govt/api/Invoice/'],
            'cancel_irn' => ['POST', '/einv/v1/govt/api/Cancel'],
            'fetch_irn' => ['GET', '/einv/v1/govt/api/Invoice/irn/'],
            'generate_linked' => ['POST', '/einv/v1/govt/api/einvewb/ewaybill'],
            'generate_ewb' => ['PUT', '/einv/bulk/v3/ewaybill/generate'],
            'cancel_ewb' => ['POST', '/einv/v2/eInvoice/ewaybill/cancel'],
            'fetch_ewb' => ['GET', '/einv/v1/ewaybill/sync'],
            'part_b' => ['POST', '/einv/v1/ewaybill/update?action=PARTB'],
        ];
        if (!isset($routes[$action])) {
            throw new LogicException('Unknown GST provider action.');
        }
        list($method, $path) = $routes[$action];
        if ($action === 'fetch_irn') {
            $path .= rawurlencode($payload['irn']);
        } elseif ($action === 'fetch_ewb') {
            $path .= '?' . http_build_query($payload);
        }
        $data = $action === 'generate_ewb' ? [$payload] : $payload;
        list($status, $body, $curlError) = $this->request($method, $path, $gstin, $data, 'application/json');
        // DNS, connection and certificate verification errors occur before an HTTP request can reach the provider.
        $caFileError = defined('CURLE_SSL_CACERT_BADFILE') ? constant('CURLE_SSL_CACERT_BADFILE') : 77;
        if ($status === 0 && in_array($curlError, [CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT, CURLE_SSL_CACERT, $caFileError], true)) {
            return ['outcome' => 'REJECTED', 'message' => 'The provider could not be reached. Check network access and TLS certificates before resubmitting.'];
        }
        $response = is_string($body) ? json_decode($body, true, 48, JSON_BIGINT_AS_STRING) : null;
        return self::readResult($action, $status, $response);
    }

    public function downloadEwayBill($gstin, $number) {
        list($status, $body) = $this->request('POST', '/einv/v2/eInvoice/ewaybill/print?format=PDF', $gstin, [
            'ewb_numbers' => [$number + 0], 'print_type' => 'BASIC',
        ], 'application/pdf');
        if ($status !== 200 || !is_string($body) || strlen($body) > 10000000 || substr($body, 0, 5) !== '%PDF-') {
            throw new RuntimeException('The provider did not return an e-way bill PDF.');
        }
        return $body;
    }

    private function request($method, $path, $gstin, array $payload, $accept) {
        $curl = curl_init($this->host . $path);
        try {
            curl_setopt_array($curl, [
                CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 30, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    'Accept: ' . $accept, 'Content-Type: application/json', 'gstin: ' . $gstin,
                    'x-cleartax-product: EInvoice', 'x-cleartax-auth-token: ' . $this->token,
                ],
            ]);
            if ($method !== 'GET') {
                curl_setopt($curl, CURLOPT_POSTFIELDS, GstDocumentInput::encodeJson($payload));
            }
            $body = curl_exec($curl);
            $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = curl_errno($curl);
        } finally {
            curl_close($curl);
        }
        return [$status, $body, $curlError];
    }

    public static function readResult($action, $status, $response) {
        $unknown = ['outcome' => 'UNKNOWN', 'message' => 'The provider outcome could not be confirmed. Check the portal or refresh the record before trying again.'];
        if (in_array($status, [400, 401, 403, 422], true)) {
            if (in_array($status, [401, 403], true)) {
                return ['outcome' => 'REJECTED', 'message' => 'The provider denied access. Check the API token and GSTIN onboarding.'];
            }
        } elseif ($status !== 200) {
            return $unknown;
        }
        if (!is_array($response)) {
            return $unknown;
        }
        if ($action === 'generate_ewb') {
            $response = isset($response[0]['govt_response']) ? $response[0]['govt_response'] : [];
        }
        if (!is_array($response)) {
            return $unknown;
        }

        $read = function ($key) use ($response) { return GstDocumentInput::text($response, $key); };
        $errors = isset($response['errors']['errors']) ? $response['errors']['errors'] : [];
        foreach (['ErrorDetails', 'errorDetails', 'ErrorList'] as $key) {
            if (isset($response[$key])) {
                $errors = $response[$key];
                break;
            }
        }
        $error = is_array($errors) && isset($errors[0]) ? $errors[0] : $errors;
        $code = GstDocumentInput::text($error, 'error_code') ?: GstDocumentInput::text($error, 'ErrorCode');
        $description = GstDocumentInput::text($error, 'error_message') ?: GstDocumentInput::text($error, 'ErrorMessage');
        $irn = strtolower($read('Irn'));
        $ewb = $read('EwbNo') ?: ($read('EwbNumber') ?: ($read('ewbNumber') ?: $read('ewayBillNo')));

        if ($status === 200) {
            if (in_array($action, ['generate_irn', 'fetch_irn', 'cancel_irn'], true) && $read('Success') === 'Y' && preg_match('/^[a-f0-9]{64}$/D', $irn)) {
                return [
                    'outcome' => 'CONFIRMED', 'reference' => $irn,
                    'status' => $action === 'cancel_irn' || $read('Status') === 'CNL' ? 'CANCELLED' : 'REGISTERED',
                    'issued_at' => $read('AckDt'), 'ack_number' => $read('AckNo'), 'cancelled_at' => $read('CancelDate'),
                    'signed_invoice' => $read('SignedInvoice'), 'signed_qr' => $read('SignedQRCode'),
                ];
            }
            $ewbStatus = GstDocumentInput::ewayBillStatus($read('EwbStatus') ?: ($read('ewbStatus') ?: $read('Status')));
            $confirmedEwb = ($action === 'fetch_ewb' && $ewbStatus !== '')
                || ($action === 'cancel_ewb' && $ewbStatus === 'CANCELLED')
                || ($action === 'part_b' && $read('UpdatedDate') !== '' && !$errors)
                || (in_array($action, ['generate_ewb', 'generate_linked'], true) && $read('Success') === 'Y');
            if ($confirmedEwb && GstDocumentInput::isEwayBillNumber($ewb)) {
                $result = [
                    'outcome' => 'CONFIRMED', 'reference' => $ewb,
                    'status' => $ewbStatus ?: 'REGISTERED',
                    'issued_at' => $read('EwbDt') ?: ($read('EwbDate') ?: $read('ewayBillDate')),
                    'valid_until' => $read('EwbValidTill') ?: ($read('ValidUpto') ?: $read('validUpto')),
                    'updated_at' => $read('UpdatedDate'),
                    'cancelled_at' => $read('CancelDate'), 'gstin' => $read('FromGstin') ?: $read('GenGstin'),
                    'document_number' => $read('DocumentNumber'), 'document_type' => $read('DocumentType'),
                    'document_date' => $read('DocumentDate'), 'irn' => strtolower($read('Irn')),
                ];
                if ($action === 'fetch_ewb') {
                    $data = array_change_key_case($response, CASE_LOWER);
                    $vehicles = isset($data['vehicllistdetails']) ? $data['vehicllistdetails'] : (isset($data['vehiclelistdetails']) ? $data['vehiclelistdetails'] : null);
                    if (is_array($vehicles)) {
                        $result['transport_details'] = $vehicles;
                    }
                }
                return $result;
            }
        }

        if (in_array($code, ['2150', '2172', '4002'], true) || preg_match('/duplicat|already generat|already register|timed? out|try again later/i', $description)) {
            return $unknown;
        }
        if ($code !== '' || $description !== '' || $read('Success') === 'N' || $status !== 200) {
            $message = $description !== '' ? substr($description, 0, 350) : 'The provider rejected the request.';
            return ['outcome' => 'REJECTED', 'message' => $code === '' ? $message : $code . ' — ' . $message];
        }
        return $unknown;
    }
}
