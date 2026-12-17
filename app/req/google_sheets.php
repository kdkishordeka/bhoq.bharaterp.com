<?php

class google_sheets extends Controller {

    private $database = null;
    private $userId = 1;
    private $appCode = "GOOGLE_SHEETS";

    public function config() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $config = $this->getConfig();
        unset($config["CLIENT_SECRET"]);
        unset($config["ACCESS_TOKEN"]);
        unset($config["REFRESH_TOKEN"]);
        $config["HAS_CLIENT_SECRET"] = $this->getSecret("CLIENT_SECRET") !== "";
        $config["HAS_ACCESS_TOKEN"] = $this->getSecret("ACCESS_TOKEN") !== "";
        $config["HAS_REFRESH_TOKEN"] = $this->getSecret("REFRESH_TOKEN") !== "";
        echo json_encode($this->response(1, "TXN_SUCCESS", $config));
    }

    public function save_sheet_preferences() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = intval($auth->getUid()) > 0 ? intval($auth->getUid()) : 1;
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $this->saveSheetPreferenceSecrets($arr);
        echo json_encode($this->response(1, "TXN_UPDATED", $this->sheetPreferenceValues($arr)));
    }

    public function schedule_settings() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        echo json_encode($this->response(1, "TXN_SUCCESS", $this->getScheduleSettings()));
    }

    public function save_schedule_settings() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        foreach ($this->scheduleJobs() as $job) {
            $enabledKey = $job["KEY"] . "_ENABLED";
            $intervalKey = $job["KEY"] . "_INTERVAL_MIN";
            $this->saveSecret($enabledKey, intval($this->arr($arr, $enabledKey, 0)) > 0 ? "1" : "0");
            $this->saveSecret($intervalKey, strval(max(intval($job["MIN_INTERVAL"]), intval($this->arr($arr, $intervalKey, $job["DEFAULT_INTERVAL"])))));
        }
        echo json_encode($this->response(1, "TXN_UPDATED", $this->getScheduleSettings()));
    }

    public function run_schedule_job() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $jobKey = strtoupper(trim($this->arr($arr, "JOB_KEY", "")));
        $job = $this->scheduleJobByKey($jobKey);
        if (!$job) {
            echo json_encode($this->response(0, "INVALID_JOB_KEY"));
            return;
        }
        $result = $this->runScheduledJob($job);
        $this->saveSecret($job["KEY"] . "_LAST_RUN", strval(time()));
        echo json_encode($this->response(intval($this->arr($result, "SUCCESS", 0)) > 0 ? 1 : 0, intval($this->arr($result, "SUCCESS", 0)) > 0 ? "TXN_SUCCESS" : $this->arr($result, "MESSAGE", "RUN_FAILED"), $result));
    }

    public function run_scheduled_sync($companyUuid = "") {
        $auth = new OpenAuth();
        if (!$auth->cronJob($companyUuid)) {
            http_response_code(401);
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = intval($auth->getUid()) > 0 ? intval($auth->getUid()) : 1;
        if (!$this->tablesReady()) {
            http_response_code(503);
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $settings = $this->getScheduleSettings();
        $due = array();
        $results = array();
        $success = 0;
        $failed = 0;
        foreach ($settings["JOBS"] as $job) {
            if (strval($job["ENABLED"]) === "1" && intval($job["NEXT_RUN"]) <= time()) {
                $due[] = $job;
                $result = $this->runScheduledJob($job);
                $results[] = $result;
                if (intval($this->arr($result, "SUCCESS", 0)) > 0) {
                    $success++;
                } else {
                    $failed++;
                }
                $this->saveSecret($job["KEY"] . "_LAST_RUN", strval(time()));
            }
        }
        echo json_encode($this->response($failed > 0 ? 0 : 1, $failed > 0 ? "SCHEDULED_SYNC_PARTIAL" : "TXN_SUCCESS", array(
            "DUE_JOBS" => $due,
            "TOTAL_DUE" => count($due),
            "SUCCESS" => $success,
            "FAILED" => $failed,
            "RESULTS" => $results
        )));
    }

    public function export_payment_links() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $config = $this->getConfig();
        $spreadsheetId = trim($this->arr($arr, "SPREADSHEET_ID", $config["DEFAULT_SPREADSHEET_ID"]));
        $sheetName = trim($this->arr($arr, "SHEET_NAME", $config["PAYMENT_LINKS_SHEET_NAME"]));
        if ($spreadsheetId === "" || $sheetName === "") {
            echo json_encode($this->response(0, "SHEET_CONFIG_REQUIRED"));
            return;
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GOOGLE_TOKEN_REQUIRED"));
            return;
        }

        $rows = $this->paymentLinkRows($arr);
        $maps = $this->fieldMapsFor("PAYMENT_LINKS");
        $values = $this->mappedValues($rows, $maps);

        $range = $this->rangeName($sheetName, "A1");
        $exportId = $this->createExportLog("PAYMENT_LINKS", $spreadsheetId, $sheetName, $range, $arr, count($rows), "PENDING", "", []);
        $sheetReady = $this->ensureSheetTab($spreadsheetId, $sheetName, $token);
        if ($sheetReady["SUCCESS"] <= 0) {
            $this->updateExportLog($exportId, "FAILED", $sheetReady["MESSAGE"], array(), $sheetReady["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_PAYMENT_LINKS", "FAILED", count($rows), 0, count($rows), $sheetReady["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_TAB_CREATE_FAILED", $sheetReady));
            return;
        }
        $clearUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . ":clear";
        $this->googleRequest("POST", $clearUrl, new stdClass(), $token);

        $updateUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . "?valueInputOption=USER_ENTERED";
        $payload = ["range" => $range, "majorDimension" => "ROWS", "values" => $values];
        $resp = $this->googleRequest("PUT", $updateUrl, $payload, $token);

        if ($resp["SUCCESS"] > 0) {
            $this->formatWrittenSheet($spreadsheetId, $sheetReady, count($maps), $token);
            $this->updateExportLog($exportId, "SUCCESS", "", $payload, $resp["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_PAYMENT_LINKS", "SUCCESS", count($rows), count($rows), 0, "Exported payment links to Google Sheets with " . count($maps) . " mapped column(s)", $spreadsheetId, $sheetName);
            echo json_encode($this->response(1, "TXN_SUCCESS", ["EXPORT_ID" => $exportId, "ROWS" => count($rows), "SPREADSHEET_ID" => $spreadsheetId, "SHEET_NAME" => $sheetName]));
        } else {
            $this->updateExportLog($exportId, "FAILED", $resp["MESSAGE"], $payload, $resp["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_PAYMENT_LINKS", "FAILED", count($rows), 0, count($rows), $resp["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_EXPORT_FAILED", $resp));
        }
    }

    public function export_customers() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $config = $this->getConfig();
        $spreadsheetId = trim($this->arr($arr, "SPREADSHEET_ID", $config["DEFAULT_SPREADSHEET_ID"]));
        $sheetName = trim($this->arr($arr, "SHEET_NAME", "Customers"));
        if ($spreadsheetId === "" || $sheetName === "") {
            echo json_encode($this->response(0, "SHEET_CONFIG_REQUIRED"));
            return;
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GOOGLE_TOKEN_REQUIRED"));
            return;
        }

        $rows = $this->customerRows($arr);
        $maps = $this->fieldMapsFor("CUSTOMERS");
        $values = $this->mappedValues($rows, $maps);
        $range = $this->rangeName($sheetName, "A1");
        $exportId = $this->createExportLog("CUSTOMERS", $spreadsheetId, $sheetName, $range, $arr, count($rows), "PENDING", "", array());
        $sheetReady = $this->ensureSheetTab($spreadsheetId, $sheetName, $token);
        if ($sheetReady["SUCCESS"] <= 0) {
            $this->updateExportLog($exportId, "FAILED", $sheetReady["MESSAGE"], array(), $sheetReady["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_CUSTOMERS", "FAILED", count($rows), 0, count($rows), $sheetReady["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_TAB_CREATE_FAILED", $sheetReady));
            return;
        }
        $clearUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . ":clear";
        $this->googleRequest("POST", $clearUrl, new stdClass(), $token);

        $updateUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . "?valueInputOption=USER_ENTERED";
        $payload = array("range" => $range, "majorDimension" => "ROWS", "values" => $values);
        $resp = $this->googleRequest("PUT", $updateUrl, $payload, $token);

        if ($resp["SUCCESS"] > 0) {
            $this->formatWrittenSheet($spreadsheetId, $sheetReady, count($maps), $token);
            $this->updateExportLog($exportId, "SUCCESS", "", $payload, $resp["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_CUSTOMERS", "SUCCESS", count($rows), count($rows), 0, "Exported customers to Google Sheets with " . count($maps) . " mapped column(s)", $spreadsheetId, $sheetName);
            echo json_encode($this->response(1, "TXN_SUCCESS", array("EXPORT_ID" => $exportId, "ROWS" => count($rows), "SPREADSHEET_ID" => $spreadsheetId, "SHEET_NAME" => $sheetName)));
        } else {
            $this->updateExportLog($exportId, "FAILED", $resp["MESSAGE"], $payload, $resp["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_CUSTOMERS", "FAILED", count($rows), 0, count($rows), $resp["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_EXPORT_FAILED", $resp));
        }
    }

    public function export_items() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $config = $this->getConfig();
        $spreadsheetId = trim($this->arr($arr, "SPREADSHEET_ID", $config["DEFAULT_SPREADSHEET_ID"]));
        $sheetName = trim($this->arr($arr, "SHEET_NAME", "Items"));
        if ($spreadsheetId === "" || $sheetName === "") {
            echo json_encode($this->response(0, "SHEET_CONFIG_REQUIRED"));
            return;
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GOOGLE_TOKEN_REQUIRED"));
            return;
        }

        $rows = $this->itemRows($arr);
        $maps = $this->fieldMapsFor("ITEMS");
        $values = $this->mappedValues($rows, $maps);
        $range = $this->rangeName($sheetName, "A1");
        $exportId = $this->createExportLog("ITEMS", $spreadsheetId, $sheetName, $range, $arr, count($rows), "PENDING", "", array());
        $sheetReady = $this->ensureSheetTab($spreadsheetId, $sheetName, $token);
        if ($sheetReady["SUCCESS"] <= 0) {
            $this->updateExportLog($exportId, "FAILED", $sheetReady["MESSAGE"], array(), $sheetReady["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_ITEMS", "FAILED", count($rows), 0, count($rows), $sheetReady["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_TAB_CREATE_FAILED", $sheetReady));
            return;
        }
        $clearUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . ":clear";
        $this->googleRequest("POST", $clearUrl, new stdClass(), $token);

        $updateUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . "?valueInputOption=USER_ENTERED";
        $payload = array("range" => $range, "majorDimension" => "ROWS", "values" => $values);
        $resp = $this->googleRequest("PUT", $updateUrl, $payload, $token);

        if ($resp["SUCCESS"] > 0) {
            $this->formatWrittenSheet($spreadsheetId, $sheetReady, count($maps), $token);
            $this->updateExportLog($exportId, "SUCCESS", "", $payload, $resp["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_ITEMS", "SUCCESS", count($rows), count($rows), 0, "Exported items to Google Sheets with " . count($maps) . " mapped column(s)", $spreadsheetId, $sheetName);
            echo json_encode($this->response(1, "TXN_SUCCESS", array("EXPORT_ID" => $exportId, "ROWS" => count($rows), "SPREADSHEET_ID" => $spreadsheetId, "SHEET_NAME" => $sheetName)));
        } else {
            $this->updateExportLog($exportId, "FAILED", $resp["MESSAGE"], $payload, $resp["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_ITEMS", "FAILED", count($rows), 0, count($rows), $resp["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_EXPORT_FAILED", $resp));
        }
    }

    public function export_stock() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $config = $this->getConfig();
        $spreadsheetId = trim($this->arr($arr, "SPREADSHEET_ID", $config["DEFAULT_SPREADSHEET_ID"]));
        $sheetName = trim($this->arr($arr, "SHEET_NAME", "Stock"));
        if ($spreadsheetId === "" || $sheetName === "") {
            echo json_encode($this->response(0, "SHEET_CONFIG_REQUIRED"));
            return;
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GOOGLE_TOKEN_REQUIRED"));
            return;
        }

        $rows = $this->stockRows($arr);
        $maps = $this->fieldMapsFor("STOCK");
        $values = $this->mappedValues($rows, $maps);
        $range = $this->rangeName($sheetName, "A1");
        $exportId = $this->createExportLog("STOCK", $spreadsheetId, $sheetName, $range, $arr, count($rows), "PENDING", "", array());
        $sheetReady = $this->ensureSheetTab($spreadsheetId, $sheetName, $token);
        if ($sheetReady["SUCCESS"] <= 0) {
            $this->updateExportLog($exportId, "FAILED", $sheetReady["MESSAGE"], array(), $sheetReady["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_STOCK", "FAILED", count($rows), 0, count($rows), $sheetReady["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_TAB_CREATE_FAILED", $sheetReady));
            return;
        }
        $clearUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . ":clear";
        $this->googleRequest("POST", $clearUrl, new stdClass(), $token);

        $updateUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . "?valueInputOption=USER_ENTERED";
        $payload = array("range" => $range, "majorDimension" => "ROWS", "values" => $values);
        $resp = $this->googleRequest("PUT", $updateUrl, $payload, $token);

        if ($resp["SUCCESS"] > 0) {
            $this->formatWrittenSheet($spreadsheetId, $sheetReady, count($maps), $token);
            $this->updateExportLog($exportId, "SUCCESS", "", $payload, $resp["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_STOCK", "SUCCESS", count($rows), count($rows), 0, "Exported stock to Google Sheets with " . count($maps) . " mapped column(s)", $spreadsheetId, $sheetName);
            echo json_encode($this->response(1, "TXN_SUCCESS", array("EXPORT_ID" => $exportId, "ROWS" => count($rows), "SPREADSHEET_ID" => $spreadsheetId, "SHEET_NAME" => $sheetName)));
        } else {
            $this->updateExportLog($exportId, "FAILED", $resp["MESSAGE"], $payload, $resp["RS"]);
            $this->writeSyncLog($exportId, "EXPORT_STOCK", "FAILED", count($rows), 0, count($rows), $resp["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_EXPORT_FAILED", $resp));
        }
    }

    public function preview_customers_import() {
        $this->previewSheetImport("CUSTOMERS", "Customers");
    }

    public function preview_items_import() {
        $this->previewSheetImport("ITEMS", "Items");
    }

    public function preview_stock_import() {
        $this->previewSheetImport("STOCK", "Stock");
    }

    public function create_customer_template() {
        $this->createSheetTemplate("CUSTOMERS", "Customers Template");
    }

    public function create_item_template() {
        $this->createSheetTemplate("ITEMS", "Items Template");
    }

    public function create_stock_template() {
        $this->createSheetTemplate("STOCK", "Stock Template");
    }

    public function commit_customers_import() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $config = $this->getConfig();
        $spreadsheetId = trim($this->arr($arr, "SPREADSHEET_ID", $config["DEFAULT_SPREADSHEET_ID"]));
        $sheetName = trim($this->arr($arr, "SHEET_NAME", "Customers"));
        $cellRange = trim($this->arr($arr, "RANGE", "A1:ZZ1000"));
        if ($spreadsheetId === "" || $sheetName === "" || $cellRange === "") {
            echo json_encode($this->response(0, "SHEET_CONFIG_REQUIRED"));
            return;
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GOOGLE_TOKEN_REQUIRED"));
            return;
        }

        $range = $this->rangeName($sheetName, $cellRange);
        $url = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range);
        $resp = $this->googleRequest("GET", $url, null, $token);
        if ($resp["SUCCESS"] <= 0) {
            echo json_encode($this->response(0, "GOOGLE_SHEETS_READ_FAILED", $resp));
            return;
        }

        $values = $this->arr($resp["RS"], "values", array());
        $preview = $this->buildImportPreview("CUSTOMERS", is_array($values) ? $values : array(), $this->fieldMapsFor("CUSTOMERS"), 0);
        if (intval($preview["ERROR_ROWS"]) > 0) {
            echo json_encode($this->response(0, "FIX_IMPORT_ERRORS_BEFORE_COMMIT", array(
                "TOTAL_ROWS" => $preview["TOTAL_ROWS"],
                "ERROR_ROWS" => $preview["ERROR_ROWS"],
                "ROWS" => array_slice($preview["ROWS"], 0, 50)
            )));
            return;
        }

        $batchId = $this->createImportBatch("CUSTOMERS", $spreadsheetId, $sheetName, $range, intval($preview["TOTAL_ROWS"]));
        $created = 0;
        $updated = 0;
        $failed = 0;
        $details = array();
        foreach ($preview["ROWS"] as $row) {
            $result = $this->saveCustomerImportRow($this->arr($row, "DATA", array()), intval($this->arr($row, "MATCH_ID", 0)));
            $this->writeImportAudit($batchId, "CUSTOMERS", $this->arr($row, "SHEET_ROW", 0), $this->arr($result, "ACTION", "FAILED"), tableName::T_CUSTOMERS, intval($this->arr($result, "ID", 0)), $result["SUCCESS"] > 0 ? "SUCCESS" : "FAILED", $this->arr($result, "BEFORE", array()), $this->arr($result, "AFTER", array()), $this->arr($result, "MESSAGE", ""));
            if ($result["SUCCESS"] > 0) {
                if ($result["ACTION"] === "CREATED") {
                    $created++;
                } else {
                    $updated++;
                }
            } else {
                $failed++;
            }
            if (count($details) < 50) {
                $details[] = array(
                    "SHEET_ROW" => $this->arr($row, "SHEET_ROW", 0),
                    "SUCCESS" => $result["SUCCESS"],
                    "ACTION" => $this->arr($result, "ACTION", "FAILED"),
                    "ID" => $this->arr($result, "ID", 0),
                    "MESSAGE" => $this->arr($result, "MESSAGE", "")
                );
            }
        }

        $this->updateImportBatch($batchId, $failed > 0 ? "PARTIAL" : "SUCCESS", $created, $updated, $failed, "Imported customers from Google Sheets");
        $syncId = $this->writeSyncLog(0, "IMPORT_CUSTOMERS", $failed > 0 ? "PARTIAL" : "SUCCESS", intval($preview["TOTAL_ROWS"]), $created + $updated, $failed, "Imported customers from Google Sheets", $spreadsheetId, $sheetName);
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "BATCH_ID" => $batchId,
            "SYNC_ID" => $syncId,
            "TOTAL_ROWS" => intval($preview["TOTAL_ROWS"]),
            "CREATED" => $created,
            "UPDATED" => $updated,
            "FAILED" => $failed,
            "ROWS" => $details
        )));
    }

    public function commit_items_import() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $config = $this->getConfig();
        $spreadsheetId = trim($this->arr($arr, "SPREADSHEET_ID", $config["DEFAULT_SPREADSHEET_ID"]));
        $sheetName = trim($this->arr($arr, "SHEET_NAME", "Items"));
        $cellRange = trim($this->arr($arr, "RANGE", "A1:ZZ1000"));
        if ($spreadsheetId === "" || $sheetName === "" || $cellRange === "") {
            echo json_encode($this->response(0, "SHEET_CONFIG_REQUIRED"));
            return;
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GOOGLE_TOKEN_REQUIRED"));
            return;
        }

        $range = $this->rangeName($sheetName, $cellRange);
        $url = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range);
        $resp = $this->googleRequest("GET", $url, null, $token);
        if ($resp["SUCCESS"] <= 0) {
            echo json_encode($this->response(0, "GOOGLE_SHEETS_READ_FAILED", $resp));
            return;
        }

        $values = $this->arr($resp["RS"], "values", array());
        $preview = $this->buildImportPreview("ITEMS", is_array($values) ? $values : array(), $this->fieldMapsFor("ITEMS"), 0);
        if (intval($preview["ERROR_ROWS"]) > 0) {
            echo json_encode($this->response(0, "FIX_IMPORT_ERRORS_BEFORE_COMMIT", array(
                "TOTAL_ROWS" => $preview["TOTAL_ROWS"],
                "ERROR_ROWS" => $preview["ERROR_ROWS"],
                "ROWS" => array_slice($preview["ROWS"], 0, 50)
            )));
            return;
        }

        $batchId = $this->createImportBatch("ITEMS", $spreadsheetId, $sheetName, $range, intval($preview["TOTAL_ROWS"]));
        $created = 0;
        $updated = 0;
        $failed = 0;
        $details = array();
        foreach ($preview["ROWS"] as $row) {
            $result = $this->saveItemImportRow($this->arr($row, "DATA", array()), intval($this->arr($row, "MATCH_ID", 0)));
            $this->writeImportAudit($batchId, "ITEMS", $this->arr($row, "SHEET_ROW", 0), $this->arr($result, "ACTION", "FAILED"), tableName::T_INVENTORY_MASTER, intval($this->arr($result, "ID", 0)), $result["SUCCESS"] > 0 ? "SUCCESS" : "FAILED", $this->arr($result, "BEFORE", array()), $this->arr($result, "AFTER", array()), $this->arr($result, "MESSAGE", ""));
            if ($result["SUCCESS"] > 0) {
                if ($result["ACTION"] === "CREATED") {
                    $created++;
                } else {
                    $updated++;
                }
            } else {
                $failed++;
            }
            if (count($details) < 50) {
                $details[] = array(
                    "SHEET_ROW" => $this->arr($row, "SHEET_ROW", 0),
                    "SUCCESS" => $result["SUCCESS"],
                    "ACTION" => $this->arr($result, "ACTION", "FAILED"),
                    "ID" => $this->arr($result, "ID", 0),
                    "MESSAGE" => $this->arr($result, "MESSAGE", "")
                );
            }
        }

        $this->updateImportBatch($batchId, $failed > 0 ? "PARTIAL" : "SUCCESS", $created, $updated, $failed, "Imported items from Google Sheets");
        $syncId = $this->writeSyncLog(0, "IMPORT_ITEMS", $failed > 0 ? "PARTIAL" : "SUCCESS", intval($preview["TOTAL_ROWS"]), $created + $updated, $failed, "Imported items from Google Sheets", $spreadsheetId, $sheetName);
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "BATCH_ID" => $batchId,
            "SYNC_ID" => $syncId,
            "TOTAL_ROWS" => intval($preview["TOTAL_ROWS"]),
            "CREATED" => $created,
            "UPDATED" => $updated,
            "FAILED" => $failed,
            "ROWS" => $details
        )));
    }

    public function commit_stock_import() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $config = $this->getConfig();
        $spreadsheetId = trim($this->arr($arr, "SPREADSHEET_ID", $config["DEFAULT_SPREADSHEET_ID"]));
        $sheetName = trim($this->arr($arr, "SHEET_NAME", "Stock"));
        $cellRange = trim($this->arr($arr, "RANGE", "A1:ZZ1000"));
        if ($spreadsheetId === "" || $sheetName === "" || $cellRange === "") {
            echo json_encode($this->response(0, "SHEET_CONFIG_REQUIRED"));
            return;
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GOOGLE_TOKEN_REQUIRED"));
            return;
        }

        $range = $this->rangeName($sheetName, $cellRange);
        $url = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range);
        $resp = $this->googleRequest("GET", $url, null, $token);
        if ($resp["SUCCESS"] <= 0) {
            echo json_encode($this->response(0, "GOOGLE_SHEETS_READ_FAILED", $resp));
            return;
        }

        $values = $this->arr($resp["RS"], "values", array());
        $preview = $this->buildImportPreview("STOCK", is_array($values) ? $values : array(), $this->fieldMapsFor("STOCK"), 0);
        if (intval($preview["ERROR_ROWS"]) > 0) {
            echo json_encode($this->response(0, "FIX_IMPORT_ERRORS_BEFORE_COMMIT", array(
                "TOTAL_ROWS" => $preview["TOTAL_ROWS"],
                "ERROR_ROWS" => $preview["ERROR_ROWS"],
                "ROWS" => array_slice($preview["ROWS"], 0, 50)
            )));
            return;
        }

        $batchId = $this->createImportBatch("STOCK", $spreadsheetId, $sheetName, $range, intval($preview["TOTAL_ROWS"]));
        $created = 0;
        $updated = 0;
        $failed = 0;
        $details = array();
        foreach ($preview["ROWS"] as $row) {
            $result = $this->saveStockImportRow($this->arr($row, "DATA", array()), intval($this->arr($row, "MATCH_ID", 0)));
            $this->writeImportAudit($batchId, "STOCK", $this->arr($row, "SHEET_ROW", 0), $this->arr($result, "ACTION", "FAILED"), tableName::T_INVENTORY_STOCK_PRICE, intval($this->arr($result, "ID", 0)), $result["SUCCESS"] > 0 ? "SUCCESS" : "FAILED", $this->arr($result, "BEFORE", array()), $this->arr($result, "AFTER", array()), $this->arr($result, "MESSAGE", ""));
            if ($result["SUCCESS"] > 0) {
                if ($result["ACTION"] === "CREATED") {
                    $created++;
                } else {
                    $updated++;
                }
            } else {
                $failed++;
            }
            if (count($details) < 50) {
                $details[] = array(
                    "SHEET_ROW" => $this->arr($row, "SHEET_ROW", 0),
                    "SUCCESS" => $result["SUCCESS"],
                    "ACTION" => $this->arr($result, "ACTION", "FAILED"),
                    "ID" => $this->arr($result, "ID", 0),
                    "MESSAGE" => $this->arr($result, "MESSAGE", "")
                );
            }
        }

        $this->updateImportBatch($batchId, $failed > 0 ? "PARTIAL" : "SUCCESS", $created, $updated, $failed, "Imported stock from Google Sheets");
        $syncId = $this->writeSyncLog(0, "IMPORT_STOCK", $failed > 0 ? "PARTIAL" : "SUCCESS", intval($preview["TOTAL_ROWS"]), $created + $updated, $failed, "Imported stock from Google Sheets", $spreadsheetId, $sheetName);
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "BATCH_ID" => $batchId,
            "SYNC_ID" => $syncId,
            "TOTAL_ROWS" => intval($preview["TOTAL_ROWS"]),
            "CREATED" => $created,
            "UPDATED" => $updated,
            "FAILED" => $failed,
            "ROWS" => $details
        )));
    }

    public function rollback_import_batch() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $batchId = intval($this->arr($arr, "BATCH_ID", 0));
        $scope = strtoupper(trim($this->arr($arr, "SCOPE", "CREATED")));
        if ($batchId <= 0) {
            echo json_encode($this->response(0, "BATCH_ID_REQUIRED"));
            return;
        }
        if ($scope !== "CREATED" && $scope !== "UPDATED" && $scope !== "ALL") {
            echo json_encode($this->response(0, "INVALID_ROLLBACK_SCOPE"));
            return;
        }

        $batch = (new DbCompanyLoader($this->database))->select(array("*"), tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES)
                ->where(array("ID" => $batchId, "APP_CODE" => $this->appCode, "IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$batch) {
            echo json_encode($this->response(0, "IMPORT_BATCH_NOT_FOUND"));
            return;
        }

        $pdo = new TableMigrator($this->database);
        $actions = $scope === "ALL" ? array("CREATED", "UPDATED") : array($scope);
        $placeholders = implode(",", array_fill(0, count($actions), "?"));
        $params = array($batchId);
        foreach ($actions as $action) {
            $params[] = $action;
        }
        $params[] = "SUCCESS";
        $params[] = "PENDING";
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT . " WHERE BATCH_ID = ? AND ACTION IN (" . $placeholders . ") AND STATUS = ? AND ROLLBACK_STATUS = ? AND IS_ACTIVE = 1 ORDER BY ID DESC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rolledBack = 0;
        $failed = 0;
        $conflicts = 0;
        $createdRolledBack = 0;
        $updatedRolledBack = 0;
        foreach (is_array($rows) ? $rows : array() as $row) {
            $table = $this->safeRollbackTable($this->arr($row, "RECORD_TABLE", ""));
            $recordId = intval($this->arr($row, "RECORD_ID", 0));
            $action = strtoupper(trim($this->arr($row, "ACTION", "")));
            $ok = false;
            $rollbackStatus = "FAILED";
            if ($table !== "" && $recordId > 0) {
                $current = $this->fetchRecordById($table, $recordId);
                $after = json_decode($this->arr($row, "AFTER_JSON", "{}"), true);
                if (!$this->recordMatchesAuditAfter($table, $current, is_array($after) ? $after : array())) {
                    $rollbackStatus = "CONFLICT";
                    $conflicts++;
                } else
                if ($action === "CREATED") {
                    $columns = array("IS_ACTIVE" => 0);
                    if ($table === tableName::T_CUSTOMERS) {
                        $columns["UPDATED_AT"] = time();
                    } else {
                        $columns["UPDATE_ON"] = time();
                        $columns["UPDATE_BY"] = $this->userId;
                    }
                    $ok = (new DbCompanySave($this->database))->set_table($table)->set_columns($columns)->update(array("ID" => $recordId));
                    $rollbackStatus = $ok ? "ROLLED_BACK" : "FAILED";
                } else if ($action === "UPDATED") {
                    $before = json_decode($this->arr($row, "BEFORE_JSON", "{}"), true);
                    $columns = is_array($before) ? $before : array();
                    unset($columns["ID"]);
                    unset($columns["UUID"]);
                    if (count($columns) > 0) {
                        $ok = (new DbCompanySave($this->database))->set_table($table)->set_columns($columns)->update(array("ID" => $recordId));
                    }
                    $rollbackStatus = $ok ? "ROLLED_BACK" : "FAILED";
                } else {
                    $ok = false;
                }
            }
            (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT)->set_columns(array(
                "ROLLBACK_STATUS" => $rollbackStatus,
                "ROLLBACK_ON" => time(),
                "ROLLBACK_BY" => $this->userId
            ))->update(array("ID" => intval($this->arr($row, "ID", 0))));
            if ($ok) {
                $rolledBack++;
                if ($action === "CREATED") {
                    $createdRolledBack++;
                } else if ($action === "UPDATED") {
                    $updatedRolledBack++;
                }
            } else {
                if ($rollbackStatus !== "CONFLICT") {
                    $failed++;
                }
            }
        }

        (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES)->set_columns(array(
            "ROLLBACK_STATUS" => $conflicts > 0 ? "CONFLICT" : ($failed > 0 ? "PARTIAL" : "ROLLED_BACK"),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => $batchId));
        echo json_encode($this->response(1, "TXN_SUCCESS", array("BATCH_ID" => $batchId, "SCOPE" => $scope, "ROLLED_BACK" => $rolledBack, "CREATED_ROLLED_BACK" => $createdRolledBack, "UPDATED_ROLLED_BACK" => $updatedRolledBack, "FAILED" => $failed, "CONFLICTS" => $conflicts)));
    }

    public function mark_import_audit_reviewed() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $id = intval($this->arr($arr, "ID", 0));
        if ($id <= 0) {
            echo json_encode($this->response(0, "ID_REQUIRED"));
            return;
        }
        $ok = (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT)->set_columns(array(
            "ROLLBACK_STATUS" => "IGNORED",
            "ROLLBACK_ON" => time(),
            "ROLLBACK_BY" => $this->userId
        ))->update(array("ID" => $id, "IS_ACTIVE" => 1));
        echo json_encode($this->response($ok ? 1 : 0, $ok ? "TXN_UPDATED" : "TXN_FAILED"));
    }

    public function rollback_import_audit_row() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $id = intval($this->arr($arr, "ID", 0));
        if ($id <= 0) {
            echo json_encode($this->response(0, "ID_REQUIRED"));
            return;
        }
        $row = (new DbCompanyLoader($this->database))->select(array("*"), tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT)
                ->where(array("ID" => $id, "IS_ACTIVE" => 1))
                ->fetchRow();
        if (!$row) {
            echo json_encode($this->response(0, "AUDIT_ROW_NOT_FOUND"));
            return;
        }
        if ($this->arr($row, "STATUS", "") !== "SUCCESS" || $this->arr($row, "ROLLBACK_STATUS", "") !== "PENDING") {
            echo json_encode($this->response(0, "ROW_NOT_ROLLBACK_READY"));
            return;
        }
        $result = $this->rollbackAuditRow($row);
        if ($this->arr($result, "ROLLBACK_STATUS", "") === "CONFLICT") {
            (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES)->set_columns(array(
                "ROLLBACK_STATUS" => "CONFLICT",
                "UPDATE_ON" => time(),
                "UPDATE_BY" => $this->userId
            ))->update(array("ID" => intval($this->arr($row, "BATCH_ID", 0))));
        }
        echo json_encode($this->response(intval($this->arr($result, "SUCCESS", 0)) > 0 ? 1 : 0, $this->arr($result, "MESSAGE", "TXN_FAILED"), $result));
    }

    public function sync_logs() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_GET);
        $where = array("IS_ACTIVE = 1");
        $params = array();
        $scheduled = intval($this->arr($arr, "SCHEDULED_ONLY", 0));
        $status = strtoupper(trim($this->arr($arr, "STATUS", "")));
        $type = strtoupper(trim($this->arr($arr, "SYNC_TYPE", "")));
        if ($scheduled > 0) {
            $where[] = "SYNC_TYPE LIKE ?";
            $params[] = "CRON_%";
        }
        if ($status !== "") {
            $where[] = "STATUS = ?";
            $params[] = $status;
        }
        if ($type !== "") {
            $where[] = "SYNC_TYPE = ?";
            $params[] = $type;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_GOOGLE_SHEETS_SYNC_LOGS . " WHERE " . implode(" AND ", $where) . " ORDER BY ID DESC LIMIT 200");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : []));
    }

    public function health() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $pdo = new TableMigrator($this->database);
        $config = $this->getConfig();
        $connection = $this->fetchOne($pdo, "SELECT STATUS, AUTH_TYPE, LAST_SYNC_ON, LAST_ERROR, UPDATE_ON FROM " . tableName::T_INTEGRATION_CONNECTIONS . " WHERE APP_CODE = ? AND IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 1", array($this->appCode));
        $syncStats = $this->fetchOne($pdo, "SELECT COUNT(*) TOTAL_SYNCS, SUM(CASE WHEN STATUS IN ('FAILED','ERROR') THEN 1 ELSE 0 END) FAILED_SYNCS, SUM(CASE WHEN STATUS = 'SUCCESS' THEN 1 ELSE 0 END) SUCCESS_SYNCS, SUM(CASE WHEN STATUS = 'PENDING' THEN 1 ELSE 0 END) PENDING_SYNCS, SUM(TOTAL_ROWS) TOTAL_ROWS, SUM(SUCCESS_ROWS) SUCCESS_ROWS, SUM(FAILED_ROWS) FAILED_ROWS, MAX(FINISHED_ON) LAST_SYNC_ON FROM " . tableName::T_GOOGLE_SHEETS_SYNC_LOGS . " WHERE IS_ACTIVE = 1");
        $exportStats = $this->fetchOne($pdo, "SELECT COUNT(*) TOTAL_EXPORTS, SUM(CASE WHEN STATUS IN ('FAILED','ERROR') THEN 1 ELSE 0 END) FAILED_EXPORTS, SUM(CASE WHEN STATUS = 'SUCCESS' THEN 1 ELSE 0 END) SUCCESS_EXPORTS, SUM(ROW_COUNT) EXPORTED_ROWS, MAX(EXPORTED_ON) LAST_EXPORT_ON FROM " . tableName::T_GOOGLE_SHEETS_EXPORTS . " WHERE IS_ACTIVE = 1");
        $importStats = $this->fetchOne($pdo, "SELECT COUNT(*) TOTAL_IMPORTS, SUM(CASE WHEN STATUS IN ('FAILED','ERROR','PARTIAL') THEN 1 ELSE 0 END) FAILED_IMPORTS, SUM(CASE WHEN STATUS = 'SUCCESS' THEN 1 ELSE 0 END) SUCCESS_IMPORTS, SUM(TOTAL_ROWS) IMPORT_ROWS, SUM(CREATED_ROWS) CREATED_ROWS, SUM(UPDATED_ROWS) UPDATED_ROWS, SUM(FAILED_ROWS) IMPORT_FAILED_ROWS, MAX(CREATE_ON) LAST_IMPORT_ON FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES . " WHERE IS_ACTIVE = 1");
        $auditStats = $this->fetchOne($pdo, "SELECT COUNT(*) AUDIT_ROWS, SUM(CASE WHEN ROLLBACK_STATUS = 'CONFLICT' THEN 1 ELSE 0 END) ROLLBACK_CONFLICTS, SUM(CASE WHEN ROLLBACK_STATUS = 'ROLLED_BACK' THEN 1 ELSE 0 END) ROLLED_BACK_ROWS FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT . " WHERE IS_ACTIVE = 1");
        $lastSync = $this->fetchOne($pdo, "SELECT * FROM " . tableName::T_GOOGLE_SHEETS_SYNC_LOGS . " WHERE IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 1");
        $lastExport = $this->fetchOne($pdo, "SELECT * FROM " . tableName::T_GOOGLE_SHEETS_EXPORTS . " WHERE IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 1");
        $lastImport = $this->fetchOne($pdo, "SELECT * FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES . " WHERE IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 1");
        $fieldMaps = $this->fetchRows($pdo, "SELECT EXPORT_TYPE, COUNT(*) MAPS, SUM(CASE WHEN IS_REQUIRED = 1 THEN 1 ELSE 0 END) REQUIRED_MAPS FROM " . tableName::T_GOOGLE_SHEETS_FIELD_MAPS . " WHERE IS_ACTIVE = 1 GROUP BY EXPORT_TYPE ORDER BY EXPORT_TYPE ASC");
        $recentSyncs = $this->fetchRows($pdo, "SELECT ID, SYNC_TYPE, SPREADSHEET_ID, SHEET_NAME, STATUS, TOTAL_ROWS, SUCCESS_ROWS, FAILED_ROWS, MESSAGE, STARTED_ON, FINISHED_ON FROM " . tableName::T_GOOGLE_SHEETS_SYNC_LOGS . " WHERE IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 10");
        $recentImports = $this->fetchRows($pdo, "SELECT ID, IMPORT_TYPE, SPREADSHEET_ID, SHEET_NAME, STATUS, TOTAL_ROWS, CREATED_ROWS, UPDATED_ROWS, FAILED_ROWS, ROLLBACK_STATUS, MESSAGE, CREATE_ON FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES . " WHERE IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 10");

        $failedSyncs = intval($this->arr($syncStats, "FAILED_SYNCS", 0));
        $failedExports = intval($this->arr($exportStats, "FAILED_EXPORTS", 0));
        $failedImports = intval($this->arr($importStats, "FAILED_IMPORTS", 0));
        $conflicts = intval($this->arr($auditStats, "ROLLBACK_CONFLICTS", 0));
        $warnings = array();
        if ($config["DEFAULT_SPREADSHEET_ID"] === "") {
            $warnings[] = "Default spreadsheet not configured";
        }
        if ($config["REFRESH_TOKEN"] === "" && $config["ACCESS_TOKEN"] === "") {
            $warnings[] = "Google OAuth token missing";
        }
        if (count($fieldMaps) === 0) {
            $warnings[] = "No field maps configured";
        }
        if (intval($this->arr($syncStats, "PENDING_SYNCS", 0)) > 0) {
            $warnings[] = "Pending sync logs found";
        }

        $connectionStatus = strtoupper($this->arr($connection, "STATUS", "NOT_INSTALLED"));
        $issues = $warnings;
        if ($failedSyncs > 0) {
            $issues[] = $failedSyncs . " failed sync logs";
        }
        if ($failedExports > 0) {
            $issues[] = $failedExports . " failed exports";
        }
        if ($failedImports > 0) {
            $issues[] = $failedImports . " failed imports";
        }
        if ($conflicts > 0) {
            $issues[] = $conflicts . " rollback conflicts";
        }
        $status = "GOOD";
        if ($connectionStatus === "ERROR" || $failedSyncs > 0 || $failedExports > 0 || $failedImports > 0 || $conflicts > 0) {
            $status = "ERROR";
        } else if ($connectionStatus !== "CONNECTED" || count($warnings) > 0) {
            $status = "WARNING";
        }

        $payload = array(
            "STATUS" => $status,
            "MESSAGE" => $status === "GOOD" ? "Google Sheets integration is healthy" : implode(", ", $issues),
            "CONNECTION" => array(
                "STATUS" => $connectionStatus,
                "AUTH_TYPE" => $this->arr($connection, "AUTH_TYPE", ""),
                "LAST_ERROR" => $this->arr($connection, "LAST_ERROR", ""),
                "LAST_SYNC_ON" => max(intval($this->arr($connection, "LAST_SYNC_ON", 0)), intval($this->arr($syncStats, "LAST_SYNC_ON", 0))),
                "UPDATE_ON" => intval($this->arr($connection, "UPDATE_ON", 0))
            ),
            "CONFIG" => array(
                "DEFAULT_SPREADSHEET_ID" => $config["DEFAULT_SPREADSHEET_ID"],
                "PAYMENT_LINKS_SHEET_NAME" => $config["PAYMENT_LINKS_SHEET_NAME"],
                "CUSTOMERS_SHEET_NAME" => $config["CUSTOMERS_SHEET_NAME"],
                "ITEMS_SHEET_NAME" => $config["ITEMS_SHEET_NAME"],
                "STOCK_SHEET_NAME" => $config["STOCK_SHEET_NAME"],
                "IMPORT_RANGE" => $config["IMPORT_RANGE"],
                "HAS_CLIENT_ID" => $config["CLIENT_ID"] !== "",
                "HAS_CLIENT_SECRET" => $config["CLIENT_SECRET"] !== "",
                "HAS_ACCESS_TOKEN" => $config["ACCESS_TOKEN"] !== "",
                "HAS_REFRESH_TOKEN" => $config["REFRESH_TOKEN"] !== ""
            ),
            "SUMMARY" => array(
                "TOTAL_SYNCS" => intval($this->arr($syncStats, "TOTAL_SYNCS", 0)),
                "SUCCESS_SYNCS" => intval($this->arr($syncStats, "SUCCESS_SYNCS", 0)),
                "FAILED_SYNCS" => $failedSyncs,
                "PENDING_SYNCS" => intval($this->arr($syncStats, "PENDING_SYNCS", 0)),
                "TOTAL_ROWS" => intval($this->arr($syncStats, "TOTAL_ROWS", 0)),
                "SUCCESS_ROWS" => intval($this->arr($syncStats, "SUCCESS_ROWS", 0)),
                "FAILED_ROWS" => intval($this->arr($syncStats, "FAILED_ROWS", 0)),
                "TOTAL_EXPORTS" => intval($this->arr($exportStats, "TOTAL_EXPORTS", 0)),
                "FAILED_EXPORTS" => $failedExports,
                "EXPORTED_ROWS" => intval($this->arr($exportStats, "EXPORTED_ROWS", 0)),
                "TOTAL_IMPORTS" => intval($this->arr($importStats, "TOTAL_IMPORTS", 0)),
                "FAILED_IMPORTS" => $failedImports,
                "IMPORT_ROWS" => intval($this->arr($importStats, "IMPORT_ROWS", 0)),
                "CREATED_ROWS" => intval($this->arr($importStats, "CREATED_ROWS", 0)),
                "UPDATED_ROWS" => intval($this->arr($importStats, "UPDATED_ROWS", 0)),
                "IMPORT_FAILED_ROWS" => intval($this->arr($importStats, "IMPORT_FAILED_ROWS", 0)),
                "AUDIT_ROWS" => intval($this->arr($auditStats, "AUDIT_ROWS", 0)),
                "ROLLBACK_CONFLICTS" => $conflicts,
                "ROLLED_BACK_ROWS" => intval($this->arr($auditStats, "ROLLED_BACK_ROWS", 0))
            ),
            "LAST_SYNC" => $lastSync ? $lastSync : array(),
            "LAST_EXPORT" => $lastExport ? $lastExport : array(),
            "LAST_IMPORT" => $lastImport ? $lastImport : array(),
            "FIELD_MAPS" => $fieldMaps,
            "RECENT_SYNCS" => $recentSyncs,
            "RECENT_IMPORTS" => $recentImports,
            "WARNINGS" => $warnings
        );
        echo json_encode($this->response(1, "TXN_SUCCESS", $payload));
    }

    public function readiness() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $pdo = new TableMigrator($this->database);
        $config = $this->getConfig();
        $connection = $this->fetchOne($pdo, "SELECT STATUS, LAST_ERROR FROM " . tableName::T_INTEGRATION_CONNECTIONS . " WHERE APP_CODE = ? AND IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 1", array($this->appCode));
        $fieldMaps = $this->fetchRows($pdo, "SELECT EXPORT_TYPE, COUNT(*) MAPS FROM " . tableName::T_GOOGLE_SHEETS_FIELD_MAPS . " WHERE IS_ACTIVE = 1 GROUP BY EXPORT_TYPE");
        $fieldMapCounts = array();
        foreach ($fieldMaps as $row) {
            $fieldMapCounts[$this->arr($row, "EXPORT_TYPE", "")] = intval($this->arr($row, "MAPS", 0));
        }
        $templateLogs = $this->fetchRows($pdo, "SELECT SYNC_TYPE, MAX(FINISHED_ON) LAST_RUN FROM " . tableName::T_GOOGLE_SHEETS_SYNC_LOGS . " WHERE IS_ACTIVE = 1 AND SYNC_TYPE LIKE 'TEMPLATE_%' AND STATUS = 'SUCCESS' GROUP BY SYNC_TYPE");
        $templates = array();
        foreach ($templateLogs as $row) {
            $templates[$this->arr($row, "SYNC_TYPE", "")] = intval($this->arr($row, "LAST_RUN", 0));
        }
        $failedLogs = intval($this->arr($this->fetchOne($pdo, "SELECT COUNT(*) CNT FROM " . tableName::T_GOOGLE_SHEETS_SYNC_LOGS . " WHERE IS_ACTIVE = 1 AND STATUS IN ('FAILED','ERROR','PARTIAL')"), "CNT", 0));
        $conflicts = intval($this->arr($this->fetchOne($pdo, "SELECT COUNT(*) CNT FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT . " WHERE IS_ACTIVE = 1 AND ROLLBACK_STATUS = 'CONFLICT'"), "CNT", 0));
        $failedImports = intval($this->arr($this->fetchOne($pdo, "SELECT COUNT(*) CNT FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT . " WHERE IS_ACTIVE = 1 AND STATUS = 'FAILED' AND ROLLBACK_STATUS <> 'IGNORED'"), "CNT", 0));
        $scheduleSettings = $this->getScheduleSettings();
        $enabledJobs = 0;
        foreach ($this->arr($scheduleSettings, "JOBS", array()) as $job) {
            if (intval($this->arr($job, "ENABLED", 0)) > 0) {
                $enabledJobs++;
            }
        }

        $checks = array();
        $checks[] = $this->readinessRow("OAuth Config", "Client and token readiness", ($config["CLIENT_ID"] !== "" && ($config["ACCESS_TOKEN"] !== "" || $config["REFRESH_TOKEN"] !== "")) ? "GOOD" : "ERROR", ($config["CLIENT_ID"] !== "" ? "Client ID saved" : "Client ID missing") . ", " . (($config["ACCESS_TOKEN"] !== "" || $config["REFRESH_TOKEN"] !== "") ? "token available" : "token missing"), "", 0);
        $checks[] = $this->readinessRow("Connection", "Last Google connection status", $this->arr($connection, "STATUS", "") === "CONNECTED" ? "GOOD" : "WARNING", $this->arr($connection, "STATUS", "Not tested"), "/tally/google_sheets_health", 0);
        $checks[] = $this->readinessRow("Spreadsheet", "Default spreadsheet ID", $config["DEFAULT_SPREADSHEET_ID"] !== "" ? "GOOD" : "ERROR", $config["DEFAULT_SPREADSHEET_ID"] !== "" ? "Spreadsheet configured" : "Default spreadsheet missing", "", 0);
        foreach (array("PAYMENT_LINKS", "CUSTOMERS", "ITEMS", "STOCK") as $type) {
            $count = intval($this->arr($fieldMapCounts, $type, 0));
            $checks[] = $this->readinessRow($type . " Field Maps", "Reusable sheet column mapping", $count > 0 ? "GOOD" : "WARNING", $count . " active map(s)", "/tally/google_sheets_field_maps", $count);
        }
        foreach (array("CUSTOMERS", "ITEMS", "STOCK") as $type) {
            $lastRun = intval($this->arr($templates, "TEMPLATE_" . $type, 0));
            $checks[] = $this->readinessRow($type . " Template", "Header-only import template", $lastRun > 0 ? "GOOD" : "WARNING", $lastRun > 0 ? "Created " . date("Y-m-d H:i", $lastRun) : "Template not created yet", "/tally/google_sheets_schedule_settings", 0);
        }
        $checks[] = $this->readinessRow("Scheduler", "Enabled automatic jobs", $enabledJobs > 0 ? "GOOD" : "WARNING", $enabledJobs . " scheduled job(s) enabled", "/tally/google_sheets_schedule_settings", $enabledJobs);
        $checks[] = $this->readinessRow("Failed Logs", "Failed or partial sync logs", $failedLogs > 0 ? "ERROR" : "GOOD", $failedLogs . " log(s) need review", "/tally/google_sheets_logs", $failedLogs);
        $checks[] = $this->readinessRow("Import Conflicts", "Rollback conflicts and failed rows", ($conflicts + $failedImports) > 0 ? "ERROR" : "GOOD", $conflicts . " conflict(s), " . $failedImports . " failed row(s)", "/tally/google_sheets_conflict_queue", $conflicts + $failedImports);

        $overall = "GOOD";
        foreach ($checks as $check) {
            if ($check["STATUS"] === "ERROR") {
                $overall = "ERROR";
                break;
            }
            if ($check["STATUS"] === "WARNING") {
                $overall = "WARNING";
            }
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", array("OVERALL_STATUS" => $overall, "CHECKS" => $checks)));
    }

    public function retry_center() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $pdo = new TableMigrator($this->database);
        $exports = $this->fetchRows($pdo, "SELECT ID, EXPORT_TYPE, SPREADSHEET_ID, SHEET_NAME, RANGE_NAME, FILTER_JSON, ROW_COUNT, STATUS, LAST_ERROR, CREATE_ON, UPDATE_ON FROM " . tableName::T_GOOGLE_SHEETS_EXPORTS . " WHERE IS_ACTIVE = 1 AND STATUS IN ('FAILED','ERROR','PENDING') ORDER BY ID DESC LIMIT 100");
        $imports = $this->fetchRows($pdo, "SELECT ID, IMPORT_TYPE, SPREADSHEET_ID, SHEET_NAME, RANGE_NAME, STATUS, TOTAL_ROWS, CREATED_ROWS, UPDATED_ROWS, FAILED_ROWS, ROLLBACK_STATUS, MESSAGE, CREATE_ON, UPDATE_ON FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES . " WHERE IS_ACTIVE = 1 AND STATUS IN ('FAILED','ERROR','PARTIAL','PENDING') ORDER BY ID DESC LIMIT 100");
        foreach ($exports as $index => $row) {
            $filters = json_decode($this->arr($row, "FILTER_JSON", "{}"), true);
            if (!is_array($filters)) {
                $filters = array();
            }
            $filters["SPREADSHEET_ID"] = $this->arr($row, "SPREADSHEET_ID", "");
            $filters["SHEET_NAME"] = $this->arr($row, "SHEET_NAME", "");
            $exports[$index]["RETRY_URL"] = $this->exportRetryUrl($this->arr($row, "EXPORT_TYPE", ""));
            $exports[$index]["RETRY_PAYLOAD"] = $filters;
            unset($exports[$index]["FILTER_JSON"]);
        }
        foreach ($imports as $index => $row) {
            $imports[$index]["RETRY_URL"] = $this->importRetryUrl($this->arr($row, "IMPORT_TYPE", ""));
            $imports[$index]["RETRY_PAYLOAD"] = array(
                "SPREADSHEET_ID" => $this->arr($row, "SPREADSHEET_ID", ""),
                "SHEET_NAME" => $this->arr($row, "SHEET_NAME", ""),
                "RANGE" => $this->cellRangeFromRangeName($this->arr($row, "RANGE_NAME", ""))
            );
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", array("EXPORTS" => $exports, "IMPORTS" => $imports)));
    }

    public function import_batches() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_GET);
        $type = strtoupper(trim($this->arr($arr, "IMPORT_TYPE", "")));
        $where = array("IS_ACTIVE = 1");
        $params = array();
        if ($type !== "") {
            $where[] = "IMPORT_TYPE = ?";
            $params[] = $type;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES . " WHERE " . implode(" AND ", $where) . " ORDER BY ID DESC LIMIT 100");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function import_audit() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_GET);
        $batchId = intval($this->arr($arr, "BATCH_ID", 0));
        if ($batchId <= 0) {
            echo json_encode($this->response(0, "BATCH_ID_REQUIRED"));
            return;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT ID, BATCH_ID, IMPORT_TYPE, SHEET_ROW, ACTION, RECORD_TABLE, RECORD_ID, STATUS, BEFORE_JSON, AFTER_JSON, ERROR_MESSAGE, ROLLBACK_STATUS, ROLLBACK_ON, CREATE_ON FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT . " WHERE BATCH_ID = ? AND IS_ACTIVE = 1 ORDER BY SHEET_ROW ASC, ID ASC LIMIT 500");
        $stmt->execute(array($batchId));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function conflict_queue() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_GET);
        $issue = strtoupper(trim($this->arr($arr, "ISSUE", "ALL")));
        $type = strtoupper(trim($this->arr($arr, "IMPORT_TYPE", "")));
        $where = array("a.IS_ACTIVE = 1");
        $params = array();
        if ($issue === "FAILED") {
            $where[] = "a.STATUS = ?";
            $params[] = "FAILED";
        } else if ($issue === "CONFLICT") {
            $where[] = "a.ROLLBACK_STATUS = ?";
            $params[] = "CONFLICT";
        } else if ($issue === "PENDING_ROLLBACK") {
            $where[] = "a.STATUS = ? AND a.ROLLBACK_STATUS = ?";
            $params[] = "SUCCESS";
            $params[] = "PENDING";
        } else if ($issue === "IGNORED") {
            $where[] = "a.ROLLBACK_STATUS = ?";
            $params[] = "IGNORED";
        } else {
            $where[] = "(a.STATUS = ? OR a.ROLLBACK_STATUS IN (?, ?)) AND a.ROLLBACK_STATUS <> ?";
            $params[] = "FAILED";
            $params[] = "CONFLICT";
            $params[] = "PENDING";
            $params[] = "IGNORED";
        }
        if ($type !== "") {
            $where[] = "a.IMPORT_TYPE = ?";
            $params[] = $type;
        }
        $pdo = new TableMigrator($this->database);
        $sql = "SELECT a.ID, a.BATCH_ID, a.IMPORT_TYPE, a.SHEET_ROW, a.ACTION, a.RECORD_TABLE, a.RECORD_ID, a.STATUS, a.BEFORE_JSON, a.AFTER_JSON, a.ERROR_MESSAGE, a.ROLLBACK_STATUS, a.ROLLBACK_ON, a.CREATE_ON, b.SPREADSHEET_ID, b.SHEET_NAME, b.RANGE_NAME, b.STATUS AS BATCH_STATUS, b.ROLLBACK_STATUS AS BATCH_ROLLBACK_STATUS "
                . "FROM " . tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT . " a "
                . "LEFT JOIN " . tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES . " b ON b.ID = a.BATCH_ID AND b.IS_ACTIVE = 1 "
                . "WHERE " . implode(" AND ", $where) . " ORDER BY a.ID DESC LIMIT 300";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function field_maps() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_GET);
        $exportType = strtoupper(trim($this->arr($arr, "EXPORT_TYPE", "")));
        $where = array("IS_ACTIVE = 1");
        $params = array();
        if ($exportType !== "") {
            $where[] = "EXPORT_TYPE = ?";
            $params[] = $exportType;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_GOOGLE_SHEETS_FIELD_MAPS . " WHERE " . implode(" AND ", $where) . " ORDER BY EXPORT_TYPE ASC, SORT_ORDER ASC, ID ASC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function save_field_map() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $id = intval($this->arr($arr, "ID", 0));
        $exportType = strtoupper(trim($this->arr($arr, "EXPORT_TYPE", "")));
        $erpField = strtoupper(trim($this->arr($arr, "ERP_FIELD", "")));
        $sheetColumn = trim($this->arr($arr, "SHEET_COLUMN", ""));
        if ($exportType === "" || $erpField === "" || $sheetColumn === "") {
            echo json_encode($this->response(0, "EXPORT_TYPE_ERP_FIELD_AND_COLUMN_REQUIRED"));
            return;
        }
        $data = array(
            "APP_CODE" => $this->appCode,
            "EXPORT_TYPE" => $exportType,
            "ERP_FIELD" => $erpField,
            "SHEET_COLUMN" => $sheetColumn,
            "DEFAULT_VALUE" => $this->arr($arr, "DEFAULT_VALUE", ""),
            "SORT_ORDER" => intval($this->arr($arr, "SORT_ORDER", 0)),
            "IS_REQUIRED" => intval($this->arr($arr, "IS_REQUIRED", 0)) > 0 ? 1 : 0,
            "UPDATE_ON" => time(),
            "IS_ACTIVE" => 1
        );
        $save = new DbCompanySave($this->database);
        if ($id > 0) {
            $ok = $save->set_table(tableName::T_GOOGLE_SHEETS_FIELD_MAPS)->set_columns($data)->update(array("ID" => $id));
            echo json_encode($this->response($ok ? 1 : 0, $ok ? "TXN_UPDATED" : "TXN_FAILED"));
            return;
        }
        $data["CREATE_ON"] = time();
        $id = $save->set_table(tableName::T_GOOGLE_SHEETS_FIELD_MAPS)->set_columns($data)->insert();
        echo json_encode($this->response($id > 0 ? 1 : 0, $id > 0 ? "TXN_CREATED" : "TXN_FAILED", array("ID" => $id)));
    }

    public function delete_field_map() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $arr = filter_input_array(INPUT_POST);
        $id = intval($this->arr($arr, "ID", 0));
        if ($id <= 0) {
            echo json_encode($this->response(0, "ID_REQUIRED"));
            return;
        }
        $ok = (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_FIELD_MAPS)->set_columns(array(
            "IS_ACTIVE" => 0,
            "UPDATE_ON" => time()
        ))->update(array("ID" => $id));
        echo json_encode($this->response($ok ? 1 : 0, $ok ? "TXN_DELETED" : "TXN_FAILED"));
    }

    public function seed_payment_link_maps() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $inserted = 0;
        $skipped = 0;
        $save = new DbCompanySave($this->database);
        foreach ($this->defaultPaymentLinkMaps() as $map) {
            $existing = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_GOOGLE_SHEETS_FIELD_MAPS)
                    ->where(array("EXPORT_TYPE" => "PAYMENT_LINKS", "ERP_FIELD" => $map["ERP_FIELD"], "IS_ACTIVE" => 1))
                    ->fetchRow();
            if ($existing) {
                $skipped++;
                continue;
            }
            $data = array(
                "APP_CODE" => $this->appCode,
                "EXPORT_TYPE" => "PAYMENT_LINKS",
                "ERP_FIELD" => $map["ERP_FIELD"],
                "SHEET_COLUMN" => $map["SHEET_COLUMN"],
                "DEFAULT_VALUE" => $map["DEFAULT_VALUE"],
                "SORT_ORDER" => intval($map["SORT_ORDER"]),
                "IS_REQUIRED" => intval($map["IS_REQUIRED"]),
                "CREATE_ON" => time(),
                "UPDATE_ON" => time(),
                "IS_ACTIVE" => 1
            );
            $id = $save->set_table(tableName::T_GOOGLE_SHEETS_FIELD_MAPS)->set_columns($data)->insert();
            if ($id > 0) {
                $inserted++;
            }
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", array("INSERTED" => $inserted, "SKIPPED" => $skipped)));
    }

    public function seed_customer_maps() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $inserted = 0;
        $skipped = 0;
        $save = new DbCompanySave($this->database);
        foreach ($this->defaultCustomerMaps() as $map) {
            $existing = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_GOOGLE_SHEETS_FIELD_MAPS)
                    ->where(array("EXPORT_TYPE" => "CUSTOMERS", "ERP_FIELD" => $map["ERP_FIELD"], "IS_ACTIVE" => 1))
                    ->fetchRow();
            if ($existing) {
                $skipped++;
                continue;
            }
            $data = array(
                "APP_CODE" => $this->appCode,
                "EXPORT_TYPE" => "CUSTOMERS",
                "ERP_FIELD" => $map["ERP_FIELD"],
                "SHEET_COLUMN" => $map["SHEET_COLUMN"],
                "DEFAULT_VALUE" => $map["DEFAULT_VALUE"],
                "SORT_ORDER" => intval($map["SORT_ORDER"]),
                "IS_REQUIRED" => intval($map["IS_REQUIRED"]),
                "CREATE_ON" => time(),
                "UPDATE_ON" => time(),
                "IS_ACTIVE" => 1
            );
            $id = $save->set_table(tableName::T_GOOGLE_SHEETS_FIELD_MAPS)->set_columns($data)->insert();
            if ($id > 0) {
                $inserted++;
            }
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", array("INSERTED" => $inserted, "SKIPPED" => $skipped)));
    }

    public function seed_item_maps() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $inserted = 0;
        $skipped = 0;
        $save = new DbCompanySave($this->database);
        foreach ($this->defaultItemMaps() as $map) {
            $existing = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_GOOGLE_SHEETS_FIELD_MAPS)
                    ->where(array("EXPORT_TYPE" => "ITEMS", "ERP_FIELD" => $map["ERP_FIELD"], "IS_ACTIVE" => 1))
                    ->fetchRow();
            if ($existing) {
                $skipped++;
                continue;
            }
            $data = array(
                "APP_CODE" => $this->appCode,
                "EXPORT_TYPE" => "ITEMS",
                "ERP_FIELD" => $map["ERP_FIELD"],
                "SHEET_COLUMN" => $map["SHEET_COLUMN"],
                "DEFAULT_VALUE" => $map["DEFAULT_VALUE"],
                "SORT_ORDER" => intval($map["SORT_ORDER"]),
                "IS_REQUIRED" => intval($map["IS_REQUIRED"]),
                "CREATE_ON" => time(),
                "UPDATE_ON" => time(),
                "IS_ACTIVE" => 1
            );
            $id = $save->set_table(tableName::T_GOOGLE_SHEETS_FIELD_MAPS)->set_columns($data)->insert();
            if ($id > 0) {
                $inserted++;
            }
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", array("INSERTED" => $inserted, "SKIPPED" => $skipped)));
    }

    public function seed_stock_maps() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }
        $inserted = 0;
        $skipped = 0;
        $save = new DbCompanySave($this->database);
        foreach ($this->defaultStockMaps() as $map) {
            $existing = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_GOOGLE_SHEETS_FIELD_MAPS)
                    ->where(array("EXPORT_TYPE" => "STOCK", "ERP_FIELD" => $map["ERP_FIELD"], "IS_ACTIVE" => 1))
                    ->fetchRow();
            if ($existing) {
                $skipped++;
                continue;
            }
            $data = array(
                "APP_CODE" => $this->appCode,
                "EXPORT_TYPE" => "STOCK",
                "ERP_FIELD" => $map["ERP_FIELD"],
                "SHEET_COLUMN" => $map["SHEET_COLUMN"],
                "DEFAULT_VALUE" => $map["DEFAULT_VALUE"],
                "SORT_ORDER" => intval($map["SORT_ORDER"]),
                "IS_REQUIRED" => intval($map["IS_REQUIRED"]),
                "CREATE_ON" => time(),
                "UPDATE_ON" => time(),
                "IS_ACTIVE" => 1
            );
            $id = $save->set_table(tableName::T_GOOGLE_SHEETS_FIELD_MAPS)->set_columns($data)->insert();
            if ($id > 0) {
                $inserted++;
            }
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", array("INSERTED" => $inserted, "SKIPPED" => $skipped)));
    }

    private function paymentLinkRows($arr) {
        $where = ["pl.IS_ACTIVE = ?"];
        $params = [1];
        $status = strtoupper(trim($this->arr($arr, "STATUS", "")));
        $postStatus = strtoupper(trim($this->arr($arr, "VOUCHER_POST_STATUS", "")));
        $search = trim($this->arr($arr, "SEARCH", ""));
        $fromDate = trim($this->arr($arr, "FROM_DATE", ""));
        $toDate = trim($this->arr($arr, "TO_DATE", ""));

        if ($status !== "") {
            $where[] = "pl.STATUS = ?";
            $params[] = $status;
        }
        if ($postStatus !== "") {
            $where[] = "pl.VOUCHER_POST_STATUS = ?";
            $params[] = $postStatus;
        }
        if ($search !== "") {
            $where[] = "(pl.VCH_NO LIKE ? OR pl.CUSTOMER_NAME LIKE ? OR pl.CUSTOMER_PHONE LIKE ? OR pl.PROVIDER_LINK_ID LIKE ? OR pl.PROVIDER_PAYMENT_ID LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if ($fromDate !== "") {
            $fromTime = strtotime($fromDate . " 00:00:00");
            if ($fromTime > 0) {
                $where[] = "pl.CREATE_ON >= ?";
                $params[] = $fromTime;
            }
        }
        if ($toDate !== "") {
            $toTime = strtotime($toDate . " 23:59:59");
            if ($toTime > 0) {
                $where[] = "pl.CREATE_ON <= ?";
                $params[] = $toTime;
            }
        }

        $pdo = new TableMigrator($this->database);
        $select = "pl.*";
        $join = "";
        if ($pdo->tableExists(tableName::T_WHATSAPP_OUTBOX)) {
            $select .= ", wo.STATUS AS WHATSAPP_STATUS";
            $join = " LEFT JOIN " . tableName::T_WHATSAPP_OUTBOX . " wo ON wo.ID = (SELECT MAX(wi.ID) FROM " . tableName::T_WHATSAPP_OUTBOX . " wi WHERE wi.PAYMENT_LINK_ID = pl.ID AND wi.IS_ACTIVE = 1)";
        }
        $sql = "SELECT " . $select . " FROM " . tableName::T_PAYMENT_LINKS . " pl" . $join . " WHERE " . implode(" AND ", $where) . " ORDER BY pl.ID DESC LIMIT 500";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    private function customerRows($arr) {
        $where = array("IS_ACTIVE = ?");
        $params = array(1);
        $search = trim($this->arr($arr, "SEARCH", ""));
        if ($search !== "") {
            $where[] = "(FULL_NAME LIKE ? OR MOBILE_NUMBER LIKE ? OR EMAIL LIKE ? OR GSTIN LIKE ? OR COMPANY_NAME LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        $pdo = new TableMigrator($this->database);
        if (!$pdo->tableExists(tableName::T_CUSTOMERS)) {
            return array();
        }
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_CUSTOMERS . " WHERE " . implode(" AND ", $where) . " ORDER BY ID DESC LIMIT 1000");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    private function itemRows($arr) {
        $where = array("IS_ACTIVE = ?");
        $params = array(1);
        $search = trim($this->arr($arr, "SEARCH", ""));
        if ($search !== "") {
            $where[] = "(ITEM_NAME LIKE ? OR ITEM_CODE LIKE ? OR SKU LIKE ? OR HSN_CODE LIKE ? OR CATEGORY_NAME LIKE ? OR BRAND_NAME LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        $pdo = new TableMigrator($this->database);
        $table = tableName::T_INVENTORY_MASTER;
        if ($pdo->tableExists(tableName::V_INVENTORY_MASTER)) {
            $table = tableName::V_INVENTORY_MASTER;
        } else if (!$pdo->tableExists(tableName::T_INVENTORY_MASTER)) {
            return array();
        }
        $stmt = $pdo->prepare("SELECT * FROM " . $table . " WHERE " . implode(" AND ", $where) . " ORDER BY ID DESC LIMIT 1000");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    private function stockRows($arr) {
        $search = trim($this->arr($arr, "SEARCH", ""));
        $pdo = new TableMigrator($this->database);
        if ($pdo->tableExists(tableName::V_INVENTORY_MASTER)) {
            $where = array("IS_ACTIVE = ?");
            $params = array(1);
            if ($search !== "") {
                $where[] = "(ITEM_NAME LIKE ? OR ITEM_CODE LIKE ? OR SKU LIKE ? OR BATCH_NO LIKE ? OR HSN_CODE LIKE ? OR CATEGORY_NAME LIKE ? OR BRAND_NAME LIKE ?)";
                $term = "%" . $search . "%";
                $params[] = $term;
                $params[] = $term;
                $params[] = $term;
                $params[] = $term;
                $params[] = $term;
                $params[] = $term;
                $params[] = $term;
            }
            $stmt = $pdo->prepare("SELECT * FROM " . tableName::V_INVENTORY_MASTER . " WHERE " . implode(" AND ", $where) . " ORDER BY ID DESC LIMIT 2000");
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return is_array($rows) ? $rows : array();
        }

        if (!$pdo->tableExists(tableName::T_INVENTORY_STOCK_PRICE) || !$pdo->tableExists(tableName::T_INVENTORY_MASTER)) {
            return array();
        }
        $where = array("sp.IS_ACTIVE = ?");
        $params = array(1);
        if ($search !== "") {
            $where[] = "(im.ITEM_NAME LIKE ? OR im.ITEM_CODE LIKE ? OR im.SKU LIKE ? OR sp.BATCH_NO LIKE ? OR im.HSN_CODE LIKE ? OR im.CATEGORY_NAME LIKE ? OR im.BRAND_NAME LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        $sql = "SELECT sp.*, im.ITEM_CODE, im.SKU, im.ITEM_NAME, im.GROUP_NAME, im.CATEGORY_NAME, im.BRAND_NAME, im.HSN_CODE, im.UNIT "
                . "FROM " . tableName::T_INVENTORY_STOCK_PRICE . " sp "
                . "LEFT JOIN " . tableName::T_INVENTORY_MASTER . " im ON im.ID = sp.INV_ID AND im.IS_ACTIVE = 1 "
                . "WHERE " . implode(" AND ", $where) . " ORDER BY sp.ID DESC LIMIT 2000";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    private function previewSheetImport($exportType, $defaultSheetName) {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $config = $this->getConfig();
        $spreadsheetId = trim($this->arr($arr, "SPREADSHEET_ID", $config["DEFAULT_SPREADSHEET_ID"]));
        $sheetName = trim($this->arr($arr, "SHEET_NAME", $defaultSheetName));
        $cellRange = trim($this->arr($arr, "RANGE", "A1:ZZ1000"));
        if ($spreadsheetId === "" || $sheetName === "" || $cellRange === "") {
            echo json_encode($this->response(0, "SHEET_CONFIG_REQUIRED"));
            return;
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GOOGLE_TOKEN_REQUIRED"));
            return;
        }

        $range = $this->rangeName($sheetName, $cellRange);
        $url = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range);
        $resp = $this->googleRequest("GET", $url, null, $token);
        if ($resp["SUCCESS"] <= 0) {
            echo json_encode($this->response(0, "GOOGLE_SHEETS_READ_FAILED", $resp));
            return;
        }

        $values = $this->arr($resp["RS"], "values", array());
        $preview = $this->buildImportPreview($exportType, is_array($values) ? $values : array(), $this->fieldMapsFor($exportType), 50);
        $preview["SPREADSHEET_ID"] = $spreadsheetId;
        $preview["SHEET_NAME"] = $sheetName;
        $preview["RANGE_NAME"] = $range;
        echo json_encode($this->response(1, "TXN_SUCCESS", $preview));
    }

    private function createSheetTemplate($exportType, $defaultSheetName) {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();
        if (!$this->tablesReady()) {
            echo json_encode($this->response(0, "MIGRATION_REQUIRED"));
            return;
        }

        $arr = filter_input_array(INPUT_POST);
        $config = $this->getConfig();
        $spreadsheetId = trim($this->arr($arr, "SPREADSHEET_ID", $config["DEFAULT_SPREADSHEET_ID"]));
        $sheetName = trim($this->arr($arr, "SHEET_NAME", $defaultSheetName));
        if ($spreadsheetId === "" || $sheetName === "") {
            echo json_encode($this->response(0, "SHEET_CONFIG_REQUIRED"));
            return;
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            echo json_encode($this->response(0, "GOOGLE_TOKEN_REQUIRED"));
            return;
        }

        $maps = $this->fieldMapsFor($exportType);
        if (count($maps) <= 0) {
            echo json_encode($this->response(0, "FIELD_MAPS_REQUIRED"));
            return;
        }
        $headers = array();
        foreach ($maps as $map) {
            $headers[] = $this->arr($map, "SHEET_COLUMN", $this->arr($map, "ERP_FIELD", ""));
        }

        $range = $this->rangeName($sheetName, "A1");
        $sheetReady = $this->ensureSheetTab($spreadsheetId, $sheetName, $token);
        if ($sheetReady["SUCCESS"] <= 0) {
            $this->writeSyncLog(0, "TEMPLATE_" . $exportType, "FAILED", 1, 0, 1, $sheetReady["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_TAB_CREATE_FAILED", $sheetReady));
            return;
        }
        $clearUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . ":clear";
        $this->googleRequest("POST", $clearUrl, new stdClass(), $token);

        $updateUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . "?valueInputOption=USER_ENTERED";
        $payload = array("range" => $range, "majorDimension" => "ROWS", "values" => array($headers));
        $resp = $this->googleRequest("PUT", $updateUrl, $payload, $token);
        if ($resp["SUCCESS"] > 0) {
            $this->formatWrittenSheet($spreadsheetId, $sheetReady, count($headers), $token);
            $this->writeSyncLog(0, "TEMPLATE_" . $exportType, "SUCCESS", 1, 1, 0, "Created Google Sheets import template with " . count($headers) . " column(s)", $spreadsheetId, $sheetName);
            echo json_encode($this->response(1, "TXN_SUCCESS", array("EXPORT_TYPE" => $exportType, "SPREADSHEET_ID" => $spreadsheetId, "SHEET_NAME" => $sheetName, "COLUMNS" => count($headers))));
        } else {
            $this->writeSyncLog(0, "TEMPLATE_" . $exportType, "FAILED", 1, 0, 1, $resp["MESSAGE"], $spreadsheetId, $sheetName);
            echo json_encode($this->response(0, "GOOGLE_SHEETS_TEMPLATE_FAILED", $resp));
        }
    }

    private function buildImportPreview($exportType, $values, $maps, $rowLimit = 50) {
        $summary = array(
            "EXPORT_TYPE" => $exportType,
            "TOTAL_ROWS" => 0,
            "NEW_ROWS" => 0,
            "UPDATE_ROWS" => 0,
            "ERROR_ROWS" => 0,
            "SKIPPED_ROWS" => 0,
            "HEADERS" => array(),
            "ROWS" => array()
        );
        if (!is_array($values) || count($values) < 2) {
            return $summary;
        }

        $headers = array();
        foreach ($values[0] as $header) {
            $headers[] = trim($header);
        }
        $summary["HEADERS"] = $headers;
        $fieldByColumn = $this->fieldBySheetColumn($maps);
        $seenKeys = array();
        for ($i = 1; $i < count($values); $i++) {
            $sheetRow = is_array($values[$i]) ? $values[$i] : array();
            if ($this->isBlankSheetRow($sheetRow)) {
                $summary["SKIPPED_ROWS"]++;
                continue;
            }
            $row = array();
            foreach ($headers as $index => $header) {
                $field = $this->arr($fieldByColumn, $this->normalizeHeader($header), "");
                if ($field === "") {
                    continue;
                }
                $row[$field] = trim($this->arr($sheetRow, $index, ""));
            }
            $result = $this->validateImportRow($exportType, $row, $i + 1, $seenKeys);
            $summary["TOTAL_ROWS"]++;
            if ($result["STATUS"] === "NEW") {
                $summary["NEW_ROWS"]++;
            } else if ($result["STATUS"] === "UPDATE") {
                $summary["UPDATE_ROWS"]++;
            } else {
                $summary["ERROR_ROWS"]++;
            }
            if ($rowLimit <= 0 || count($summary["ROWS"]) < $rowLimit) {
                $summary["ROWS"][] = $result;
            }
        }
        return $summary;
    }

    private function saveCustomerImportRow($row, $matchId) {
        $data = $this->customerImportData($row);
        if (trim($this->arr($data, "FULL_NAME", "")) === "") {
            return array("SUCCESS" => 0, "MESSAGE" => "Customer Name is required");
        }
        $save = new DbCompanySave($this->database);
        if ($matchId > 0) {
            $before = $this->fetchRecordById(tableName::T_CUSTOMERS, $matchId);
            $data["UPDATED_AT"] = time();
            $ok = $save->set_table(tableName::T_CUSTOMERS)->set_columns($data)->update(array("ID" => $matchId));
            $after = $ok ? $this->fetchRecordById(tableName::T_CUSTOMERS, $matchId) : array();
            return array("SUCCESS" => $ok ? 1 : 0, "ACTION" => "UPDATED", "ID" => $matchId, "MESSAGE" => $ok ? "Updated" : "Update failed", "BEFORE" => $before, "AFTER" => $after);
        }

        $data["CREATED_AT"] = time();
        $data["UPDATED_AT"] = time();
        $data["IS_ACTIVE"] = 1;
        $id = $save->set_table(tableName::T_CUSTOMERS)->set_columns($data)->insert();
        if ($id > 0) {
            $ledgerId = $this->createCustomerLedger($data, $id);
            if ($ledgerId > 0) {
                (new DbCompanySave($this->database))->set_table(tableName::T_CUSTOMERS)->set_columns(array("LEDGER_ID" => $ledgerId))->update(array("ID" => $id));
            }
            return array("SUCCESS" => 1, "ACTION" => "CREATED", "ID" => $id, "MESSAGE" => "Created", "BEFORE" => array(), "AFTER" => $this->fetchRecordById(tableName::T_CUSTOMERS, $id));
        }
        return array("SUCCESS" => 0, "ACTION" => "FAILED", "ID" => 0, "MESSAGE" => "Insert failed", "BEFORE" => array(), "AFTER" => array());
    }

    private function customerImportData($row) {
        $allowed = array("FULL_NAME", "MOBILE_NUMBER", "EMAIL", "COMPANY_NAME", "GSTIN", "STATE", "CITY", "ZIP_CODE", "ADDRESS_LINE1", "ADDRESS_LINE2", "CURRENT_TIER", "LOYALTY_POINTS");
        $data = array();
        foreach ($allowed as $field) {
            if (isset($row[$field])) {
                $value = trim($row[$field]);
                if ($field === "LOYALTY_POINTS") {
                    $value = is_numeric($value) ? intval($value) : 0;
                }
                $data[$field] = $value;
            }
        }
        return $data;
    }

    private function createCustomerLedger($data, $customerId) {
        $ledgerArr = array(
            "LEDGER_NAME" => trim($this->arr($data, "FULL_NAME", "")) !== "" ? trim($this->arr($data, "FULL_NAME", "")) : ("Customer " . $customerId),
            "PHONE_NO" => $this->arr($data, "MOBILE_NUMBER", ""),
            "EMAIL" => $this->arr($data, "EMAIL", ""),
            "CHILD_GROUP_ID" => 25,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );
        return (new DbCompanySave($this->database))->set_table(tableName::T_LEDGER_MASTER)->set_columns($ledgerArr)->insert();
    }

    private function saveItemImportRow($row, $matchId) {
        $data = $this->itemImportData($row);
        if (trim($this->arr($data, "ITEM_NAME", "")) === "") {
            return array("SUCCESS" => 0, "MESSAGE" => "Item Name is required");
        }
        $save = new DbCompanySave($this->database);
        if ($matchId > 0) {
            $before = $this->fetchRecordById(tableName::T_INVENTORY_MASTER, $matchId);
            $data["UPDATE_ON"] = time();
            $data["UPDATE_BY"] = $this->userId;
            $ok = $save->set_table(tableName::T_INVENTORY_MASTER)->set_columns($data)->update(array("ID" => $matchId));
            $after = $ok ? $this->fetchRecordById(tableName::T_INVENTORY_MASTER, $matchId) : array();
            return array("SUCCESS" => $ok ? 1 : 0, "ACTION" => "UPDATED", "ID" => $matchId, "MESSAGE" => $ok ? "Updated" : "Update failed", "BEFORE" => $before, "AFTER" => $after);
        }

        $data["SHORT_CODE"] = trim($this->arr($data, "SHORT_CODE", "")) !== "" ? $data["SHORT_CODE"] : $this->arr($data, "ITEM_CODE", "");
        $data["GROUP_ID"] = intval($this->arr($data, "GROUP_ID", 0)) > 0 ? intval($data["GROUP_ID"]) : 1;
        $data["CATEGORY_ID"] = intval($this->arr($data, "CATEGORY_ID", 0)) > 0 ? intval($data["CATEGORY_ID"]) : 2;
        $data["BRAND_ID"] = intval($this->arr($data, "BRAND_ID", 0)) > 0 ? intval($data["BRAND_ID"]) : 1;
        $data["MNF_ID"] = intval($this->arr($data, "MNF_ID", 0)) > 0 ? intval($data["MNF_ID"]) : 1;
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = $this->userId;
        $data["UPDATE_ON"] = time();
        $data["UPDATE_BY"] = $this->userId;
        $data["IS_ACTIVE"] = 1;
        $id = $save->set_table(tableName::T_INVENTORY_MASTER)->set_columns($data)->insert();
        if ($id > 0) {
            return array("SUCCESS" => 1, "ACTION" => "CREATED", "ID" => $id, "MESSAGE" => "Created", "BEFORE" => array(), "AFTER" => $this->fetchRecordById(tableName::T_INVENTORY_MASTER, $id));
        }
        return array("SUCCESS" => 0, "ACTION" => "FAILED", "ID" => 0, "MESSAGE" => "Insert failed", "BEFORE" => array(), "AFTER" => array());
    }

    private function itemImportData($row) {
        $allowed = array("ITEM_CODE", "SHORT_CODE", "SKU", "ITEM_NAME", "GROUP_NAME", "CATEGORY_NAME", "BRAND_NAME", "HSN_CODE", "UNIT", "ALT_UNIT", "MAINTAIN_STOCK", "IS_DISCONTINUED");
        $data = array();
        foreach ($allowed as $field) {
            if (isset($row[$field])) {
                $value = trim($row[$field]);
                if ($field === "MAINTAIN_STOCK" || $field === "IS_DISCONTINUED") {
                    $value = $this->yesNoValue($value);
                }
                $data[$field] = $value;
            }
        }
        if (!isset($data["GROUP_NAME"]) || trim($data["GROUP_NAME"]) === "") {
            $data["GROUP_NAME"] = "Primary";
        }
        if (!isset($data["CATEGORY_NAME"]) || trim($data["CATEGORY_NAME"]) === "") {
            $data["CATEGORY_NAME"] = "Primary";
        }
        if (!isset($data["BRAND_NAME"]) || trim($data["BRAND_NAME"]) === "") {
            $data["BRAND_NAME"] = "N/A";
        }
        if (!isset($data["UNIT"]) || trim($data["UNIT"]) === "") {
            $data["UNIT"] = "NOS";
        }
        if (!isset($data["MAINTAIN_STOCK"]) || trim($data["MAINTAIN_STOCK"]) === "") {
            $data["MAINTAIN_STOCK"] = "YES";
        }
        if (!isset($data["IS_DISCONTINUED"]) || trim($data["IS_DISCONTINUED"]) === "") {
            $data["IS_DISCONTINUED"] = "NO";
        }
        return $data;
    }

    private function yesNoValue($value) {
        $value = strtoupper(trim($value));
        if ($value === "1" || $value === "Y" || $value === "YES" || $value === "TRUE") {
            return "YES";
        }
        if ($value === "0" || $value === "N" || $value === "NO" || $value === "FALSE") {
            return "NO";
        }
        return $value;
    }

    private function saveStockImportRow($row, $matchId) {
        $data = $this->stockImportData($row);
        $invId = intval($this->arr($data, "INV_ID", 0));
        if ($invId <= 0) {
            $invId = $this->resolveInventoryItemId($row);
        }
        if ($invId <= 0) {
            return array("SUCCESS" => 0, "ACTION" => "FAILED", "ID" => 0, "MESSAGE" => "Item not found for stock row");
        }
        $data["INV_ID"] = $invId;

        $save = new DbCompanySave($this->database);
        if ($matchId > 0) {
            $before = $this->fetchRecordById(tableName::T_INVENTORY_STOCK_PRICE, $matchId);
            unset($data["INV_ID"]);
            $data["UPDATE_ON"] = time();
            $data["UPDATE_BY"] = $this->userId;
            $ok = $save->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($data)->update(array("ID" => $matchId));
            $after = $ok ? $this->fetchRecordById(tableName::T_INVENTORY_STOCK_PRICE, $matchId) : array();
            return array("SUCCESS" => $ok ? 1 : 0, "ACTION" => "UPDATED", "ID" => $matchId, "MESSAGE" => $ok ? "Updated" : "Update failed", "BEFORE" => $before, "AFTER" => $after);
        }

        $data["BATCH_NO"] = trim($this->arr($data, "BATCH_NO", "")) !== "" ? $data["BATCH_NO"] : "N/A";
        $data["GODOWN_ID"] = intval($this->arr($data, "GODOWN_ID", 0));
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = $this->userId;
        $data["UPDATE_ON"] = time();
        $data["UPDATE_BY"] = $this->userId;
        $data["IS_ACTIVE"] = 1;
        $id = $save->set_table(tableName::T_INVENTORY_STOCK_PRICE)->set_columns($data)->insert();
        if ($id > 0) {
            return array("SUCCESS" => 1, "ACTION" => "CREATED", "ID" => $id, "MESSAGE" => "Created", "BEFORE" => array(), "AFTER" => $this->fetchRecordById(tableName::T_INVENTORY_STOCK_PRICE, $id));
        }
        return array("SUCCESS" => 0, "ACTION" => "FAILED", "ID" => 0, "MESSAGE" => "Insert failed", "BEFORE" => array(), "AFTER" => array());
    }

    private function stockImportData($row) {
        $allowed = array(
            "INV_ID", "BATCH_NO", "GODOWN_ID",
            "OPENING_STOCK", "INWARD_STOCK", "OUTWARD_STOCK", "CLOSING_STOCK", "QC_HOLD_STOCK",
            "MRP", "PRICE_WITH_TAX", "PRICE_WITHOUT_TAX", "COST_WITH_TAX", "COST_WITHOUT_TAX",
            "TAX_PERCENTAGE", "GST_PERCENTAGE"
        );
        $data = array();
        foreach ($allowed as $field) {
            if (isset($row[$field])) {
                $value = trim($row[$field]);
                if (in_array($field, array("INV_ID", "GODOWN_ID"))) {
                    $value = intval($value);
                } else if ($field !== "BATCH_NO") {
                    $value = is_numeric($value) ? floatval($value) : 0;
                }
                $data[$field] = $value;
            }
        }
        if (isset($row["MFG_DATE_TEXT"])) {
            $data["MFG_DATE"] = $this->sheetDateToTime($row["MFG_DATE_TEXT"]);
        }
        if (isset($row["EXP_DATE_TEXT"])) {
            $data["EXP_DATE"] = $this->sheetDateToTime($row["EXP_DATE_TEXT"]);
        }
        return $data;
    }

    private function resolveInventoryItemId($row) {
        $id = intval($this->arr($row, "INV_ID", 0));
        if ($id > 0) {
            $match = $this->fetchImportMatch(tableName::T_INVENTORY_MASTER, "ID = ? AND IS_ACTIVE = 1", array($id));
            return $match ? intval($this->arr($match, "ID", 0)) : 0;
        }
        $itemCode = trim($this->arr($row, "ITEM_CODE", ""));
        if ($itemCode !== "") {
            $match = $this->fetchImportMatch(tableName::T_INVENTORY_MASTER, "ITEM_CODE = ? AND IS_ACTIVE = 1", array($itemCode));
            if ($match) {
                return intval($this->arr($match, "ID", 0));
            }
        }
        $sku = trim($this->arr($row, "SKU", ""));
        if ($sku !== "") {
            $match = $this->fetchImportMatch(tableName::T_INVENTORY_MASTER, "SKU = ? AND IS_ACTIVE = 1", array($sku));
            if ($match) {
                return intval($this->arr($match, "ID", 0));
            }
        }
        return 0;
    }

    private function sheetDateToTime($value) {
        $value = trim($value);
        if ($value === "") {
            return 0;
        }
        if (is_numeric($value)) {
            $numeric = floatval($value);
            if ($numeric > 25569 && $numeric < 60000) {
                return intval(($numeric - 25569) * 86400);
            }
            return intval($numeric);
        }
        $time = strtotime($value);
        return $time > 0 ? $time : 0;
    }

    private function fieldBySheetColumn($maps) {
        $fields = array();
        foreach ($maps as $map) {
            $column = $this->normalizeHeader($this->arr($map, "SHEET_COLUMN", ""));
            $field = strtoupper(trim($this->arr($map, "ERP_FIELD", "")));
            if ($column !== "" && $field !== "") {
                $fields[$column] = $field;
            }
        }
        return $fields;
    }

    private function validateImportRow($exportType, $row, $sheetRowNo, &$seenKeys) {
        $errors = array();
        $warnings = array();
        $match = $this->findImportMatch($exportType, $row);
        $key = $this->importUniqueKey($exportType, $row);
        if ($key !== "") {
            if (isset($seenKeys[$key])) {
                $errors[] = "Duplicate row in sheet for " . $key;
            }
            $seenKeys[$key] = 1;
        }

        if ($exportType === "CUSTOMERS") {
            if (trim($this->arr($row, "FULL_NAME", "")) === "") {
                $errors[] = "Customer Name is required";
            }
            $email = trim($this->arr($row, "EMAIL", ""));
            if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Email is invalid";
            }
        } else if ($exportType === "ITEMS") {
            if (trim($this->arr($row, "ITEM_NAME", "")) === "") {
                $errors[] = "Item Name is required";
            }
            if (trim($this->arr($row, "ITEM_CODE", "")) === "" && trim($this->arr($row, "SKU", "")) === "") {
                $warnings[] = "Item Code or SKU is recommended";
            }
            $this->validateNumericFields($row, array("MRP", "PRICE_WITH_TAX", "COST_WITH_TAX", "TAX_PERCENTAGE"), $errors);
        } else if ($exportType === "STOCK") {
            if (trim($this->arr($row, "ID", "")) === "" && trim($this->arr($row, "INV_ID", "")) === "" && trim($this->arr($row, "ITEM_CODE", "")) === "" && trim($this->arr($row, "SKU", "")) === "") {
                $errors[] = "Stock Row ID, Item ID, Item Code or SKU is required";
            }
            $this->validateNumericFields($row, array("OPENING_STOCK", "INWARD_STOCK", "OUTWARD_STOCK", "CLOSING_STOCK", "AVAILABLE_STOCK", "QC_HOLD_STOCK", "MRP", "PRICE_WITH_TAX", "COST_WITH_TAX"), $errors);
            if (!$match) {
                $warnings[] = "Stock row not found; commit step will need an item match before creating stock price row";
            }
        }

        $status = count($errors) > 0 ? "ERROR" : ($match ? "UPDATE" : "NEW");
        return array(
            "SHEET_ROW" => $sheetRowNo,
            "STATUS" => $status,
            "MATCH_ID" => $match ? $this->arr($match, "ID", "") : "",
            "ERRORS" => $errors,
            "WARNINGS" => $warnings,
            "DATA" => $row
        );
    }

    private function validateNumericFields($row, $fields, &$errors) {
        foreach ($fields as $field) {
            $value = trim($this->arr($row, $field, ""));
            if ($value !== "" && !is_numeric($value)) {
                $errors[] = $field . " must be numeric";
            }
        }
    }

    private function findImportMatch($exportType, $row) {
        $pdo = new TableMigrator($this->database);
        if ($exportType === "CUSTOMERS") {
            if (!$pdo->tableExists(tableName::T_CUSTOMERS)) {
                return false;
            }
            $id = intval($this->arr($row, "ID", 0));
            if ($id > 0) {
                return $this->fetchImportMatch(tableName::T_CUSTOMERS, "ID = ? AND IS_ACTIVE = 1", array($id));
            }
            $mobile = trim($this->arr($row, "MOBILE_NUMBER", ""));
            if ($mobile !== "") {
                return $this->fetchImportMatch(tableName::T_CUSTOMERS, "MOBILE_NUMBER = ? AND IS_ACTIVE = 1", array($mobile));
            }
            $email = trim($this->arr($row, "EMAIL", ""));
            if ($email !== "") {
                return $this->fetchImportMatch(tableName::T_CUSTOMERS, "EMAIL = ? AND IS_ACTIVE = 1", array($email));
            }
            $gstin = trim($this->arr($row, "GSTIN", ""));
            if ($gstin !== "") {
                return $this->fetchImportMatch(tableName::T_CUSTOMERS, "GSTIN = ? AND IS_ACTIVE = 1", array($gstin));
            }
            return false;
        }
        if ($exportType === "ITEMS") {
            if (!$pdo->tableExists(tableName::T_INVENTORY_MASTER)) {
                return false;
            }
            $id = intval($this->arr($row, "ID", 0));
            if ($id > 0) {
                return $this->fetchImportMatch(tableName::T_INVENTORY_MASTER, "ID = ? AND IS_ACTIVE = 1", array($id));
            }
            $itemCode = trim($this->arr($row, "ITEM_CODE", ""));
            if ($itemCode !== "") {
                return $this->fetchImportMatch(tableName::T_INVENTORY_MASTER, "ITEM_CODE = ? AND IS_ACTIVE = 1", array($itemCode));
            }
            $sku = trim($this->arr($row, "SKU", ""));
            if ($sku !== "") {
                return $this->fetchImportMatch(tableName::T_INVENTORY_MASTER, "SKU = ? AND IS_ACTIVE = 1", array($sku));
            }
            return false;
        }
        if ($exportType === "STOCK") {
            if (!$pdo->tableExists(tableName::T_INVENTORY_STOCK_PRICE)) {
                return false;
            }
            $id = intval($this->arr($row, "ID", 0));
            if ($id > 0) {
                return $this->fetchImportMatch(tableName::T_INVENTORY_STOCK_PRICE, "ID = ? AND IS_ACTIVE = 1", array($id));
            }
            $invId = intval($this->arr($row, "INV_ID", 0));
            $batchNo = trim($this->arr($row, "BATCH_NO", ""));
            $godownId = intval($this->arr($row, "GODOWN_ID", 0));
            if ($invId <= 0 && $pdo->tableExists(tableName::T_INVENTORY_MASTER)) {
                $itemCode = trim($this->arr($row, "ITEM_CODE", ""));
                if ($itemCode !== "") {
                    $item = $this->fetchImportMatch(tableName::T_INVENTORY_MASTER, "ITEM_CODE = ? AND IS_ACTIVE = 1", array($itemCode));
                    $invId = $item ? intval($this->arr($item, "ID", 0)) : 0;
                }
                if ($invId <= 0) {
                    $sku = trim($this->arr($row, "SKU", ""));
                    if ($sku !== "") {
                        $item = $this->fetchImportMatch(tableName::T_INVENTORY_MASTER, "SKU = ? AND IS_ACTIVE = 1", array($sku));
                        $invId = $item ? intval($this->arr($item, "ID", 0)) : 0;
                    }
                }
            }
            if ($invId > 0) {
                $where = "INV_ID = ? AND IS_ACTIVE = 1";
                $params = array($invId);
                if ($batchNo !== "") {
                    $where .= " AND BATCH_NO = ?";
                    $params[] = $batchNo;
                }
                if ($godownId > 0) {
                    $where .= " AND GODOWN_ID = ?";
                    $params[] = $godownId;
                }
                return $this->fetchImportMatch(tableName::T_INVENTORY_STOCK_PRICE, $where, $params);
            }
        }
        return false;
    }

    private function fetchImportMatch($table, $where, $params) {
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT ID FROM " . $table . " WHERE " . $where . " ORDER BY ID DESC LIMIT 1");
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : false;
    }

    private function fetchRecordById($table, $id) {
        $id = intval($id);
        if ($id <= 0 || $this->safeRollbackTable($table) === "") {
            return array();
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . $table . " WHERE ID = ? LIMIT 1");
        $stmt->execute(array($id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : array();
    }

    private function recordMatchesAuditAfter($table, $current, $after) {
        if (!is_array($current) || count($current) === 0 || !is_array($after) || count($after) === 0) {
            return false;
        }
        $ignore = array("UPDATE_ON", "UPDATE_BY", "UPDATED_AT");
        foreach ($after as $key => $value) {
            if (in_array($key, $ignore)) {
                continue;
            }
            $currentValue = $this->arr($current, $key, null);
            if ((string) $currentValue !== (string) $value) {
                return false;
            }
        }
        return true;
    }

    private function safeRollbackTable($table) {
        $table = trim($table);
        $allowed = array(
            tableName::T_CUSTOMERS,
            tableName::T_INVENTORY_MASTER,
            tableName::T_INVENTORY_STOCK_PRICE
        );
        return in_array($table, $allowed) ? $table : "";
    }

    private function rollbackAuditRow($row) {
        $table = $this->safeRollbackTable($this->arr($row, "RECORD_TABLE", ""));
        $recordId = intval($this->arr($row, "RECORD_ID", 0));
        $action = strtoupper(trim($this->arr($row, "ACTION", "")));
        $ok = false;
        $rollbackStatus = "FAILED";
        if ($table !== "" && $recordId > 0) {
            $current = $this->fetchRecordById($table, $recordId);
            $after = json_decode($this->arr($row, "AFTER_JSON", "{}"), true);
            if (!$this->recordMatchesAuditAfter($table, $current, is_array($after) ? $after : array())) {
                $rollbackStatus = "CONFLICT";
            } else if ($action === "CREATED") {
                $columns = array("IS_ACTIVE" => 0);
                if ($table === tableName::T_CUSTOMERS) {
                    $columns["UPDATED_AT"] = time();
                } else {
                    $columns["UPDATE_ON"] = time();
                    $columns["UPDATE_BY"] = $this->userId;
                }
                $ok = (new DbCompanySave($this->database))->set_table($table)->set_columns($columns)->update(array("ID" => $recordId));
                $rollbackStatus = $ok ? "ROLLED_BACK" : "FAILED";
            } else if ($action === "UPDATED") {
                $before = json_decode($this->arr($row, "BEFORE_JSON", "{}"), true);
                $columns = is_array($before) ? $before : array();
                unset($columns["ID"]);
                unset($columns["UUID"]);
                if (count($columns) > 0) {
                    $ok = (new DbCompanySave($this->database))->set_table($table)->set_columns($columns)->update(array("ID" => $recordId));
                }
                $rollbackStatus = $ok ? "ROLLED_BACK" : "FAILED";
            }
        }
        (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT)->set_columns(array(
            "ROLLBACK_STATUS" => $rollbackStatus,
            "ROLLBACK_ON" => time(),
            "ROLLBACK_BY" => $this->userId
        ))->update(array("ID" => intval($this->arr($row, "ID", 0))));
        return array(
            "SUCCESS" => $ok ? 1 : 0,
            "ID" => intval($this->arr($row, "ID", 0)),
            "ROLLBACK_STATUS" => $rollbackStatus,
            "MESSAGE" => $ok ? "TXN_SUCCESS" : ($rollbackStatus === "CONFLICT" ? "ROLLBACK_CONFLICT" : "ROLLBACK_FAILED")
        );
    }

    private function importUniqueKey($exportType, $row) {
        if ($exportType === "CUSTOMERS") {
            $id = trim($this->arr($row, "ID", ""));
            if ($id !== "") {
                return "ID:" . $id;
            }
            $mobile = trim($this->arr($row, "MOBILE_NUMBER", ""));
            if ($mobile !== "") {
                return "MOBILE:" . $mobile;
            }
            $email = trim($this->arr($row, "EMAIL", ""));
            return $email !== "" ? "EMAIL:" . strtoupper($email) : "";
        }
        if ($exportType === "ITEMS") {
            $id = trim($this->arr($row, "ID", ""));
            if ($id !== "") {
                return "ID:" . $id;
            }
            $code = trim($this->arr($row, "ITEM_CODE", ""));
            if ($code !== "") {
                return "ITEM_CODE:" . strtoupper($code);
            }
            $sku = trim($this->arr($row, "SKU", ""));
            return $sku !== "" ? "SKU:" . strtoupper($sku) : "";
        }
        if ($exportType === "STOCK") {
            $id = trim($this->arr($row, "ID", ""));
            if ($id !== "") {
                return "ID:" . $id;
            }
            return "STOCK:" . strtoupper(trim($this->arr($row, "INV_ID", ""))) . ":" . strtoupper(trim($this->arr($row, "BATCH_NO", ""))) . ":" . trim($this->arr($row, "GODOWN_ID", ""));
        }
        return "";
    }

    private function normalizeHeader($value) {
        return strtoupper(trim(preg_replace('/\s+/', ' ', $value)));
    }

    private function isBlankSheetRow($row) {
        foreach ($row as $value) {
            if (trim($value) !== "") {
                return false;
            }
        }
        return true;
    }

    private function fieldMapsFor($exportType) {
        $exportType = strtoupper(trim($exportType));
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT EXPORT_TYPE, ERP_FIELD, SHEET_COLUMN, DEFAULT_VALUE, SORT_ORDER, IS_REQUIRED FROM " . tableName::T_GOOGLE_SHEETS_FIELD_MAPS . " WHERE IS_ACTIVE = 1 AND EXPORT_TYPE = ? ORDER BY SORT_ORDER ASC, ID ASC");
        $stmt->execute(array($exportType));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (is_array($rows) && count($rows) > 0) {
            return $rows;
        }
        if ($exportType === "PAYMENT_LINKS") {
            return $this->defaultPaymentLinkMaps();
        }
        if ($exportType === "CUSTOMERS") {
            return $this->defaultCustomerMaps();
        }
        if ($exportType === "ITEMS") {
            return $this->defaultItemMaps();
        }
        if ($exportType === "STOCK") {
            return $this->defaultStockMaps();
        }
        return array();
    }

    private function defaultPaymentLinkMaps() {
        return array(
            array("ERP_FIELD" => "CREATE_DATE", "SHEET_COLUMN" => "Date", "DEFAULT_VALUE" => "", "SORT_ORDER" => 10, "IS_REQUIRED" => 1),
            array("ERP_FIELD" => "INVOICE_NO", "SHEET_COLUMN" => "Invoice", "DEFAULT_VALUE" => "", "SORT_ORDER" => 20, "IS_REQUIRED" => 1),
            array("ERP_FIELD" => "CUSTOMER_NAME", "SHEET_COLUMN" => "Customer", "DEFAULT_VALUE" => "", "SORT_ORDER" => 30, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "CUSTOMER_PHONE", "SHEET_COLUMN" => "Phone", "DEFAULT_VALUE" => "", "SORT_ORDER" => 40, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "CUSTOMER_EMAIL", "SHEET_COLUMN" => "Email", "DEFAULT_VALUE" => "", "SORT_ORDER" => 50, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "AMOUNT", "SHEET_COLUMN" => "Amount", "DEFAULT_VALUE" => "", "SORT_ORDER" => 60, "IS_REQUIRED" => 1),
            array("ERP_FIELD" => "CURRENCY", "SHEET_COLUMN" => "Currency", "DEFAULT_VALUE" => "INR", "SORT_ORDER" => 70, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "STATUS", "SHEET_COLUMN" => "Payment Status", "DEFAULT_VALUE" => "", "SORT_ORDER" => 80, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "VOUCHER_POST_STATUS", "SHEET_COLUMN" => "Receipt Post Status", "DEFAULT_VALUE" => "", "SORT_ORDER" => 90, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "PROVIDER_LINK_ID", "SHEET_COLUMN" => "Razorpay Link ID", "DEFAULT_VALUE" => "", "SORT_ORDER" => 100, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "PROVIDER_PAYMENT_ID", "SHEET_COLUMN" => "Payment ID", "DEFAULT_VALUE" => "", "SORT_ORDER" => 110, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "SHORT_URL", "SHEET_COLUMN" => "Short URL", "DEFAULT_VALUE" => "", "SORT_ORDER" => 120, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "WHATSAPP_STATUS", "SHEET_COLUMN" => "WhatsApp Status", "DEFAULT_VALUE" => "", "SORT_ORDER" => 130, "IS_REQUIRED" => 0)
        );
    }

    private function defaultCustomerMaps() {
        return array(
            array("ERP_FIELD" => "ID", "SHEET_COLUMN" => "ID", "DEFAULT_VALUE" => "", "SORT_ORDER" => 10, "IS_REQUIRED" => 1),
            array("ERP_FIELD" => "FULL_NAME", "SHEET_COLUMN" => "Customer Name", "DEFAULT_VALUE" => "", "SORT_ORDER" => 20, "IS_REQUIRED" => 1),
            array("ERP_FIELD" => "MOBILE_NUMBER", "SHEET_COLUMN" => "Mobile", "DEFAULT_VALUE" => "", "SORT_ORDER" => 30, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "EMAIL", "SHEET_COLUMN" => "Email", "DEFAULT_VALUE" => "", "SORT_ORDER" => 40, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "COMPANY_NAME", "SHEET_COLUMN" => "Company", "DEFAULT_VALUE" => "", "SORT_ORDER" => 50, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "GSTIN", "SHEET_COLUMN" => "GSTIN", "DEFAULT_VALUE" => "", "SORT_ORDER" => 60, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "STATE", "SHEET_COLUMN" => "State", "DEFAULT_VALUE" => "", "SORT_ORDER" => 70, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "CITY", "SHEET_COLUMN" => "City", "DEFAULT_VALUE" => "", "SORT_ORDER" => 80, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "ZIP_CODE", "SHEET_COLUMN" => "Zip", "DEFAULT_VALUE" => "", "SORT_ORDER" => 90, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "ADDRESS_LINE1", "SHEET_COLUMN" => "Address 1", "DEFAULT_VALUE" => "", "SORT_ORDER" => 100, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "ADDRESS_LINE2", "SHEET_COLUMN" => "Address 2", "DEFAULT_VALUE" => "", "SORT_ORDER" => 110, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "CURRENT_TIER", "SHEET_COLUMN" => "Tier", "DEFAULT_VALUE" => "", "SORT_ORDER" => 120, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "LOYALTY_POINTS", "SHEET_COLUMN" => "Loyalty Points", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 130, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "CREATED_AT_DATE", "SHEET_COLUMN" => "Created Date", "DEFAULT_VALUE" => "", "SORT_ORDER" => 140, "IS_REQUIRED" => 0)
        );
    }

    private function defaultItemMaps() {
        return array(
            array("ERP_FIELD" => "ID", "SHEET_COLUMN" => "ID", "DEFAULT_VALUE" => "", "SORT_ORDER" => 10, "IS_REQUIRED" => 1),
            array("ERP_FIELD" => "ITEM_CODE", "SHEET_COLUMN" => "Item Code", "DEFAULT_VALUE" => "", "SORT_ORDER" => 20, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "SKU", "SHEET_COLUMN" => "SKU", "DEFAULT_VALUE" => "", "SORT_ORDER" => 30, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "ITEM_NAME", "SHEET_COLUMN" => "Item Name", "DEFAULT_VALUE" => "", "SORT_ORDER" => 40, "IS_REQUIRED" => 1),
            array("ERP_FIELD" => "GROUP_NAME", "SHEET_COLUMN" => "Group", "DEFAULT_VALUE" => "", "SORT_ORDER" => 50, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "CATEGORY_NAME", "SHEET_COLUMN" => "Category", "DEFAULT_VALUE" => "", "SORT_ORDER" => 60, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "BRAND_NAME", "SHEET_COLUMN" => "Brand", "DEFAULT_VALUE" => "", "SORT_ORDER" => 70, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "HSN_CODE", "SHEET_COLUMN" => "HSN", "DEFAULT_VALUE" => "", "SORT_ORDER" => 80, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "UNIT", "SHEET_COLUMN" => "Unit", "DEFAULT_VALUE" => "", "SORT_ORDER" => 90, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "ALT_UNIT", "SHEET_COLUMN" => "Alt Unit", "DEFAULT_VALUE" => "", "SORT_ORDER" => 100, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "MRP", "SHEET_COLUMN" => "MRP", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 110, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "PRICE_WITH_TAX", "SHEET_COLUMN" => "Sale Price", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 120, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "COST_WITH_TAX", "SHEET_COLUMN" => "Cost Price", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 130, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "TAX_PERCENTAGE", "SHEET_COLUMN" => "Tax %", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 140, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "MAINTAIN_STOCK", "SHEET_COLUMN" => "Maintain Stock", "DEFAULT_VALUE" => "", "SORT_ORDER" => 150, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "IS_DISCONTINUED", "SHEET_COLUMN" => "Discontinued", "DEFAULT_VALUE" => "NO", "SORT_ORDER" => 160, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "UPDATE_DATE", "SHEET_COLUMN" => "Updated Date", "DEFAULT_VALUE" => "", "SORT_ORDER" => 170, "IS_REQUIRED" => 0)
        );
    }

    private function defaultStockMaps() {
        return array(
            array("ERP_FIELD" => "ID", "SHEET_COLUMN" => "Stock Row ID", "DEFAULT_VALUE" => "", "SORT_ORDER" => 10, "IS_REQUIRED" => 1),
            array("ERP_FIELD" => "INV_ID", "SHEET_COLUMN" => "Item ID", "DEFAULT_VALUE" => "", "SORT_ORDER" => 20, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "ITEM_CODE", "SHEET_COLUMN" => "Item Code", "DEFAULT_VALUE" => "", "SORT_ORDER" => 30, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "SKU", "SHEET_COLUMN" => "SKU", "DEFAULT_VALUE" => "", "SORT_ORDER" => 40, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "ITEM_NAME", "SHEET_COLUMN" => "Item Name", "DEFAULT_VALUE" => "", "SORT_ORDER" => 50, "IS_REQUIRED" => 1),
            array("ERP_FIELD" => "BATCH_NO", "SHEET_COLUMN" => "Batch No", "DEFAULT_VALUE" => "", "SORT_ORDER" => 60, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "GODOWN_ID", "SHEET_COLUMN" => "Godown ID", "DEFAULT_VALUE" => "", "SORT_ORDER" => 70, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "GROUP_NAME", "SHEET_COLUMN" => "Group", "DEFAULT_VALUE" => "", "SORT_ORDER" => 80, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "CATEGORY_NAME", "SHEET_COLUMN" => "Category", "DEFAULT_VALUE" => "", "SORT_ORDER" => 90, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "BRAND_NAME", "SHEET_COLUMN" => "Brand", "DEFAULT_VALUE" => "", "SORT_ORDER" => 100, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "HSN_CODE", "SHEET_COLUMN" => "HSN", "DEFAULT_VALUE" => "", "SORT_ORDER" => 110, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "UNIT", "SHEET_COLUMN" => "Unit", "DEFAULT_VALUE" => "", "SORT_ORDER" => 120, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "OPENING_STOCK", "SHEET_COLUMN" => "Opening Stock", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 130, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "INWARD_STOCK", "SHEET_COLUMN" => "Inward Stock", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 140, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "OUTWARD_STOCK", "SHEET_COLUMN" => "Outward Stock", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 150, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "CLOSING_STOCK", "SHEET_COLUMN" => "Closing Stock", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 160, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "AVAILABLE_STOCK", "SHEET_COLUMN" => "Available Stock", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 170, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "QC_HOLD_STOCK", "SHEET_COLUMN" => "QC Hold Stock", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 180, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "MRP", "SHEET_COLUMN" => "MRP", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 190, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "PRICE_WITH_TAX", "SHEET_COLUMN" => "Sale Price", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 200, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "COST_WITH_TAX", "SHEET_COLUMN" => "Cost Price", "DEFAULT_VALUE" => "0", "SORT_ORDER" => 210, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "MFG_DATE_TEXT", "SHEET_COLUMN" => "MFG Date", "DEFAULT_VALUE" => "", "SORT_ORDER" => 220, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "EXP_DATE_TEXT", "SHEET_COLUMN" => "EXP Date", "DEFAULT_VALUE" => "", "SORT_ORDER" => 230, "IS_REQUIRED" => 0),
            array("ERP_FIELD" => "UPDATE_DATE", "SHEET_COLUMN" => "Updated Date", "DEFAULT_VALUE" => "", "SORT_ORDER" => 240, "IS_REQUIRED" => 0)
        );
    }

    private function mappedValues($rows, $maps) {
        $values = array();
        $header = array();
        foreach ($maps as $map) {
            $header[] = $this->arr($map, "SHEET_COLUMN", $this->arr($map, "ERP_FIELD", ""));
        }
        $values[] = $header;
        foreach ($rows as $row) {
            $line = array();
            foreach ($maps as $map) {
                $line[] = $this->mappedFieldValue($row, $map);
            }
            $values[] = $line;
        }
        return $values;
    }

    private function mappedFieldValue($row, $map) {
        $field = strtoupper(trim($this->arr($map, "ERP_FIELD", "")));
        $default = $this->arr($map, "DEFAULT_VALUE", "");
        if ($field === "CREATE_DATE") {
            return $this->dateText($this->arr($row, "CREATE_ON", 0));
        }
        if ($field === "CREATE_DATETIME") {
            return $this->dateTimeText($this->arr($row, "CREATE_ON", 0));
        }
        if ($field === "CREATED_AT_DATE") {
            return $this->dateText($this->arr($row, "CREATED_AT", 0));
        }
        if ($field === "UPDATED_AT_DATE") {
            return $this->dateText($this->arr($row, "UPDATED_AT", 0));
        }
        if ($field === "CREATED_AT_DATETIME") {
            return $this->dateTimeText($this->arr($row, "CREATED_AT", 0));
        }
        if ($field === "UPDATED_AT_DATETIME") {
            return $this->dateTimeText($this->arr($row, "UPDATED_AT", 0));
        }
        if ($field === "CREATE_DATE") {
            return $this->dateText($this->arr($row, "CREATE_ON", 0));
        }
        if ($field === "UPDATE_DATE") {
            return $this->dateText($this->arr($row, "UPDATE_ON", 0));
        }
        if ($field === "UPDATE_DATETIME") {
            return $this->dateTimeText($this->arr($row, "UPDATE_ON", 0));
        }
        if ($field === "MFG_DATE_TEXT") {
            return $this->dateText($this->arr($row, "MFG_DATE", 0));
        }
        if ($field === "EXP_DATE_TEXT") {
            return $this->dateText($this->arr($row, "EXP_DATE", 0));
        }
        if ($field === "INVOICE_NO") {
            $value = trim($this->arr($row, "VCH_NO", ""));
            return $value !== "" ? $value : $this->arr($row, "MASTER_ID", $default);
        }
        if ($field === "WHATSAPP_STATUS") {
            return $this->arr($row, "WHATSAPP_STATUS", $default);
        }
        return $this->arr($row, $field, $default);
    }

    private function validAccessToken() {
        $token = $this->getSecret("ACCESS_TOKEN");
        if ($token !== "") {
            return $token;
        }
        return $this->refreshAccessToken();
    }

    private function refreshAccessToken() {
        $config = $this->getConfig();
        if ($config["CLIENT_ID"] === "" || $config["CLIENT_SECRET"] === "" || $config["REFRESH_TOKEN"] === "") {
            return "";
        }
        $payload = http_build_query([
            "client_id" => $config["CLIENT_ID"],
            "client_secret" => $config["CLIENT_SECRET"],
            "refresh_token" => $config["REFRESH_TOKEN"],
            "grant_type" => "refresh_token"
        ]);
        $resp = $this->httpRequest("POST", "https://oauth2.googleapis.com/token", $payload, ["Content-Type: application/x-www-form-urlencoded"]);
        if ($resp["SUCCESS"] > 0 && isset($resp["RS"]["access_token"])) {
            $this->saveSecret("ACCESS_TOKEN", $resp["RS"]["access_token"]);
            return $resp["RS"]["access_token"];
        }
        return "";
    }

    private function googleRequest($method, $url, $payload, $token) {
        $body = $payload === null ? null : json_encode($payload);
        $resp = $this->httpRequest($method, $url, $body, ["Content-Type: application/json", "Authorization: Bearer " . $token]);
        if ($resp["SUCCESS"] <= 0 && $resp["MESSAGE"] === "HTTP_401" && $this->getSecret("REFRESH_TOKEN") !== "") {
            $newToken = $this->refreshAccessToken();
            if ($newToken !== "" && $newToken !== $token) {
                return $this->httpRequest($method, $url, $body, ["Content-Type: application/json", "Authorization: Bearer " . $newToken]);
            }
        }
        return $resp;
    }

    private function ensureSheetTab($spreadsheetId, $sheetName, $token) {
        $sheetName = trim($sheetName);
        if ($sheetName === "") {
            return array("SUCCESS" => 0, "MESSAGE" => "SHEET_NAME_REQUIRED", "RS" => array());
        }
        $url = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "?fields=sheets.properties(sheetId,title)";
        $resp = $this->googleRequest("GET", $url, null, $token);
        if ($resp["SUCCESS"] <= 0) {
            return $resp;
        }
        $sheets = $this->arr($resp["RS"], "sheets", array());
        foreach (is_array($sheets) ? $sheets : array() as $sheet) {
            $properties = $this->arr($sheet, "properties", array());
            if ($this->arr($properties, "title", "") === $sheetName) {
                return array("SUCCESS" => 1, "MESSAGE" => "SHEET_TAB_READY", "RS" => array("CREATED" => 0, "SHEET_ID" => intval($this->arr($properties, "sheetId", 0))));
            }
        }

        $addUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . ":batchUpdate";
        $payload = array("requests" => array(array("addSheet" => array("properties" => array("title" => $sheetName)))));
        $add = $this->googleRequest("POST", $addUrl, $payload, $token);
        if ($add["SUCCESS"] > 0) {
            $sheetId = 0;
            $replies = $this->arr($add["RS"], "replies", array());
            if (isset($replies[0])) {
                $addSheet = $this->arr($replies[0], "addSheet", array());
                $properties = $this->arr($addSheet, "properties", array());
                $sheetId = intval($this->arr($properties, "sheetId", 0));
            }
            return array("SUCCESS" => 1, "MESSAGE" => "SHEET_TAB_CREATED", "RS" => array("CREATED" => 1, "SHEET_ID" => $sheetId, "GOOGLE" => $add["RS"]));
        }
        if (stripos($add["MESSAGE"], "already exists") !== false) {
            return $this->ensureSheetTab($spreadsheetId, $sheetName, $token);
        }
        return $add;
    }

    private function formatWrittenSheet($spreadsheetId, $sheetReady, $columnCount, $token) {
        $sheetRs = $this->arr($sheetReady, "RS", array());
        $sheetId = intval($this->arr($sheetRs, "SHEET_ID", 0));
        $columnCount = intval($columnCount);
        if ($sheetId <= 0 || $columnCount <= 0) {
            return array("SUCCESS" => 0, "MESSAGE" => "SHEET_ID_OR_COLUMN_COUNT_REQUIRED", "RS" => array());
        }
        $url = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . ":batchUpdate";
        $payload = array("requests" => array(
            array("updateSheetProperties" => array(
                "properties" => array("sheetId" => $sheetId, "gridProperties" => array("frozenRowCount" => 1)),
                "fields" => "gridProperties.frozenRowCount"
            )),
            array("repeatCell" => array(
                "range" => array("sheetId" => $sheetId, "startRowIndex" => 0, "endRowIndex" => 1, "startColumnIndex" => 0, "endColumnIndex" => $columnCount),
                "cell" => array("userEnteredFormat" => array(
                    "backgroundColor" => array("red" => 0.91, "green" => 0.95, "blue" => 1.0),
                    "textFormat" => array("bold" => true)
                )),
                "fields" => "userEnteredFormat(backgroundColor,textFormat)"
            )),
            array("autoResizeDimensions" => array(
                "dimensions" => array("sheetId" => $sheetId, "dimension" => "COLUMNS", "startIndex" => 0, "endIndex" => $columnCount)
            ))
        ));
        return $this->googleRequest("POST", $url, $payload, $token);
    }

    private function httpRequest($method, $url, $body, $headers) {
        if (!function_exists("curl_init")) {
            return ["SUCCESS" => 0, "MESSAGE" => "CURL_NOT_AVAILABLE", "RS" => []];
        }
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        curl_close($ch);
        if ($errno > 0) {
            return ["SUCCESS" => 0, "MESSAGE" => $error, "RS" => []];
        }
        $json = json_decode($raw, true);
        if ($httpCode >= 200 && $httpCode < 300) {
            return ["SUCCESS" => 1, "MESSAGE" => "TXN_SUCCESS", "RS" => is_array($json) ? $json : ["RAW" => $raw]];
        }
        $message = is_array($json) && isset($json["error"]["message"]) ? $json["error"]["message"] : "HTTP_" . $httpCode;
        return ["SUCCESS" => 0, "MESSAGE" => $message, "RS" => is_array($json) ? $json : ["RAW" => $raw]];
    }

    private function createExportLog($type, $spreadsheetId, $sheetName, $range, $filters, $rows, $status, $error, $response) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_EXPORTS)->set_columns([
            "APP_CODE" => $this->appCode,
            "EXPORT_TYPE" => $type,
            "SPREADSHEET_ID" => $spreadsheetId,
            "SHEET_NAME" => $sheetName,
            "RANGE_NAME" => $range,
            "FILTER_JSON" => json_encode($filters),
            "ROW_COUNT" => $rows,
            "STATUS" => $status,
            "RESPONSE_JSON" => json_encode($response),
            "LAST_ERROR" => $error,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ])->insert();
    }

    private function updateExportLog($id, $status, $error, $request, $response) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_EXPORTS)->set_columns([
            "STATUS" => $status,
            "REQUEST_JSON" => json_encode($request),
            "RESPONSE_JSON" => json_encode($response),
            "LAST_ERROR" => $error,
            "EXPORTED_ON" => $status === "SUCCESS" ? time() : 0,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ])->update(["ID" => $id]);
    }

    private function createImportBatch($type, $spreadsheetId, $sheetName, $range, $totalRows) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "IMPORT_TYPE" => $type,
            "SPREADSHEET_ID" => $spreadsheetId,
            "SHEET_NAME" => $sheetName,
            "RANGE_NAME" => $range,
            "STATUS" => "PENDING",
            "TOTAL_ROWS" => intval($totalRows),
            "ROLLBACK_STATUS" => "NONE",
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ))->insert();
    }

    private function updateImportBatch($batchId, $status, $created, $updated, $failed, $message) {
        if (intval($batchId) <= 0) {
            return false;
        }
        return (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES)->set_columns(array(
            "STATUS" => $status,
            "CREATED_ROWS" => intval($created),
            "UPDATED_ROWS" => intval($updated),
            "FAILED_ROWS" => intval($failed),
            "MESSAGE" => $message,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => intval($batchId)));
    }

    private function writeImportAudit($batchId, $type, $sheetRow, $action, $recordTable, $recordId, $status, $before, $after, $message) {
        if (intval($batchId) <= 0) {
            return 0;
        }
        return (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "BATCH_ID" => intval($batchId),
            "IMPORT_TYPE" => $type,
            "SHEET_ROW" => intval($sheetRow),
            "ACTION" => $action,
            "RECORD_TABLE" => $recordTable,
            "RECORD_ID" => intval($recordId),
            "STATUS" => $status,
            "BEFORE_JSON" => json_encode(is_array($before) ? $before : array()),
            "AFTER_JSON" => json_encode(is_array($after) ? $after : array()),
            "ERROR_MESSAGE" => $message,
            "ROLLBACK_STATUS" => ($action === "CREATED" || $action === "UPDATED") && $status === "SUCCESS" ? "PENDING" : "NOT_APPLICABLE",
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ))->insert();
    }

    private function writeSyncLog($exportId, $type, $status, $total, $success, $failed, $message, $spreadsheetId, $sheetName) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_GOOGLE_SHEETS_SYNC_LOGS)->set_columns([
            "APP_CODE" => $this->appCode,
            "EXPORT_ID" => $exportId,
            "SYNC_TYPE" => $type,
            "SPREADSHEET_ID" => $spreadsheetId,
            "SHEET_NAME" => $sheetName,
            "STATUS" => $status,
            "TOTAL_ROWS" => $total,
            "SUCCESS_ROWS" => $success,
            "FAILED_ROWS" => $failed,
            "MESSAGE" => $message,
            "STARTED_ON" => time(),
            "FINISHED_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ])->insert();
    }

    private function getConfig() {
        return [
            "CLIENT_ID" => $this->getSecret("CLIENT_ID"),
            "CLIENT_SECRET" => $this->getSecret("CLIENT_SECRET"),
            "ACCESS_TOKEN" => $this->getSecret("ACCESS_TOKEN"),
            "REFRESH_TOKEN" => $this->getSecret("REFRESH_TOKEN"),
            "DEFAULT_SPREADSHEET_ID" => $this->getSecret("DEFAULT_SPREADSHEET_ID"),
            "PAYMENT_LINKS_SHEET_NAME" => $this->getSecret("PAYMENT_LINKS_SHEET_NAME") ?: "Payment Links",
            "CUSTOMERS_SHEET_NAME" => $this->getSecret("CUSTOMERS_SHEET_NAME") ?: "Customers",
            "ITEMS_SHEET_NAME" => $this->getSecret("ITEMS_SHEET_NAME") ?: "Items",
            "STOCK_SHEET_NAME" => $this->getSecret("STOCK_SHEET_NAME") ?: "Stock",
            "IMPORT_RANGE" => $this->getSecret("IMPORT_RANGE") ?: "A1:ZZ1000"
        ];
    }

    private function saveSheetPreferenceSecrets($arr) {
        $values = $this->sheetPreferenceValues($arr);
        $this->saveSecret("CUSTOMERS_SHEET_NAME", $values["CUSTOMERS_SHEET_NAME"]);
        $this->saveSecret("ITEMS_SHEET_NAME", $values["ITEMS_SHEET_NAME"]);
        $this->saveSecret("STOCK_SHEET_NAME", $values["STOCK_SHEET_NAME"]);
        $this->saveSecret("IMPORT_RANGE", $values["IMPORT_RANGE"]);
    }

    private function sheetPreferenceValues($arr) {
        return [
            "CUSTOMERS_SHEET_NAME" => $this->sheetPreferenceValue($arr, "CUSTOMERS_SHEET_NAME", "Customers"),
            "ITEMS_SHEET_NAME" => $this->sheetPreferenceValue($arr, "ITEMS_SHEET_NAME", "Items"),
            "STOCK_SHEET_NAME" => $this->sheetPreferenceValue($arr, "STOCK_SHEET_NAME", "Stock"),
            "IMPORT_RANGE" => $this->sheetPreferenceValue($arr, "IMPORT_RANGE", "A1:ZZ1000")
        ];
    }

    private function sheetPreferenceValue($arr, $key, $default) {
        $value = trim($this->arr($arr, $key, $default));
        return $value === "" ? $default : $value;
    }

    private function getScheduleSettings() {
        $settings = array(
            "CRON_URL" => (isset($_SERVER["HTTP_HOST"]) ? (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on" ? "https://" : "http://") . $_SERVER["HTTP_HOST"] : "") . "/api/google_sheets/run_scheduled_sync/" . Session::getCompanyUUID(),
            "JOBS" => array()
        );
        foreach ($this->scheduleJobs() as $job) {
            $enabledKey = $job["KEY"] . "_ENABLED";
            $intervalKey = $job["KEY"] . "_INTERVAL_MIN";
            $lastRunKey = $job["KEY"] . "_LAST_RUN";
            $enabled = intval($this->getSecret($enabledKey) !== "" ? $this->getSecret($enabledKey) : $job["DEFAULT_ENABLED"]) > 0 ? "1" : "0";
            $interval = max(intval($job["MIN_INTERVAL"]), intval($this->getSecret($intervalKey) !== "" ? $this->getSecret($intervalKey) : $job["DEFAULT_INTERVAL"]));
            $lastRun = intval($this->getSecret($lastRunKey));
            $settings[$enabledKey] = $enabled;
            $settings[$intervalKey] = strval($interval);
            $settings[$lastRunKey] = strval($lastRun);
            $settings[$job["KEY"] . "_NEXT_RUN"] = $enabled === "1" ? strval($this->nextRunTime($lastRun, $interval)) : "0";
            $settings["JOBS"][] = array(
                "KEY" => $job["KEY"],
                "TITLE" => $job["TITLE"],
                "TYPE" => $job["TYPE"],
                "ENABLED_KEY" => $enabledKey,
                "INTERVAL_KEY" => $intervalKey,
                "LAST_RUN_KEY" => $lastRunKey,
                "NEXT_RUN_KEY" => $job["KEY"] . "_NEXT_RUN",
                "ENABLED" => $enabled,
                "INTERVAL_MIN" => $interval,
                "MIN_INTERVAL" => intval($job["MIN_INTERVAL"]),
                "LAST_RUN" => $lastRun,
                "NEXT_RUN" => $enabled === "1" ? $this->nextRunTime($lastRun, $interval) : 0
            );
        }
        return $settings;
    }

    private function scheduleJobs() {
        return array(
            array("KEY" => "EXPORT_PAYMENT_LINKS", "TITLE" => "Export Payment Links", "TYPE" => "EXPORT", "DEFAULT_ENABLED" => "0", "DEFAULT_INTERVAL" => 60, "MIN_INTERVAL" => 15),
            array("KEY" => "EXPORT_CUSTOMERS", "TITLE" => "Export Customers", "TYPE" => "EXPORT", "DEFAULT_ENABLED" => "0", "DEFAULT_INTERVAL" => 1440, "MIN_INTERVAL" => 30),
            array("KEY" => "EXPORT_ITEMS", "TITLE" => "Export Items", "TYPE" => "EXPORT", "DEFAULT_ENABLED" => "0", "DEFAULT_INTERVAL" => 1440, "MIN_INTERVAL" => 30),
            array("KEY" => "EXPORT_STOCK", "TITLE" => "Export Stock", "TYPE" => "EXPORT", "DEFAULT_ENABLED" => "0", "DEFAULT_INTERVAL" => 60, "MIN_INTERVAL" => 15),
            array("KEY" => "IMPORT_CUSTOMERS", "TITLE" => "Import Customers", "TYPE" => "IMPORT", "DEFAULT_ENABLED" => "0", "DEFAULT_INTERVAL" => 1440, "MIN_INTERVAL" => 30),
            array("KEY" => "IMPORT_ITEMS", "TITLE" => "Import Items", "TYPE" => "IMPORT", "DEFAULT_ENABLED" => "0", "DEFAULT_INTERVAL" => 1440, "MIN_INTERVAL" => 30),
            array("KEY" => "IMPORT_STOCK", "TITLE" => "Import Stock", "TYPE" => "IMPORT", "DEFAULT_ENABLED" => "0", "DEFAULT_INTERVAL" => 60, "MIN_INTERVAL" => 15)
        );
    }

    private function scheduleJobByKey($key) {
        $key = strtoupper(trim($key));
        foreach ($this->scheduleJobs() as $job) {
            if ($job["KEY"] === $key) {
                return $job;
            }
        }
        return null;
    }

    private function nextRunTime($lastRun, $intervalMin) {
        $lastRun = intval($lastRun);
        $intervalMin = max(1, intval($intervalMin));
        return $lastRun > 0 ? $lastRun + ($intervalMin * 60) : time();
    }

    private function runScheduledJob($job) {
        $key = $this->arr($job, "KEY", "");
        $type = $this->scheduledJobDataType($key);
        if ($type === "") {
            return array("SUCCESS" => 0, "JOB" => $key, "MESSAGE" => "UNSUPPORTED_SCHEDULE_JOB");
        }
        if ($this->arr($job, "TYPE", "") === "EXPORT") {
            return $this->runScheduledExport($key, $type);
        }
        return $this->runScheduledImport($key, $type);
    }

    private function runScheduledExport($jobKey, $exportType) {
        $config = $this->getConfig();
        $spreadsheetId = $config["DEFAULT_SPREADSHEET_ID"];
        $sheetName = $this->defaultSheetNameForType($exportType, $config);
        if ($spreadsheetId === "" || $sheetName === "") {
            $this->writeSyncLog(0, "CRON_" . $jobKey, "FAILED", 0, 0, 1, "Sheet config required", $spreadsheetId, $sheetName);
            return array("SUCCESS" => 0, "JOB" => $jobKey, "MESSAGE" => "SHEET_CONFIG_REQUIRED");
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            $this->writeSyncLog(0, "CRON_" . $jobKey, "FAILED", 0, 0, 1, "Google token required", $spreadsheetId, $sheetName);
            return array("SUCCESS" => 0, "JOB" => $jobKey, "MESSAGE" => "GOOGLE_TOKEN_REQUIRED");
        }

        $arr = array("SPREADSHEET_ID" => $spreadsheetId, "SHEET_NAME" => $sheetName, "SCHEDULED" => 1);
        $rows = $this->rowsForExportType($exportType, $arr);
        $maps = $this->fieldMapsFor($exportType);
        $values = $this->mappedValues($rows, $maps);
        $range = $this->rangeName($sheetName, "A1");
        $exportId = $this->createExportLog($exportType, $spreadsheetId, $sheetName, $range, $arr, count($rows), "PENDING", "", array());

        $sheetReady = $this->ensureSheetTab($spreadsheetId, $sheetName, $token);
        if ($sheetReady["SUCCESS"] <= 0) {
            $this->updateExportLog($exportId, "FAILED", $sheetReady["MESSAGE"], array(), $sheetReady["RS"]);
            $this->writeSyncLog($exportId, "CRON_" . $jobKey, "FAILED", count($rows), 0, count($rows), $sheetReady["MESSAGE"], $spreadsheetId, $sheetName);
            return array("SUCCESS" => 0, "JOB" => $jobKey, "EXPORT_ID" => $exportId, "MESSAGE" => $sheetReady["MESSAGE"]);
        }

        $clearUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . ":clear";
        $this->googleRequest("POST", $clearUrl, new stdClass(), $token);
        $updateUrl = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range) . "?valueInputOption=USER_ENTERED";
        $payload = array("range" => $range, "majorDimension" => "ROWS", "values" => $values);
        $resp = $this->googleRequest("PUT", $updateUrl, $payload, $token);
        if ($resp["SUCCESS"] > 0) {
            $this->formatWrittenSheet($spreadsheetId, $sheetReady, count($maps), $token);
            $this->updateExportLog($exportId, "SUCCESS", "", $payload, $resp["RS"]);
            $this->writeSyncLog($exportId, "CRON_" . $jobKey, "SUCCESS", count($rows), count($rows), 0, "Scheduled export completed", $spreadsheetId, $sheetName);
            return array("SUCCESS" => 1, "JOB" => $jobKey, "EXPORT_ID" => $exportId, "ROWS" => count($rows), "MESSAGE" => "TXN_SUCCESS");
        }
        $this->updateExportLog($exportId, "FAILED", $resp["MESSAGE"], $payload, $resp["RS"]);
        $this->writeSyncLog($exportId, "CRON_" . $jobKey, "FAILED", count($rows), 0, count($rows), $resp["MESSAGE"], $spreadsheetId, $sheetName);
        return array("SUCCESS" => 0, "JOB" => $jobKey, "EXPORT_ID" => $exportId, "ROWS" => count($rows), "MESSAGE" => $resp["MESSAGE"]);
    }

    private function runScheduledImport($jobKey, $exportType) {
        $config = $this->getConfig();
        $spreadsheetId = $config["DEFAULT_SPREADSHEET_ID"];
        $sheetName = $this->defaultSheetNameForType($exportType, $config);
        $cellRange = $config["IMPORT_RANGE"];
        if ($spreadsheetId === "" || $sheetName === "" || $cellRange === "") {
            $this->writeSyncLog(0, "CRON_" . $jobKey, "FAILED", 0, 0, 1, "Sheet config required", $spreadsheetId, $sheetName);
            return array("SUCCESS" => 0, "JOB" => $jobKey, "MESSAGE" => "SHEET_CONFIG_REQUIRED");
        }
        $token = $this->validAccessToken();
        if ($token === "") {
            $this->writeSyncLog(0, "CRON_" . $jobKey, "FAILED", 0, 0, 1, "Google token required", $spreadsheetId, $sheetName);
            return array("SUCCESS" => 0, "JOB" => $jobKey, "MESSAGE" => "GOOGLE_TOKEN_REQUIRED");
        }

        $range = $this->rangeName($sheetName, $cellRange);
        $url = "https://sheets.googleapis.com/v4/spreadsheets/" . rawurlencode($spreadsheetId) . "/values/" . rawurlencode($range);
        $resp = $this->googleRequest("GET", $url, null, $token);
        if ($resp["SUCCESS"] <= 0) {
            $this->writeSyncLog(0, "CRON_" . $jobKey, "FAILED", 0, 0, 1, $resp["MESSAGE"], $spreadsheetId, $sheetName);
            return array("SUCCESS" => 0, "JOB" => $jobKey, "MESSAGE" => $resp["MESSAGE"]);
        }

        $values = $this->arr($resp["RS"], "values", array());
        $preview = $this->buildImportPreview($exportType, is_array($values) ? $values : array(), $this->fieldMapsFor($exportType), 0);
        if (intval($preview["ERROR_ROWS"]) > 0) {
            $this->writeSyncLog(0, "CRON_" . $jobKey, "FAILED", intval($preview["TOTAL_ROWS"]), 0, intval($preview["ERROR_ROWS"]), "Import preview has errors", $spreadsheetId, $sheetName);
            return array("SUCCESS" => 0, "JOB" => $jobKey, "TOTAL_ROWS" => intval($preview["TOTAL_ROWS"]), "ERROR_ROWS" => intval($preview["ERROR_ROWS"]), "MESSAGE" => "FIX_IMPORT_ERRORS_BEFORE_COMMIT");
        }

        return $this->commitScheduledImportPreview($jobKey, $exportType, $spreadsheetId, $sheetName, $range, $preview);
    }

    private function commitScheduledImportPreview($jobKey, $exportType, $spreadsheetId, $sheetName, $range, $preview) {
        $batchId = $this->createImportBatch($exportType, $spreadsheetId, $sheetName, $range, intval($preview["TOTAL_ROWS"]));
        $created = 0;
        $updated = 0;
        $failed = 0;
        foreach ($preview["ROWS"] as $row) {
            $result = $this->saveImportRowByType($exportType, $this->arr($row, "DATA", array()), intval($this->arr($row, "MATCH_ID", 0)));
            $this->writeImportAudit($batchId, $exportType, $this->arr($row, "SHEET_ROW", 0), $this->arr($result, "ACTION", "FAILED"), $this->recordTableForImportType($exportType), intval($this->arr($result, "ID", 0)), $result["SUCCESS"] > 0 ? "SUCCESS" : "FAILED", $this->arr($result, "BEFORE", array()), $this->arr($result, "AFTER", array()), $this->arr($result, "MESSAGE", ""));
            if ($result["SUCCESS"] > 0) {
                if ($result["ACTION"] === "CREATED") {
                    $created++;
                } else {
                    $updated++;
                }
            } else {
                $failed++;
            }
        }
        $status = $failed > 0 ? "PARTIAL" : "SUCCESS";
        $message = "Scheduled import completed";
        $this->updateImportBatch($batchId, $status, $created, $updated, $failed, $message);
        $syncId = $this->writeSyncLog(0, "CRON_" . $jobKey, $status, intval($preview["TOTAL_ROWS"]), $created + $updated, $failed, $message, $spreadsheetId, $sheetName);
        return array("SUCCESS" => $failed > 0 ? 0 : 1, "JOB" => $jobKey, "BATCH_ID" => $batchId, "SYNC_ID" => $syncId, "TOTAL_ROWS" => intval($preview["TOTAL_ROWS"]), "CREATED" => $created, "UPDATED" => $updated, "FAILED" => $failed, "MESSAGE" => $status);
    }

    private function rowsForExportType($exportType, $arr) {
        if ($exportType === "PAYMENT_LINKS") {
            return $this->paymentLinkRows($arr);
        }
        if ($exportType === "CUSTOMERS") {
            return $this->customerRows($arr);
        }
        if ($exportType === "ITEMS") {
            return $this->itemRows($arr);
        }
        if ($exportType === "STOCK") {
            return $this->stockRows($arr);
        }
        return array();
    }

    private function saveImportRowByType($exportType, $row, $matchId) {
        if ($exportType === "CUSTOMERS") {
            return $this->saveCustomerImportRow($row, $matchId);
        }
        if ($exportType === "ITEMS") {
            return $this->saveItemImportRow($row, $matchId);
        }
        if ($exportType === "STOCK") {
            return $this->saveStockImportRow($row, $matchId);
        }
        return array("SUCCESS" => 0, "ACTION" => "FAILED", "ID" => 0, "MESSAGE" => "UNSUPPORTED_IMPORT_TYPE", "BEFORE" => array(), "AFTER" => array());
    }

    private function recordTableForImportType($exportType) {
        if ($exportType === "CUSTOMERS") {
            return tableName::T_CUSTOMERS;
        }
        if ($exportType === "ITEMS") {
            return tableName::T_INVENTORY_MASTER;
        }
        if ($exportType === "STOCK") {
            return tableName::T_INVENTORY_STOCK_PRICE;
        }
        return "";
    }

    private function defaultSheetNameForType($exportType, $config) {
        if ($exportType === "PAYMENT_LINKS") {
            return $config["PAYMENT_LINKS_SHEET_NAME"];
        }
        if ($exportType === "CUSTOMERS") {
            return $config["CUSTOMERS_SHEET_NAME"];
        }
        if ($exportType === "ITEMS") {
            return $config["ITEMS_SHEET_NAME"];
        }
        if ($exportType === "STOCK") {
            return $config["STOCK_SHEET_NAME"];
        }
        return "";
    }

    private function scheduledJobDataType($jobKey) {
        $jobKey = strtoupper(trim($jobKey));
        if (strpos($jobKey, "EXPORT_") === 0) {
            return substr($jobKey, 7);
        }
        if (strpos($jobKey, "IMPORT_") === 0) {
            return substr($jobKey, 7);
        }
        return "";
    }

    private function readinessRow($title, $subtitle, $status, $message, $url, $count) {
        return array(
            "TITLE" => $title,
            "SUBTITLE" => $subtitle,
            "STATUS" => $status,
            "MESSAGE" => $message,
            "URL" => $url,
            "COUNT" => intval($count)
        );
    }

    private function fetchOne($pdo, $sql, $params = array()) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : array();
    }

    private function fetchRows($pdo, $sql, $params = array()) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    private function exportRetryUrl($type) {
        $type = strtoupper(trim($type));
        if ($type === "PAYMENT_LINKS") {
            return "/api/google_sheets/export_payment_links";
        }
        if ($type === "CUSTOMERS") {
            return "/api/google_sheets/export_customers";
        }
        if ($type === "ITEMS") {
            return "/api/google_sheets/export_items";
        }
        if ($type === "STOCK") {
            return "/api/google_sheets/export_stock";
        }
        return "";
    }

    private function importRetryUrl($type) {
        $type = strtoupper(trim($type));
        if ($type === "CUSTOMERS") {
            return "/api/google_sheets/commit_customers_import";
        }
        if ($type === "ITEMS") {
            return "/api/google_sheets/commit_items_import";
        }
        if ($type === "STOCK") {
            return "/api/google_sheets/commit_stock_import";
        }
        return "";
    }

    private function cellRangeFromRangeName($rangeName) {
        $rangeName = trim($rangeName);
        if ($rangeName === "") {
            return "A1:ZZ1000";
        }
        $pos = strrpos($rangeName, "!");
        if ($pos === false) {
            return $rangeName;
        }
        $cellRange = trim(substr($rangeName, $pos + 1));
        return $cellRange === "" ? "A1:ZZ1000" : $cellRange;
    }

    private function tablesReady() {
        $db = new TableMigrator($this->database);
        return $db->tableExists(tableName::T_INTEGRATION_CONNECTIONS)
                && $db->tableExists(tableName::T_INTEGRATION_SECRETS)
                && $db->tableExists(tableName::T_PAYMENT_LINKS)
                && $db->tableExists(tableName::T_GOOGLE_SHEETS_EXPORTS)
                && $db->tableExists(tableName::T_GOOGLE_SHEETS_SYNC_LOGS)
                && $db->tableExists(tableName::T_GOOGLE_SHEETS_FIELD_MAPS)
                && $db->tableExists(tableName::T_GOOGLE_SHEETS_IMPORT_BATCHES)
                && $db->tableExists(tableName::T_GOOGLE_SHEETS_IMPORT_AUDIT);
    }

    private function getSecret($key) {
        $row = (new DbCompanyLoader($this->database))->select(["SECRET_VALUE"], tableName::T_INTEGRATION_SECRETS)
                ->where(["APP_CODE" => $this->appCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1])
                ->fetchRow();
        return $row ? trim($row["SECRET_VALUE"]) : "";
    }

    private function saveSecret($key, $value) {
        $row = (new DbCompanyLoader($this->database))->select(["ID"], tableName::T_INTEGRATION_SECRETS)
                ->where(["APP_CODE" => $this->appCode, "SECRET_KEY" => $key, "IS_ACTIVE" => 1])
                ->fetchRow();
        $save = new DbCompanySave($this->database);
        if ($row) {
            return $save->set_table(tableName::T_INTEGRATION_SECRETS)->set_columns(["SECRET_VALUE" => $value, "UPDATE_ON" => time()])->update(["ID" => $row["ID"]]);
        }
        return $save->set_table(tableName::T_INTEGRATION_SECRETS)->set_columns([
            "APP_CODE" => $this->appCode,
            "SECRET_KEY" => $key,
            "SECRET_VALUE" => $value,
            "CREATE_ON" => time(),
            "UPDATE_ON" => time(),
            "IS_ACTIVE" => 1
        ])->insert();
    }

    private function rangeName($sheetName, $cell) {
        return "'" . str_replace("'", "''", $sheetName) . "'!" . $cell;
    }

    private function dateText($seconds) {
        $seconds = intval($seconds);
        return $seconds > 0 ? date("Y-m-d", $seconds) : "";
    }

    private function dateTimeText($seconds) {
        $seconds = intval($seconds);
        return $seconds > 0 ? date("Y-m-d H:i:s", $seconds) : "";
    }

    private function arr($arr, $key, $default = null) {
        return is_array($arr) && isset($arr[$key]) ? $arr[$key] : $default;
    }

    private function response($success = 0, $message = "TXN_FAILED", $rs = array()) {
        return ["SUCCESS" => $success, "MASSAGE" => $message, "RS" => $rs];
    }
}
