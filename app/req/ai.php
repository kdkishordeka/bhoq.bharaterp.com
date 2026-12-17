<?php

class ai extends Controller {

    private $database = NULL;
    private $uuid = NULL;
    private $phone = NULL;
    private $APP_NAME = "";
    private $COMPANY_UUID = "";
    private $CONV_ID = 0;

    public function index() {
// Set the log file path (you can change it as needed)
        $logFile = __DIR__ . '/webhook_log.txt';

// Get the raw POST data
        $rawData = file_get_contents('php://input');

// Optional: Decode JSON data if you're expecting JSON
        $data = json_decode($rawData, true);

// Prepare the log content
        $logContent = "========== " . date('Y-m-d H:i:s') . " ==========\n";
        $logContent .= "RAW POST DATA:\n" . $rawData . "\n";
        $logContent .= "======================================\n\n";

// Write the log content to file
        file_put_contents($logFile, $logContent, FILE_APPEND);

// Respond with success
        echo json_encode(["status" => "success", "message" => "Data received and logged."]);
    }

    public function create() {
        $input = file_get_contents('php://input');
        file_put_contents("webhook_debug.log", "==== Webhook Received at " . date("Y-m-d H:i:s") . " ====\nRAW:\n$input\n\n", FILE_APPEND);

        $payload = json_decode($input, true);
        file_put_contents("webhook_debug.log", "Parsed Payload:\n" . print_r($payload, true) . "\n", FILE_APPEND);

        $value = isset($payload['data']['data']['value']) ? $payload['data']['data']['value'] : array();
        $userId = isset($value['contacts'][0]['wa_id']) ? $value['contacts'][0]['wa_id'] : '';
        $phone = preg_replace('/^91/', '', $userId);

// Get message
        $message = isset($value['messages'][0]) ? $value['messages'][0] : array();
        $mediaType = isset($message['type']) ? $message['type'] : '';

        $mediaId = '';
        $mimeType = '';
        $filename = '';
        $textMessage = '';
        $filePath = '';
        $filetype = '';
        $ifFile = FALSE;

        if ($mediaType === 'document' && isset($message['document'])) {
            $ifFile = TRUE;
            $filetype = "pdf";
            $mediaId = $message['document']['id'];
            $mimeType = $message['document']['mime_type'];
            $filename = $message['document']['filename'];
        } elseif ($mediaType === 'image' && isset($message['image'])) {
            $ifFile = TRUE;
            $filetype = 'jpg';
            $mediaId = $message['image']['id'];
            $mimeType = $message['image']['mime_type'];
            $filename = 'image_' . time() . '.jpg';
        } else {
            if (isset($message['text']['body'])) {
                $textMessage = $message['text']['body'];
            } elseif (isset($message['button']['text'])) {
                $textMessage = $message['button']['text'];
            } elseif (isset($message['interactive']['button_reply']['title'])) {
                $textMessage = $message['interactive']['button_reply']['title'];
            }
        }

        file_put_contents("webhook_debug.log", "Extracted Message: $message\n", FILE_APPEND);


        if ($ifFile) {

            // Step 3: Execute if Media Exists
            if ($mediaId != '') {
                $mediaUrl = $this->getMediaUrl($mediaId);

                if ($mediaUrl) {
                    $cleanFileName = preg_replace('/[^a-zA-Z0-9._-]/', '_', time() . "_" . $filename);

                    // Path relative to root folder (project root)
                    $saveDir = __DIR__ . "/../../media/" . $phone;
                    $savePath = $saveDir . "/" . $cleanFileName;

                    // Ensure directory exists
                    if (!is_dir($saveDir)) {
                        if (!mkdir($saveDir, 0755, true)) {
                            file_put_contents(__DIR__ . "/../webhook_debug.log", "❌ Failed to create directory: $saveDir\n", FILE_APPEND);
                        } else {
                            file_put_contents(__DIR__ . "/../webhook_debug.log", "✅ Directory created: $saveDir\n", FILE_APPEND);
                        }
                    } else {
                        file_put_contents(__DIR__ . "/../webhook_debug.log", "ℹ️ Directory already exists: $saveDir\n", FILE_APPEND);
                    }

                    // Download media
                    $this->downloadMediaFile($mediaUrl, $savePath);

                    // Save path for DB or return
                    $filePath = "https://appnew.uniqitech.com/media/" . $phone . "/" . $cleanFileName;
                }
            }


            $dbx = new DbCompanyLoader(Config::getServerDb());
            $company = $dbx->select(array("*"), "COMPANY")
                    ->filter("PHONE_NO = ?", array($phone))
                    ->fetchRow();


            $this->APP_NAME = $company["APP_NAME"];
            $this->COMPANY_UUID = $company["UUID"];


            if ($this->APP_NAME == "WINE-ONLINE") {

// Optionally log the incoming data for debugging
// file_put_contents("log.txt", $rawData . PHP_EOL, FILE_APPEND);
// Define the target webhook URL
                $targetUrl = 'https://wine.uniqitech.com/api/ai/create'; // <-- Replace with your destination URL
// Initialize cURL
                $ch = curl_init($targetUrl);

// Set cURL options to POST the raw data
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $input);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Content-Length: ' . strlen($input)
                ]);

// Execute the request
                $response = curl_exec($ch);

// Check for errors
                if (curl_errno($ch)) {
                    error_log('cURL error: ' . curl_error($ch));
                }

// Close cURL session
                curl_close($ch);

// Optional: respond to original webhook sender
                echo json_encode(["status" => "forwarded"]);
                return;
            }



            $arrrrr = array();
            $arrrrr["PHONE_NO"] = $phone;
            $arrrrr["APP_NAME"] = $this->APP_NAME;
            $arrrrr["MESSAGE_TYPE"] = $ifFile ? "FILE" : "TEXT";
            $arrrrr["MESSAGE"] = $textMessage;
            $arrrrr["FILE_LINK"] = $filePath;
            $arrrrr["CREATE_ON"] = time();
            $db_save = new DbCompanySave(Config::getServerDb());
            $this->CONV_ID = $db_save->set_table("AI_LOG")->set_columns($arrrrr)->insert();


            // Step 4: Append Info Back to Payload
            $payload['media_info'] = array(
                "file_type" => $mimeType,
                "mimeType" => $filetype,
                "file_path" => $filePath,
                "company_id" => $this->COMPANY_UUID,
                "conv_id" => $this->CONV_ID
            );

            $this->forwardWebhookData($payload);
            //        $this->forwardWebhookData1($payload);
            // Log final info
            file_put_contents("webhook_debug.log", "Media Downloaded:\n" . print_r($payload['media_info'], true) . "\n", FILE_APPEND);

            // Optional return or usage
            // echo json_encode($payload); // if needed for debugging
        } else {
            $dbx = new DbCompanyLoader(Config::getServerDb());
            $company = $dbx->select(array("*"), "COMPANY")
                    ->filter("PHONE_NO = ?", array($phone))
                    ->fetchRow();


            $this->APP_NAME = $company["APP_NAME"];
            $this->COMPANY_UUID = $company["UUID"];

            if ($this->APP_NAME == "WINE-ONLINE") {

// Optionally log the incoming data for debugging
// file_put_contents("log.txt", $rawData . PHP_EOL, FILE_APPEND);
// Define the target webhook URL
                $targetUrl = 'https://wine.uniqitech.com/api/ai/create'; // <-- Replace with your destination URL
// Initialize cURL
                $ch = curl_init($targetUrl);

// Set cURL options to POST the raw data
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $input);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    'Content-Length: ' . strlen($input)
                ]);

