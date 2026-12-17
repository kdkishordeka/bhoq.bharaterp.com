<?php

class Webhook extends Controller {

    public function index() {
        Session::apiHeader();
        // 1. Get raw input
        $rawPayload = file_get_contents('php://input');

        // 2. Log the raw JSON to webhook_log.txt
        // PHP_EOL adds a newline; FILE_APPEND ensures we don't overwrite previous logs
        $logEntry = "[" . date('Y-m-d H:i:s') . "] PAYLOAD: " . $rawPayload . PHP_EOL;
        file_put_contents('webhook_log.txt', $logEntry, FILE_APPEND);

        // 3. Decode for processing
        $payload = json_decode($rawPayload, true);

        if (!$payload) {
            file_put_contents('webhook_log.txt', "[ERROR] Invalid JSON received" . PHP_EOL, FILE_APPEND);
            return;
        }

        // Handle types as before...
        $this->processPayload($payload);
    }

}
