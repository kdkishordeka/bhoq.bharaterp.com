<?php

/**
 * Database-backed idempotency store for RMS mutations.
 *
 * The store never creates schema from a normal request. Once the explicit
 * RMS migration gate has passed, callers treat an unavailable store as a
 * hard failure so a mutation cannot proceed without retry protection.
 */
class RmsOperationStore {

    private $pdo;
    private $companyId;
    private $userId;
    private $available = null;

    public function __construct($database, $companyId = 0, $userId = 0, $transactionPdo = null) {
        $this->pdo = ($transactionPdo instanceof PDO) ? $transactionPdo : DbManager::pdo($database);
        $this->companyId = intval($companyId);
        $this->userId = intval($userId);
    }

    public function begin($operationUuid, $endpoint, $payload, $ttl = 86400) {
        $operationUuid = trim(strval($operationUuid));
        $endpoint = trim(strval($endpoint));
        if ($operationUuid === "" || $endpoint === "" || !$this->isAvailable()) {
            return array("STATE" => "DISABLED", "ID" => 0);
        }

        $requestHash = RmsRequestContext::payloadHash($payload);
        $existing = $this->find($operationUuid, $endpoint);
        if ($existing) {
            if (!hash_equals(strval($existing["REQUEST_HASH"]), $requestHash)) {
                return array(
                    "STATE" => "CONFLICT",
                    "ID" => intval($existing["ID"]),
                    "RESPONSE" => RmsResponse::failure("OPERATION_REUSED_WITH_DIFFERENT_PAYLOAD")
                );
            }

            $existingStatus = strtoupper(trim(strval(isset($existing["STATUS"]) ? $existing["STATUS"] : "")));
            $expiresOn = intval(isset($existing["EXPIRES_ON"]) ? $existing["EXPIRES_ON"] : 0);
            if ($existingStatus === "PROCESSING" && $expiresOn > 0 && $expiresOn <= time()) {
                try {
                    $now = time();
                    $reclaim = $this->pdo->prepare(
                            "UPDATE " . tableName::RMS_OPERATION_KEYS . "
                             SET STATUS = 'PROCESSING', RESPONSE_JSON = '', COMPLETE_ON = 0,
                                 EXPIRES_ON = ?, UPDATE_ON = ?, UPDATE_BY = ?
                             WHERE ID = ? AND COMPANY_ID = ? AND STATUS = 'PROCESSING' AND EXPIRES_ON <= ?"
                    );
                    $reclaim->execute(array($now + intval($ttl), $now, $this->userId, intval($existing["ID"]), $this->companyId, $now));
                    if ($reclaim->rowCount() > 0) {
                        return array("STATE" => "NEW", "ID" => intval($existing["ID"]), "REQUEST_HASH" => $requestHash, "RECLAIMED" => 1);
                    }
                    $existing = $this->find($operationUuid, $endpoint);
                    if (!$existing) {
                        return array("STATE" => "DISABLED", "ID" => 0);
                    }
                } catch (PDOException $exception) {
                    return array("STATE" => "DISABLED", "ID" => 0);
                }
            }

            $stored = trim(strval(isset($existing["RESPONSE_JSON"]) ? $existing["RESPONSE_JSON"] : ""));
            if (in_array(strtoupper(trim(strval($existing["STATUS"]))), array("COMPLETE", "FAILED"), true) && $stored !== "") {
                $decoded = json_decode($stored, true);
                if (is_array($decoded)) {
                    $decoded["REPLAYED"] = 1;
                    return array("STATE" => "REPLAY", "ID" => intval($existing["ID"]), "RESPONSE" => $decoded);
                }
            }

            return array(
                "STATE" => "IN_PROGRESS",
                "ID" => intval($existing["ID"]),
                "RESPONSE" => RmsResponse::failure("OPERATION_IN_PROGRESS")
            );
        }

        $now = time();
        $sql = "INSERT INTO " . tableName::RMS_OPERATION_KEYS . "
                (OPERATION_UUID, COMPANY_ID, ENDPOINT, REQUEST_HASH, STATUS, RESPONSE_JSON, CREATE_ON, EXPIRES_ON, CREATE_BY, IS_ACTIVE)
                VALUES (?, ?, ?, ?, 'PROCESSING', '', ?, ?, ?, 1)";
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array($operationUuid, $this->companyId, $endpoint, $requestHash, $now, $now + intval($ttl), $this->userId));
            return array("STATE" => "NEW", "ID" => intval($this->pdo->lastInsertId()), "REQUEST_HASH" => $requestHash);
        } catch (PDOException $exception) {
            // A unique-key race is resolved by reading the row created by the
            // concurrent request. Other failures are reported as disabled;
            // mutation entry points fail closed when they receive that state.
            $existing = $this->find($operationUuid, $endpoint);
            if ($existing) {
                return $this->begin($operationUuid, $endpoint, $payload, $ttl);
            }
            return array("STATE" => "DISABLED", "ID" => 0);
        }
    }

    public function complete($id, $response, $status = "COMPLETE", $transactionPdo = null) {
        $id = intval($id);
        if ($id <= 0 || !$this->isAvailable()) {
            return false;
        }

        $status = in_array(strtoupper(trim(strval($status))), array("COMPLETE", "FAILED"), true) ? strtoupper(trim(strval($status))) : "COMPLETE";
        $json = json_encode(is_array($response) ? $response : array());
        $pdo = $transactionPdo instanceof PDO ? $transactionPdo : $this->pdo;
        $stmt = $pdo->prepare("UPDATE " . tableName::RMS_OPERATION_KEYS . " SET STATUS = ?, RESPONSE_JSON = ?, COMPLETE_ON = ?, UPDATE_ON = ?, UPDATE_BY = ? WHERE ID = ? AND COMPANY_ID = ? AND STATUS = 'PROCESSING'");
        $ok = $stmt->execute(array($status, $json, time(), time(), $this->userId, $id, $this->companyId));
        return $ok && $stmt->rowCount() > 0;
    }

    public function fail($id, $response) {
        return $this->complete($id, $response, "FAILED");
    }

    private function find($operationUuid, $endpoint) {
        $stmt = $this->pdo->prepare("SELECT * FROM " . tableName::RMS_OPERATION_KEYS . " WHERE COMPANY_ID = ? AND OPERATION_UUID = ? AND ENDPOINT = ? AND IS_ACTIVE = 1 ORDER BY ID DESC LIMIT 1");
        $stmt->execute(array($this->companyId, trim(strval($operationUuid)), trim(strval($endpoint))));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : null;
    }

    private function isAvailable() {
        if ($this->available !== null) {
            return $this->available;
        }

        try {
            $driver = strtolower(strval($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)));
            $tableQuery = $driver === "sqlite"
                    ? "SELECT name FROM sqlite_master WHERE type = 'table' AND lower(name) = lower(?)"
                    : "SELECT COUNT(*)
                       FROM information_schema.TABLES
                       WHERE TABLE_SCHEMA = DATABASE()
                         AND TABLE_NAME = ?";
            $stmt = $this->pdo->prepare($tableQuery);
            $stmt->execute(array(tableName::RMS_OPERATION_KEYS));
            if ($driver === "sqlite") {
                $this->available = $stmt->fetchColumn() !== false;
            } else {
                $this->available = intval($stmt->fetchColumn()) > 0;
            }
        } catch (Exception $exception) {
            $this->available = false;
        }

        return $this->available;
    }
}

