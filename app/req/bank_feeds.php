<?php

class bank_feeds extends Controller {

    private $database = null;
    private $userId = 1;
    private $appCode = "BANK_FEEDS";

    public function dashboard() {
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
        $summary = $this->dashboardSummary($pdo);
        $accounts = $this->dashboardAccounts($pdo);
        $imports = $this->dashboardImports($pdo);
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "SUMMARY" => $summary,
            "ACCOUNTS" => $accounts,
            "IMPORTS" => $imports
        )));
    }

    public function accounts() {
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
        $stmt = $pdo->prepare("
            SELECT a.*, lm.LEDGER_NAME
            FROM " . tableName::T_BANK_FEED_ACCOUNTS . " a
            LEFT JOIN " . tableName::T_LEDGER_MASTER . " lm ON lm.ID = a.LEDGER_ID
            WHERE a.IS_ACTIVE = 1
            ORDER BY a.ID DESC
            LIMIT 500
        ");
        $stmt->execute(array());
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function ledgers() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode($this->response(-1, "UNAUTHORIZED"));
            return;
        }
        $this->database = $auth->getDatabase();
        $arr = filter_input_array(INPUT_POST);
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $search = trim($this->arr($arr, "SEARCH", ""));
        $bankOnly = intval($this->arr($arr, "BANK_ONLY", 0));
        $where = array("IS_ACTIVE = ?");
        $params = array(1);
        if ($search !== "") {
            $where[] = "(LEDGER_NAME LIKE ? OR CHILD_GROUP_NAME LIKE ?)";
            $params[] = "%" . $search . "%";
            $params[] = "%" . $search . "%";
        }
        if ($bankOnly > 0) {
            $where[] = "(NATURE = ? OR CHILD_GROUP_NAME LIKE ? OR LEDGER_NAME LIKE ?)";
            $params[] = "ASSET";
            $params[] = "%Bank%";
            $params[] = "%Bank%";
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT ID, LEDGER_NAME, CHILD_GROUP_NAME AS GROUP_NAME, NATURE FROM " . tableName::V_LEDGER_LIST . " WHERE " . implode(" AND ", $where) . " ORDER BY LEDGER_NAME ASC LIMIT 500");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function save_account() {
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
        $bankName = trim($this->arr($arr, "BANK_NAME", ""));
        $accountName = trim($this->arr($arr, "ACCOUNT_NAME", ""));
        if ($bankName === "" || $accountName === "") {
            echo json_encode($this->response(0, "BANK_ACCOUNT_REQUIRED"));
            return;
        }
        $data = array(
            "APP_CODE" => $this->appCode,
            "BANK_NAME" => $bankName,
            "ACCOUNT_NAME" => $accountName,
            "ACCOUNT_NUMBER" => trim($this->arr($arr, "ACCOUNT_NUMBER", "")),
            "IFSC_CODE" => trim($this->arr($arr, "IFSC_CODE", "")),
            "LEDGER_ID" => intval($this->arr($arr, "LEDGER_ID", 0)),
            "IMPORT_FORMAT" => trim($this->arr($arr, "IMPORT_FORMAT", "GENERIC_CSV")),
            "DATE_FORMAT" => trim($this->arr($arr, "DATE_FORMAT", "d-m-Y")),
            "COL_DATE" => trim($this->arr($arr, "COL_DATE", "")),
            "COL_DESCRIPTION" => trim($this->arr($arr, "COL_DESCRIPTION", "")),
            "COL_REFERENCE" => trim($this->arr($arr, "COL_REFERENCE", "")),
            "COL_CHEQUE" => trim($this->arr($arr, "COL_CHEQUE", "")),
            "COL_DEBIT" => trim($this->arr($arr, "COL_DEBIT", "")),
            "COL_CREDIT" => trim($this->arr($arr, "COL_CREDIT", "")),
            "COL_AMOUNT" => trim($this->arr($arr, "COL_AMOUNT", "")),
            "COL_TYPE" => trim($this->arr($arr, "COL_TYPE", "")),
            "COL_BALANCE" => trim($this->arr($arr, "COL_BALANCE", "")),
            "OPENING_BALANCE" => floatval($this->arr($arr, "OPENING_BALANCE", 0)),
            "STATUS" => strtoupper(trim($this->arr($arr, "STATUS", "ACTIVE"))),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );
        $id = intval($this->arr($arr, "ID", 0));
        $save = new DbCompanySave($this->database);
        if ($id > 0) {
            $save->set_table(tableName::T_BANK_FEED_ACCOUNTS)->set_columns($data)->update(array("ID" => $id));
            $this->upsertConnection("INSTALLED", "CSV");
            echo json_encode($this->response($id, "TXN_UPDATED", array("ID" => $id)));
            return;
        }
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = $this->userId;
        $id = $save->set_table(tableName::T_BANK_FEED_ACCOUNTS)->set_columns($data)->insert();
        $this->upsertConnection("INSTALLED", "CSV");
        echo json_encode($this->response($id > 0 ? 1 : 0, $id > 0 ? "TXN_SUCCESS" : "TXN_FAILED", array("ID" => $id)));
    }

    public function imports() {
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
        $stmt = $pdo->prepare("
            SELECT
                i.*,
                a.BANK_NAME,
                a.ACCOUNT_NAME,
                (SELECT COUNT(*) FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t WHERE t.IMPORT_ID = i.ID AND t.IS_ACTIVE = 1) AS ACTIVE_TXN_ROWS,
                (SELECT COUNT(*) FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t WHERE t.IMPORT_ID = i.ID AND t.IS_ACTIVE = 1 AND (t.MATCH_STATUS IN ('MATCHED', 'SUGGESTED') OR t.MATCHED_VOUCHER_ID > 0)) AS MATCHED_TXN_ROWS,
                (SELECT COUNT(*) FROM " . tableName::T_BANK_FEED_DUPLICATES . " d WHERE d.IMPORT_ID = i.ID AND d.IS_ACTIVE = 1) AS DUPLICATE_REVIEW_ROWS
            FROM " . tableName::T_BANK_FEED_IMPORTS . " i
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = i.ACCOUNT_ID
            WHERE i.IS_ACTIVE = 1
            ORDER BY i.ID DESC
            LIMIT 500
        ");
        $stmt->execute(array());
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function locks() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $accountId = intval($this->arr($arr, "ACCOUNT_ID", 0));
        $where = array("l.IS_ACTIVE = ?");
        $params = array(1);
        if ($accountId > 0) {
            $where[] = "l.ACCOUNT_ID = ?";
            $params[] = $accountId;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT l.*, a.BANK_NAME, a.ACCOUNT_NAME
            FROM " . tableName::T_BANK_FEED_LOCKS . " l
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = l.ACCOUNT_ID
            WHERE " . implode(" AND ", $where) . "
            ORDER BY l.END_DATE DESC, l.ID DESC
            LIMIT 500
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function audit_logs() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $syncTypes = array(
            "IMPORT_BANK_CSV",
            "ROLLBACK_BANK_CSV",
            "CREATE_BANK_VOUCHER",
            "LOCK_BANK_RECONCILIATION",
            "UNLOCK_BANK_RECONCILIATION"
        );
        $where = array("APP_CODE = ?");
        $params = array($this->appCode);
        $type = strtoupper(trim($this->arr($arr, "SYNC_TYPE", "")));
        $status = strtoupper(trim($this->arr($arr, "STATUS", "")));
        $startDate = trim($this->arr($arr, "START_DATE", ""));
        $endDate = trim($this->arr($arr, "END_DATE", ""));
        if ($type !== "" && in_array($type, $syncTypes, true)) {
            $where[] = "SYNC_TYPE = ?";
            $params[] = $type;
        } else {
            $where[] = "SYNC_TYPE IN (" . implode(",", array_fill(0, count($syncTypes), "?")) . ")";
            $params = array_merge($params, $syncTypes);
        }
        if ($status !== "") {
            $where[] = "STATUS = ?";
            $params[] = $status;
        }
        if ($startDate !== "") {
            $where[] = "STARTED_ON >= ?";
            $params[] = Dates::get_first_millis($startDate);
        }
        if ($endDate !== "") {
            $where[] = "STARTED_ON <= ?";
            $params[] = Dates::get_last_millis($endDate);
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT ID, APP_CODE, SYNC_TYPE, STATUS, TOTAL_ROWS, SUCCESS_ROWS, FAILED_ROWS, REFERENCE_TYPE, REFERENCE_ID, MESSAGE, STARTED_ON, FINISHED_ON, CREATE_BY
            FROM " . tableName::T_INTEGRATION_SYNC_LOGS . "
            WHERE " . implode(" AND ", $where) . "
            ORDER BY ID DESC
            LIMIT 1000
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function audit_detail() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $id = intval($this->arr($arr, "ID", 0));
        if ($id <= 0) {
            echo json_encode($this->response(0, "AUDIT_ID_REQUIRED"));
            return;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_INTEGRATION_SYNC_LOGS . " WHERE ID = ? AND APP_CODE = ? LIMIT 1");
        $stmt->execute(array($id, $this->appCode));
        $log = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$log) {
            echo json_encode($this->response(0, "AUDIT_NOT_FOUND"));
            return;
        }
        $detail = array("LOG" => $log, "REFERENCE" => array(), "ROWS" => array(), "DUPLICATES" => array());
        $type = $this->arr($log, "REFERENCE_TYPE", "");
        $refId = intval($this->arr($log, "REFERENCE_ID", 0));
        if ($type === "BANK_IMPORT" && $refId > 0) {
            $detail = $this->auditImportDetail($pdo, $detail, $refId);
        } elseif ($type === "BANK_TRANSACTION" && $refId > 0) {
            $detail = $this->auditTransactionDetail($pdo, $detail, $refId);
        } elseif ($type === "BANK_LOCK" && $refId > 0) {
            $detail = $this->auditLockDetail($pdo, $detail, $refId);
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", $detail));
    }

    public function export_package() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $pdo = new TableMigrator($this->database);
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "GENERATED_ON" => time(),
            "FILTERS" => array(
                "ACCOUNT_ID" => intval($this->arr($arr, "ACCOUNT_ID", 0)),
                "MATCH_STATUS" => strtoupper(trim($this->arr($arr, "MATCH_STATUS", ""))),
                "START_DATE" => trim($this->arr($arr, "START_DATE", "")),
                "END_DATE" => trim($this->arr($arr, "END_DATE", ""))
            ),
            "RECONCILIATION" => $this->exportReconciliationRows($pdo, $arr),
            "IMPORTS" => $this->exportImportRows($pdo, $arr),
            "DUPLICATES" => $this->exportDuplicateRows($pdo, $arr),
            "AUDIT" => $this->exportAuditRows($pdo, $arr),
            "LOCKS" => $this->exportLockRows($pdo, $arr)
        )));
    }

    public function create_lock() {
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
        $accountId = intval($this->arr($arr, "ACCOUNT_ID", 0));
        $startDateText = trim($this->arr($arr, "START_DATE", ""));
        $endDateText = trim($this->arr($arr, "END_DATE", ""));
        if ($accountId <= 0 || $startDateText === "" || $endDateText === "") {
            echo json_encode($this->response(0, "ACCOUNT_AND_DATE_RANGE_REQUIRED"));
            return;
        }
        $startDate = Dates::get_first_millis($startDateText);
        $endDate = Dates::get_last_millis($endDateText);
        if ($startDate <= 0 || $endDate <= 0 || $startDate > $endDate) {
            echo json_encode($this->response(0, "INVALID_DATE_RANGE"));
            return;
        }
        $existing = $this->activeLockForRange($accountId, $startDate, $endDate);
        if ($existing) {
            echo json_encode($this->response(0, "PERIOD_ALREADY_LOCKED", $existing));
            return;
        }
        $summary = $this->lockPeriodSummary($accountId, $startDate, $endDate);
        if (intval($this->arr($summary, "UNMATCHED_ROWS", 0)) > 0 || intval($this->arr($summary, "SUGGESTED_ROWS", 0)) > 0) {
            echo json_encode($this->response(0, "PERIOD_HAS_PENDING_ROWS", $summary));
            return;
        }
        $id = (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_LOCKS)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "ACCOUNT_ID" => $accountId,
            "START_DATE" => $startDate,
            "END_DATE" => $endDate,
            "CLOSING_BALANCE" => floatval($this->arr($arr, "CLOSING_BALANCE", $this->arr($summary, "CLOSING_BALANCE", 0))),
            "LOCK_STATUS" => "LOCKED",
            "NOTES" => trim($this->arr($arr, "NOTES", "")),
            "LOCKED_ON" => time(),
            "LOCKED_BY" => $this->userId,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ))->insert();
        $this->writeSyncLog("LOCK_BANK_RECONCILIATION", "SUCCESS", intval($this->arr($summary, "TOTAL_TXNS", 0)), intval($this->arr($summary, "MATCHED_ROWS", 0)), 0, "Bank reconciliation period locked", "BANK_LOCK", $id);
        echo json_encode($this->response($id > 0 ? 1 : 0, $id > 0 ? "LOCK_CREATED" : "LOCK_CREATE_FAILED", array("ID" => $id, "SUMMARY" => $summary)));
    }

    public function unlock_lock() {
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
        $notes = trim($this->arr($arr, "UNLOCK_NOTES", ""));
        if ($id <= 0) {
            echo json_encode($this->response(0, "LOCK_ID_REQUIRED"));
            return;
        }
        if ($notes === "") {
            echo json_encode($this->response(0, "UNLOCK_NOTES_REQUIRED"));
            return;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_BANK_FEED_LOCKS . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array($id));
        $lock = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$lock) {
            echo json_encode($this->response(0, "LOCK_NOT_FOUND"));
            return;
        }
        if ($this->arr($lock, "LOCK_STATUS", "") !== "LOCKED") {
            echo json_encode($this->response(0, "LOCK_ALREADY_UNLOCKED", $lock));
            return;
        }
        (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_LOCKS)->set_columns(array(
            "LOCK_STATUS" => "UNLOCKED",
            "UNLOCKED_ON" => time(),
            "UNLOCKED_BY" => $this->userId,
            "UNLOCK_NOTES" => $notes,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => $id, "IS_ACTIVE" => 1));
        $this->writeSyncLog("UNLOCK_BANK_RECONCILIATION", "SUCCESS", 1, 1, 0, "Bank reconciliation period unlocked", "BANK_LOCK", $id);
        echo json_encode($this->response(1, "LOCK_UNLOCKED", array("ID" => $id)));
    }

    public function rollback_import() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $id = intval($this->arr($arr, "ID", 0));
        $force = intval($this->arr($arr, "FORCE", 0));
        if ($id <= 0) {
            echo json_encode($this->response(0, "IMPORT_ID_REQUIRED"));
            return;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_BANK_FEED_IMPORTS . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array($id));
        $import = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$import) {
            echo json_encode($this->response(0, "IMPORT_NOT_FOUND"));
            return;
        }
        if ($this->arr($import, "IMPORT_STATUS", "") === "ROLLED_BACK") {
            echo json_encode($this->response(1, "ALREADY_ROLLED_BACK", array("ID" => $id, "ROLLED_BACK_ROWS" => 0)));
            return;
        }
        $lockedRows = $this->lockedRowsForImport($id);
        if ($lockedRows > 0) {
            echo json_encode($this->response(0, "IMPORT_HAS_LOCKED_ROWS", array("ID" => $id, "LOCKED_ROWS" => $lockedRows)));
            return;
        }
        $countStmt = $pdo->prepare("
            SELECT
                COUNT(*) AS ACTIVE_ROWS,
                SUM(CASE WHEN MATCH_STATUS IN ('MATCHED', 'SUGGESTED') OR MATCHED_VOUCHER_ID > 0 THEN 1 ELSE 0 END) AS MATCHED_ROWS
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . "
            WHERE IMPORT_ID = ? AND IS_ACTIVE = 1
        ");
        $countStmt->execute(array($id));
        $counts = $countStmt->fetch(PDO::FETCH_ASSOC);
        $activeRows = intval($this->arr($counts, "ACTIVE_ROWS", 0));
        $matchedRows = intval($this->arr($counts, "MATCHED_ROWS", 0));
        if ($matchedRows > 0 && $force <= 0) {
            echo json_encode($this->response(0, "IMPORT_HAS_MATCHED_ROWS", array(
                "ID" => $id,
                "ACTIVE_ROWS" => $activeRows,
                "MATCHED_ROWS" => $matchedRows
            )));
            return;
        }

        $updateRows = $pdo->prepare("UPDATE " . tableName::T_BANK_FEED_TRANSACTIONS . " SET IS_ACTIVE = 0, UPDATE_ON = ?, UPDATE_BY = ? WHERE IMPORT_ID = ? AND IS_ACTIVE = 1");
        $updateRows->execute(array(time(), $this->userId, $id));
        $rolledBackRows = $updateRows->rowCount();
        $errorLog = trim($this->arr($import, "ERROR_LOG", ""));
        $rollbackNote = "Rolled back on " . date("Y-m-d H:i:s") . " by user #" . $this->userId . ". Rows removed: " . $rolledBackRows;
        if ($matchedRows > 0) {
            $rollbackNote .= ". Matched/suggested rows included: " . $matchedRows;
        }
        $errorLog = trim($errorLog === "" ? $rollbackNote : $errorLog . "\n" . $rollbackNote);
        (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_IMPORTS)->set_columns(array(
            "IMPORT_STATUS" => "ROLLED_BACK",
            "ERROR_LOG" => $errorLog,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => $id, "IS_ACTIVE" => 1));
        $this->writeSyncLog("ROLLBACK_BANK_CSV", "SUCCESS", $activeRows, $rolledBackRows, 0, "Bank CSV import rolled back", "BANK_IMPORT", $id);
        echo json_encode($this->response(1, "IMPORT_ROLLED_BACK", array(
            "ID" => $id,
            "ACTIVE_ROWS" => $activeRows,
            "MATCHED_ROWS" => $matchedRows,
            "ROLLED_BACK_ROWS" => $rolledBackRows
        )));
    }

    public function duplicate_rows() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $importId = intval($this->arr($arr, "IMPORT_ID", 0));
        if ($importId <= 0) {
            echo json_encode($this->response(0, "IMPORT_ID_REQUIRED"));
            return;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT
                d.*,
                t.TXN_DATE AS EXISTING_TXN_DATE,
                t.DESCRIPTION AS EXISTING_DESCRIPTION,
                t.REFERENCE_NO AS EXISTING_REFERENCE_NO
            FROM " . tableName::T_BANK_FEED_DUPLICATES . " d
            LEFT JOIN " . tableName::T_BANK_FEED_TRANSACTIONS . " t ON t.ID = d.EXISTING_TXN_ID
            WHERE d.IMPORT_ID = ? AND d.IS_ACTIVE = 1
            ORDER BY d.ROW_NO ASC, d.ID ASC
            LIMIT 1000
        ");
        $stmt->execute(array($importId));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function preview_csv_headers() {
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
        if (!isset($_FILES["CSV_FILE"]) || !is_uploaded_file($_FILES["CSV_FILE"]["tmp_name"])) {
            echo json_encode($this->response(0, "CSV_FILE_REQUIRED"));
            return;
        }
        $handle = fopen($_FILES["CSV_FILE"]["tmp_name"], "r");
        if (!$handle) {
            echo json_encode($this->response(0, "CSV_READ_FAILED"));
            return;
        }
        $header = fgetcsv($handle);
        $sampleRows = array();
        while (($row = fgetcsv($handle)) !== false && count($sampleRows) < 3) {
            if (!$this->blankRow($row)) {
                $sampleRows[] = $row;
            }
        }
        fclose($handle);
        if (!is_array($header)) {
            echo json_encode($this->response(0, "CSV_HEADER_REQUIRED"));
            return;
        }
        $headers = $this->cleanHeaders($header);
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "HEADERS" => $headers,
            "AUTO_MAP" => $this->autoDetectCsvMap($headers),
            "SAMPLE_ROWS" => $sampleRows
        )));
    }

    public function import_csv() {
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
        $accountId = intval(isset($_POST["ACCOUNT_ID"]) ? $_POST["ACCOUNT_ID"] : 0);
        $account = $this->accountById($accountId);
        if (!$account) {
            echo json_encode($this->response(0, "BANK_ACCOUNT_REQUIRED"));
            return;
        }
        if (!isset($_FILES["CSV_FILE"]) || !is_uploaded_file($_FILES["CSV_FILE"]["tmp_name"])) {
            echo json_encode($this->response(0, "CSV_FILE_REQUIRED"));
            return;
        }
        $handle = fopen($_FILES["CSV_FILE"]["tmp_name"], "r");
        if (!$handle) {
            echo json_encode($this->response(0, "CSV_READ_FAILED"));
            return;
        }
        $header = fgetcsv($handle);
        if (!is_array($header)) {
            fclose($handle);
            echo json_encode($this->response(0, "CSV_HEADER_REQUIRED"));
            return;
        }
        $importId = $this->createImport($accountId, $_FILES["CSV_FILE"]["name"]);
        $account["IMPORT_ID"] = $importId;
        $map = $this->headerMap($header);
        $stats = array("TOTAL" => 0, "IMPORTED" => 0, "DUPLICATE" => 0, "FAILED" => 0, "TOTAL_DEBIT" => 0, "TOTAL_CREDIT" => 0, "HAS_BALANCE" => false, "STATEMENT_CLOSING_BALANCE" => 0, "ERRORS" => array());
        $seen = array();
        $rowNo = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNo++;
            if ($this->blankRow($row)) {
                continue;
            }
            $stats["TOTAL"]++;
            $parsed = $this->parseCsvRow($row, $map, $account, $rowNo);
            if (!$parsed["OK"]) {
                $stats["FAILED"]++;
                $stats["ERRORS"][] = "Row " . $rowNo . ": " . $parsed["ERROR"];
                continue;
            }
            $hash = $parsed["DATA"]["DUPLICATE_HASH"];
            $existingTxn = isset($seen[$hash]) ? array("ID" => intval($seen[$hash])) : $this->existingTransactionByHash($hash);
            if (isset($seen[$hash]) || $existingTxn) {
                $stats["DUPLICATE"]++;
                $this->logDuplicateRow($parsed["DATA"], isset($seen[$hash]) ? "Duplicate inside uploaded CSV" : "Already imported", $existingTxn ? intval($existingTxn["ID"]) : 0);
                continue;
            }
            $insertId = $this->insertTransaction($parsed["DATA"]);
            if ($insertId) {
                $stats["IMPORTED"]++;
                $stats["TOTAL_DEBIT"] += floatval($parsed["DATA"]["DEBIT_AMOUNT"]);
                $stats["TOTAL_CREDIT"] += floatval($parsed["DATA"]["CREDIT_AMOUNT"]);
                if (!empty($parsed["DATA"]["HAS_BALANCE"])) {
                    $stats["HAS_BALANCE"] = true;
                    $stats["STATEMENT_CLOSING_BALANCE"] = floatval($parsed["DATA"]["BALANCE_AMOUNT"]);
                }
                $seen[$hash] = intval($insertId);
            } else {
                $stats["FAILED"]++;
            }
        }
        fclose($handle);
        $stats["BALANCE"] = $this->balanceSummary($account, $stats);
        $status = $stats["FAILED"] > 0 ? ($stats["IMPORTED"] > 0 ? "PARTIAL" : "FAILED") : "SUCCESS";
        $this->finishImport($importId, $stats, $status);
        $this->writeSyncLog("IMPORT_BANK_CSV", $status, $stats["TOTAL"], $stats["IMPORTED"], $stats["FAILED"], "Bank statement CSV imported", "BANK_IMPORT", $importId);
        $this->upsertConnection("CONNECTED", "CSV");
        echo json_encode($this->response($status === "FAILED" ? 0 : 1, $status === "FAILED" ? "CSV_IMPORT_FAILED" : "TXN_SUCCESS", array(
            "IMPORT_ID" => $importId,
            "TOTAL_ROWS" => $stats["TOTAL"],
            "IMPORTED_ROWS" => $stats["IMPORTED"],
            "DUPLICATE_ROWS" => $stats["DUPLICATE"],
            "FAILED_ROWS" => $stats["FAILED"],
            "BALANCE" => $this->balanceSummary($account, $stats),
            "ERRORS" => $stats["ERRORS"]
        )));
    }

    public function validate_csv_import() {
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
        $accountId = intval(isset($_POST["ACCOUNT_ID"]) ? $_POST["ACCOUNT_ID"] : 0);
        $account = $this->accountById($accountId);
        if (!$account) {
            echo json_encode($this->response(0, "BANK_ACCOUNT_REQUIRED"));
            return;
        }
        if (!isset($_FILES["CSV_FILE"]) || !is_uploaded_file($_FILES["CSV_FILE"]["tmp_name"])) {
            echo json_encode($this->response(0, "CSV_FILE_REQUIRED"));
            return;
        }
        $result = $this->scanCsvImport($_FILES["CSV_FILE"]["tmp_name"], $account, 20);
        if (!$result["OK"]) {
            echo json_encode($this->response(0, $result["ERROR"]));
            return;
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", $result["RS"]));
    }

    public function transactions() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $where = array("t.IS_ACTIVE = ?");
        $params = array(1);
        $accountId = intval($this->arr($arr, "ACCOUNT_ID", 0));
        $status = strtoupper(trim($this->arr($arr, "MATCH_STATUS", "")));
        $search = trim($this->arr($arr, "SEARCH", ""));
        if ($accountId > 0) {
            $where[] = "t.ACCOUNT_ID = ?";
            $params[] = $accountId;
        }
        if ($status !== "") {
            $where[] = "t.MATCH_STATUS = ?";
            $params[] = $status;
        }
        if ($search !== "") {
            $where[] = "(t.DESCRIPTION LIKE ? OR t.REFERENCE_NO LIKE ? OR t.COUNTERPARTY LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT
                t.*,
                a.BANK_NAME,
                a.ACCOUNT_NAME,
                a.LEDGER_ID AS BANK_LEDGER_ID,
                vm.VCH_TYPE AS MATCHED_VOUCHER_TYPE,
                vm.VCH_NO AS MATCHED_VOUCHER_NO,
                vm.PARTICULARS AS MATCHED_VOUCHER_PARTICULARS
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = t.ACCOUNT_ID
            LEFT JOIN " . tableName::T_INV_VOUCHER_MASTER . " vm ON vm.ID = t.MATCHED_VOUCHER_ID AND vm.IS_ACTIVE = 1
            WHERE " . implode(" AND ", $where) . "
            ORDER BY t.TXN_DATE DESC, t.ID DESC
            LIMIT 500
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function reconciliation_report() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $filter = $this->reconciliationFilter($arr);
        $pdo = new TableMigrator($this->database);
        $summarySql = "
            SELECT
                COUNT(*) AS TOTAL_TXNS,
                COALESCE(SUM(t.DEBIT_AMOUNT), 0) AS TOTAL_DEBIT,
                COALESCE(SUM(t.CREDIT_AMOUNT), 0) AS TOTAL_CREDIT,
                SUM(CASE WHEN t.MATCH_STATUS = 'UNMATCHED' THEN 1 ELSE 0 END) AS UNMATCHED_ROWS,
                SUM(CASE WHEN t.MATCH_STATUS = 'SUGGESTED' THEN 1 ELSE 0 END) AS SUGGESTED_ROWS,
                SUM(CASE WHEN t.MATCH_STATUS = 'MATCHED' THEN 1 ELSE 0 END) AS MATCHED_ROWS,
                SUM(CASE WHEN t.MATCH_STATUS = 'IGNORED' THEN 1 ELSE 0 END) AS IGNORED_ROWS
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = t.ACCOUNT_ID
            WHERE " . implode(" AND ", $filter["WHERE"]);
        $stmt = $pdo->prepare($summarySql);
        $stmt->execute($filter["PARAMS"]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$summary) {
            $summary = array();
        }

        $rowsSql = "
            SELECT
                t.ID,
                t.TXN_DATE,
                t.DESCRIPTION,
                t.REFERENCE_NO,
                t.CHEQUE_NO,
                t.DEBIT_AMOUNT,
                t.CREDIT_AMOUNT,
                t.BALANCE_AMOUNT,
                t.COUNTERPARTY,
                t.MATCH_STATUS,
                t.MATCHED_VOUCHER_ID,
                t.MATCH_SCORE,
                t.MATCH_NOTES,
                a.BANK_NAME,
                a.ACCOUNT_NAME,
                a.ACCOUNT_NUMBER,
                vm.VCH_TYPE AS MATCHED_VOUCHER_TYPE,
                vm.VCH_NO AS MATCHED_VOUCHER_NO,
                vm.PARTICULARS AS MATCHED_VOUCHER_PARTICULARS
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = t.ACCOUNT_ID
            LEFT JOIN " . tableName::T_INV_VOUCHER_MASTER . " vm ON vm.ID = t.MATCHED_VOUCHER_ID AND vm.IS_ACTIVE = 1
            WHERE " . implode(" AND ", $filter["WHERE"]) . "
            ORDER BY t.TXN_DATE ASC, t.ID ASC
            LIMIT 2000";
        $stmt = $pdo->prepare($rowsSql);
        $stmt->execute($filter["PARAMS"]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "SUMMARY" => array(
                "TOTAL_TXNS" => intval($this->arr($summary, "TOTAL_TXNS", 0)),
                "TOTAL_DEBIT" => floatval($this->arr($summary, "TOTAL_DEBIT", 0)),
                "TOTAL_CREDIT" => floatval($this->arr($summary, "TOTAL_CREDIT", 0)),
                "UNMATCHED_ROWS" => intval($this->arr($summary, "UNMATCHED_ROWS", 0)),
                "SUGGESTED_ROWS" => intval($this->arr($summary, "SUGGESTED_ROWS", 0)),
                "MATCHED_ROWS" => intval($this->arr($summary, "MATCHED_ROWS", 0)),
                "IGNORED_ROWS" => intval($this->arr($summary, "IGNORED_ROWS", 0))
            ),
            "ROWS" => is_array($rows) ? $rows : array()
        )));
    }

    public function suggest_matches() {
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
        $rows = $this->unmatchedTransactions();
        $suggested = 0;
        $voucherSuggested = 0;
        $ruleSuggested = 0;
        foreach ($rows as $row) {
            $voucher = $this->bestVoucherMatch($row);
            if ($voucher && intval($this->arr($voucher, "ID", 0)) > 0) {
                $this->applySuggestedMatch($row["ID"], intval($voucher["ID"]), floatval($voucher["SCORE"]), $voucher["NOTES"]);
                $suggested++;
                $voucherSuggested++;
                continue;
            }
            $rule = $this->bestRuleMatch($row);
            if ($rule && intval($this->arr($rule, "ID", 0)) > 0) {
                $this->applySuggestedMatch($row["ID"], 0, floatval($rule["SCORE"]), $rule["NOTES"]);
                $suggested++;
                $ruleSuggested++;
            }
        }
        echo json_encode($this->response(1, "TXN_SUCCESS", array(
            "SUGGESTED_ROWS" => $suggested,
            "VOUCHER_SUGGESTED_ROWS" => $voucherSuggested,
            "RULE_SUGGESTED_ROWS" => $ruleSuggested
        )));
    }

    public function bulk_confirm_suggested() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $where = array("IS_ACTIVE = ?", "MATCH_STATUS = ?", "MATCHED_VOUCHER_ID > ?");
        $params = array(1, "SUGGESTED", 0);
        $accountId = intval($this->arr($arr, "ACCOUNT_ID", 0));
        $search = trim($this->arr($arr, "SEARCH", ""));
        $startDate = trim($this->arr($arr, "START_DATE", ""));
        $endDate = trim($this->arr($arr, "END_DATE", ""));
        if ($accountId > 0) {
            $where[] = "ACCOUNT_ID = ?";
            $params[] = $accountId;
        }
        if ($search !== "") {
            $where[] = "(DESCRIPTION LIKE ? OR REFERENCE_NO LIKE ? OR COUNTERPARTY LIKE ?)";
            $term = "%" . $search . "%";
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }
        if ($startDate !== "") {
            $where[] = "TXN_DATE >= ?";
            $params[] = Dates::get_first_millis($startDate);
        }
        if ($endDate !== "") {
            $where[] = "TXN_DATE <= ?";
            $params[] = Dates::get_last_millis($endDate);
        }
        if ($accountId > 0 && $startDate !== "" && $endDate !== "") {
            $locked = $this->activeLockForRange($accountId, Dates::get_first_millis($startDate), Dates::get_last_millis($endDate));
            if ($locked) {
                echo json_encode($this->response(0, "PERIOD_LOCKED", $locked));
                return;
            }
        }
        $pdo = new TableMigrator($this->database);
        $select = $pdo->prepare("SELECT ID FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " WHERE " . implode(" AND ", $where) . " LIMIT 2000");
        $select->execute($params);
        $rows = $select->fetchAll(PDO::FETCH_ASSOC);
        $ids = array();
        foreach (is_array($rows) ? $rows : array() as $row) {
            $ids[] = intval($row["ID"]);
        }
        if (count($ids) === 0) {
            echo json_encode($this->response(1, "NO_SUGGESTED_MATCHES", array("CONFIRMED_ROWS" => 0)));
            return;
        }
        $lockedRows = $this->lockedRowsForTransactionIds($ids);
        if ($lockedRows > 0) {
            echo json_encode($this->response(0, "PERIOD_LOCKED", array("LOCKED_ROWS" => $lockedRows)));
            return;
        }
        $placeholders = implode(",", array_fill(0, count($ids), "?"));
        $updateParams = array_merge(array("MATCHED", time(), $this->userId), $ids);
        $update = $pdo->prepare("UPDATE " . tableName::T_BANK_FEED_TRANSACTIONS . " SET MATCH_STATUS = ?, MATCH_NOTES = CONCAT(IFNULL(MATCH_NOTES, ''), ' | Bulk confirmed'), UPDATE_ON = ?, UPDATE_BY = ? WHERE ID IN (" . $placeholders . ")");
        $update->execute($updateParams);
        echo json_encode($this->response(1, "TXN_UPDATED", array("CONFIRMED_ROWS" => count($ids))));
    }

    public function match_rules() {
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
        $stmt = $pdo->prepare("
            SELECT r.*, lm.LEDGER_NAME
            FROM " . tableName::T_BANK_FEED_MATCH_RULES . " r
            LEFT JOIN " . tableName::T_LEDGER_MASTER . " lm ON lm.ID = r.LEDGER_ID
            WHERE r.IS_ACTIVE = 1
            ORDER BY r.ID DESC
            LIMIT 500
        ");
        $stmt->execute(array());
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function save_match_rule() {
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
        $ruleName = trim($this->arr($arr, "RULE_NAME", ""));
        $matchText = trim($this->arr($arr, "MATCH_TEXT", ""));
        if ($ruleName === "" || $matchText === "") {
            echo json_encode($this->response(0, "RULE_NAME_MATCH_TEXT_REQUIRED"));
            return;
        }
        $data = array(
            "APP_CODE" => $this->appCode,
            "RULE_NAME" => $ruleName,
            "MATCH_TEXT" => $matchText,
            "LEDGER_ID" => intval($this->arr($arr, "LEDGER_ID", 0)),
            "VOUCHER_TYPE" => strtoupper(trim($this->arr($arr, "VOUCHER_TYPE", ""))),
            "ACTION_TYPE" => strtoupper(trim($this->arr($arr, "ACTION_TYPE", "SUGGEST"))),
            "STATUS" => strtoupper(trim($this->arr($arr, "STATUS", "ACTIVE"))),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );
        $id = intval($this->arr($arr, "ID", 0));
        $save = new DbCompanySave($this->database);
        if ($id > 0) {
            $save->set_table(tableName::T_BANK_FEED_MATCH_RULES)->set_columns($data)->update(array("ID" => $id));
            echo json_encode($this->response($id, "TXN_UPDATED", array("ID" => $id)));
            return;
        }
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = $this->userId;
        $id = $save->set_table(tableName::T_BANK_FEED_MATCH_RULES)->set_columns($data)->insert();
        echo json_encode($this->response($id > 0 ? 1 : 0, $id > 0 ? "TXN_SUCCESS" : "TXN_FAILED", array("ID" => $id)));
    }

    public function update_transaction_status() {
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
        $status = strtoupper(trim($this->arr($arr, "MATCH_STATUS", "")));
        if ($id <= 0 || !in_array($status, array("UNMATCHED", "SUGGESTED", "MATCHED", "IGNORED"), true)) {
            echo json_encode($this->response(0, "INVALID_STATUS_REQUEST"));
            return;
        }
        $txn = $this->transactionById($id);
        if (!$txn) {
            echo json_encode($this->response(0, "BANK_TRANSACTION_NOT_FOUND"));
            return;
        }
        $locked = $this->activeLockForTxn($txn);
        if ($locked) {
            echo json_encode($this->response(0, "PERIOD_LOCKED", $locked));
            return;
        }
        $data = array(
            "MATCH_STATUS" => $status,
            "MATCH_NOTES" => trim($this->arr($arr, "MATCH_NOTES", "")),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        );
        if ($status === "UNMATCHED" || $status === "IGNORED") {
            $data["MATCHED_VOUCHER_ID"] = 0;
            $data["MATCH_SCORE"] = 0;
        }
        (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_TRANSACTIONS)->set_columns($data)->update(array("ID" => $id, "IS_ACTIVE" => 1));
        echo json_encode($this->response(1, "TXN_UPDATED", array("ID" => $id, "MATCH_STATUS" => $status)));
    }

    public function search_vouchers() {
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
        if (!$arr) {
            $arr = filter_input_array(INPUT_GET);
        }
        $search = trim($this->arr($arr, "SEARCH", ""));
        $txnId = intval($this->arr($arr, "TXN_ID", 0));
        $vchType = strtoupper(trim($this->arr($arr, "VCH_TYPE", "")));
        $where = array("vm.IS_ACTIVE = ?");
        $params = array(1);
        if ($vchType !== "") {
            $where[] = "vm.VCH_TYPE = ?";
            $params[] = $vchType;
        }
        if ($search !== "") {
            $term = "%" . $search . "%";
            $where[] = "(vm.ID = ? OR vm.VCH_NO LIKE ? OR vm.BILL_NO LIKE ? OR vm.ORDER_NO LIKE ? OR vm.PARTICULARS LIKE ? OR lm.LEDGER_NAME LIKE ?)";
            $params[] = ctype_digit($search) ? intval($search) : 0;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $amountExpr = "(CASE WHEN IFNULL(vm.PAYABLE_AMOUNT, 0) > 0 THEN vm.PAYABLE_AMOUNT WHEN IFNULL(vm.GRAND_TOTAL, 0) > 0 THEN vm.GRAND_TOTAL ELSE vm.TOTAL_AMOUNT END)";
        $orderParts = array();
        $txn = $txnId > 0 ? $this->transactionById($txnId) : null;
        if ($txn) {
            $amount = floatval($this->arr($txn, "CREDIT_AMOUNT", 0)) > 0 ? floatval($txn["CREDIT_AMOUNT"]) : floatval($txn["DEBIT_AMOUNT"]);
            $isCredit = floatval($this->arr($txn, "CREDIT_AMOUNT", 0)) > 0;
            $voucherTypes = $isCredit ? array(voucherNames::RECEIPT, voucherNames::SALE) : array(voucherNames::PAYMENT, voucherNames::PURCHASE);
            $orderParts[] = "CASE WHEN vm.VCH_TYPE IN (?, ?) THEN 0 ELSE 1 END";
            $params[] = $voucherTypes[0];
            $params[] = $voucherTypes[1];
            if ($amount > 0) {
                $orderParts[] = "ABS(" . $amountExpr . " - ?) ASC";
                $params[] = $amount;
            }
        }
        $orderParts[] = "vm.LONGDATE DESC";
        $orderParts[] = "vm.ID DESC";

        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT
                vm.ID,
                vm.VCH_NO,
                vm.VCH_TYPE,
                vm.LONGDATE,
                vm.BILL_NO,
                vm.ORDER_NO,
                vm.PARTICULARS,
                vm.NOTES,
                vm.LEDGER_ID,
                lm.LEDGER_NAME,
                " . $amountExpr . " AS MATCH_AMOUNT
            FROM " . tableName::T_INV_VOUCHER_MASTER . " vm
            LEFT JOIN " . tableName::T_LEDGER_MASTER . " lm ON lm.ID = vm.LEDGER_ID
            WHERE " . implode(" AND ", $where) . "
            ORDER BY " . implode(", ", $orderParts) . "
            LIMIT 50
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($this->response(is_array($rows) ? count($rows) : 0, "TXN_SUCCESS", is_array($rows) ? $rows : array()));
    }

    public function manual_match() {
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
        $voucherId = intval($this->arr($arr, "MATCHED_VOUCHER_ID", 0));
        if ($id <= 0 || $voucherId <= 0) {
            echo json_encode($this->response(0, "TRANSACTION_VOUCHER_REQUIRED"));
            return;
        }
        $txn = $this->transactionById($id);
        if (!$txn) {
            echo json_encode($this->response(0, "BANK_TRANSACTION_NOT_FOUND"));
            return;
        }
        $locked = $this->activeLockForTxn($txn);
        if ($locked) {
            echo json_encode($this->response(0, "PERIOD_LOCKED", $locked));
            return;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT ID, VCH_TYPE, VCH_NO FROM " . tableName::T_INV_VOUCHER_MASTER . " WHERE ID = ? AND IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array($voucherId));
        $voucher = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$voucher) {
            echo json_encode($this->response(0, "VOUCHER_NOT_FOUND"));
            return;
        }
        $notes = trim($this->arr($arr, "MATCH_NOTES", ""));
        if ($notes === "") {
            $notes = "Manual match to " . trim($this->arr($voucher, "VCH_TYPE", "Voucher") . " " . $this->arr($voucher, "VCH_NO", "#" . $voucherId));
        }
        (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_TRANSACTIONS)->set_columns(array(
            "MATCH_STATUS" => "MATCHED",
            "MATCHED_VOUCHER_ID" => $voucherId,
            "MATCH_SCORE" => 100,
            "MATCH_NOTES" => $notes,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => $id, "IS_ACTIVE" => 1));
        echo json_encode($this->response(1, "TXN_UPDATED", array("ID" => $id, "MATCHED_VOUCHER_ID" => $voucherId)));
    }

    public function create_voucher() {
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
        $partyLedgerId = intval($this->arr($arr, "LEDGER_ID", 0));
        $txn = $this->transactionById($id);
        if (!$txn) {
            echo json_encode($this->response(0, "BANK_TRANSACTION_NOT_FOUND"));
            return;
        }
        $locked = $this->activeLockForTxn($txn);
        if ($locked) {
            echo json_encode($this->response(0, "PERIOD_LOCKED", $locked));
            return;
        }
        if (intval($this->arr($txn, "MATCHED_VOUCHER_ID", 0)) > 0) {
            echo json_encode($this->response(0, "ALREADY_MATCHED"));
            return;
        }
        $bankLedgerId = intval($this->arr($arr, "BANK_LEDGER_ID", $this->arr($txn, "LEDGER_ID", 0)));
        if ($bankLedgerId <= 0 || $partyLedgerId <= 0) {
            echo json_encode($this->response(0, "BANK_AND_PARTY_LEDGER_REQUIRED"));
            return;
        }
        $amount = floatval($txn["CREDIT_AMOUNT"]) > 0 ? floatval($txn["CREDIT_AMOUNT"]) : floatval($txn["DEBIT_AMOUNT"]);
        if ($amount <= 0) {
            echo json_encode($this->response(0, "AMOUNT_REQUIRED"));
            return;
        }
        $vchType = floatval($txn["CREDIT_AMOUNT"]) > 0 ? voucherNames::RECEIPT : voucherNames::PAYMENT;
        $voucherId = $this->createAccountingVoucher($auth, $txn, $vchType, $bankLedgerId, $partyLedgerId, $amount, trim($this->arr($arr, "NOTES", "")));
        if ($voucherId <= 0) {
            echo json_encode($this->response(0, "VOUCHER_CREATE_FAILED"));
            return;
        }
        (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_TRANSACTIONS)->set_columns(array(
            "MATCH_STATUS" => "MATCHED",
            "MATCHED_VOUCHER_ID" => $voucherId,
            "MATCH_SCORE" => 100,
            "MATCH_NOTES" => "Voucher created from bank feed #" . $voucherId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => $id, "IS_ACTIVE" => 1));
        $this->writeSyncLog("CREATE_BANK_VOUCHER", "SUCCESS", 1, 1, 0, "Voucher created from bank transaction", "BANK_TRANSACTION", $id);
        echo json_encode($this->response(1, "VOUCHER_CREATED", array("ID" => $id, "VOUCHER_ID" => $voucherId, "VCH_TYPE" => $vchType)));
    }

    private function parseCsvRow($row, $map, $account, $rowNo) {
        $dateText = $this->mappedCell($row, $map, $account, "COL_DATE", array("date", "txn date", "transaction date", "value date", "stmt date"));
        $description = $this->mappedCell($row, $map, $account, "COL_DESCRIPTION", array("description", "narration", "particulars", "remarks", "details"));
        $reference = $this->mappedCell($row, $map, $account, "COL_REFERENCE", array("reference", "reference no", "ref no", "utr", "transaction id"));
        $cheque = $this->mappedCell($row, $map, $account, "COL_CHEQUE", array("cheque", "cheque no", "chq no"));
        $debit = $this->amount($this->mappedCell($row, $map, $account, "COL_DEBIT", array("debit", "withdrawal", "withdrawals", "dr amount", "paid out")));
        $credit = $this->amount($this->mappedCell($row, $map, $account, "COL_CREDIT", array("credit", "deposit", "deposits", "cr amount", "paid in")));
        $amount = $this->amount($this->mappedCell($row, $map, $account, "COL_AMOUNT", array("amount")));
        $type = strtoupper(trim($this->mappedCell($row, $map, $account, "COL_TYPE", array("type", "dr/cr", "transaction type"))));
        if ($debit == 0 && $credit == 0 && $amount != 0) {
            if ($amount < 0 || $type === "DR" || $type === "DEBIT") {
                $debit = abs($amount);
            } else {
                $credit = abs($amount);
            }
        }
        $date = $this->parseDate($dateText, $account["DATE_FORMAT"]);
        if ($date <= 0) {
            return array("OK" => false, "ERROR" => "Invalid date");
        }
        if ($description === "" && $reference === "") {
            return array("OK" => false, "ERROR" => "Description/reference missing");
        }
        if ($debit == 0 && $credit == 0) {
            return array("OK" => false, "ERROR" => "Amount missing");
        }
        $balanceText = $this->mappedCell($row, $map, $account, "COL_BALANCE", array("balance", "closing balance"));
        $hasBalance = trim($balanceText) !== "";
        $balance = $this->amount($balanceText);
        $hash = sha1(intval($account["ID"]) . "|" . $date . "|" . strtolower($description) . "|" . strtolower($reference) . "|" . number_format($debit, 2, ".", "") . "|" . number_format($credit, 2, ".", ""));
        return array("OK" => true, "DATA" => array(
            "APP_CODE" => $this->appCode,
            "ACCOUNT_ID" => intval($account["ID"]),
            "IMPORT_ID" => intval(isset($account["IMPORT_ID"]) ? $account["IMPORT_ID"] : 0),
            "ROW_NO" => $rowNo,
            "TXN_DATE" => $date,
            "VALUE_DATE" => $date,
            "DESCRIPTION" => $description,
            "REFERENCE_NO" => $reference,
            "CHEQUE_NO" => $cheque,
            "DEBIT_AMOUNT" => $debit,
            "CREDIT_AMOUNT" => $credit,
            "BALANCE_AMOUNT" => $balance,
            "HAS_BALANCE" => $hasBalance,
            "TXN_TYPE" => $debit > 0 ? "DEBIT" : "CREDIT",
            "COUNTERPARTY" => $this->counterparty($description),
            "DUPLICATE_HASH" => $hash,
            "MATCH_STATUS" => "UNMATCHED",
            "RAW_JSON" => json_encode($this->rowAssoc($row, $map)),
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ));
    }

    private function insertTransaction($data) {
        if (isset($data["HAS_BALANCE"])) {
            unset($data["HAS_BALANCE"]);
        }
        return (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_TRANSACTIONS)->set_columns($data)->insert();
    }

    private function balanceSummary($account, $stats) {
        $opening = floatval($this->arr($account, "OPENING_BALANCE", 0));
        $totalDebit = floatval($this->arr($stats, "TOTAL_DEBIT", 0));
        $totalCredit = floatval($this->arr($stats, "TOTAL_CREDIT", 0));
        $calculated = $opening + $totalCredit - $totalDebit;
        $statement = floatval($this->arr($stats, "STATEMENT_CLOSING_BALANCE", 0));
        $hasBalance = !empty($stats["HAS_BALANCE"]);
        $difference = $hasBalance ? round($calculated - $statement, 2) : 0;
        return array(
            "OPENING_BALANCE" => round($opening, 2),
            "TOTAL_DEBIT" => round($totalDebit, 2),
            "TOTAL_CREDIT" => round($totalCredit, 2),
            "CALCULATED_CLOSING_BALANCE" => round($calculated, 2),
            "STATEMENT_CLOSING_BALANCE" => round($statement, 2),
            "BALANCE_DIFFERENCE" => $difference,
            "BALANCE_STATUS" => !$hasBalance ? "NO_BALANCE_COLUMN" : (abs($difference) <= 0.01 ? "BALANCED" : "DIFFERENCE_FOUND")
        );
    }

    private function logDuplicateRow($data, $reason, $existingTxnId) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_DUPLICATES)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "ACCOUNT_ID" => intval($this->arr($data, "ACCOUNT_ID", 0)),
            "IMPORT_ID" => intval($this->arr($data, "IMPORT_ID", 0)),
            "ROW_NO" => intval($this->arr($data, "ROW_NO", 0)),
            "TXN_DATE" => intval($this->arr($data, "TXN_DATE", 0)),
            "DESCRIPTION" => $this->arr($data, "DESCRIPTION", ""),
            "REFERENCE_NO" => $this->arr($data, "REFERENCE_NO", ""),
            "CHEQUE_NO" => $this->arr($data, "CHEQUE_NO", ""),
            "DEBIT_AMOUNT" => floatval($this->arr($data, "DEBIT_AMOUNT", 0)),
            "CREDIT_AMOUNT" => floatval($this->arr($data, "CREDIT_AMOUNT", 0)),
            "BALANCE_AMOUNT" => floatval($this->arr($data, "BALANCE_AMOUNT", 0)),
            "DUPLICATE_HASH" => $this->arr($data, "DUPLICATE_HASH", ""),
            "DUPLICATE_REASON" => $reason,
            "EXISTING_TXN_ID" => intval($existingTxnId),
            "RAW_JSON" => $this->arr($data, "RAW_JSON", ""),
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ))->insert();
    }

    private function scanCsvImport($filePath, $account, $sampleLimit) {
        $handle = fopen($filePath, "r");
        if (!$handle) {
            return array("OK" => false, "ERROR" => "CSV_READ_FAILED");
        }
        $header = fgetcsv($handle);
        if (!is_array($header)) {
            fclose($handle);
            return array("OK" => false, "ERROR" => "CSV_HEADER_REQUIRED");
        }
        $map = $this->headerMap($header);
        $stats = array(
            "TOTAL_ROWS" => 0,
            "VALID_ROWS" => 0,
            "DUPLICATE_ROWS" => 0,
            "FAILED_ROWS" => 0,
            "TOTAL_DEBIT" => 0,
            "TOTAL_CREDIT" => 0,
            "HAS_BALANCE" => false,
            "STATEMENT_CLOSING_BALANCE" => 0,
            "ERRORS" => array(),
            "SAMPLES" => array(),
            "DUPLICATES" => array()
        );
        $seen = array();
        $rowNo = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $rowNo++;
            if ($this->blankRow($row)) {
                continue;
            }
            $stats["TOTAL_ROWS"]++;
            $parsed = $this->parseCsvRow($row, $map, $account, $rowNo);
            if (!$parsed["OK"]) {
                $stats["FAILED_ROWS"]++;
                if (count($stats["ERRORS"]) < 20) {
                    $stats["ERRORS"][] = array("ROW_NO" => $rowNo, "ERROR" => $parsed["ERROR"]);
                }
                continue;
            }
            $hash = $parsed["DATA"]["DUPLICATE_HASH"];
            $duplicateReason = "";
            if (isset($seen[$hash])) {
                $duplicateReason = "Duplicate inside uploaded CSV";
            } elseif ($this->transactionExists($hash)) {
                $duplicateReason = "Already imported";
            }
            if ($duplicateReason !== "") {
                $stats["DUPLICATE_ROWS"]++;
                if (count($stats["DUPLICATES"]) < 20) {
                    $stats["DUPLICATES"][] = array(
                        "ROW_NO" => $rowNo,
                        "REASON" => $duplicateReason,
                        "DATE" => $parsed["DATA"]["TXN_DATE"],
                        "DESCRIPTION" => $parsed["DATA"]["DESCRIPTION"],
                        "DEBIT_AMOUNT" => $parsed["DATA"]["DEBIT_AMOUNT"],
                        "CREDIT_AMOUNT" => $parsed["DATA"]["CREDIT_AMOUNT"]
                    );
                }
                continue;
            }
            $seen[$hash] = true;
            $stats["VALID_ROWS"]++;
            $stats["TOTAL_DEBIT"] += floatval($parsed["DATA"]["DEBIT_AMOUNT"]);
            $stats["TOTAL_CREDIT"] += floatval($parsed["DATA"]["CREDIT_AMOUNT"]);
            if (!empty($parsed["DATA"]["HAS_BALANCE"])) {
                $stats["HAS_BALANCE"] = true;
                $stats["STATEMENT_CLOSING_BALANCE"] = floatval($parsed["DATA"]["BALANCE_AMOUNT"]);
            }
            if (count($stats["SAMPLES"]) < $sampleLimit) {
                $stats["SAMPLES"][] = array(
                    "ROW_NO" => $rowNo,
                    "DATE" => $parsed["DATA"]["TXN_DATE"],
                    "DESCRIPTION" => $parsed["DATA"]["DESCRIPTION"],
                    "REFERENCE_NO" => $parsed["DATA"]["REFERENCE_NO"],
                    "DEBIT_AMOUNT" => $parsed["DATA"]["DEBIT_AMOUNT"],
                    "CREDIT_AMOUNT" => $parsed["DATA"]["CREDIT_AMOUNT"],
                    "BALANCE_AMOUNT" => $parsed["DATA"]["BALANCE_AMOUNT"]
                );
            }
        }
        fclose($handle);
        $stats["BALANCE"] = $this->balanceSummary($account, array(
            "TOTAL_DEBIT" => $stats["TOTAL_DEBIT"],
            "TOTAL_CREDIT" => $stats["TOTAL_CREDIT"],
            "HAS_BALANCE" => $stats["HAS_BALANCE"],
            "STATEMENT_CLOSING_BALANCE" => $stats["STATEMENT_CLOSING_BALANCE"]
        ));
        return array("OK" => true, "RS" => $stats);
    }

    private function createImport($accountId, $fileName) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_IMPORTS)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "ACCOUNT_ID" => intval($accountId),
            "FILE_NAME" => $fileName,
            "SOURCE_TYPE" => "CSV",
            "IMPORT_STATUS" => "RUNNING",
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ))->insert();
    }

    private function finishImport($id, $stats, $status) {
        $balance = isset($stats["BALANCE"]) && is_array($stats["BALANCE"]) ? $stats["BALANCE"] : array();
        return (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_IMPORTS)->set_columns(array(
            "TOTAL_ROWS" => $stats["TOTAL"],
            "IMPORTED_ROWS" => $stats["IMPORTED"],
            "DUPLICATE_ROWS" => $stats["DUPLICATE"],
            "FAILED_ROWS" => $stats["FAILED"],
            "OPENING_BALANCE" => floatval($this->arr($balance, "OPENING_BALANCE", 0)),
            "TOTAL_DEBIT" => floatval($this->arr($balance, "TOTAL_DEBIT", 0)),
            "TOTAL_CREDIT" => floatval($this->arr($balance, "TOTAL_CREDIT", 0)),
            "CALCULATED_CLOSING_BALANCE" => floatval($this->arr($balance, "CALCULATED_CLOSING_BALANCE", 0)),
            "STATEMENT_CLOSING_BALANCE" => floatval($this->arr($balance, "STATEMENT_CLOSING_BALANCE", 0)),
            "BALANCE_DIFFERENCE" => floatval($this->arr($balance, "BALANCE_DIFFERENCE", 0)),
            "BALANCE_STATUS" => $this->arr($balance, "BALANCE_STATUS", "NO_BALANCE_COLUMN"),
            "IMPORT_STATUS" => $status,
            "ERROR_LOG" => implode("\n", $stats["ERRORS"]),
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => intval($id)));
    }

    private function accountById($id) {
        return (new DbCompanyLoader($this->database))->select(array(" * "), tableName::T_BANK_FEED_ACCOUNTS)->where(array("ID" => intval($id), "IS_ACTIVE" => 1))->fetchRow();
    }

    private function transactionExists($hash) {
        $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_BANK_FEED_TRANSACTIONS)->where(array("DUPLICATE_HASH" => $hash, "IS_ACTIVE" => 1))->fetchRow();
        return $row ? true : false;
    }

    private function existingTransactionByHash($hash) {
        return (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_BANK_FEED_TRANSACTIONS)->where(array("DUPLICATE_HASH" => $hash, "IS_ACTIVE" => 1))->fetchRow();
    }

    private function headerMap($header) {
        $map = array();
        foreach ($header as $index => $name) {
            $key = strtolower(trim(preg_replace('/\s+/', ' ', $name)));
            $map[$key] = $index;
        }
        return $map;
    }

    private function cleanHeaders($header) {
        $headers = array();
        foreach ($header as $name) {
            $name = trim(preg_replace('/\s+/', ' ', $name));
            if ($name !== "") {
                $headers[] = $name;
            }
        }
        return $headers;
    }

    private function autoDetectCsvMap($headers) {
        return array(
            "COL_DATE" => $this->detectHeader($headers, array("date", "txn date", "transaction date", "value date", "stmt date", "posting date")),
            "COL_DESCRIPTION" => $this->detectHeader($headers, array("description", "narration", "particulars", "remarks", "details", "transaction remarks")),
            "COL_REFERENCE" => $this->detectHeader($headers, array("reference", "reference no", "ref no", "utr", "transaction id", "chq/ref no", "ref/cheque no")),
            "COL_CHEQUE" => $this->detectHeader($headers, array("cheque", "cheque no", "chq no", "instrument no")),
            "COL_DEBIT" => $this->detectHeader($headers, array("debit", "withdrawal", "withdrawals", "dr amount", "paid out", "debit amount")),
            "COL_CREDIT" => $this->detectHeader($headers, array("credit", "deposit", "deposits", "cr amount", "paid in", "credit amount")),
            "COL_AMOUNT" => $this->detectHeader($headers, array("amount", "transaction amount")),
            "COL_TYPE" => $this->detectHeader($headers, array("type", "dr/cr", "transaction type", "debit/credit", "cr/dr")),
            "COL_BALANCE" => $this->detectHeader($headers, array("balance", "closing balance", "running balance", "available balance"))
        );
    }

    private function detectHeader($headers, $candidates) {
        foreach ($candidates as $candidate) {
            foreach ($headers as $header) {
                if ($this->normalHeader($header) === $this->normalHeader($candidate)) {
                    return $header;
                }
            }
        }
        foreach ($candidates as $candidate) {
            $candidateText = $this->normalHeader($candidate);
            foreach ($headers as $header) {
                $headerText = $this->normalHeader($header);
                if ($candidateText !== "" && strpos($headerText, $candidateText) !== false) {
                    return $header;
                }
            }
        }
        return "";
    }

    private function normalHeader($value) {
        return strtolower(trim(preg_replace('/[^a-z0-9]+/', ' ', $value)));
    }

    private function cell($row, $map, $names) {
        foreach ($names as $name) {
            $key = strtolower(trim($name));
            if (isset($map[$key]) && isset($row[$map[$key]])) {
                return trim($row[$map[$key]]);
            }
        }
        return "";
    }

    private function mappedCell($row, $map, $account, $fieldKey, $fallbackNames) {
        $mappedName = trim($this->arr($account, $fieldKey, ""));
        if ($mappedName !== "") {
            $value = $this->cell($row, $map, array($mappedName));
            if ($value !== "") {
                return $value;
            }
        }
        return $this->cell($row, $map, $fallbackNames);
    }

    private function rowAssoc($row, $map) {
        $out = array();
        foreach ($map as $key => $index) {
            $out[$key] = isset($row[$index]) ? $row[$index] : "";
        }
        return $out;
    }

    private function blankRow($row) {
        if (!is_array($row)) {
            return true;
        }
        foreach ($row as $cell) {
            if (trim($cell) !== "") {
                return false;
            }
        }
        return true;
    }

    private function amount($value) {
        $value = trim(str_replace(array(",", "INR", "Rs."), "", $value));
        if ($value === "") {
            return 0;
        }
        $negative = false;
        if (strpos($value, "(") !== false && strpos($value, ")") !== false) {
            $negative = true;
        }
        $value = preg_replace('/[^0-9.\-]/', '', $value);
        $amount = floatval($value);
        return $negative ? abs($amount) * -1 : $amount;
    }

    private function parseDate($value, $format) {
        $value = trim($value);
        if ($value === "") {
            return 0;
        }
        $dt = DateTime::createFromFormat($format, $value);
        if ($dt) {
            return strtotime($dt->format("Y-m-d"));
        }
        $ts = strtotime($value);
        return $ts > 0 ? $ts : 0;
    }

    private function counterparty($description) {
        $description = preg_replace('/\s+/', ' ', trim($description));
        return substr($description, 0, 180);
    }

    private function matchRules() {
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT * FROM " . tableName::T_BANK_FEED_MATCH_RULES . " WHERE IS_ACTIVE = 1 AND STATUS = 'ACTIVE' ORDER BY ID DESC LIMIT 500");
        $stmt->execute(array());
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    private function reconciliationFilter($arr) {
        $where = array("t.IS_ACTIVE = ?");
        $params = array(1);
        $accountId = intval($this->arr($arr, "ACCOUNT_ID", 0));
        $status = strtoupper(trim($this->arr($arr, "MATCH_STATUS", "")));
        $startDate = trim($this->arr($arr, "START_DATE", ""));
        $endDate = trim($this->arr($arr, "END_DATE", ""));
        if ($accountId > 0) {
            $where[] = "t.ACCOUNT_ID = ?";
            $params[] = $accountId;
        }
        if ($status !== "") {
            $where[] = "t.MATCH_STATUS = ?";
            $params[] = $status;
        }
        if ($startDate !== "") {
            $where[] = "t.TXN_DATE >= ?";
            $params[] = Dates::get_first_millis($startDate);
        }
        if ($endDate !== "") {
            $where[] = "t.TXN_DATE <= ?";
            $params[] = Dates::get_last_millis($endDate);
        }
        return array("WHERE" => $where, "PARAMS" => $params);
    }

    private function activeLockForTxn($txn) {
        return $this->activeLockForRange(intval($this->arr($txn, "ACCOUNT_ID", 0)), intval($this->arr($txn, "TXN_DATE", 0)), intval($this->arr($txn, "TXN_DATE", 0)));
    }

    private function activeLockForRange($accountId, $startDate, $endDate) {
        if ($accountId <= 0 || $startDate <= 0 || $endDate <= 0) {
            return null;
        }
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT l.*, a.BANK_NAME, a.ACCOUNT_NAME
            FROM " . tableName::T_BANK_FEED_LOCKS . " l
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = l.ACCOUNT_ID
            WHERE l.ACCOUNT_ID = ?
                AND l.IS_ACTIVE = 1
                AND l.LOCK_STATUS = 'LOCKED'
                AND l.START_DATE <= ?
                AND l.END_DATE >= ?
            ORDER BY l.ID DESC
            LIMIT 1
        ");
        $stmt->execute(array($accountId, $endDate, $startDate));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : null;
    }

    private function lockedRowsForImport($importId) {
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS LOCKED_ROWS
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t
            INNER JOIN " . tableName::T_BANK_FEED_LOCKS . " l ON l.ACCOUNT_ID = t.ACCOUNT_ID
                AND l.IS_ACTIVE = 1
                AND l.LOCK_STATUS = 'LOCKED'
                AND t.TXN_DATE BETWEEN l.START_DATE AND l.END_DATE
            WHERE t.IMPORT_ID = ? AND t.IS_ACTIVE = 1
        ");
        $stmt->execute(array(intval($importId)));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return intval($this->arr($row, "LOCKED_ROWS", 0));
    }

    private function lockedRowsForTransactionIds($ids) {
        if (!is_array($ids) || count($ids) === 0) {
            return 0;
        }
        $ids = array_map("intval", $ids);
        $placeholders = implode(",", array_fill(0, count($ids), "?"));
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS LOCKED_ROWS
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t
            INNER JOIN " . tableName::T_BANK_FEED_LOCKS . " l ON l.ACCOUNT_ID = t.ACCOUNT_ID
                AND l.IS_ACTIVE = 1
                AND l.LOCK_STATUS = 'LOCKED'
                AND t.TXN_DATE BETWEEN l.START_DATE AND l.END_DATE
            WHERE t.ID IN (" . $placeholders . ") AND t.IS_ACTIVE = 1
        ");
        $stmt->execute($ids);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return intval($this->arr($row, "LOCKED_ROWS", 0));
    }

    private function lockPeriodSummary($accountId, $startDate, $endDate) {
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) AS TOTAL_TXNS,
                COALESCE(SUM(DEBIT_AMOUNT), 0) AS TOTAL_DEBIT,
                COALESCE(SUM(CREDIT_AMOUNT), 0) AS TOTAL_CREDIT,
                SUM(CASE WHEN MATCH_STATUS = 'MATCHED' THEN 1 ELSE 0 END) AS MATCHED_ROWS,
                SUM(CASE WHEN MATCH_STATUS = 'SUGGESTED' THEN 1 ELSE 0 END) AS SUGGESTED_ROWS,
                SUM(CASE WHEN MATCH_STATUS = 'UNMATCHED' THEN 1 ELSE 0 END) AS UNMATCHED_ROWS
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . "
            WHERE ACCOUNT_ID = ? AND TXN_DATE BETWEEN ? AND ? AND IS_ACTIVE = 1
        ");
        $stmt->execute(array($accountId, $startDate, $endDate));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $row = array();
        }
        return array(
            "TOTAL_TXNS" => intval($this->arr($row, "TOTAL_TXNS", 0)),
            "TOTAL_DEBIT" => floatval($this->arr($row, "TOTAL_DEBIT", 0)),
            "TOTAL_CREDIT" => floatval($this->arr($row, "TOTAL_CREDIT", 0)),
            "MATCHED_ROWS" => intval($this->arr($row, "MATCHED_ROWS", 0)),
            "SUGGESTED_ROWS" => intval($this->arr($row, "SUGGESTED_ROWS", 0)),
            "UNMATCHED_ROWS" => intval($this->arr($row, "UNMATCHED_ROWS", 0)),
            "CLOSING_BALANCE" => floatval($this->arr($row, "TOTAL_CREDIT", 0)) - floatval($this->arr($row, "TOTAL_DEBIT", 0))
        );
    }

    private function bestVoucherMatch($txn) {
        $amount = floatval($this->arr($txn, "CREDIT_AMOUNT", 0)) > 0 ? floatval($txn["CREDIT_AMOUNT"]) : floatval($txn["DEBIT_AMOUNT"]);
        if ($amount <= 0) {
            return null;
        }
        $bankLedgerId = intval($this->arr($txn, "BANK_LEDGER_ID", 0));
        $isCredit = floatval($this->arr($txn, "CREDIT_AMOUNT", 0)) > 0;
        $voucherTypes = $isCredit ? array(voucherNames::RECEIPT, voucherNames::SALE) : array(voucherNames::PAYMENT, voucherNames::PURCHASE);
        $date = intval($this->arr($txn, "TXN_DATE", 0));
        $fromDate = $date > 0 ? $date - (86400 * 10) : 0;
        $toDate = $date > 0 ? $date + (86400 * 10) : 9999999999;
        $amountTolerance = 1.00;

        $placeholders = implode(",", array_fill(0, count($voucherTypes), "?"));
        $amountExpr = "(CASE WHEN IFNULL(vm.PAYABLE_AMOUNT, 0) > 0 THEN vm.PAYABLE_AMOUNT WHEN IFNULL(vm.GRAND_TOTAL, 0) > 0 THEN vm.GRAND_TOTAL ELSE vm.TOTAL_AMOUNT END)";
        $bankExpr = $isCredit ? "vm.DR_LEDGER_ID" : "vm.CR_LEDGER_ID";
        $params = array_merge($voucherTypes, array($amount, $amountTolerance, $fromDate, $toDate));
        $bankWhere = "";
        if ($bankLedgerId > 0) {
            $bankWhere = " OR " . $bankExpr . " = ?";
            $params[] = $bankLedgerId;
        }
        $params[] = $amount;

        $sql = "
            SELECT
                vm.ID,
                vm.VCH_NO,
                vm.VCH_TYPE,
                vm.LONGDATE,
                vm.BILL_NO,
                vm.ORDER_NO,
                vm.PARTICULARS,
                vm.NOTES,
                vm.LEDGER_ID,
                vm.DR_LEDGER_ID,
                vm.CR_LEDGER_ID,
                lm.LEDGER_NAME,
                " . $amountExpr . " AS MATCH_AMOUNT
            FROM " . tableName::T_INV_VOUCHER_MASTER . " vm
            LEFT JOIN " . tableName::T_LEDGER_MASTER . " lm ON lm.ID = vm.LEDGER_ID
            WHERE vm.IS_ACTIVE = 1
                AND vm.VCH_TYPE IN (" . $placeholders . ")
                AND ABS(" . $amountExpr . " - ?) <= ?
                AND ((vm.LONGDATE BETWEEN ? AND ?)" . $bankWhere . ")
            ORDER BY ABS(" . $amountExpr . " - ?) ASC, vm.LONGDATE DESC
            LIMIT 25
        ";
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!is_array($rows)) {
            return null;
        }

        $best = null;
        $bestScore = 0;
        foreach ($rows as $voucher) {
            $score = $this->scoreVoucherMatch($txn, $voucher, $amount, $bankLedgerId, $isCredit);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $voucher;
            }
        }
        if (!$best || $bestScore < 65) {
            return null;
        }
        $best["SCORE"] = $bestScore;
        $best["NOTES"] = $this->voucherMatchNotes($best, $bestScore);
        return $best;
    }

    private function scoreVoucherMatch($txn, $voucher, $amount, $bankLedgerId, $isCredit) {
        $score = 45;
        $voucherAmount = floatval($this->arr($voucher, "MATCH_AMOUNT", 0));
        $diff = abs($voucherAmount - $amount);
        if ($diff <= 0.01) {
            $score += 25;
        } elseif ($diff <= 1) {
            $score += 15;
        }
        $bankLedger = $isCredit ? intval($this->arr($voucher, "DR_LEDGER_ID", 0)) : intval($this->arr($voucher, "CR_LEDGER_ID", 0));
        if ($bankLedgerId > 0 && $bankLedger === $bankLedgerId) {
            $score += 15;
        }
        $txnDate = intval($this->arr($txn, "TXN_DATE", 0));
        $voucherDate = intval($this->arr($voucher, "LONGDATE", 0));
        if ($txnDate > 0 && $voucherDate > 0) {
            $days = abs($txnDate - $voucherDate) / 86400;
            if ($days <= 1) {
                $score += 10;
            } elseif ($days <= 7) {
                $score += 5;
            }
        }
        if ($this->textMatchesVoucher($txn, $voucher)) {
            $score += 15;
        }
        if (in_array($this->arr($voucher, "VCH_TYPE", ""), array(voucherNames::RECEIPT, voucherNames::PAYMENT), true)) {
            $score += 5;
        }
        return $score > 100 ? 100 : $score;
    }

    private function textMatchesVoucher($txn, $voucher) {
        $txnText = strtolower(trim($this->arr($txn, "DESCRIPTION", "") . " " . $this->arr($txn, "REFERENCE_NO", "") . " " . $this->arr($txn, "COUNTERPARTY", "")));
        if ($txnText === "") {
            return false;
        }
        $fields = array("VCH_NO", "BILL_NO", "ORDER_NO", "LEDGER_NAME");
        foreach ($fields as $field) {
            $value = strtolower(trim($this->arr($voucher, $field, "")));
            if ($value !== "" && strlen($value) >= 4 && strpos($txnText, $value) !== false) {
                return true;
            }
        }
        $ledgerName = strtolower(trim($this->arr($voucher, "LEDGER_NAME", "")));
        if ($ledgerName !== "") {
            $words = preg_split('/\s+/', $ledgerName);
            foreach ($words as $word) {
                if (strlen($word) >= 5 && strpos($txnText, $word) !== false) {
                    return true;
                }
            }
        }
        return false;
    }

    private function voucherMatchNotes($voucher, $score) {
        $label = trim($this->arr($voucher, "VCH_TYPE", "") . " " . $this->arr($voucher, "VCH_NO", ""));
        if ($label === "") {
            $label = "Voucher #" . intval($this->arr($voucher, "ID", 0));
        }
        return "Possible ERP match: " . $label . " | " . $this->arr($voucher, "LEDGER_NAME", "") . " | score " . number_format($score, 0);
    }

    private function bestRuleMatch($txn) {
        $rules = $this->matchRules();
        foreach ($rules as $rule) {
            $needle = strtolower(trim($this->arr($rule, "MATCH_TEXT", "")));
            $haystack = strtolower(trim($this->arr($txn, "DESCRIPTION", "") . " " . $this->arr($txn, "REFERENCE_NO", "") . " " . $this->arr($txn, "COUNTERPARTY", "")));
            if ($needle !== "" && strpos($haystack, $needle) !== false) {
                return array(
                    "ID" => $rule["ID"],
                    "SCORE" => 60,
                    "NOTES" => "Matched rule: " . $rule["RULE_NAME"]
                );
            }
        }
        return null;
    }

    private function applySuggestedMatch($transactionId, $voucherId, $score, $notes) {
        (new DbCompanySave($this->database))->set_table(tableName::T_BANK_FEED_TRANSACTIONS)->set_columns(array(
            "MATCH_STATUS" => "SUGGESTED",
            "MATCHED_VOUCHER_ID" => intval($voucherId),
            "MATCH_SCORE" => $score,
            "MATCH_NOTES" => $notes,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId
        ))->update(array("ID" => intval($transactionId)));
    }

    private function unmatchedTransactions() {
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT t.*, a.LEDGER_ID AS BANK_LEDGER_ID FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = t.ACCOUNT_ID WHERE t.IS_ACTIVE = 1 AND t.MATCH_STATUS = 'UNMATCHED' ORDER BY t.ID DESC LIMIT 500");
        $stmt->execute(array());
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    private function transactionById($id) {
        $pdo = new TableMigrator($this->database);
        $stmt = $pdo->prepare("SELECT t.*, a.LEDGER_ID, a.BANK_NAME, a.ACCOUNT_NAME FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = t.ACCOUNT_ID WHERE t.ID = ? AND t.IS_ACTIVE = 1 LIMIT 1");
        $stmt->execute(array(intval($id)));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function createAccountingVoucher($auth, $txn, $vchType, $bankLedgerId, $partyLedgerId, $amount, $notes) {
        $vchTypeRow = $this->voucherTypeRow($vchType);
        if (!$vchTypeRow) {
            return 0;
        }
        $next = $this->nextVoucherNo($auth, $vchType);
        $longDate = Dates::get_first_millis(date("Y-m-d", intval($txn["TXN_DATE"])));
        $particulars = ($vchType === voucherNames::RECEIPT ? "Received" : "Paid") . " amount " . number_format($amount, 2) . " from bank feed";
        if ($notes === "") {
            $notes = trim($txn["DESCRIPTION"]);
        }
        $drLedgerId = $vchType === voucherNames::RECEIPT ? $bankLedgerId : $partyLedgerId;
        $crLedgerId = $vchType === voucherNames::RECEIPT ? $partyLedgerId : $bankLedgerId;
        $master = array(
            "VCH_TYPE" => $vchType,
            "VCH_GROUP" => $this->arr($vchTypeRow, "ID", 0),
            "LONGDATE" => $longDate,
            "FYEAR" => $auth->getFy(),
            "SL_NO" => $next["SL_NO"],
            "VCH_NO" => $next["VCH_NO"],
            "DR_LEDGER_ID" => $drLedgerId,
            "CR_LEDGER_ID" => $crLedgerId,
            "LEDGER_ID" => $partyLedgerId,
            "PARTICULARS" => $particulars,
            "NOTES" => $notes,
            "TOTAL_AMOUNT" => $amount,
            "GRAND_TOTAL" => $amount,
            "PAYABLE_AMOUNT" => $amount,
            "MODE" => "BANK_FEED",
            "BILL_NO" => $this->arr($txn, "REFERENCE_NO", ""),
            "BILL_DATE" => date("Y-m-d", intval($txn["TXN_DATE"])),
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "UPDATE_ON" => time(),
            "UPDATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        );
        $voucherId = (new DbCompanySave($this->database))->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns($master)->insert();
        if ($voucherId <= 0) {
            return 0;
        }
        $drId = $this->insertVoucherLine($voucherId, $vchTypeRow, $master, $drLedgerId, $amount, 0, "DR");
        $crId = $this->insertVoucherLine($voucherId, $vchTypeRow, $master, $crLedgerId, 0, $amount, "CR");
        (new DbCompanySave($this->database))->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(array(
            "ACID_DR" => $drId,
            "ACID_CR" => $crId
        ))->update(array("ID" => $voucherId));
        return $voucherId;
    }

    private function insertVoucherLine($voucherId, $vchTypeRow, $master, $ledgerId, $debit, $credit, $crdr) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_INV_VOUCHER)->set_columns(array(
            "MASTER_ID" => $voucherId,
            "MODULE_ID" => $voucherId,
            "MODULE_TYPE" => $master["VCH_TYPE"],
            "LONGDATE" => $master["LONGDATE"],
            "LEDGER_ID_AC" => $ledgerId,
            "VOUCHER_GROUP" => intval($this->arr($vchTypeRow, "ID", 0)),
            "VCH_TYPE" => $this->arr($vchTypeRow, "VOUCHER_NAME", $master["VCH_TYPE"]),
            "VCH_NO" => $master["VCH_NO"],
            "PARTICULARS" => $master["PARTICULARS"],
            "DESCRIPTION" => $master["NOTES"],
            "DEBIT" => $debit,
            "CREDIT" => $credit,
            "CRDR" => $crdr,
            "BALANCE" => $crdr === "DR" ? $debit : -1 * $credit,
            "CREATE_ON" => time(),
            "CREATE_BY" => $this->userId,
            "IS_ACTIVE" => 1
        ))->insert();
    }

    private function voucherTypeRow($vchType) {
        return (new DbCompanyLoader($this->database))->select(array(" * "), tableName::T_INV_VOUCHER_TYPES)->where(array("CATEGORY_NAME" => $vchType, "IS_ACTIVE" => 1))->fetchRow();
    }

    private function nextVoucherNo($auth, $vchType) {
        $old = (new DbCompanyLoader($this->database))->select(array("MAX(SL_NO) AS SL_NO"), tableName::T_INV_VOUCHER_MASTER)
                ->where(array("FYEAR" => $auth->getFy(), "VCH_TYPE" => $vchType))
                ->fetchRow();
        $slNo = intval($this->arr($old, "SL_NO", 0)) + 1;
        return array("SL_NO" => $slNo, "VCH_NO" => $auth->getFy() . "/" . $slNo);
    }

    private function dashboardSummary($pdo) {
        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) AS TOTAL_TXNS,
                SUM(CASE WHEN MATCH_STATUS = 'UNMATCHED' THEN 1 ELSE 0 END) AS UNMATCHED_ROWS,
                SUM(CASE WHEN MATCH_STATUS = 'SUGGESTED' THEN 1 ELSE 0 END) AS SUGGESTED_ROWS,
                SUM(CASE WHEN MATCH_STATUS = 'MATCHED' THEN 1 ELSE 0 END) AS MATCHED_ROWS,
                SUM(CASE WHEN MATCH_STATUS = 'IGNORED' THEN 1 ELSE 0 END) AS IGNORED_ROWS,
                COALESCE(SUM(DEBIT_AMOUNT), 0) AS TOTAL_DEBIT,
                COALESCE(SUM(CREDIT_AMOUNT), 0) AS TOTAL_CREDIT
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . "
            WHERE IS_ACTIVE = 1
        ");
        $stmt->execute(array());
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $row = array();
        }
        return array(
            "TOTAL_TXNS" => intval($this->arr($row, "TOTAL_TXNS", 0)),
            "UNMATCHED_ROWS" => intval($this->arr($row, "UNMATCHED_ROWS", 0)),
            "SUGGESTED_ROWS" => intval($this->arr($row, "SUGGESTED_ROWS", 0)),
            "MATCHED_ROWS" => intval($this->arr($row, "MATCHED_ROWS", 0)),
            "IGNORED_ROWS" => intval($this->arr($row, "IGNORED_ROWS", 0)),
            "TOTAL_DEBIT" => floatval($this->arr($row, "TOTAL_DEBIT", 0)),
            "TOTAL_CREDIT" => floatval($this->arr($row, "TOTAL_CREDIT", 0))
        );
    }

    private function dashboardAccounts($pdo) {
        $stmt = $pdo->prepare("
            SELECT
                a.ID,
                a.BANK_NAME,
                a.ACCOUNT_NAME,
                COUNT(t.ID) AS TOTAL_TXNS,
                COALESCE(SUM(t.DEBIT_AMOUNT), 0) AS TOTAL_DEBIT,
                COALESCE(SUM(t.CREDIT_AMOUNT), 0) AS TOTAL_CREDIT,
                SUM(CASE WHEN t.MATCH_STATUS = 'UNMATCHED' THEN 1 ELSE 0 END) AS UNMATCHED_ROWS,
                SUM(CASE WHEN t.MATCH_STATUS = 'MATCHED' THEN 1 ELSE 0 END) AS MATCHED_ROWS
            FROM " . tableName::T_BANK_FEED_ACCOUNTS . " a
            LEFT JOIN " . tableName::T_BANK_FEED_TRANSACTIONS . " t ON t.ACCOUNT_ID = a.ID AND t.IS_ACTIVE = 1
            WHERE a.IS_ACTIVE = 1
            GROUP BY a.ID, a.BANK_NAME, a.ACCOUNT_NAME
            ORDER BY a.ID DESC
            LIMIT 100
        ");
        $stmt->execute(array());
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    private function dashboardImports($pdo) {
        $stmt = $pdo->prepare("
            SELECT i.*, a.BANK_NAME, a.ACCOUNT_NAME
            FROM " . tableName::T_BANK_FEED_IMPORTS . " i
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = i.ACCOUNT_ID
            WHERE i.IS_ACTIVE = 1
            ORDER BY i.ID DESC
            LIMIT 10
        ");
        $stmt->execute(array());
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : array();
    }

    private function auditImportDetail($pdo, $detail, $importId) {
        $stmt = $pdo->prepare("
            SELECT i.*, a.BANK_NAME, a.ACCOUNT_NAME
            FROM " . tableName::T_BANK_FEED_IMPORTS . " i
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = i.ACCOUNT_ID
            WHERE i.ID = ? LIMIT 1
        ");
        $stmt->execute(array($importId));
        $detail["REFERENCE"] = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt = $pdo->prepare("
            SELECT ID, ROW_NO, TXN_DATE, DESCRIPTION, REFERENCE_NO, DEBIT_AMOUNT, CREDIT_AMOUNT, BALANCE_AMOUNT, MATCH_STATUS, MATCHED_VOUCHER_ID
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . "
            WHERE IMPORT_ID = ?
            ORDER BY ROW_NO ASC, ID ASC
            LIMIT 200
        ");
        $stmt->execute(array($importId));
        $detail["ROWS"] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $pdo->prepare("
            SELECT ID, ROW_NO, TXN_DATE, DESCRIPTION, REFERENCE_NO, DEBIT_AMOUNT, CREDIT_AMOUNT, DUPLICATE_REASON, EXISTING_TXN_ID
            FROM " . tableName::T_BANK_FEED_DUPLICATES . "
            WHERE IMPORT_ID = ? AND IS_ACTIVE = 1
            ORDER BY ROW_NO ASC, ID ASC
            LIMIT 200
        ");
        $stmt->execute(array($importId));
        $detail["DUPLICATES"] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $detail;
    }

    private function auditTransactionDetail($pdo, $detail, $txnId) {
        $stmt = $pdo->prepare("
            SELECT
                t.*,
                a.BANK_NAME,
                a.ACCOUNT_NAME,
                vm.VCH_TYPE AS MATCHED_VOUCHER_TYPE,
                vm.VCH_NO AS MATCHED_VOUCHER_NO,
                vm.PARTICULARS AS MATCHED_VOUCHER_PARTICULARS
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = t.ACCOUNT_ID
            LEFT JOIN " . tableName::T_INV_VOUCHER_MASTER . " vm ON vm.ID = t.MATCHED_VOUCHER_ID
            WHERE t.ID = ? LIMIT 1
        ");
        $stmt->execute(array($txnId));
        $detail["REFERENCE"] = $stmt->fetch(PDO::FETCH_ASSOC);
        return $detail;
    }

    private function auditLockDetail($pdo, $detail, $lockId) {
        $stmt = $pdo->prepare("
            SELECT l.*, a.BANK_NAME, a.ACCOUNT_NAME
            FROM " . tableName::T_BANK_FEED_LOCKS . " l
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = l.ACCOUNT_ID
            WHERE l.ID = ? LIMIT 1
        ");
        $stmt->execute(array($lockId));
        $detail["REFERENCE"] = $stmt->fetch(PDO::FETCH_ASSOC);
        return $detail;
    }

    private function exportReconciliationRows($pdo, $arr) {
        $filter = $this->reconciliationFilter($arr);
        $stmt = $pdo->prepare("
            SELECT
                t.ID,
                t.TXN_DATE,
                a.BANK_NAME,
                a.ACCOUNT_NAME,
                t.DESCRIPTION,
                t.REFERENCE_NO,
                t.CHEQUE_NO,
                t.DEBIT_AMOUNT,
                t.CREDIT_AMOUNT,
                t.BALANCE_AMOUNT,
                t.MATCH_STATUS,
                t.MATCH_SCORE,
                t.MATCH_NOTES,
                vm.VCH_TYPE AS MATCHED_VOUCHER_TYPE,
                vm.VCH_NO AS MATCHED_VOUCHER_NO
            FROM " . tableName::T_BANK_FEED_TRANSACTIONS . " t
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = t.ACCOUNT_ID
            LEFT JOIN " . tableName::T_INV_VOUCHER_MASTER . " vm ON vm.ID = t.MATCHED_VOUCHER_ID
            WHERE " . implode(" AND ", $filter["WHERE"]) . "
            ORDER BY t.TXN_DATE ASC, t.ID ASC
            LIMIT 5000
        ");
        $stmt->execute($filter["PARAMS"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function exportImportRows($pdo, $arr) {
        $scope = $this->exportScope($arr, "i", "CREATE_ON");
        $stmt = $pdo->prepare("
            SELECT
                i.ID,
                i.CREATE_ON,
                a.BANK_NAME,
                a.ACCOUNT_NAME,
                i.FILE_NAME,
                i.IMPORT_STATUS,
                i.TOTAL_ROWS,
                i.IMPORTED_ROWS,
                i.DUPLICATE_ROWS,
                i.FAILED_ROWS,
                i.BALANCE_STATUS,
                i.BALANCE_DIFFERENCE,
                i.CALCULATED_CLOSING_BALANCE,
                i.STATEMENT_CLOSING_BALANCE
            FROM " . tableName::T_BANK_FEED_IMPORTS . " i
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = i.ACCOUNT_ID
            WHERE " . implode(" AND ", $scope["WHERE"]) . "
            ORDER BY i.ID DESC
            LIMIT 5000
        ");
        $stmt->execute($scope["PARAMS"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function exportDuplicateRows($pdo, $arr) {
        $scope = $this->exportScope($arr, "i", "CREATE_ON");
        $stmt = $pdo->prepare("
            SELECT
                d.ID,
                d.ROW_NO,
                d.TXN_DATE,
                a.BANK_NAME,
                a.ACCOUNT_NAME,
                i.FILE_NAME,
                d.DUPLICATE_REASON,
                d.DESCRIPTION,
                d.REFERENCE_NO,
                d.DEBIT_AMOUNT,
                d.CREDIT_AMOUNT,
                d.EXISTING_TXN_ID
            FROM " . tableName::T_BANK_FEED_DUPLICATES . " d
            INNER JOIN " . tableName::T_BANK_FEED_IMPORTS . " i ON i.ID = d.IMPORT_ID
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = d.ACCOUNT_ID
            WHERE d.IS_ACTIVE = 1 AND " . implode(" AND ", $scope["WHERE"]) . "
            ORDER BY d.ID DESC
            LIMIT 5000
        ");
        $stmt->execute($scope["PARAMS"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function exportAuditRows($pdo, $arr) {
        $syncTypes = array("IMPORT_BANK_CSV", "ROLLBACK_BANK_CSV", "CREATE_BANK_VOUCHER", "LOCK_BANK_RECONCILIATION", "UNLOCK_BANK_RECONCILIATION");
        $where = array("APP_CODE = ?", "SYNC_TYPE IN (" . implode(",", array_fill(0, count($syncTypes), "?")) . ")");
        $params = array_merge(array($this->appCode), $syncTypes);
        $startDate = trim($this->arr($arr, "START_DATE", ""));
        $endDate = trim($this->arr($arr, "END_DATE", ""));
        if ($startDate !== "") {
            $where[] = "STARTED_ON >= ?";
            $params[] = Dates::get_first_millis($startDate);
        }
        if ($endDate !== "") {
            $where[] = "STARTED_ON <= ?";
            $params[] = Dates::get_last_millis($endDate);
        }
        $stmt = $pdo->prepare("
            SELECT ID, STARTED_ON, SYNC_TYPE, STATUS, TOTAL_ROWS, SUCCESS_ROWS, FAILED_ROWS, REFERENCE_TYPE, REFERENCE_ID, MESSAGE, CREATE_BY
            FROM " . tableName::T_INTEGRATION_SYNC_LOGS . "
            WHERE " . implode(" AND ", $where) . "
            ORDER BY ID DESC
            LIMIT 5000
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function exportLockRows($pdo, $arr) {
        $scope = $this->exportScope($arr, "l", "START_DATE");
        $endDate = trim($this->arr($arr, "END_DATE", ""));
        if ($endDate !== "") {
            $scope["WHERE"][] = "l.END_DATE <= ?";
            $scope["PARAMS"][] = Dates::get_last_millis($endDate);
        }
        $stmt = $pdo->prepare("
            SELECT
                l.ID,
                a.BANK_NAME,
                a.ACCOUNT_NAME,
                l.START_DATE,
                l.END_DATE,
                l.CLOSING_BALANCE,
                l.LOCK_STATUS,
                l.NOTES,
                l.LOCKED_ON,
                l.LOCKED_BY,
                l.UNLOCKED_ON,
                l.UNLOCKED_BY,
                l.UNLOCK_NOTES
            FROM " . tableName::T_BANK_FEED_LOCKS . " l
            LEFT JOIN " . tableName::T_BANK_FEED_ACCOUNTS . " a ON a.ID = l.ACCOUNT_ID
            WHERE " . implode(" AND ", $scope["WHERE"]) . "
            ORDER BY l.ID DESC
            LIMIT 5000
        ");
        $stmt->execute($scope["PARAMS"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function exportScope($arr, $alias, $dateColumn) {
        $where = array($alias . ".IS_ACTIVE = ?");
        $params = array(1);
        $accountId = intval($this->arr($arr, "ACCOUNT_ID", 0));
        $startDate = trim($this->arr($arr, "START_DATE", ""));
        $endDate = trim($this->arr($arr, "END_DATE", ""));
        if ($accountId > 0) {
            $where[] = $alias . ".ACCOUNT_ID = ?";
            $params[] = $accountId;
        }
        if ($startDate !== "") {
            $where[] = $alias . "." . $dateColumn . " >= ?";
            $params[] = Dates::get_first_millis($startDate);
        }
        if ($endDate !== "") {
            $where[] = $alias . "." . $dateColumn . " <= ?";
            $params[] = Dates::get_last_millis($endDate);
        }
        return array("WHERE" => $where, "PARAMS" => $params);
    }

    private function tablesReady() {
        $db = new TableMigrator($this->database);
        return $db->tableExists(tableName::T_INTEGRATION_CONNECTIONS)
                && $db->tableExists(tableName::T_INTEGRATION_SYNC_LOGS)
                && $db->tableExists(tableName::T_BANK_FEED_ACCOUNTS)
                && $db->tableExists(tableName::T_BANK_FEED_IMPORTS)
                && $db->tableExists(tableName::T_BANK_FEED_TRANSACTIONS)
                && $db->tableExists(tableName::T_BANK_FEED_DUPLICATES)
                && $db->tableExists(tableName::T_BANK_FEED_LOCKS)
                && $db->tableExists(tableName::T_BANK_FEED_MATCH_RULES);
    }

    private function upsertConnection($status, $authType, $lastError = "") {
        $row = (new DbCompanyLoader($this->database))->select(array("ID"), tableName::T_INTEGRATION_CONNECTIONS)->where(array("APP_CODE" => $this->appCode, "IS_ACTIVE" => 1))->fetchRow();
        $data = array("STATUS" => $status, "AUTH_TYPE" => $authType, "LAST_ERROR" => $lastError, "LAST_SYNC_ON" => time(), "UPDATE_ON" => time(), "UPDATE_BY" => $this->userId);
        $save = new DbCompanySave($this->database);
        if ($row) {
            return $save->set_table(tableName::T_INTEGRATION_CONNECTIONS)->set_columns($data)->update(array("ID" => $row["ID"]));
        }
        $data["APP_CODE"] = $this->appCode;
        $data["CREATE_ON"] = time();
        $data["CREATE_BY"] = $this->userId;
        $data["IS_ACTIVE"] = 1;
        return $save->set_table(tableName::T_INTEGRATION_CONNECTIONS)->set_columns($data)->insert();
    }

    private function writeSyncLog($type, $status, $total, $success, $failed, $message, $referenceType = "", $referenceId = 0) {
        return (new DbCompanySave($this->database))->set_table(tableName::T_INTEGRATION_SYNC_LOGS)->set_columns(array(
            "APP_CODE" => $this->appCode,
            "SYNC_TYPE" => $type,
            "STATUS" => $status,
            "TOTAL_ROWS" => $total,
            "SUCCESS_ROWS" => $success,
            "FAILED_ROWS" => $failed,
            "REFERENCE_TYPE" => $referenceType,
            "REFERENCE_ID" => intval($referenceId),
            "MESSAGE" => $message,
            "STARTED_ON" => time(),
            "FINISHED_ON" => time(),
            "CREATE_BY" => $this->userId
        ))->insert();
    }

    private function arr($arr, $key, $default = null) {
        if (is_array($arr) && isset($arr[$key])) {
            return $arr[$key];
        }
        return $default;
    }

    private function response($success = 0, $message = "TXN_FAILED", $rs = array()) {
        return array("SUCCESS" => $success, "MASSAGE" => $message, "RS" => $rs);
    }
}
