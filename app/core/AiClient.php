<?php

class AiClient {

    private $externalServerUrl = "http://72.60.206.164:8000/api/invoices/extract";
    private $externalApiKey = "";
    private $apiKey = "";
    private $geminiKey = "";
    private $model = "gpt-4o-mini";
    private $geminiModel = "gemini-2.0-flash";
    private $timeout = 60;

    public function __construct() {
        $extUrl = $this->readEnv("AI_EXTRACTION_SERVER_URL");
        if ($extUrl !== "") {
            $this->externalServerUrl = $extUrl;
        }

        $this->externalApiKey = $this->readEnv("AI_EXTRACTION_API_KEY");

        $this->apiKey = $this->readEnv("OPENAI_API_KEY");
        $this->geminiKey = $this->readEnv("GEMINI_API_KEY");
        if ($this->geminiKey === "") {
            $this->geminiKey = $this->readEnv("GOOGLE_API_KEY");
        }

        $model = $this->readEnv("OPENAI_MODEL");
        if ($model !== "") {
            $this->model = $model;
        }

        $geminiModel = $this->readEnv("GEMINI_MODEL");
        if ($geminiModel !== "") {
            $this->geminiModel = $geminiModel;
        }
    }

    public function isConfigured() {
        return $this->externalApiKey !== "" || trim($this->geminiKey) !== "" || trim($this->apiKey) !== "";
    }

    public function getPrimaryEngine() {
        if ($this->externalApiKey !== "") {
            return "EXTERNAL_SERVER";
        }
        if (trim($this->geminiKey) !== "") {
            return "GEMINI";
        }
        if (trim($this->apiKey) !== "") {
            return "OPENAI";
        }
        return "NONE";
    }

    public function createText($system, $user) {
        $response = array(
            "SUCCESS" => 0,
            "MESSAGE" => "AI_NOT_CONFIGURED",
            "TEXT" => "",
            "RAW" => ""
        );

        if ($this->geminiKey === "" && $this->apiKey === "") {
            return $response;
        }

        if (trim($this->geminiKey) !== "") {
            return $this->createGeminiText($system, $user);
        }

        return $this->createOpenAiText($system, $user);
    }

    /**
     * Extract invoice using the dedicated extraction server (http://72.60.206.164:8000/api/invoices/extract)
     */
    public function extractFromExternalServer($filePath, $companyId = '', $fileId = '', $documentId = '', $invoiceFormat = 'gst_standard') {
        $response = [
            "SUCCESS" => 0,
            "MESSAGE" => "EXTERNAL_EXTRACTION_FAILED",
            "DATA" => null,
            "RAW" => "",
            "ENGINE" => "EXTERNAL_SERVER"
        ];

        if (!file_exists($filePath)) {
            $response["MESSAGE"] = "FILE_NOT_FOUND: " . $filePath;
            return $response;
        }

        if ($this->externalApiKey === "") {
            $response["MESSAGE"] = "EXTERNAL_EXTRACTION_NOT_CONFIGURED";
            return $response;
        }

        $mimeType = mime_content_type($filePath);
        if (!$mimeType) {
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $mimeType = ($ext === 'pdf') ? 'application/pdf' : 'image/' . $ext;
        }

        $postFields = [
            'file' => new CURLFile(realpath($filePath), $mimeType, basename($filePath)),
            'company_id' => !empty($companyId) ? $companyId : 'erp_default',
            'file_id' => !empty($fileId) ? $fileId : uniqid('file_'),
            'invoice_format' => !empty($invoiceFormat) ? $invoiceFormat : 'gst_standard'
        ];

        if (!empty($documentId)) {
            $postFields['document_id'] = strval($documentId);
        }

        $headers = [
            "accept: application/json",
            "X-API-Key: " . $this->externalApiKey
        ];

        $ch = curl_init($this->externalServerUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 90);

        $rawResponse = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $response["RAW"] = $rawResponse;

        if ($curlError || $httpCode >= 400 || empty($rawResponse)) {
            $response["MESSAGE"] = "HTTP_" . $httpCode . " " . ($curlError ? $curlError : $rawResponse);
            return $response;
        }

        $resultJson = json_decode($rawResponse, true);
        if (!$resultJson || !is_array($resultJson)) {
            $response["MESSAGE"] = "INVALID_SERVER_JSON_RESPONSE";
            return $response;
        }

        // Check if data key exists in the response
        $invoiceData = null;
        if (isset($resultJson['data']) && is_array($resultJson['data'])) {
            $invoiceData = $resultJson['data'];
        } elseif (isset($resultJson['ITEM_LIST'])) {
            $invoiceData = $resultJson;
        }

        if ($invoiceData) {
            $sanitized = $this->sanitizeInvoiceData($invoiceData);
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "EXTRACTION_SUCCESS";
            $response["DATA"] = $sanitized;
            return $response;
        }

        $response["MESSAGE"] = "NO_INVOICE_DATA_IN_RESPONSE";
        return $response;
    }

