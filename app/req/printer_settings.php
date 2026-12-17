<?php

/**
 * BharatERP / DulonERP — Printer Settings & Voucher Print Data API
 */
class printer_settings extends Controller {

    const T_PRINTER_CONFIG = 'PRINTER_CONFIG';
    const LEGACY_LOGO_BUCKET = 'iwantsoftwarecom';
    private $database = null;
    private $userId = 1;
    private $companyId = 0;

    private function getTableName() {
        if (defined('tableName::T_PRINTER_CONFIG')) {
            return tableName::T_PRINTER_CONFIG;
        }
        if (defined('tableName::PRINTER_CONFIG')) {
            return tableName::PRINTER_CONFIG;
        }
        return 'PRINTER_CONFIG';
    }

    private function getPayload() {
        $body = file_get_contents('php://input');
        $json = json_decode($body, true);
        if (is_array($json)) {
            return $json;
        }
        return $_POST;
    }

    private function getAuthDb() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $this->userId = Session::getAppUserId();
            $this->companyId = intval(Session::getCompanyId());
            return true;
        }

        if (OpenAuth::authCompany()) {
            $this->database = OpenAuth::getDatabase();
            $this->userId = OpenAuth::getUid();
            $this->companyId = intval(OpenAuth::getId());
            return true;
        }

        return false;
    }

    /**
     * Auto-ensure PRINTER_CONFIG table exists
     */
    private function ensureTable($db) {
        if (!$db) {
            return;
        }
        try {
            $pdo = $db->pdo();
            if (!$pdo || !is_object($pdo)) {
                return;
            }
            $tbl = $this->getTableName();
            $sql = "CREATE TABLE IF NOT EXISTS `{$tbl}` (
              `ID` int(11) NOT NULL AUTO_INCREMENT,
              `COMPANY_ID` int(11) NOT NULL DEFAULT 0,
              `PRINTER_NAME` varchar(150) NOT NULL,
              `PRINTER_CODE` varchar(50) DEFAULT NULL,
              `TARGET_MODULE` varchar(50) NOT NULL DEFAULT 'POS',
              `PRINTER_TYPE` varchar(50) NOT NULL DEFAULT 'RECEIPT_THERMAL',
              `CONNECTION_TYPE` varchar(50) NOT NULL DEFAULT 'WEB_SERIAL',
              `IP_ADDRESS` varchar(50) DEFAULT NULL,
              `PORT` int(11) DEFAULT 9100,
              `PAPER_WIDTH` int(11) NOT NULL DEFAULT 80,
              `AUTO_CUT` int(2) NOT NULL DEFAULT 1,
              `DRAWER_KICK` int(2) NOT NULL DEFAULT 1,
              `PRINT_UPI_QR` int(2) NOT NULL DEFAULT 1,
              `HEADER_LOGO` varchar(255) DEFAULT NULL,
              `COPIES` int(11) NOT NULL DEFAULT 1,
              `IS_DEFAULT` int(2) NOT NULL DEFAULT 0,
              `IS_ACTIVE` int(2) NOT NULL DEFAULT 1,
              `CREATE_ON` bigint(20) NOT NULL DEFAULT 0,
              `CREATE_BY` int(11) NOT NULL DEFAULT 0,
              `UPDATE_ON` bigint(20) NOT NULL DEFAULT 0,
              `UPDATE_BY` int(11) NOT NULL DEFAULT 0,
              PRIMARY KEY (`ID`),
              KEY `IDX_COMPANY_PRINTER` (`COMPANY_ID`, `IS_ACTIVE`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            $pdo->exec($sql);
        } catch (Exception $e) {
            // Ignore if exists
        }
    }

    /**
     * List all printers for company
     */
    public function list_printers() {
        Session::apiHeader();
        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "RS" => []];

        if (!$this->getAuthDb()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        try {
            $db = new DbCompanyLoader($this->database);
            $this->ensureTable($db);

            $rows = $db->select([" * "], $this->getTableName())
                    ->filter("IS_ACTIVE = ?", [1])
                    ->order("IS_DEFAULT", "DESC")
                    ->fetchAll();

            // Format rows for UI display
            $formatted = [];
            foreach (($rows ?: []) as $r) {
                $r['INTERFACE'] = !empty($r['CONNECTION_TYPE']) ? $r['CONNECTION_TYPE'] : 'NETWORK';
                $r['AUTO_CUT'] = (intval($r['AUTO_CUT']) === 1 || $r['AUTO_CUT'] === 'YES') ? 'YES' : 'NO';
                $r['OPEN_DRAWER'] = (intval($r['DRAWER_KICK']) === 1 || $r['DRAWER_KICK'] === 'YES') ? 'YES' : 'NO';
                $formatted[] = $r;
            }

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["RS"] = $formatted;
        } catch (Exception $e) {
            $response["SUCCESS"] = 0;
            $response["MASSAGE"] = $e->getMessage();
            $response["RS"] = [];
        }

        echo json_encode($response);
    }

    /**
     * Save / Update printer
     */
    public function save() {
        Session::apiHeader();
        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$this->getAuthDb()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $payload = $this->getPayload();
        $id = intval(isset($payload['ID']) ? $payload['ID'] : 0);
        $name = trim((string) (isset($payload['PRINTER_NAME']) ? $payload['PRINTER_NAME'] : ''));
        $code = trim((string) (isset($payload['PRINTER_CODE']) ? $payload['PRINTER_CODE'] : ''));
        $target = strtoupper(trim((string) (isset($payload['TARGET_MODULE']) ? $payload['TARGET_MODULE'] : 'POS'))) ?: 'POS';
        $printerType = trim((string) (isset($payload['PRINTER_TYPE']) ? $payload['PRINTER_TYPE'] : 'RECEIPT_THERMAL')) ?: 'RECEIPT_THERMAL';
        $connType = strtoupper(trim((string) (isset($payload['INTERFACE']) ? $payload['INTERFACE'] : (isset($payload['CONNECTION_TYPE']) ? $payload['CONNECTION_TYPE'] : 'NETWORK')))) ?: 'NETWORK';
        $ip = trim((string) (isset($payload['IP_ADDRESS']) ? $payload['IP_ADDRESS'] : ''));
        $portRaw = isset($payload['PORT']) ? $payload['PORT'] : 9100;
        $port = is_numeric($portRaw) ? intval($portRaw) : 0;
        $width = intval(isset($payload['PAPER_WIDTH']) ? $payload['PAPER_WIDTH'] : 80);

        $autoCutRaw = isset($payload['AUTO_CUT']) ? $payload['AUTO_CUT'] : 1;
        $autoCut = ($autoCutRaw === 'YES' || $autoCutRaw === 1 || $autoCutRaw === true || $autoCutRaw === '1') ? 1 : 0;

        // Cash drawer support is retired from the printer setup flow. Keep the
        // legacy column for old databases, but never enable it for new saves.
        $drawerKick = 0;

        $printUpiRaw = isset($payload['PRINT_UPI_QR']) ? $payload['PRINT_UPI_QR'] : 1;
        $printUpi = ($printUpiRaw === 'YES' || $printUpiRaw === 1 || $printUpiRaw === true || $printUpiRaw === '1') ? 1 : 0;

        $isDefault = intval(isset($payload['IS_DEFAULT']) ? $payload['IS_DEFAULT'] : 0) ? 1 : 0;

        if (empty($name)) {
            $response["MASSAGE"] = "PRINTER_NAME_REQUIRED";
            echo json_encode($response);
            return;
        }
        if (strlen($name) > 150) {
            $response["MASSAGE"] = "PRINTER_NAME_TOO_LONG";
            echo json_encode($response);
            return;
        }
        if (strlen($code) > 50) {
            $response["MASSAGE"] = "PRINTER_CODE_TOO_LONG";
            echo json_encode($response);
            return;
        }
        if (!in_array($target, ['POS', 'KITCHEN', 'BAR', 'DELIVERY', 'ALL'], true)) {
            $response["MASSAGE"] = "INVALID_TARGET_MODULE";
            echo json_encode($response);
            return;
        }
        if (!in_array($connType, ['NETWORK', 'USB', 'BLUETOOTH'], true)) {
            $response["MASSAGE"] = "INVALID_CONNECTION_TYPE";
            echo json_encode($response);
            return;
        }
        if (!in_array($width, [58, 80], true)) {
            $response["MASSAGE"] = "INVALID_PAPER_WIDTH";
            echo json_encode($response);
            return;
        }
        if ($connType === 'NETWORK') {
            if ($ip === '') {
                $response["MASSAGE"] = "NETWORK_HOST_REQUIRED";
                echo json_encode($response);
                return;
            }
            $validIp = filter_var($ip, FILTER_VALIDATE_IP) !== false;
            $validHost = (bool) preg_match('/^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/i', $ip);
            if (!$validIp && !$validHost) {
                $response["MASSAGE"] = "INVALID_NETWORK_HOST";
                echo json_encode($response);
                return;
            }
            if ($port < 1 || $port > 65535) {
                $response["MASSAGE"] = "INVALID_PORT";
                echo json_encode($response);
                return;
            }
        } else {
            // Direct USB/Bluetooth printers do not use a network endpoint.
            $ip = '';
            $port = 9100;
        }

        try {
            $db = new DbCompanyLoader($this->database);
            $this->ensureTable($db);
            $pdo = $db->pdo();
            $tbl = $this->getTableName();
            $companyId = intval(Session::getCompanyId() ?: 0);

            $duplicateStmt = $pdo->prepare("SELECT ID FROM `{$tbl}`
                WHERE COMPANY_ID = ? AND IS_ACTIVE = 1
                AND LOWER(PRINTER_NAME) = LOWER(?) AND TARGET_MODULE = ? AND ID <> ?
                LIMIT 1");
            $duplicateStmt->execute([$companyId, $name, $target, $id]);
            if ($duplicateStmt->fetchColumn()) {
                $response["MASSAGE"] = "PRINTER_ALREADY_EXISTS";
                echo json_encode($response);
                return;
            }

            if ($isDefault) {
                $stmt = $pdo->prepare("UPDATE `{$tbl}` SET IS_DEFAULT = 0 WHERE COMPANY_ID = ? AND IS_ACTIVE = 1");
                $stmt->execute([$companyId]);
            }

            $now = time();
            if ($id > 0) {
                $existingStmt = $pdo->prepare("SELECT ID FROM `{$tbl}` WHERE ID = ? AND COMPANY_ID = ? AND IS_ACTIVE = 1 LIMIT 1");
                $existingStmt->execute([$id, $companyId]);
                if (!$existingStmt->fetchColumn()) {
                    $response["MASSAGE"] = "INVALID_ID";
                    echo json_encode($response);
                    return;
                }
                $stmt = $pdo->prepare("UPDATE `{$tbl}` SET 
                    PRINTER_NAME = ?, PRINTER_CODE = ?, TARGET_MODULE = ?, PRINTER_TYPE = ?, 
                    CONNECTION_TYPE = ?, IP_ADDRESS = ?, PORT = ?, PAPER_WIDTH = ?, 
                    AUTO_CUT = ?, DRAWER_KICK = ?, PRINT_UPI_QR = ?, IS_DEFAULT = ?, 
                    UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND COMPANY_ID = ?");
                $stmt->execute([
                    $name, $code, $target, $printerType,
                    $connType, $ip, $port, $width,
                    $autoCut, $drawerKick, $printUpi, $isDefault,
                    $now, $this->userId, $id, $companyId
                ]);
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "UPDATED_SUCCESSFULLY";
            } else {
                $stmt = $pdo->prepare("INSERT INTO `{$tbl}` (
                    COMPANY_ID, PRINTER_NAME, PRINTER_CODE, TARGET_MODULE, PRINTER_TYPE, 
                    CONNECTION_TYPE, IP_ADDRESS, PORT, PAPER_WIDTH, AUTO_CUT, 
                    DRAWER_KICK, PRINT_UPI_QR, IS_DEFAULT, IS_ACTIVE, CREATE_ON, CREATE_BY, 
                    UPDATE_ON, UPDATE_BY
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)");
                $stmt->execute([
                    $companyId, $name, $code, $target, $printerType,
                    $connType, $ip, $port, $width, $autoCut,
                    $drawerKick, $printUpi, $isDefault, $now, $this->userId,
                    $now, $this->userId
                ]);
                $newId = $pdo->lastInsertId();
                $response["SUCCESS"] = $newId;
                $response["MASSAGE"] = "CREATED_SUCCESSFULLY";
            }
        } catch (Exception $e) {
            $response["SUCCESS"] = 0;
            $response["MASSAGE"] = $e->getMessage();
        }

        echo json_encode($response);
    }

    /**
     * Delete printer (soft delete)
     */
    public function delete() {
        Session::apiHeader();
        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED"];

        if (!$this->getAuthDb()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $payload = $this->getPayload();
        $id = intval(isset($payload['ID']) ? $payload['ID'] : 0);
        if ($id <= 0) {
            $response["MASSAGE"] = "INVALID_ID";
            echo json_encode($response);
            return;
        }

        try {
            $db = new DbCompanyLoader($this->database);
            $pdo = $db->pdo();
            $tbl = $this->getTableName();
            $companyId = intval(Session::getCompanyId() ?: 0);
            $stmt = $pdo->prepare("UPDATE `{$tbl}` SET IS_ACTIVE = 0, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND COMPANY_ID = ?");
            $stmt->execute([time(), $this->userId, $id, $companyId]);

            if ($stmt->rowCount() > 0) {
                $response["SUCCESS"] = 1;
                $response["MASSAGE"] = "DELETED_SUCCESSFULLY";
            } else {
                $response["MASSAGE"] = "INVALID_ID";
            }
        } catch (Exception $e) {
            $response["SUCCESS"] = 0;
            $response["MASSAGE"] = $e->getMessage();
        }

        echo json_encode($response);
    }

    private function order_token_no($order) {
        $ref = isset($order["ORDER_REFF"]) ? strtoupper(trim($order["ORDER_REFF"])) : "";
        if ($ref !== "") {
            $ref = preg_replace('/[^A-Z0-9\-]/', '', $ref);
            if ($ref !== "") {
                return substr($ref, -8);
            }
        }
        $vchNo = isset($order["VCH_NO"]) ? strtoupper(trim($order["VCH_NO"])) : "";
        $digits = preg_replace('/\D+/', '', $vchNo);
        if ($digits !== "") {
            return substr($digits, -4);
        }
        return str_pad(strval(intval(isset($order["ID"]) ? $order["ID"] : 0)), 4, "0", STR_PAD_LEFT);
    }

    /**
     * Serve the tenant's uploaded logo on the application origin for canvas printing.
     */
    public function company_logo() {
        if (!$this->getAuthDb()) {
            http_response_code(401);
            return;
        }

        try {
            $db = new DbCompanyLoader($this->database);
            $logo = system_settings::getCompanyLogo($db);
            $requestedLogo = filter_input(INPUT_GET, "source");
            $key = $logo === $requestedLogo ? $this->companyLogoStorageKey($logo) : "";
            if ($key === "") {
                http_response_code(404);
                return;
            }

            $maxBytes = 4 * 1024 * 1024;
            // Legacy logos were uploaded as public objects. New local logos load directly.
            $url = 'https://' . self::LEGACY_LOGO_BUCKET . '.s3.ap-south-1.amazonaws.com/' . $key;
            $context = stream_context_create(['http' => [
                'header' => "Range: bytes=0-" . $maxBytes . "\r\n",
                'timeout' => 2,
                'follow_location' => 0,
            ]]);
            $image = @file_get_contents($url, false, $context, 0, $maxBytes + 1);
            $info = $image && strlen($image) <= $maxBytes ? @getimagesizefromstring($image) : false;
            if (!$info || !in_array($info["mime"], ["image/png", "image/jpeg", "image/gif", "image/webp", "image/bmp"], true)) {
                http_response_code(404);
                return;
            }

            header("Content-Type: " . $info["mime"]);
            header("X-Content-Type-Options: nosniff");
            header("Cache-Control: private, no-store");
            echo $image;
        } catch (Exception $e) {
            http_response_code(404);
        }
    }

    private function companyLogoStorageKey($logo) {
        $url = parse_url($logo);
        if (!isset($url["scheme"], $url["host"], $url["path"]) || strtolower($url["scheme"]) !== "https" || $this->companyId <= 0) {
            return "";
        }
        $host = strtolower($url["host"]);
        $bucket = preg_quote(self::LEGACY_LOGO_BUCKET, '/');
        $key = ltrim($url["path"], '/');
        if (preg_match('/^s3(?:[.-][a-z0-9-]+)?\.amazonaws\.com$/D', $host)) {
            $prefix = self::LEGACY_LOGO_BUCKET . "/";
            if (strpos($key, $prefix) !== 0) {
                return "";
            }
            $key = substr($key, strlen($prefix));
        } elseif (!preg_match('/^' . $bucket . '\.s3(?:[.-][a-z0-9-]+)?\.amazonaws\.com$/D', $host)) {
            return "";
        }
        return preg_match('/^bharaterp\/images\/' . $this->companyId . '\/company_logo\/COMPANY_LOGO_[0-9]+\.[a-z0-9]+$/D', $key) ? $key : "";
    }

    /**
     * Get complete structured voucher data for ESC/POS printing (Retail & RMS)
     */
    public function get_voucher_print_data() {
        Session::apiHeader();
        $response = ["SUCCESS" => 0, "MASSAGE" => "TXN_FAILED", "data" => null];

        if (!$this->getAuthDb()) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $payload = $this->getPayload();
        $uuid = trim((string) (isset($_GET['UUID']) ? $_GET['UUID'] : (isset($payload['UUID']) ? $payload['UUID'] : '')));
        $id = intval(isset($_GET['ID']) ? $_GET['ID'] : (isset($payload['ID']) ? $payload['ID'] : 0));
        $docType = strtoupper(trim((string) (isset($_GET['DOC_TYPE']) ? $_GET['DOC_TYPE'] : (isset($payload['DOC_TYPE']) ? $payload['DOC_TYPE'] : ''))));

        if (empty($uuid) && $id <= 0) {
            $response["MASSAGE"] = "IDENTIFIER_REQUIRED";
            echo json_encode($response);
            return;
        }

        try {
            $db = new DbCompanyLoader($this->database);
            $master = null;
            $items = [];
            $table = [];
            $waiter = [];
            $guestCount = 0;

            // Fetch company details
            $company = $db->select([" * "], tableName::T_COMPANY)->fetchRow() ?: [];
            $company["COMPANY_LOGO"] = system_settings::getCompanyLogo($db);
            $company["UPI_ID"] = (class_exists("invoice_settings") && defined("invoice_settings::UPI_ID")) ? invoice_settings::getSetting(invoice_settings::UPI_ID) : (isset($company["UPI_ID"]) ? $company["UPI_ID"] : "");

            // KOT or Order Token
            if ($docType === 'KOT' || $docType === 'TOKEN' || $docType === 'ORDER') {
                $orderQuery = $db->select([" * "], tableName::INV_VOUCHER_MASTER_ORDER);
                if (!empty($uuid)) {
                    $master = $orderQuery->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();
                } else {
                    $master = $orderQuery->filter("ID = ? AND IS_ACTIVE = ?", [$id, 1])->fetchRow();
                }

                if ($master) {
                    $items = $db->select([" * "], tableName::INV_VOUCHER_ITEM_ORDER)
                            ->where(["MASTER_ID" => intval($master["ID"]), "IS_ACTIVE" => 1])
                            ->fetchAll() ?: [];

                    if (intval(isset($master["TABLE_ID"]) ? $master["TABLE_ID"] : 0) > 0) {
                        $table = $db->select([" * "], "TABLES")->where(["ID" => intval($master["TABLE_ID"])])->fetchRow() ?: [];
                    }
                    if (intval(isset($master["WAITER_ID"]) ? $master["WAITER_ID"] : 0) > 0) {
                        $waiter = $db->select([" * "], "USERS")->where(["ID" => intval($master["WAITER_ID"])])->fetchRow() ?: [];
                    }

                    $master["TOKEN_NO"] = $this->order_token_no($master);
                    $guestCount = intval(isset($master["GUEST_COUNT"]) ? $master["GUEST_COUNT"] : 0);

                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["data"] = [
                        "docType" => $docType,
                        "master" => $master,
                        "items" => $items,
                        "table" => $table,
                        "waiter" => $waiter,
                        "guestCount" => $guestCount,
                        "company" => $company
                    ];
                    echo json_encode($response);
                    return;
                }
            }

            // Sale Voucher / RMS Bill
            $masterQuery = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER);
            if (!empty($uuid)) {
                $master = $masterQuery->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();
            } else if ($id > 0) {
                $master = $masterQuery->filter("ID = ? AND IS_ACTIVE = ?", [$id, 1])->fetchRow();
            }

            // Fallback: If not found in T_INV_VOUCHER_MASTER, try INV_VOUCHER_MASTER_ORDER
            if (!$master && empty($docType)) {
                $orderQuery = $db->select([" * "], tableName::INV_VOUCHER_MASTER_ORDER);
                if (!empty($uuid)) {
                    $master = $orderQuery->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();
                } else {
                    $master = $orderQuery->filter("ID = ? AND IS_ACTIVE = ?", [$id, 1])->fetchRow();
                }
                if ($master) {
                    $docType = 'KOT';
                    $items = $db->select([" * "], tableName::INV_VOUCHER_ITEM_ORDER)
                            ->where(["MASTER_ID" => intval($master["ID"]), "IS_ACTIVE" => 1])
                            ->fetchAll() ?: [];
                    if (intval(isset($master["TABLE_ID"]) ? $master["TABLE_ID"] : 0) > 0) {
                        $table = $db->select([" * "], "TABLES")->where(["ID" => intval($master["TABLE_ID"])])->fetchRow() ?: [];
                    }
                    if (intval(isset($master["WAITER_ID"]) ? $master["WAITER_ID"] : 0) > 0) {
                        $waiter = $db->select([" * "], "USERS")->where(["ID" => intval($master["WAITER_ID"])])->fetchRow() ?: [];
                    }
                    $master["TOKEN_NO"] = $this->order_token_no($master);
                    $response["SUCCESS"] = 1;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["data"] = [
                        "docType" => "KOT",
                        "master" => $master,
                        "items" => $items,
                        "table" => $table,
                        "waiter" => $waiter,
                        "company" => $company
                    ];
                    echo json_encode($response);
                    return;
                }
            }

            if (!$master) {
                $response["MASSAGE"] = "VOUCHER_NOT_FOUND";
                echo json_encode($response);
                return;
            }

            // Fetch items from V_INV_VOUCHER_ITEM
            $items = $db->select([" * "], tableName::V_INV_VOUCHER_ITEM)
                    ->filter("MASTER_ID = ? AND IS_ACTIVE = ?", [$master["ID"], 1])
                    ->fetchAll() ?: [];

            // Check for table & waiter in RMS POS Bill
            if (intval(isset($master["TABLE_ID"]) ? $master["TABLE_ID"] : 0) > 0) {
                $table = $db->select([" * "], "TABLES")->where(["ID" => intval($master["TABLE_ID"])])->fetchRow() ?: [];
            }
            if (intval(isset($master["WAITER_ID"]) ? $master["WAITER_ID"] : 0) > 0) {
                $waiter = $db->select([" * "], "USERS")->where(["ID" => intval($master["WAITER_ID"])])->fetchRow() ?: [];
            }

            $covers = $db->select(["IFNULL(SUM(GUEST_COUNT), 0) AS GUEST_COUNT"], "INV_VOUCHER_MASTER_ORDER")
                    ->where(["CONVERT_ID" => intval($master["ID"]), "IS_ACTIVE" => 1])
                    ->fetchRow();
            $guestCount = $covers ? intval($covers["GUEST_COUNT"]) : intval(isset($master["GUEST_COUNT"]) ? $master["GUEST_COUNT"] : 0);

            $response["SUCCESS"] = 1;
            $response["MASSAGE"] = "TXN_SUCCESS";
            $response["data"] = [
                "docType" => ($docType ?: (intval(isset($master["TABLE_ID"]) ? $master["TABLE_ID"] : 0) > 0 ? "BILL" : "SALE")),
                "master" => $master,
                "company" => $company,
                "items" => $items,
                "table" => $table,
                "waiter" => $waiter,
                "guestCount" => $guestCount
            ];
        } catch (Exception $e) {
            $response["SUCCESS"] = 0;
            $response["MASSAGE"] = $e->getMessage();
        }

        echo json_encode($response);
    }
}