// Execute the request
                $response = curl_exec($ch);

// Check for errors
                if (curl_errno($ch)) {
                    error_log('cURL error: ' . curl_error($ch));
                }

// Close cURL session
                curl_close($ch);

// Optional: respond to original webhook sender
                echo json_encode(["status" => "forwarded"]);
                return;
            }

            $arrrrr = array();
            $arrrrr["PHONE_NO"] = $phone;
            $arrrrr["APP_NAME"] = $this->APP_NAME;
            $arrrrr["MESSAGE_TYPE"] = $ifFile ? "FILE" : "TEXT";
            $arrrrr["MESSAGE"] = $textMessage;
            $arrrrr["FILE_LINK"] = $filePath;
            $arrrrr["CREATE_ON"] = time();
            $db_save = new DbCompanySave(Config::getServerDb());
            $this->CONV_ID = $db_save->set_table("AI_LOG")->set_columns($arrrrr)->insert();


            file_put_contents("webhook_debug.log", "Company Extracted\n", FILE_APPEND);

            if (!$company) {
                file_put_contents("webhook_debug.log", "No company found for phone: $phone\n", FILE_APPEND);

                $message = "Hello! 👋\n";
                $message .= "It looks like you haven't subscribed to any plan of *".app_name."* yet. 🚫\n\n";
                $message .= "To enjoy full features and uninterrupted service, please choose a suitable subscription plan. 💼\n\n";
                $message .= "If you need any help, feel free to write to us — we’re here to assist you! 😊";

                //     $this->sendReply($userId, $message);
                return;
            }


            $auth = new OpenAuth();
            $isAuth = $auth->cronJob($company["UUID"]);
            $this->database = $auth->getDatabase();




            file_put_contents("webhook_debug.log", "Database connection established\n", FILE_APPEND);

            $intent = $this->detectIntent($message);
            file_put_contents("webhook_debug.log", "Intent detected: $intent\n", FILE_APPEND);

            $jsonData = $this->getIntentJson($intent);
            file_put_contents("webhook_debug.log", "Intent data:\n" . json_encode($jsonData) . "\n", FILE_APPEND);

            $formattedReply = $this->makeUserFriendly($intent, $jsonData, $company['COMPANY_NAME']);
            file_put_contents("webhook_debug.log", "Final Reply:\n$formattedReply\n", FILE_APPEND);

            if ($message == "Main Menu") {
                $this->sendMainMenu($this->phone);
            } else {


                $dbxxxxx = new DbCompanySave(Config::getServerDb());
                $dbxxxxx->set_table("AI_LOG")->set_columns(["REPLY" => $formattedReply])->update(["ID" => $this->CONV_ID]);

                $this->sendReply($userId, $formattedReply);
            }
        }
    }

    private function detectIntent($message) {
        file_put_contents("webhook_debug.log", "Detecting intent from: $message\n", FILE_APPEND);
        $prompt = "Identify the intent from: \"$message\". Options: today's sale, profit today, wholesale sale, bank balance, due, purchase, last invoice, help.";
        return strtolower(trim($this->callOpenAI($prompt)));
    }

    private function getIntentJson($intent) {
        $today = Dates::get_today_duration();
        $week = Dates::get_last_7day_duration();
        $db = new DbCompanyLoader($this->database);

        switch ($intent) {
            case "today's sale details":
                $row = $db->select(array("SUM(GRAND_TOTAL) AS TOTAL"), tableName::T_INV_VOUCHER_MASTER)
                        ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 )", array($today[0], $today[1]))
                        ->fetchRow();
                return array('sale' => (float) ($row["TOTAL"] ? $row["TOTAL"] : 0), 'date' => date('Y-m-d'));
            case "today's sale":
                $row = $db->select(array("SUM(GRAND_TOTAL) AS TOTAL"), tableName::T_INV_VOUCHER_MASTER)
                        ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 )", array($today[0], $today[1]))
                        ->fetchRow();
                return array('sale' => (float) ($row["TOTAL"] ? $row["TOTAL"] : 0), 'date' => date('Y-m-d'));
            case "week sale":
                $row = $db->select(array("SUM(GRAND_TOTAL) AS TOTAL"), tableName::T_INV_VOUCHER_MASTER)
                        ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 )", array($week[0], $week[1]))
                        ->fetchRow();
                return array('sale' => (float) ($row["TOTAL"] ? $row["TOTAL"] : 0), 'date' => date('Y-m-d'));
            case "profit":
                $row = $db->select(array("SUM(GRAND_TOTAL) AS TOTAL"), tableName::T_INV_VOUCHER_MASTER)
                        ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 )", array($today[0], $today[1]))
                        ->fetchRow();
                return array('sale' => (float) ($row["TOTAL"] ? $row["TOTAL"] : 0), 'date' => date('Y-m-d'));
            case "wholesale sale":
            case "bank balance":
            case "due":
            case "purchase":
            case "last invoice":
                $row = $db->select(array("SUM(GRAND_TOTAL) AS TOTAL"), tableName::T_INV_VOUCHER_MASTER)
                        ->filter("(LONGDATE >= ? AND LONGDATE <= ? ) AND ( VCH_TYPE = 'SALE' AND IS_ACTIVE = 1 )", array($aaa[0], $aaa[1]))
                        ->fetchRow();
                return array('sale' => (float) ($row["TOTAL"] ? $row["TOTAL"] : 0), 'date' => date('Y-m-d'));
            default:
                return array('help' => "You can ask: today's sale, profit, wholesale, bank balance, due, purchase, or last invoice.");
        }
    }

    private function makeUserFriendly($intent, $jsonData, $companyName) {
        $prompt = "You are a helpful assistant. Format the following JSON into a WhatsApp-friendly message for a business report.\n"
                . "The intent is: \"$intent\" and the company name is \"$companyName\".\n"
                . "Ensure all amounts are shown in Indian Rupees using ₹ symbol and comma separators (e.g., ₹1,23,456.00).\n"
                . "Keep the message polite, simple, and informative.\n\n"
                . "JSON data:\n" . json_encode($jsonData);
        return $this->callOpenAI($prompt);
    }

    private function callOpenAI($prompt) {
        $apiKey = trim(Config::env('OPENAI_API_KEY'));
        if ($apiKey === '') {
            return 'Unable to process.';
        }

        file_put_contents("webhook_debug.log", "Sending Prompt to OpenAI:\n$prompt\n", FILE_APPEND);

        $data = array(
            "model" => "gpt-3.5-turbo",
            "messages" => array(
                array("role" => "user", "content" => $prompt)
            ),
            "temperature" => 0.2
        );

        $ch = curl_init("https://api.openai.com/v1/chat/completions");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer " . $apiKey,
            "Content-Type: application/json"
        ));
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

        $response = curl_exec($ch);
        curl_close($ch);

        file_put_contents("webhook_debug.log", "OpenAI Response:\n$response\n", FILE_APPEND);

        $res = json_decode($response, true);

        if (isset($res['choices'][0]['message']['content'])) {
            return $res['choices'][0]['message']['content'];
        } else {
            return 'Unable to process.';
        }
    }

    private function sendReply($phone, $message) {
        $cleanPhone = preg_replace('/\D/', '', $phone); // Keep only digits

        $outboundMessage = "Report\n\n" . $message
                . "\n\nPowered by " . app_name
                . "\n\nReply options:\n1. Main Menu\n2. Help";
        $openMarketing = new OpenMarketing(null, null, $this->database);
        $response = $openMarketing->setMobileNo($cleanPhone)->setMessage($outboundMessage)->send();

        file_put_contents("whatsapp_outbound.log", date("Y-m-d H:i:s") . " TO $cleanPhone\nMessage:\n" . $outboundMessage . "\nResponse:\n" . json_encode($response) . "\n\n", FILE_APPEND);

        if (!OpenMarketing::isAccepted($response)) {
            $errorLog = "==== WhatsApp API Error at " . date("Y-m-d H:i:s") . " ====\n";
            $errorLog .= "Phone: $cleanPhone\n";
            $errorLog .= "Message:\n" . $outboundMessage . "\n";
            $errorLog .= "Response:\n" . json_encode($response) . "\n";
            $errorLog .= "===========================================\n\n";
            file_put_contents("whatsapp_error.log", $errorLog, FILE_APPEND);
        }
    }

    private function sendMainMenu($phone) {
        $cleanPhone = preg_replace('/\D/', '', $phone); // Keep only digits

        $outboundMessage = "👋 Welcome to *" . app_name . "* Main Menu!\n\n"
                . "Please reply with one of these options:\n"
                . "1. Sale Menu\n"
                . "2. Purchase Menu\n"
                . "3. Accounting\n\n"
                . "Powered by " . app_name;
        $openMarketing = new OpenMarketing(null, null, $this->database);
        $response = $openMarketing->setMobileNo($cleanPhone)->setMessage($outboundMessage)->send();

        file_put_contents("whatsapp_outbound.log", date("Y-m-d H:i:s") . " TO $cleanPhone\nMessage:\n" . $outboundMessage . "\nResponse:\n" . json_encode($response) . "\n\n", FILE_APPEND);

        if (!OpenMarketing::isAccepted($response)) {
            $errorLog = "==== WhatsApp API Error at " . date("Y-m-d H:i:s") . " ====\n";
            $errorLog .= "Phone: $cleanPhone\n";
            $errorLog .= "Message:\n" . $outboundMessage . "\n";
            $errorLog .= "Response:\n" . json_encode($response) . "\n";
            $errorLog .= "===========================================\n\n";
            file_put_contents("whatsapp_error.log", $errorLog, FILE_APPEND);
        }
    }

    // Step 1: Get Media URL
    function getMediaUrl($mediaId) {
        $accessToken = trim(Config::env('WHATSAPP_ACCESS_TOKEN'));
        if ($accessToken === '') {
            return null;
        }

        $url = "https://graph.facebook.com/v19.0/" . $mediaId;
        $headers = array(
            "Authorization: Bearer " . $accessToken
        );

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $result = curl_exec($ch);

        if (curl_errno($ch)) {
            die("cURL error: " . curl_error($ch));
        }

        curl_close($ch);
        $response = json_decode($result, true);
        return isset($response['url']) ? $response['url'] : null;
    }

