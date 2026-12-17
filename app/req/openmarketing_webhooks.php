<?php

class openmarketing_webhooks extends Controller {

    public function index() {
        Session::apiHeader();

        $rawInput = file_get_contents('php://input');

        if (empty($rawInput)) {
            echo json_encode(["SUCCESS" => 0, "MESSAGE" => "EMPTY_PAYLOAD"]);
            return;
        }

        $logFile = __DIR__ . '/openmarketing_logs.txt';
        $logEntry = "========== " . date('Y-m-d H:i:s') . " ==========\n";
        $logEntry .= $rawInput . "\n";
        $logEntry .= "======================================\n\n";

        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);

        echo json_encode(["SUCCESS" => 1, "MESSAGE" => "LOGGED_SUCCESSFULLY"]);
    }

}
