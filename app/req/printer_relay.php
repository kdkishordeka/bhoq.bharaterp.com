<?php

/**
 * BharatERP / DulonERP — Network Printer Relay
 * Transmits raw ESC/POS binary data to LAN / WiFi thermal printers on Port 9100.
 */
class printer_relay extends Controller {

    private $database = null;

    private function getPayload() {
        $body = file_get_contents('php://input');
        $json = json_decode($body, true);
        if (is_array($json)) {
            return $json;
        }
        return $_POST;
    }

    public function index() {
        Session::apiHeader();
        echo json_encode(["SUCCESS" => 0, "MASSAGE" => "INVALID_ENDPOINT"]);
    }

    /**
     * Send raw base64 ESC/POS payload to IP:Port
     */
    public function print_raw() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        // Allow both API header auth or active web session
        if (!$isAuth && !Session::is_login()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $payload = $this->getPayload();
        $ip = trim((string) (isset($payload['IP_ADDRESS']) ? $payload['IP_ADDRESS'] : (isset($payload['ip']) ? $payload['ip'] : '')));
        $port = intval(isset($payload['PORT']) ? $payload['PORT'] : (isset($payload['port']) ? $payload['port'] : 9100)) ?: 9100;
        $base64 = trim((string) (isset($payload['RAW_DATA']) ? $payload['RAW_DATA'] : (isset($payload['data_base64']) ? $payload['data_base64'] : (isset($payload['raw_data']) ? $payload['raw_data'] : ''))));

        if (empty($ip)) {
            $response["MASSAGE"] = "IP_ADDRESS_REQUIRED";
            echo json_encode($response);
            return;
        }

        if (empty($base64)) {
            $response["MASSAGE"] = "RAW_DATA_REQUIRED";
            echo json_encode($response);
            return;
        }

        $binary = base64_decode($base64);
        if ($binary === false || strlen($binary) === 0) {
            $response["MASSAGE"] = "INVALID_BASE64_DATA";
            echo json_encode($response);
            return;
        }

        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($ip, $port, $errno, $errstr, 3.0);
        if (!$fp) {
            $response["SUCCESS"] = 0;
            $response["MASSAGE"] = "PRINTER_UNREACHABLE";
            $response["ERROR"] = "Could not connect to {$ip}:{$port} ({$errno} - {$errstr})";
            echo json_encode($response);
            return;
        }

        stream_set_timeout($fp, 5);
        fwrite($fp, $binary);
        fflush($fp);
        fclose($fp);

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "PRINTED_SUCCESSFULLY";
        echo json_encode($response);
    }

    /**
     * Test socket connection to IP:Port
     */
    public function test_connection() {
        Session::apiHeader();
        $payload = $this->getPayload();
        $ip = trim((string) (isset($payload['IP_ADDRESS']) ? $payload['IP_ADDRESS'] : (isset($payload['ip']) ? $payload['ip'] : '')));
        $port = intval(isset($payload['PORT']) ? $payload['PORT'] : (isset($payload['port']) ? $payload['port'] : 9100)) ?: 9100;

        if (empty($ip)) {
            echo json_encode(["SUCCESS" => 0, "MASSAGE" => "IP_REQUIRED"]);
            return;
        }

        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($ip, $port, $errno, $errstr, 2.0);
        if (!$fp) {
            echo json_encode([
                "SUCCESS" => 0,
                "MASSAGE" => "CONNECTION_FAILED",
                "ERROR" => "{$errstr} ({$errno})"
            ]);
            return;
        }

        fclose($fp);
        echo json_encode(["SUCCESS" => 1, "MASSAGE" => "CONNECTION_OK"]);
    }
}