    /**
     * Extract Purchase Invoice Data from PDF or Image file
     * Automatically attempts the dedicated extraction server first, then falls back to Direct Gemini/OpenAI
     */
    public function extractInvoiceFromDocument($filePathOrUrl, $mimeType = '', $companyId = '', $fileId = '', $documentId = 0) {
        $response = [
            "SUCCESS" => 0,
            "MESSAGE" => "EXTRACTION_FAILED",
            "DATA" => null,
            "RAW" => "",
            "ENGINE" => "NONE"
        ];

        // 1. If local file exists, try External Extraction Server first
        if (!preg_match('/^https?:\/\//i', $filePathOrUrl) && file_exists($filePathOrUrl)) {
            $extRes = $this->extractFromExternalServer($filePathOrUrl, $companyId, $fileId, $documentId);
            if ($extRes["SUCCESS"] === 1 && is_array($extRes["DATA"])) {
                return $extRes;
            }
        }

        // Read file bytes for direct Gemini / OpenAI fallback
        $fileBytes = null;
        if (preg_match('/^https?:\/\//i', $filePathOrUrl)) {
            $ch = curl_init($filePathOrUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $fileBytes = curl_exec($ch);
            $curlErr = curl_error($ch);
            curl_close($ch);

            if ($curlErr || empty($fileBytes)) {
                $response["MESSAGE"] = "FAILED_TO_DOWNLOAD_FILE: " . $curlErr;
                return $response;
            }
        } elseif (file_exists($filePathOrUrl)) {
            $fileBytes = file_get_contents($filePathOrUrl);
        } else {
            $response["MESSAGE"] = "FILE_NOT_FOUND: " . $filePathOrUrl;
            return $response;
        }

        // Determine mime type if empty
        if (empty($mimeType)) {
            $ext = strtolower(pathinfo(parse_url($filePathOrUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
            if ($ext === 'pdf') {
                $mimeType = 'application/pdf';
            } elseif (in_array($ext, ['jpg', 'jpeg'])) {
                $mimeType = 'image/jpeg';
            } elseif ($ext === 'png') {
                $mimeType = 'image/png';
            } elseif ($ext === 'webp') {
                $mimeType = 'image/webp';
            } else {
                $mimeType = 'application/pdf';
            }
        }

        $systemPrompt = "You are an expert Indian GST Invoice and Purchase Bill OCR extraction system.
Analyze the provided document (PDF or Image) and extract structured purchase invoice data.
Return ONLY valid JSON format matching the schema below without any code fences or markdown.

JSON SCHEMA:
{
  \"COMPANY_NAME\": \"Supplier / Vendor legal or trade name\",
  \"GSTIN\": \"Supplier 15-character GSTIN or empty string\",
  \"COMPANY_ADDRESS\": \"Supplier complete address\",
  \"COMPANY_STATE\": \"Supplier state name (e.g. Assam, Maharashtra, Delhi)\",
  \"PHONE_NUMBER\": \"Supplier phone number or empty string\",
  \"EMAIL\": \"Supplier email or empty string\",
  \"INVOICE_NUMBER\": \"Invoice or Bill number\",
  \"INVOICE_DATE\": \"YYYY-MM-DD\",
  \"CUSTOMER_NAME\": \"Buyer business name (recipient of goods)\",
  \"CUSTOMER_GSTIN\": \"Buyer 15-digit GSTIN if available\",
  \"CUSTOMER_ADDRESS\": \"Buyer address if available\",
  \"PLACE_OF_SUPPLY\": \"State of supply\",
  \"IS_TAX_INCLUSIVE\": false,
  \"TAX_TYPE\": \"GST or IGST\",
  \"EXTRA_CHARGE\": 0.00,
  \"DISCOUNT_AMOUNT\": 0.00,
  \"TAXABLE_VALUE\": 0.00,
  \"CGST_TOTAL\": 0.00,
  \"SGST_TOTAL\": 0.00,
  \"IGST_TOTAL\": 0.00,
  \"ROUND_OFF\": 0.00,
  \"GRAND_TOTAL\": 0.00,
  \"ITEM_LIST\": [
    {
      \"RAW_NAME\": \"Item name as printed on bill\",
      \"NAME\": \"Clean generic product name\",
      \"ITEM_ID\": \"Barcode or Item code if present\",
      \"HSN_CODE\": \"4 to 8 digit HSN/SAC code\",
      \"BATCH_NO\": \"Batch / Lot No (important for Pharma/FMCG) or empty string\",
      \"EXPIRY_DATE\": \"Expiry date in MM/YYYY or YYYY-MM-DD or empty string\",
      \"ITEM_UNIT\": \"NOS, PCS, STRIP, BOX, BTL, KG, GM, MTR, etc.\",
      \"QUANTITY\": 1.0,
      \"FREE_QUANTITY\": 0.0,
      \"MRP\": 0.00,
      \"UNIT_PRICE\": 0.00,
      \"DISCOUNT_PERCENT\": 0.00,
      \"DISCOUNT_AMOUNT_PER_ITEM\": 0.00,
      \"TAX_RATE_PERCENT\": 18.0,
      \"TAXABLE_AMOUNT\": 0.00,
      \"TAX_AMOUNT\": 0.00,
      \"TOTAL_AMOUNT\": 0.00
    }
  ]
}

CRITICAL RULES:
1. Return ONLY the JSON object. Do NOT wrap in ```json or include conversational text.
2. For multi-item bills, extract EVERY line item accurately.
3. For pharmacy bills, carefully extract BATCH_NO, EXPIRY_DATE, and FREE_QUANTITY if any (e.g. 10+1 scheme).
4. Quantities, rates, taxes, and amounts must be numeric (floats/integers).
5. Verify that SUM(ITEM_LIST.TOTAL_AMOUNT) + EXTRA_CHARGE + ROUND_OFF == GRAND_TOTAL.";

        // Try Gemini Vision first if configured
        if (trim($this->geminiKey) !== "") {
            $geminiRes = $this->extractWithGemini($fileBytes, $mimeType, $systemPrompt);
            if ($geminiRes["SUCCESS"] === 1) {
                return $geminiRes;
            }
        }

        // Try OpenAI Vision as fallback or primary
        if (trim($this->apiKey) !== "") {
            $openAiRes = $this->extractWithOpenAi($fileBytes, $mimeType, $systemPrompt);
            if ($openAiRes["SUCCESS"] === 1) {
                return $openAiRes;
            }
        }

        // If neither API key is set or both failed, try fallback
        if (empty($this->geminiKey) && empty($this->apiKey)) {
            $response["MESSAGE"] = "NO_AI_API_KEY_CONFIGURED (Please set GEMINI_API_KEY or OPENAI_API_KEY in environment/settings)";
        } else {
            $response["MESSAGE"] = "AI_EXTRACTION_FAILED";
        }

        return $response;
    }

    private function extractWithGemini($fileBytes, $mimeType, $systemPrompt) {
        $response = ["SUCCESS" => 0, "MESSAGE" => "GEMINI_FAILED", "DATA" => null, "RAW" => "", "ENGINE" => "GEMINI"];

        $base64Data = base64_encode($fileBytes);
        $url = "https://generativelanguage.googleapis.com/v1beta/models/" . $this->geminiModel . ":generateContent?key=" . $this->geminiKey;

        $body = [
            "contents" => [
                [
                    "role" => "user",
                    "parts" => [
                        ["text" => $systemPrompt],
                        [
                            "inline_data" => [
                                "mime_type" => $mimeType,
                                "data" => $base64Data
                            ]
                        ]
                    ]
                ]
            ],
            "generationConfig" => [
                "temperature" => 0.1,
                "response_mime_type" => "application/json"
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $response["RAW"] = $raw;

        if ($err || $code >= 400) {
            $response["MESSAGE"] = "GEMINI_HTTP_ERROR_" . $code . ": " . ($err ? $err : $raw);
            return $response;
        }

        $resJson = json_decode($raw, true);
        $extractedText = "";
        if (isset($resJson['candidates'][0]['content']['parts'][0]['text'])) {
            $extractedText = trim($resJson['candidates'][0]['content']['parts'][0]['text']);
        }

        if (empty($extractedText)) {
            $response["MESSAGE"] = "GEMINI_EMPTY_RESPONSE";
            return $response;
        }

        $cleanJson = $this->cleanJsonString($extractedText);
        $parsed = json_decode($cleanJson, true);

        if ($parsed && is_array($parsed) && isset($parsed["ITEM_LIST"])) {
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "SUCCESS";
            $response["DATA"] = $this->sanitizeInvoiceData($parsed);
            return $response;
        }

        $response["MESSAGE"] = "GEMINI_INVALID_JSON_RESPONSE";
        return $response;
    }

    private function extractWithOpenAi($fileBytes, $mimeType, $systemPrompt) {
        $response = ["SUCCESS" => 0, "MESSAGE" => "OPENAI_FAILED", "DATA" => null, "RAW" => "", "ENGINE" => "OPENAI"];

        $base64Data = base64_encode($fileBytes);
        $dataUri = "data:" . $mimeType . ";base64," . $base64Data;

        $body = [
            "model" => ($this->model === "gpt-4o-mini" || $this->model === "gpt-4o") ? $this->model : "gpt-4o",
            "messages" => [
                ["role" => "system", "content" => $systemPrompt],
                [
                    "role" => "user",
                    "content" => [
                        ["type" => "text", "text" => "Extract all purchase invoice fields and items as JSON."],
                        [
                            "type" => "image_url",
                            "image_url" => ["url" => $dataUri]
                        ]
                    ]
                ]
            ],
            "temperature" => 0.1,
            "response_format" => ["type" => "json_object"]
        ];

        $ch = curl_init("https://api.openai.com/v1/chat/completions");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $this->apiKey,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $response["RAW"] = $raw;

        if ($err || $code >= 400) {
            $response["MESSAGE"] = "OPENAI_HTTP_ERROR_" . $code . ": " . ($err ? $err : $raw);
            return $response;
        }

        $resJson = json_decode($raw, true);
        $extractedText = "";
        if (isset($resJson['choices'][0]['message']['content'])) {
            $extractedText = trim($resJson['choices'][0]['message']['content']);
        }

        if (empty($extractedText)) {
            $response["MESSAGE"] = "OPENAI_EMPTY_RESPONSE";
            return $response;
        }

        $cleanJson = $this->cleanJsonString($extractedText);
        $parsed = json_decode($cleanJson, true);

        if ($parsed && is_array($parsed) && isset($parsed["ITEM_LIST"])) {
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "SUCCESS";
            $response["DATA"] = $this->sanitizeInvoiceData($parsed);
            return $response;
        }

        $response["MESSAGE"] = "OPENAI_INVALID_JSON_RESPONSE";
        return $response;
    }

    private function createGeminiText($system, $user) {
        $response = ["SUCCESS" => 0, "MESSAGE" => "GEMINI_FAILED", "TEXT" => "", "RAW" => ""];
        $url = "https://generativelanguage.googleapis.com/v1beta/models/" . $this->geminiModel . ":generateContent?key=" . $this->geminiKey;

        $body = [
            "contents" => [
                [
                    "role" => "user",
                    "parts" => [
                        ["text" => $system . "\n\nUser Question:\n" . $user]
                    ]
                ]
            ],
            "generationConfig" => ["temperature" => 0.2]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $response["RAW"] = $raw;
        if ($err || $code >= 400) {
            $response["MESSAGE"] = "GEMINI_HTTP_" . $code;
            return $response;
        }

        $json = json_decode($raw, true);
        if (isset($json['candidates'][0]['content']['parts'][0]['text'])) {
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["TEXT"] = trim($json['candidates'][0]['content']['parts'][0]['text']);
        }

        return $response;
    }

    private function createOpenAiText($system, $user) {
        $response = ["SUCCESS" => 0, "MESSAGE" => "AI_NOT_CONFIGURED", "TEXT" => "", "RAW" => ""];

        $body = [
            "model" => $this->model,
            "messages" => [
                ["role" => "system", "content" => $system],
                ["role" => "user", "content" => $user]
            ],
            "temperature" => 0.2
        ];

        $ch = curl_init("https://api.openai.com/v1/chat/completions");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $this->apiKey,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $response["RAW"] = $raw;
        if ($err || $code >= 400) {
            $response["MESSAGE"] = $err ? $err : "OPENAI_HTTP_" . $code;
            return $response;
        }

        $json = json_decode($raw, true);
        if (isset($json['choices'][0]['message']['content'])) {
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "TXN_SUCCESS";
            $response["TEXT"] = trim($json['choices'][0]['message']['content']);
        }

        return $response;
    }

    private function cleanJsonString($text) {
        $text = trim($text);
        if (strpos($text, "```") !== false) {
            $text = preg_replace('/^```(?:json)?\s*/i', '', $text);
            $text = preg_replace('/\s*```$/', '', $text);
        }
        return trim($text);
    }

    private function sanitizeInvoiceData($data) {
        if (!is_array($data)) {
            return [];
        }

        $data["COMPANY_NAME"] = isset($data["COMPANY_NAME"]) ? trim((string)$data["COMPANY_NAME"]) : "";
        $data["GSTIN"] = isset($data["GSTIN"]) ? strtoupper(trim((string)$data["GSTIN"])) : "";
        $data["INVOICE_NUMBER"] = isset($data["INVOICE_NUMBER"]) ? trim((string)$data["INVOICE_NUMBER"]) : "";
        $data["INVOICE_DATE"] = isset($data["INVOICE_DATE"]) ? trim((string)$data["INVOICE_DATE"]) : date('Y-m-d');
        $data["TAX_TYPE"] = isset($data["TAX_TYPE"]) ? strtoupper(trim((string)$data["TAX_TYPE"])) : "GST";
        $data["IS_TAX_INCLUSIVE"] = !empty($data["IS_TAX_INCLUSIVE"]);

        $data["EXTRA_CHARGE"] = isset($data["EXTRA_CHARGE"]) ? floatval($data["EXTRA_CHARGE"]) : 0;
        $data["DISCOUNT_AMOUNT"] = isset($data["DISCOUNT_AMOUNT"]) ? floatval($data["DISCOUNT_AMOUNT"]) : 0;
        $data["TAXABLE_VALUE"] = isset($data["TAXABLE_VALUE"]) ? floatval($data["TAXABLE_VALUE"]) : 0;
        $data["CGST_TOTAL"] = isset($data["CGST_TOTAL"]) ? floatval($data["CGST_TOTAL"]) : 0;
        $data["SGST_TOTAL"] = isset($data["SGST_TOTAL"]) ? floatval($data["SGST_TOTAL"]) : 0;
        $data["IGST_TOTAL"] = isset($data["IGST_TOTAL"]) ? floatval($data["IGST_TOTAL"]) : 0;
        $data["ROUND_OFF"] = isset($data["ROUND_OFF"]) ? floatval($data["ROUND_OFF"]) : 0;
        $data["GRAND_TOTAL"] = isset($data["GRAND_TOTAL"]) ? floatval($data["GRAND_TOTAL"]) : 0;

        if (!isset($data["ITEM_LIST"]) || !is_array($data["ITEM_LIST"])) {
            $data["ITEM_LIST"] = [];
        }

        $sanitizedItems = [];
        $computedTaxable = 0;
        $computedTax = 0;
        $computedTotal = 0;

        foreach ($data["ITEM_LIST"] as $index => $item) {
            if (!is_array($item)) continue;

            $rawName = isset($item["RAW_NAME"]) ? trim((string)$item["RAW_NAME"]) : (isset($item["NAME"]) ? trim((string)$item["NAME"]) : ("Item " . ($index + 1)));
            $cleanName = isset($item["NAME"]) && trim((string)$item["NAME"]) !== "" ? trim((string)$item["NAME"]) : $rawName;
            $qty = isset($item["QUANTITY"]) ? floatval($item["QUANTITY"]) : 1;
            $freeQty = isset($item["FREE_QUANTITY"]) ? floatval($item["FREE_QUANTITY"]) : (isset($item["QUANTITY_FREE"]) ? floatval($item["QUANTITY_FREE"]) : 0);
            $unitPrice = isset($item["UNIT_PRICE"]) ? floatval($item["UNIT_PRICE"]) : 0;
            
            $discPct = isset($item["DISCOUNT_PERCENT"]) ? floatval($item["DISCOUNT_PERCENT"]) : (isset($item["DISCOUNT_PERCENT_PER_ITEM"]) ? floatval($item["DISCOUNT_PERCENT_PER_ITEM"]) : 0);
            $discAmt = isset($item["DISCOUNT_AMOUNT_PER_ITEM"]) ? floatval($item["DISCOUNT_AMOUNT_PER_ITEM"]) : 0;
            $taxRate = isset($item["TAX_RATE_PERCENT"]) ? floatval($item["TAX_RATE_PERCENT"]) : 0;
            $taxableAmt = isset($item["TAXABLE_AMOUNT"]) ? floatval($item["TAXABLE_AMOUNT"]) : 0;
            $taxAmt = isset($item["TAX_AMOUNT"]) ? floatval($item["TAX_AMOUNT"]) : 0;
            $totalAmt = isset($item["TOTAL_AMOUNT"]) ? floatval($item["TOTAL_AMOUNT"]) : 0;

            $expDate = isset($item["EXPIRY_DATE"]) ? trim((string)$item["EXPIRY_DATE"]) : (isset($item["EXP_DATE"]) ? trim((string)$item["EXP_DATE"]) : "");

            // Recalculate if missing or 0
            if ($taxableAmt <= 0 && $qty > 0 && $unitPrice > 0) {
                $base = $qty * $unitPrice;
                if ($discAmt > 0) {
                    $base -= $discAmt * $qty;
                } elseif ($discPct > 0) {
                    $base -= ($base * $discPct / 100);
                }
                $taxableAmt = round(max(0, $base), 2);
            }

            if ($taxAmt <= 0 && $taxableAmt > 0 && $taxRate > 0) {
                $taxAmt = round(($taxableAmt * $taxRate / 100), 2);
            }

            if ($totalAmt <= 0) {
                $totalAmt = round($taxableAmt + $taxAmt, 2);
            }

            $computedTaxable += $taxableAmt;
            $computedTax += $taxAmt;
            $computedTotal += $totalAmt;

            $sanitizedItems[] = [
                "RAW_NAME" => $rawName,
                "NAME" => $cleanName,
                "COMPANY" => isset($item["COMPANY"]) ? trim((string)$item["COMPANY"]) : "",
                "PACKING_UNIT" => isset($item["PACKING_UNIT"]) ? trim((string)$item["PACKING_UNIT"]) : "",
                "ITEM_ID" => isset($item["ITEM_ID"]) ? trim((string)$item["ITEM_ID"]) : "",
                "HSN_CODE" => isset($item["HSN_CODE"]) ? trim((string)$item["HSN_CODE"]) : "",
                "BATCH_NO" => isset($item["BATCH_NO"]) ? trim((string)$item["BATCH_NO"]) : "",
                "EXPIRY_DATE" => $expDate,
                "ITEM_UNIT" => isset($item["ITEM_UNIT"]) ? strtoupper(trim((string)$item["ITEM_UNIT"])) : "NOS",
                "QUANTITY" => $qty,
                "FREE_QUANTITY" => $freeQty,
                "MRP" => isset($item["MRP"]) ? floatval($item["MRP"]) : 0,
                "UNIT_PRICE" => $unitPrice,
                "DISCOUNT_PERCENT" => $discPct,
                "DISCOUNT_AMOUNT_PER_ITEM" => $discAmt,
                "TAX_RATE_PERCENT" => $taxRate,
                "TAXABLE_AMOUNT" => $taxableAmt,
                "TAX_AMOUNT" => $taxAmt,
                "TOTAL_AMOUNT" => $totalAmt
            ];
        }

        $data["ITEM_LIST"] = $sanitizedItems;
        if ($data["TAXABLE_VALUE"] <= 0) {
            $data["TAXABLE_VALUE"] = round($computedTaxable, 2);
        }
        if ($data["GRAND_TOTAL"] <= 0) {
            $data["GRAND_TOTAL"] = round($computedTotal + $data["EXTRA_CHARGE"] - $data["DISCOUNT_AMOUNT"] + $data["ROUND_OFF"], 2);
        }

        return $data;
    }

    private function readEnv($key) {
        $value = getenv($key);
        if ($value !== false && trim($value) !== "") {
            return trim($value);
        }

        if (isset($_SERVER[$key]) && trim($_SERVER[$key]) !== "") {
            return trim($_SERVER[$key]);
        }

        if (isset($_ENV[$key]) && trim($_ENV[$key]) !== "") {
            return trim($_ENV[$key]);
        }

        return "";
    }
}

?>