// Step 2: Download File
    function downloadMediaFile($mediaUrl, $savePath) {
        $accessToken = trim(Config::env('WHATSAPP_ACCESS_TOKEN'));
        if ($accessToken === '') {
            return;
        }

        $headers = array(
            "Authorization: Bearer " . $accessToken
        );

        $ch = curl_init($mediaUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $fileData = curl_exec($ch);

        if (curl_errno($ch)) {
            die("Download error: " . curl_error($ch));
        }

        curl_close($ch);
        file_put_contents($savePath, $fileData);
    }

    private function forwardWebhookData($payload) {
        //   $url = "https://bonnyd.app.n8n.cloud/webhook/e29764da-ffb0-44d8-85e4-4df08ddd5f0a";
        $url = "https://n8n.srv604348.hstgr.cloud/webhook-test/e29764da-ffb0-44d8-85e4-4df08ddd5f0a";





        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json"
        ));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Log response
        file_put_contents("webhook_forward.log", date("Y-m-d H:i:s") . " | HTTP $httpCode\nResponse:\n$response\n\n", FILE_APPEND);

        if ($curlError || $httpCode >= 400) {
            file_put_contents("webhook_forward_error.log", "Error forwarding webhook\nError: $curlError\nResponse: $response\n", FILE_APPEND);
        }

        return $response;
    }

    private function forwardWebhookData1($payload) {
        $url = "https://n8n.srv604348.hstgr.cloud/webhook-test/59cf8687-f3bc-4ba0-8ad7-322c1662cb10";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json"
        ));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Log response
        file_put_contents("webhook_forward.log", date("Y-m-d H:i:s") . " | HTTP $httpCode\nResponse:\n$response\n\n", FILE_APPEND);

        if ($curlError || $httpCode >= 400) {
            file_put_contents("webhook_forward_error.log", "Error forwarding webhook\nError: $curlError\nResponse: $response\n", FILE_APPEND);
        }

        return $response;
    }

}
