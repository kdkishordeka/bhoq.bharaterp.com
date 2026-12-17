<?php

class documents extends Controller {

    private $database = null;
    private $userId = 1;

    public function index() {
        
    }

    public function itemlist() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();



        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {

            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "DOCUMENTS")->where(["PROCESS_TYPE" => "Item Entry", "IS_ACTIVE" => 1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        }



        echo json_encode($response);
    }

    public function purchase() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MESSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "DOCUMENTS")
                       ->filter(" (PROCESS_TYPE = ? OR PROCESS_TYPE = ?) AND IS_ACTIVE = ? ", ["Purchase Entry", "purchase", 1])
                       ->order("ID", "DESC")
                       ->fetchAll();

            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MESSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        }

        echo json_encode($response);
    }

    public function fileUpload_purchase() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        $company_id = $auth->getResult()["UUID"];
        $db = new DbCompanySave($this->database);

        // Ensure PROCESSING_STATUS column is wide enough (VARCHAR 60) on existing database
        try {
            $tableMigrator = new TableMigrator($this->database);
            if ($tableMigrator->tableExists(tableName::DOCUMENTS)) {
                $tableMigrator->modifyColumn(tableName::DOCUMENTS, 'PROCESSING_STATUS', "VARCHAR(60) DEFAULT 'PENDING'");
            }
        } catch (Exception $e) {
            // Ignore if already altered
        }

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $response["MESSAGE"] = "NO_FILE_UPLOADED_OR_ERROR";
            echo json_encode($response);
            return;
        }

        $file = $_FILES['file'];
        $originalName = basename($file['name']);
        $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];

        $mimeType = mime_content_type($file['tmp_name']);
        if (!isset($allowedTypes[$fileExtension]) || $allowedTypes[$fileExtension] !== $mimeType) {
            $response["MESSAGE"] = "INVALID_FILE_TYPE";
            echo json_encode($response);
            return;
        }

        $fileDirectory = '/uploads/documents/' . $company_id;
        $localDirectory = dirname(__DIR__, 2) . $fileDirectory;
        if (!preg_match('/^[a-z0-9_-]+$/iD', $company_id)
                || (!is_dir($localDirectory) && !@mkdir($localDirectory, 0755, true) && !is_dir($localDirectory))) {
            $response["MESSAGE"] = "FILE_MOVE_FAILED";
            echo json_encode($response);
            return;
        }

        $name = bin2hex(random_bytes(16)) . '.' . $fileExtension;
        $fileUrl = $fileDirectory . '/' . $name;
        $localPath = $localDirectory . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $localPath)) {
            $response["MESSAGE"] = "FILE_MOVE_FAILED";
            echo json_encode($response);
            return;
        }

        // Initial document record
        $docData = [
            "FILE_NAME" => $originalName,
            "FILE_TYPE" => ($fileExtension === 'pdf') ? 'PDF' : 'IMAGE',
            "PROCESS_TYPE" => "Purchase Entry",
            "PROCESS_NOTE" => "Purchase Extraction via AI Vision",
            "FILE_PATH" => $fileUrl,
            "PROCESSING_STATUS" => "PROCESSING",
            "PROCESSED_DATA" => "",
            "ITEM" => 0,
            "ERROR_MESSAGE" => "",
            "LAST_UPDATED" => time(),
            "AI_UPDATED" => 0,
            "CREATE_BY" => $this->userId,
            "CREATE_ON" => time(),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ];

        $insertId = $db->set_table("DOCUMENTS")->set_columns($docData)->insert();
        if (!($insertId > 0)) {
            @unlink($localPath);
            $response["MESSAGE"] = "DB_INSERT_FAILED";
            echo json_encode($response);
            return;
        }

        $dbLoader = new DbCompanyLoader($this->database);
        $docRow = $dbLoader->select(["*"], "DOCUMENTS")->where(["ID" => $insertId])->fetchRow();

        // -------------------------------------------------------------
        // Step 2: Direct AI Vision Extraction (External Server / Gemini / OpenAI)
        // -------------------------------------------------------------
        $aiClient = new AiClient();
        $extractionResult = null;

        if ($aiClient->isConfigured()) {
            $extractionResult = $aiClient->extractInvoiceFromDocument($localPath, $mimeType, $company_id, $docRow["UUID"], $insertId);
        }

        if ($extractionResult && $extractionResult["SUCCESS"] === 1 && is_array($extractionResult["DATA"])) {
            $rawInvoice = $extractionResult["DATA"];
            $rawInvoice["file_id"] = $docRow["UUID"];
            $rawInvoice["document_id"] = $insertId;
            $rawInvoice["file_url"] = $fileUrl;

            // Enrich with smart entity resolver
            $resolver = new AiEntityResolver($this->database);
            $supplierMatch = $resolver->resolveSupplierWithScore(
                isset($rawInvoice["COMPANY_NAME"]) ? $rawInvoice["COMPANY_NAME"] : "",
                isset($rawInvoice["GSTIN"]) ? $rawInvoice["GSTIN"] : "",
                isset($rawInvoice["PHONE_NUMBER"]) ? $rawInvoice["PHONE_NUMBER"] : ""
            );
            $rawInvoice["RESOLVED_SUPPLIER"] = $supplierMatch;

            $matchedSupplierId = ($supplierMatch["MATCHED"] && isset($supplierMatch["LEDGER"]["ID"])) ? intval($supplierMatch["LEDGER"]["ID"]) : 0;

            // Resolve each line item
            $resolvedItems = [];
            if (isset($rawInvoice["ITEM_LIST"]) && is_array($rawInvoice["ITEM_LIST"])) {
                foreach ($rawInvoice["ITEM_LIST"] as $idx => $line) {
                    $itemMatch = $resolver->resolveItemWithScore(
                        isset($line["RAW_NAME"]) ? $line["RAW_NAME"] : (isset($line["NAME"]) ? $line["NAME"] : ""),
                        isset($line["ITEM_ID"]) ? $line["ITEM_ID"] : "",
                        isset($line["HSN_CODE"]) ? $line["HSN_CODE"] : "",
                        $matchedSupplierId
                    );
                    $line["RESOLVED_ITEM"] = $itemMatch;
                    $resolvedItems[] = $line;
                }
            }
            $rawInvoice["ITEM_LIST"] = $resolvedItems;

            // Update document with reviewed ready state
            $updDoc = [
                "PROCESSED_DATA" => json_encode($rawInvoice),
                "ITEM" => count($resolvedItems),
                "PROCESSING_STATUS" => "REVIEW_READY",
                "AI_UPDATED" => time(),
                "LAST_UPDATED" => time()
            ];
            $dbUpd = new DbCompanySave($this->database);
            $dbUpd->set_table("DOCUMENTS")->set_columns($updDoc)->update(["ID" => $insertId]);

            // Re-fetch updated document row and build full review workspace payload for 1-trip modal launch
            $updatedDocRow = $dbLoader->select(["*"], "DOCUMENTS")->where(["ID" => $insertId])->fetchRow();
            $reviewPayload = $this->buildDocumentReviewPayload($dbLoader, $updatedDocRow ? $updatedDocRow : $docRow, $rawInvoice);
            $reviewPayload["DOCUMENT_ID"] = $insertId;
            $reviewPayload["DOCUMENT_UUID"] = $docRow["UUID"];
            $reviewPayload["FILE_URL"] = $fileUrl;

            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "INVOICE_EXTRACTED_READY_FOR_REVIEW";
            $response["STATUS"] = "REVIEW_READY";
            $response["RS"] = $reviewPayload;

            echo json_encode($response);
            return;
        }

        // -------------------------------------------------------------
        // Step 3: Fallback to Background Webhook Worker if configured
        // -------------------------------------------------------------
        $webhookData = [
            "company_id" => $company_id,
            "file_id" => $docRow["UUID"],
            "process_type" => "invoice",
            "document_id" => $insertId,
            "file" => $originalName,
            "file_url" => $fileUrl,
            "file_type" => $mimeType,
            "invoice_format" => "gst_standard",
            "uploaded_by" => $this->userId,
            "uploaded_at" => time(),
            "webhook_url" => (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : "appnew.uniqitech.com") . "/api/ai_data/" . $company_id
        ];

        $webhookResponse = $this->forwardWebhookData($webhookData);
        $webhookResultJson = json_decode($webhookResponse, true);

        if (isset($webhookResultJson['job_id'])) {
            $db_upd = new DbCompanySave($this->database);
            $db_upd->set_table("DOCUMENTS")->set_columns(["JOB_ID" => $webhookResultJson['job_id']])->update(["ID" => $insertId]);
        }

        $response["SUCCESS"] = 1;
        $response["MESSAGE"] = "UPLOAD_SUCCESSFUL_PROCESSING_STARTED";
        $response["STATUS"] = "PROCESSING";
        $response["RS"] = [
            "DOCUMENT_ID" => $insertId,
            "DOCUMENT_UUID" => $docRow["UUID"],
            "FILE_URL" => $fileUrl
        ];

        echo json_encode($response);
    }

    /**
     * Get Complete Details for the Interactive Review Modal
     */
    public function get_document_details() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];

        if (!$isAuth) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $docId = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
        $docUuid = isset($_GET['uuid']) ? trim($_GET['uuid']) : (isset($_POST['uuid']) ? trim($_POST['uuid']) : '');

        if ($docId <= 0 && empty($docUuid)) {
            $response["MESSAGE"] = "MISSING_DOCUMENT_IDENTIFIER";
            echo json_encode($response);
            return;
        }

        $dbLoader = new DbCompanyLoader($this->database);
        if ($docId > 0) {
            $doc = $dbLoader->select(["*"], "DOCUMENTS")->where(["ID" => $docId])->fetchRow();
        } else {
            $doc = $dbLoader->select(["*"], "DOCUMENTS")->where(["UUID" => $docUuid])->fetchRow();
        }

        if (!$doc) {
            $response["MESSAGE"] = "DOCUMENT_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $parsedData = null;
        if (!empty($doc["PROCESSED_DATA"])) {
            $parsedData = json_decode($doc["PROCESSED_DATA"], true);
        }

        $response["SUCCESS"] = 1;
        $response["MESSAGE"] = "TXN_SUCCESS";
        $response["RS"] = $this->buildDocumentReviewPayload($dbLoader, $doc, $parsedData);

        echo json_encode($response);
    }

    /**
     * Helper to build full workspace payload with ledgers, items, godowns, and duplicate check
     */
    private function buildDocumentReviewPayload($dbLoader, $doc, $parsedData) {
        // Fetch supplier ledgers (Sundry Creditors) for easy selection
        $ledgers = $dbLoader->select(["ID", "UUID", "LEDGER_NAME", "LEDGER_ALIAS", "GSTN", "STATE_CODE", "PHONE_NO"], tableName::V_LEDGER_LIST)
                            ->order("LEDGER_NAME", "ASC")
                            ->fetchAll();

        // Fetch inventory master items
        $items = $dbLoader->select(["ID", "INV_ID", "ITEM_CODE", "SHORT_CODE", "ITEM_NAME", "UNIT", "HSN_CODE", "PRICE_WITHOUT_TAX", "PRICE_WITH_TAX", "MRP", "TAX_PERCENTAGE"], tableName::V_INVENTORY_MASTER)
                          ->order("ITEM_NAME", "ASC")
                          ->fetchAll();

        // Fetch godowns / warehouses
        $godowns = $dbLoader->select(["*"], tableName::INVENTORY_GODOWN)
                            ->filter("IS_ACTIVE = 1", [])
                            ->fetchAll();

        // Dynamically re-resolve items if matched incorrectly by line serial numbers
        if ($parsedData && isset($parsedData["ITEM_LIST"]) && is_array($parsedData["ITEM_LIST"])) {
            $resolver = new AiEntityResolver($this->database);
            $supId = isset($parsedData["RESOLVED_SUPPLIER"]["LEDGER"]["ID"]) ? intval($parsedData["RESOLVED_SUPPLIER"]["LEDGER"]["ID"]) : 0;
            if ($supId <= 0) {
                $supplierMatch = $resolver->resolveSupplierWithScore(
                    isset($parsedData["COMPANY_NAME"]) ? $parsedData["COMPANY_NAME"] : "",
                    isset($parsedData["GSTIN"]) ? $parsedData["GSTIN"] : "",
                    isset($parsedData["PHONE_NUMBER"]) ? $parsedData["PHONE_NUMBER"] : ""
                );
                $parsedData["RESOLVED_SUPPLIER"] = $supplierMatch;
                $supId = ($supplierMatch["MATCHED"] && isset($supplierMatch["LEDGER"]["ID"])) ? intval($supplierMatch["LEDGER"]["ID"]) : 0;
            }

            foreach ($parsedData["ITEM_LIST"] as $idx => $line) {
                $resolved = isset($line["RESOLVED_ITEM"]) ? $line["RESOLVED_ITEM"] : null;
                $lineCode = isset($line["ITEM_ID"]) ? trim((string)$line["ITEM_ID"]) : "";
                $needsReResolve = (!$resolved || (isset($resolved["MATCH_TYPE"]) && $resolved["MATCH_TYPE"] === "CODE_MATCH" && ctype_digit($lineCode) && strlen($lineCode) <= 2));
                if ($needsReResolve) {
                    $itemMatch = $resolver->resolveItemWithScore(
                        isset($line["RAW_NAME"]) ? $line["RAW_NAME"] : (isset($line["NAME"]) ? $line["NAME"] : ""),
                        $lineCode,
                        isset($line["HSN_CODE"]) ? $line["HSN_CODE"] : "",
                        $supId
                    );
                    $parsedData["ITEM_LIST"][$idx]["RESOLVED_ITEM"] = $itemMatch;
                }
            }
        }

        // Duplicate Invoice Detection
        $duplicateInfo = null;
        if ($parsedData && !empty($parsedData["INVOICE_NUMBER"])) {
            $invNum = trim((string)$parsedData["INVOICE_NUMBER"]);
            $supId = isset($parsedData["RESOLVED_SUPPLIER"]["LEDGER"]["ID"]) ? intval($parsedData["RESOLVED_SUPPLIER"]["LEDGER"]["ID"]) : 0;
            $supName = isset($parsedData["COMPANY_NAME"]) ? trim((string)$parsedData["COMPANY_NAME"]) : "";

            $whereParts = ["IS_ACTIVE = 1", "(BILL_NO = ? OR NOTES LIKE ? OR VCH_NO = ?)"];
            $params = [$invNum, '%"SUPPLIER_INVOICE_NO":"' . $invNum . '"%', $invNum];

            if ($supId > 0) {
                $whereParts[] = "(LEDGER_ID = ? OR LEDGER_NAME = ?)";
                $params[] = $supId;
                $params[] = $supName;
            } elseif (!empty($supName)) {
                $whereParts[] = "LEDGER_NAME = ?";
                $params[] = $supName;
            }

            try {
                $existingVch = $dbLoader->select(["ID", "UUID", "VCH_NO", "BILL_NO", "LONGDATE", "LEDGER_NAME", "NOTES", "GRAND_TOTAL", "TOTAL_AMOUNT"], tableName::T_INV_VOUCHER_MASTER)
                                        ->filter(implode(" AND ", $whereParts), $params)
                                        ->fetchRow();
                if ($existingVch) {
                    $totAmount = 0;
                    if (isset($existingVch["GRAND_TOTAL"]) && floatval($existingVch["GRAND_TOTAL"]) > 0) {
                        $totAmount = floatval($existingVch["GRAND_TOTAL"]);
                    } elseif (isset($existingVch["TOTAL_AMOUNT"]) && floatval($existingVch["TOTAL_AMOUNT"]) > 0) {
                        $totAmount = floatval($existingVch["TOTAL_AMOUNT"]);
                    } else {
                        $totRow = $dbLoader->select(["COALESCE(SUM(TOTAL_AMOUNT), 0) AS TOTAL_AMOUNT"], tableName::T_INV_VOUCHER)
                                           ->where(["MASTER_ID" => $existingVch["ID"], "IS_ACTIVE" => 1])
                                           ->fetchRow();
                        $totAmount = $totRow && isset($totRow["TOTAL_AMOUNT"]) ? floatval($totRow["TOTAL_AMOUNT"]) : 0;
                    }

                    $duplicateInfo = [
                        "FOUND" => true,
                        "MASTER_ID" => $existingVch["ID"],
                        "VCH_NO" => !empty($existingVch["VCH_NO"]) ? $existingVch["VCH_NO"] : ("#" . $existingVch["ID"]),
                        "BILL_NO" => $invNum,
                        "DATE" => date("Y-m-d", $existingVch["LONGDATE"] ? $existingVch["LONGDATE"] : time()),
                        "TOTAL" => $totAmount,
                        "SUPPLIER_NAME" => $existingVch["LEDGER_NAME"]
                    ];
                }
            } catch (Exception $e) {
                // Ignore if check fails
            }
        }

        return [
            "DOCUMENT" => $doc,
            "PARSED_DATA" => $parsedData,
            "LEDGERS" => $ledgers ? $ledgers : [],
            "ITEMS" => $items ? $items : [],
            "GODOWNS" => $godowns ? $godowns : [],
            "DUPLICATE_INFO" => $duplicateInfo
        ];
    }

    /**
     * Re-trigger AI Vision extraction on demand
     */
    public function re_extract() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED", "RS" => []];
        if (!$isAuth) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $docId = isset($_POST['id']) ? intval($_POST['id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);
        if ($docId <= 0) {
            $response["MESSAGE"] = "INVALID_DOCUMENT_ID";
            echo json_encode($response);
            return;
        }

        $dbLoader = new DbCompanyLoader($this->database);
        $doc = $dbLoader->select(["*"], "DOCUMENTS")->where(["ID" => $docId])->fetchRow();
        if (!$doc) {
            $response["MESSAGE"] = "DOCUMENT_NOT_FOUND";
            echo json_encode($response);
            return;
        }

        $aiClient = new AiClient();
        if (!$aiClient->isConfigured()) {
            $response["MESSAGE"] = "NO_AI_API_KEY_CONFIGURED";
            echo json_encode($response);
            return;
        }

        $filePath = $doc["FILE_PATH"];
        if (strpos($filePath, "/") === 0) {
            $filePath = ltrim($filePath, "/");
        }

        $company_id = $auth->getResult()["UUID"];
        $extractRes = $aiClient->extractInvoiceFromDocument($filePath, '', $company_id, $doc["UUID"], $docId);
        if ($extractRes["SUCCESS"] !== 1 || !is_array($extractRes["DATA"])) {
            $response["MESSAGE"] = "AI_EXTRACTION_FAILED: " . $extractRes["MESSAGE"];
            echo json_encode($response);
            return;
        }

        $rawInvoice = $extractRes["DATA"];
        $rawInvoice["file_id"] = $doc["UUID"];
        $rawInvoice["document_id"] = $docId;
        $rawInvoice["file_url"] = $doc["FILE_PATH"];

        $resolver = new AiEntityResolver($this->database);
        $supplierMatch = $resolver->resolveSupplierWithScore(
            isset($rawInvoice["COMPANY_NAME"]) ? $rawInvoice["COMPANY_NAME"] : "",
            isset($rawInvoice["GSTIN"]) ? $rawInvoice["GSTIN"] : "",
            isset($rawInvoice["PHONE_NUMBER"]) ? $rawInvoice["PHONE_NUMBER"] : ""
        );
        $rawInvoice["RESOLVED_SUPPLIER"] = $supplierMatch;
        $matchedSupplierId = ($supplierMatch["MATCHED"] && isset($supplierMatch["LEDGER"]["ID"])) ? intval($supplierMatch["LEDGER"]["ID"]) : 0;

        $resolvedItems = [];
        if (isset($rawInvoice["ITEM_LIST"]) && is_array($rawInvoice["ITEM_LIST"])) {
            foreach ($rawInvoice["ITEM_LIST"] as $line) {
                $itemMatch = $resolver->resolveItemWithScore(
                    isset($line["RAW_NAME"]) ? $line["RAW_NAME"] : (isset($line["NAME"]) ? $line["NAME"] : ""),
                    isset($line["ITEM_ID"]) ? $line["ITEM_ID"] : "",
                    isset($line["HSN_CODE"]) ? $line["HSN_CODE"] : "",
                    $matchedSupplierId
                );
                $line["RESOLVED_ITEM"] = $itemMatch;
                $resolvedItems[] = $line;
            }
        }
        $rawInvoice["ITEM_LIST"] = $resolvedItems;

        $updDoc = [
            "PROCESSED_DATA" => json_encode($rawInvoice),
            "ITEM" => count($resolvedItems),
            "PROCESSING_STATUS" => "REVIEW_READY",
            "AI_UPDATED" => time(),
            "LAST_UPDATED" => time()
        ];
        $dbUpd = new DbCompanySave($this->database);
        $dbUpd->set_table("DOCUMENTS")->set_columns($updDoc)->update(["ID" => $docId]);

        $response["SUCCESS"] = 1;
        $response["MESSAGE"] = "RE_EXTRACTION_SUCCESSFUL";
        $response["RS"] = $rawInvoice;
        echo json_encode($response);
    }

    /**
     * Soft delete document
     */
    public function delete_document() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = ["SUCCESS" => 0, "MESSAGE" => "TXN_FAILED"];
        if (!$isAuth) {
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if ($id <= 0) {
            $response["MESSAGE"] = "INVALID_ID";
            echo json_encode($response);
            return;
        }

        $dbSave = new DbCompanySave($this->database);
        $res = $dbSave->set_table("DOCUMENTS")->set_columns(["IS_ACTIVE" => 0, "UPDATE_ON" => time()])->update(["ID" => $id]);

        if ($res > 0) {
            $response["SUCCESS"] = 1;
            $response["MESSAGE"] = "DOCUMENT_DELETED";
        }
        echo json_encode($response);
    }

    public function check_job() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: *');
        header('Access-Control-Allow-Headers: *');

        $job_id = isset($_GET['job_id']) ? $_GET['job_id'] : '';
        if (empty($job_id)) {
            echo json_encode(["status" => "error", "message" => "Missing job_id"]);
            return;
        }

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $doc_row = null;

        if ($isAuth) {
            $this->database = $auth->getDatabase();
            $this->userId = $auth->getUid();
            $db_loader = new DbCompanyLoader($this->database);
            $doc_row = $db_loader->select(["*"], "DOCUMENTS")->where(["JOB_ID" => $job_id])->fetchRow();
            if ($doc_row && ($doc_row["PROCESSING_STATUS"] === "COMPLETED" || $doc_row["PROCESSING_STATUS"] === "REVIEW_READY")) {
                echo json_encode(["status" => "success", "message" => "Already ready", "data" => json_decode($doc_row["PROCESSED_DATA"], true)]);
                return;
            }
        }

        $url = "http://72.60.206.164:8000/api/jobs/" . $job_id;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "accept: application/json",
            "X-API-Key: dulon"
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        $resArray = json_decode($response, true);
        if ($isAuth && isset($resArray['status']) && $resArray['status'] === 'success' && $doc_row && isset($resArray['data'])) {
            $invoiceData = $resArray['data'];
            $resolver = new AiEntityResolver($this->database);

            $supplierMatch = $resolver->resolveSupplierWithScore(
                isset($invoiceData["COMPANY_NAME"]) ? $invoiceData["COMPANY_NAME"] : "",
                isset($invoiceData["GSTIN"]) ? $invoiceData["GSTIN"] : "",
                isset($invoiceData["PHONE_NUMBER"]) ? $invoiceData["PHONE_NUMBER"] : ""
            );
            $invoiceData["RESOLVED_SUPPLIER"] = $supplierMatch;
            $matchedSupplierId = ($supplierMatch["MATCHED"] && isset($supplierMatch["LEDGER"]["ID"])) ? intval($supplierMatch["LEDGER"]["ID"]) : 0;

            $resolvedItems = [];
            if (isset($invoiceData["ITEM_LIST"]) && is_array($invoiceData["ITEM_LIST"])) {
                foreach ($invoiceData["ITEM_LIST"] as $line) {
                    $itemMatch = $resolver->resolveItemWithScore(
                        isset($line["RAW_NAME"]) ? $line["RAW_NAME"] : (isset($line["NAME"]) ? $line["NAME"] : ""),
                        isset($line["ITEM_ID"]) ? $line["ITEM_ID"] : "",
                        isset($line["HSN_CODE"]) ? $line["HSN_CODE"] : "",
                        $matchedSupplierId
                    );
                    $line["RESOLVED_ITEM"] = $itemMatch;
                    $resolvedItems[] = $line;
                }
            }
            $invoiceData["ITEM_LIST"] = $resolvedItems;

            $db_upd = new DbCompanySave($this->database);
            $db_upd->set_table("DOCUMENTS")->set_columns([
                "PROCESSED_DATA" => json_encode($invoiceData),
                "ITEM" => count($resolvedItems),
                "PROCESSING_STATUS" => "REVIEW_READY",
                "AI_UPDATED" => time(),
                "LAST_UPDATED" => time()
            ])->update(["JOB_ID" => $job_id]);
        }

        echo $response ? $response : json_encode(["status" => "pending"]);
    }

    private function forwardWebhookData($payload) {
        $webhookUrl = "http://72.60.206.164:8000/api/jobs/webhook";
        $ch = curl_init($webhookUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json",
            "X-API-Key: dulon"
        ));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }

}

