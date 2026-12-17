<?php

require_once __DIR__ . '/GstDocumentWritePolicy.php';
require_once __DIR__ . '/GstDocumentRegisterFilters.php';
require_once __DIR__ . '/GstDocumentStatus.php';

final class GstDocumentStore {
    const OPERATION_LEASE_SECONDS = 120;
    private $pdo;
    private $companyId;
    private $includeLegacy;

    public function __construct(PDO $pdo, $companyId = 0, $includeLegacy = false) {
        $this->pdo = $pdo;
        $this->companyId = (int)$companyId;
        $this->includeLegacy = $includeLegacy;
    }

    public function install() {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS GST_DOCUMENTS (
            ID BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            COMPANY_ID BIGINT UNSIGNED NOT NULL DEFAULT 0, PROVIDER VARCHAR(16) NOT NULL DEFAULT 'clear',
            ENVIRONMENT VARCHAR(10) NOT NULL, KIND VARCHAR(3) NOT NULL, GSTIN VARCHAR(15) NOT NULL,
            FINANCIAL_YEAR SMALLINT UNSIGNED NOT NULL, DOCUMENT_TYPE VARCHAR(3) NOT NULL,
            DOCUMENT_KEY VARCHAR(16) NOT NULL, DOCUMENT_NUMBER VARCHAR(16) NOT NULL, DOCUMENT_DATE DATE NOT NULL,
            PAYLOAD MEDIUMTEXT NOT NULL, HAS_GOODS TINYINT NOT NULL, LINKED_IRN_ID BIGINT UNSIGNED NULL, SALE_ID BIGINT UNSIGNED NULL,
            STATUS VARCHAR(12) NOT NULL DEFAULT 'NEW', REFERENCE VARCHAR(64) NULL,
            ISSUED_AT VARCHAR(40) NULL, VALID_UNTIL VARCHAR(40) NULL, ACK_NUMBER VARCHAR(32) NULL,
            IS_PART_A TINYINT NOT NULL DEFAULT 0, VALID_UNTIL_AT BIGINT NULL,
            CANCELLED_AT VARCHAR(40) NULL, SIGNED_INVOICE MEDIUMTEXT NULL, SIGNED_QR TEXT NULL,
            OPERATION_STATE VARCHAR(12) NOT NULL DEFAULT 'READY', LAST_ACTION VARCHAR(24) NOT NULL DEFAULT '',
            OPERATION_ID BIGINT UNSIGNED NULL, STARTED_AT BIGINT UNSIGNED NOT NULL DEFAULT 0, PENDING_EFFECT MEDIUMTEXT NULL,
            MESSAGE VARCHAR(500) NOT NULL DEFAULT '', UPDATED_AT BIGINT UNSIGNED NOT NULL DEFAULT 0,
            UNIQUE KEY UQ_GST_DOCUMENT (COMPANY_ID, ENVIRONMENT, GSTIN, KIND, FINANCIAL_YEAR, DOCUMENT_TYPE, DOCUMENT_KEY),
            UNIQUE KEY UQ_GST_REFERENCE (COMPANY_ID, ENVIRONMENT, GSTIN, KIND, REFERENCE),
            KEY IDX_GST_REGISTER (COMPANY_ID, ENVIRONMENT, GSTIN, ID), KEY IDX_GST_LINK (LINKED_IRN_ID),
            UNIQUE KEY UQ_GST_SALE (COMPANY_ID, ENVIRONMENT, KIND, SALE_ID)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        if (!$this->supportsProfiles()) {
            try {
                $this->pdo->exec("ALTER TABLE GST_DOCUMENTS
                    ADD COLUMN COMPANY_ID BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    ADD COLUMN PROVIDER VARCHAR(16) NOT NULL DEFAULT 'clear',
                    DROP INDEX UQ_GST_DOCUMENT, DROP INDEX UQ_GST_REFERENCE, DROP INDEX IDX_GST_REGISTER,
                    ADD UNIQUE KEY UQ_GST_DOCUMENT (COMPANY_ID, ENVIRONMENT, GSTIN, KIND, FINANCIAL_YEAR, DOCUMENT_TYPE, DOCUMENT_KEY),
                    ADD UNIQUE KEY UQ_GST_REFERENCE (COMPANY_ID, ENVIRONMENT, GSTIN, KIND, REFERENCE),
                    ADD KEY IDX_GST_REGISTER (COMPANY_ID, ENVIRONMENT, GSTIN, ID)");
            } catch (PDOException $error) {
                if (!$this->supportsProfiles()) {
                    throw $error;
                }
            }
        }
        if (!$this->supportsSaleLinks()) {
            try {
                $this->pdo->exec("ALTER TABLE GST_DOCUMENTS ADD COLUMN SALE_ID BIGINT UNSIGNED NULL,
                    ADD UNIQUE KEY UQ_GST_SALE (COMPANY_ID, ENVIRONMENT, KIND, SALE_ID)");
            } catch (PDOException $error) {
                if (!$this->supportsSaleLinks()) {
                    throw $error;
                }
            }
        }
        if (!$this->supportsPendingEffects()) {
            try {
                $this->pdo->exec('ALTER TABLE GST_DOCUMENTS ADD COLUMN PENDING_EFFECT MEDIUMTEXT NULL');
            } catch (PDOException $error) {
                if (!$this->supportsPendingEffects()) {
                    throw $error;
                }
            }
        }
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS GST_DOCUMENT_EVENTS (
            ID BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            DOCUMENT_ID BIGINT UNSIGNED NOT NULL, ACTOR_ID BIGINT UNSIGNED NOT NULL,
            ACTION VARCHAR(24) NOT NULL, OUTCOME VARCHAR(12) NOT NULL,
            MESSAGE VARCHAR(500) NOT NULL DEFAULT '', CREATED_AT BIGINT UNSIGNED NOT NULL,
            KEY IDX_GST_EVENT_DOCUMENT (DOCUMENT_ID, ID),
            CONSTRAINT FK_GST_EVENT_DOCUMENT FOREIGN KEY (DOCUMENT_ID) REFERENCES GST_DOCUMENTS(ID)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function isInstalled() {
        $query = $this->pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('GST_DOCUMENTS', 'GST_DOCUMENT_EVENTS')");
        return (int)$query->fetchColumn() === 2;
    }

    public function supportsProfiles() {
        $query = $this->pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'GST_DOCUMENTS' AND COLUMN_NAME IN ('COMPANY_ID', 'PROVIDER')");
        return (int)$query->fetchColumn() === 2;
    }

    public function registeredGstins($environment) {
        return $this->execute('SELECT DISTINCT GSTIN FROM GST_DOCUMENTS WHERE ' . $this->companyCondition() . ' AND ENVIRONMENT = ?', [$this->companyId, $environment])->fetchAll(PDO::FETCH_COLUMN);
    }

    public function supportsSaleLinks() {
        $query = $this->pdo->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'GST_DOCUMENTS' AND INDEX_NAME = 'UQ_GST_SALE'");
        return (int)$query->fetchColumn() === 4;
    }

    public function supportsPendingEffects() {
        $query = $this->pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'GST_DOCUMENTS' AND COLUMN_NAME = 'PENDING_EFFECT'");
        return (int)$query->fetchColumn() === 1;
    }

    public function saleBill($environment, $saleId) {
        return $this->saleDocument($environment, 'EWB', $saleId);
    }

    public function saleDocument($environment, $kind, $saleId) {
        return $this->execute('SELECT * FROM GST_DOCUMENTS WHERE COMPANY_ID = ? AND ENVIRONMENT = ? AND KIND = ? AND SALE_ID = ?', [
            $this->companyId, $environment, $kind, $saleId,
        ])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function saleIsProtected($saleId) {
        return (bool)$this->execute("SELECT 1 FROM GST_DOCUMENTS WHERE COMPANY_ID = ? AND ENVIRONMENT = 'production' AND SALE_ID = ?
            AND (STATUS IN ('REGISTERED', 'PART_A', 'CANCELLED') OR OPERATION_STATE IN ('SENDING', 'REVIEW')) LIMIT 1", [$this->companyId, $saleId])->fetchColumn();
    }

    public function lockSale($saleId) {
        $key = 'dulon_gst_sale_' . $this->companyId . '_' . (int)$saleId;
        if ((int)$this->execute('SELECT GET_LOCK(?, 2)', [$key])->fetchColumn() !== 1) {
            throw new DomainException('Another request is updating this sale. Reload it and try again.');
        }
        register_shutdown_function(function () use ($key) {
            try {
                $this->execute('SELECT RELEASE_LOCK(?)', [$key]);
            } catch (Exception $error) {
                error_log('GST sale lock release failed: ' . get_class($error));
            }
        });
    }

    public function legacySaleIrn($saleId) {
        return $this->execute("SELECT IRN FROM EWAYBILL_EINVOICE WHERE INVOICE_ID = ?
            AND (COMPANY_ID = ? OR COMPANY_ID = 0 OR COMPANY_ID IS NULL) AND IRN IS NOT NULL AND IRN <> '' LIMIT 1",
            [$saleId, $this->companyId])->fetchColumn();
    }

    public function legacySaleBill($saleId) {
        if (!$this->includeLegacy) {
            return null;
        }
        try {
            return $this->execute("SELECT EWB_NO AS EWAY_BILL_NO, EWB_DATE AS EWAY_BILL_DATE,
                EWB_VALID_TILL AS EWAY_BILL_VALID_TILL, EWB_STATUS AS EWAY_BILL_STATUS, EWAYBILL_PDF_URL AS EWAY_BILL_PDF_URL
                FROM EWAYBILL_EINVOICE WHERE INVOICE_ID = ? AND (COMPANY_ID = ? OR COMPANY_ID = 0 OR COMPANY_ID IS NULL)
                AND IS_ACTIVE = 1 AND EWB_NO IS NOT NULL AND EWB_NO NOT IN ('', '0') ORDER BY ID DESC LIMIT 1", [
                $saleId, $this->companyId,
            ])->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $error) {
            if ((string)$error->getCode() !== '42S02') {
                throw $error;
            }
            return null;
        }
    }

    public function recordGstin($environment, $id) {
        return $this->execute('SELECT GSTIN FROM GST_DOCUMENTS WHERE ' . $this->companyCondition() . ' AND ENVIRONMENT = ? AND ID = ?', [$this->companyId, $environment, $id])->fetchColumn() ?: '';
    }

    public function find($environment, $gstin, $id, $lock = false) {
        $statement = $this->execute('SELECT * FROM GST_DOCUMENTS WHERE ' . $this->companyCondition() . ' AND ENVIRONMENT = ? AND GSTIN = ? AND ID = ?' . ($lock ? ' FOR UPDATE' : ''), [$this->companyId, $environment, $gstin, $id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function listDocuments($environment, $gstin, $before, array $kinds, $warehouseUser = 0, array $filters = [], DateTimeImmutable $now = null) {
        $columns = 'ID, KIND, DOCUMENT_TYPE, DOCUMENT_NUMBER, DOCUMENT_DATE, STATUS, REFERENCE, OPERATION_STATE, LAST_ACTION, STARTED_AT, UPDATED_AT, VALID_UNTIL, IS_PART_A, VALID_UNTIL_AT';
        if (isset($filters['kind'])) {
            $kinds = array_values(array_intersect($kinds, [$filters['kind']]));
        }
        $status = $filters['status'] ?? '';
        if (in_array($status, ['part_a', 'expiring'], true)) {
            $kinds = array_values(array_intersect($kinds, ['EWB']));
        }
        if (!$kinds) {
            return [];
        }
        $identifier = $filters['identifier'] ?? null;
        $shortDateRange = isset($filters['date_from'], $filters['date_to']) &&
            $filters['date_to'] <= (new DateTimeImmutable($filters['date_from']))->modify('+31 days')->format('Y-m-d');
        $splitReview = $status === 'review' && $identifier === null && !isset($filters['date_from']) && !isset($filters['date_to']);
        $params = array_merge([$environment, $gstin], $kinds);
        $kindsSql = implode(', ', array_fill(0, count($kinds), '?'));
        $index = '';
        if (($before > 0 || $this->includeLegacy) && !$filters && !$warehouseUser && count($kinds) === 2) {
            // Start each backward scan at the cursor, within one company scope.
            $index = ' FORCE INDEX (IDX_GST_REGISTER)';
        } elseif ($shortDateRange && $identifier === null && $status === '') {
            // A bounded historical date window reads fewer rows than walking backward through recent IDs.
            $index = ' FORCE INDEX (IDX_GST_REGISTER_DATE)';
        } elseif ($splitReview) {
            $index = ' FORCE INDEX (IDX_GST_REGISTER_OPERATION)';
        }
        $query = "SELECT $columns FROM GST_DOCUMENTS$index WHERE COMPANY_ID = ? AND ENVIRONMENT = ? AND GSTIN = ? AND KIND IN ($kindsSql)";
        if ($warehouseUser > 0) {
            $query .= ' AND (SALE_ID IS NULL OR EXISTS (SELECT 1 FROM ' . tableName::T_INV_VOUCHER_MASTER . ' sale
                WHERE sale.ID = GST_DOCUMENTS.SALE_ID AND sale.VCH_TYPE = ? AND sale.GODOWN_ID > 0 AND (
                    NOT EXISTS (SELECT 1 FROM ' . tableName::T_USER_GODOWN_MAPPING . ' m WHERE m.USER_ID = ?)
                    OR EXISTS (SELECT 1 FROM ' . tableName::T_USER_GODOWN_MAPPING . ' m WHERE m.USER_ID = ? AND m.GODOWN_ID = sale.GODOWN_ID AND m.CAN_VIEW = 1)
                )))';
            array_push($params, 'SALE', $warehouseUser, $warehouseUser);
        }
        if (isset($filters['date_from'])) {
            $query .= ' AND DOCUMENT_DATE >= ?';
            $params[] = $filters['date_from'];
        }
        if (isset($filters['date_to'])) {
            $query .= ' AND DOCUMENT_DATE <= ?';
            $params[] = $filters['date_to'];
        }
        $timestamp = $now ? $now->getTimestamp() : time();
        switch ($status) {
            case 'review':
                if (!$splitReview) {
                    $query .= " AND (OPERATION_STATE = 'REVIEW' OR (OPERATION_STATE = 'SENDING' AND STARTED_AT <= ?))";
                    $params[] = $timestamp - self::OPERATION_LEASE_SECONDS;
                }
                break;
            case 'rejected':
                $query .= " AND OPERATION_STATE = 'REJECTED'";
                break;
            case 'part_a':
                $query .= ' AND IS_PART_A = 1';
                break;
            case 'expiring':
                $query .= " AND STATUS = 'REGISTERED' AND IS_PART_A = 0 AND VALID_UNTIL_AT BETWEEN ? AND ?";
                array_push($params, $timestamp, $timestamp + 86400);
                break;
        }
        if ($before > 0) {
            $query .= ' AND ID < CAST(? AS UNSIGNED)';
            $params[] = $before;
        }
        $lookups = $identifier === null ? [['', []]] : self::registerIdentifierLookups($identifier, $kinds);
        if ($splitReview) {
            // Each operation state yields its own newest matches before combining the two pages.
            $lookups = [
                [" AND OPERATION_STATE = 'REVIEW'", []],
                [" AND OPERATION_STATE = 'SENDING' AND STARTED_AT <= ?", [$timestamp - self::OPERATION_LEASE_SECONDS]],
            ];
        }
        if (!$lookups) {
            return [];
        }
        // Each scope can use its own ordered range and return only one page.
        $companies = $this->includeLegacy && $this->companyId ? [$this->companyId, 0] : [$this->companyId];
        $branches = $bindings = [];
        foreach ($companies as $company) {
            foreach ($lookups as list($condition, $values)) {
                $branches[] = $query . $condition . ' ORDER BY ID DESC LIMIT 26';
                $bindings = array_merge($bindings, [$company], $params, $values);
            }
        }
        $sql = $branches[0];
        if (count($branches) > 1) {
            // A numeric identifier can match the document number and the portal reference on the same row.
            $union = $identifier !== null && count($lookups) > 1 ? ' UNION DISTINCT ' : ' UNION ALL ';
            $sql = '(' . implode(')' . $union . '(', $branches) . ') ORDER BY ID DESC LIMIT 26';
        }
        return $this->execute($sql, $bindings)->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function registerIdentifierLookups($identifier, array $kinds) {
        $lookups = [];
        if (GstDocumentRegisterFilters::isDocumentNumber($identifier)) {
            $lookups[] = [' AND DOCUMENT_KEY = ?', [strtoupper($identifier)]];
        }
        if (GstDocumentRegisterFilters::isReference($identifier)) {
            $kind = strlen($identifier) === 64 ? 'IRN' : 'EWB';
            if (in_array($kind, $kinds, true)) {
                $lookups[] = [' AND KIND = ? AND REFERENCE = ?', [$kind, strtolower($identifier)]];
            }
        }
        return $lookups;
    }

    public function history($id) {
        return $this->execute('SELECT e.ACTION, e.OUTCOME, e.ACTOR_ID, e.MESSAGE, e.CREATED_AT FROM GST_DOCUMENT_EVENTS e JOIN GST_DOCUMENTS d ON d.ID = e.DOCUMENT_ID WHERE ' . $this->companyCondition('d.') . ' AND e.DOCUMENT_ID = ? ORDER BY e.ID DESC LIMIT 20', [$this->companyId, $id])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function related($row, $kind, $lock = false) {
        $query = 'SELECT * FROM GST_DOCUMENTS WHERE ' . $this->companyCondition() . ' AND ENVIRONMENT = ? AND GSTIN = ? AND KIND = ? AND FINANCIAL_YEAR = ? AND DOCUMENT_TYPE = ? AND DOCUMENT_KEY = ? ORDER BY COMPANY_ID DESC LIMIT 1';
        return $this->execute($query . ($lock ? ' FOR UPDATE' : ''), [
            $this->companyId, $row['ENVIRONMENT'], $row['GSTIN'], $kind, $row['FINANCIAL_YEAR'], $row['DOCUMENT_TYPE'], $row['DOCUMENT_KEY'],
        ])->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function transaction(callable $work) {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();
            return $result;
        } finally {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
        }
    }

    public function reserve($environment, array $document, $linkedId = null, $provider = 'clear', $saleId = null) {
        $payload = GstDocumentInput::encodeJson($document['payload']);
        $key = strtoupper($document['document_number']);
        $row = null;
        if ($this->includeLegacy) {
            $legacy = $this->execute('SELECT * FROM GST_DOCUMENTS WHERE COMPANY_ID = 0 AND ENVIRONMENT = ? AND GSTIN = ? AND KIND = ? AND FINANCIAL_YEAR = ? AND DOCUMENT_TYPE = ? AND DOCUMENT_KEY = ?', [
                $environment, $document['gstin'], $document['kind'], $document['financial_year'], $document['document_type'], $key,
            ])->fetch(PDO::FETCH_ASSOC);
            if ($legacy) {
                $row = $this->find($environment, $document['gstin'], $legacy['ID'], true);
            }
        }
        if (!$row) {
            $columns = 'COMPANY_ID, PROVIDER, ENVIRONMENT, KIND, GSTIN, FINANCIAL_YEAR, DOCUMENT_TYPE, DOCUMENT_KEY, DOCUMENT_NUMBER, DOCUMENT_DATE, PAYLOAD, HAS_GOODS, LINKED_IRN_ID, UPDATED_AT';
            $params = [
                $this->companyId, $provider, $environment, $document['kind'], $document['gstin'], $document['financial_year'], $document['document_type'], $key,
                $document['document_number'], $document['document_date'], $payload, (int)$document['has_goods'], $linkedId, time(),
            ];
            if ($saleId !== null) {
                $columns .= ', SALE_ID';
                $params[] = $saleId;
            }
            $placeholders = implode(', ', array_fill(0, count($params), '?'));
            $this->execute("INSERT INTO GST_DOCUMENTS ($columns) VALUES ($placeholders) ON DUPLICATE KEY UPDATE ID = LAST_INSERT_ID(ID)", $params);
            $row = $this->find($environment, $document['gstin'], (int)$this->pdo->lastInsertId(), true);
        }
        if (!$row || ($saleId !== null && ($row['DOCUMENT_KEY'] !== $key || $row['DOCUMENT_TYPE'] !== $document['document_type'] ||
            (int)$row['FINANCIAL_YEAR'] !== (int)$document['financial_year'] || $row['DOCUMENT_DATE'] !== $document['document_date'] ||
            (!empty($row['SALE_ID']) && (int)$row['SALE_ID'] !== (int)$saleId)))) {
            throw new DomainException('This sale or document number already has a register record. Check its status in the register.');
        }
        $id = $row['ID'];
        if ($row['STATUS'] !== 'NEW' || !in_array($row['OPERATION_STATE'], ['READY', 'REJECTED'], true)) {
            throw new DomainException('This document already has a submission. Open it in the register to see the current state.');
        }
        if ($saleId === null && !empty($row['SALE_ID'])) {
            throw new DomainException('Open the linked sale to retry generation with its saved invoice details.');
        }
        if ($row['PROVIDER'] !== $provider) {
            throw new DomainException('Open the existing register record to retry with its original provider.');
        }
        if ($saleId !== null && empty($row['SALE_ID']) && (int)$row['COMPANY_ID'] === $this->companyId) {
            $this->execute('UPDATE GST_DOCUMENTS SET SALE_ID = ? WHERE ID = ?', [$saleId, $id]);
        }
        $this->execute('UPDATE GST_DOCUMENTS SET DOCUMENT_NUMBER = ?, DOCUMENT_DATE = ?, PAYLOAD = ?, HAS_GOODS = ?, LINKED_IRN_ID = ? WHERE ID = ?', [
            $document['document_number'], $document['document_date'], $payload, (int)$document['has_goods'], $linkedId, $id,
        ]);
        return $this->find($environment, $document['gstin'], $id, true);
    }

    public function unresolvedMutation(array $row) {
        $operation = $this->execute("SELECT ACTION, OUTCOME FROM GST_DOCUMENT_EVENTS WHERE DOCUMENT_ID = ?
            AND ID > COALESCE((SELECT MAX(ID) FROM GST_DOCUMENT_EVENTS WHERE DOCUMENT_ID = ? AND ACTION IN ('fetch_irn', 'fetch_ewb') AND OUTCOME = 'CONFIRMED'), 0)
            AND ACTION IN ('cancel_irn', 'cancel_ewb', 'part_b', 'update_transporter', 'extend_validity') ORDER BY ID DESC LIMIT 1", [$row['ID'], $row['ID']])->fetch(PDO::FETCH_ASSOC);
        return $operation && in_array($operation['OUTCOME'], ['UNKNOWN', 'SENDING'], true) ? $operation['ACTION'] : null;
    }

    public function start(array $row, $action, $actor, array $expectedEffect = []) {
        $now = time();
        if ($row['OPERATION_STATE'] === 'SENDING') {
            if ($row['STARTED_AT'] > $now - self::OPERATION_LEASE_SECONDS || !in_array($action, ['fetch_irn', 'fetch_ewb'], true)) {
                throw new DomainException('An operation is still in progress. Refresh its status in two minutes.');
            }
            $this->execute("UPDATE GST_DOCUMENT_EVENTS SET OUTCOME = 'UNKNOWN', MESSAGE = ? WHERE ID = ? AND OUTCOME = 'SENDING'", ['The application did not record a provider result.', $row['OPERATION_ID']]);
        }
        $this->execute("INSERT INTO GST_DOCUMENT_EVENTS (DOCUMENT_ID, ACTOR_ID, ACTION, OUTCOME, CREATED_AT) VALUES (?, ?, ?, 'SENDING', ?)", [$row['ID'], $actor, $action, $now]);
        $operation = (int)$this->pdo->lastInsertId();
        $effect = $expectedEffect ? GstDocumentInput::encodeJson($expectedEffect) : null;
        $this->execute("UPDATE GST_DOCUMENTS SET OPERATION_STATE = 'SENDING', OPERATION_ID = ?, LAST_ACTION = ?, STARTED_AT = ?, UPDATED_AT = ?,
            PENDING_EFFECT = COALESCE(?, PENDING_EFFECT) WHERE ID = ?", [$operation, $action, $now, $now, $effect, $row['ID']]);
        return $operation;
    }

    public function finish(array $row, $operation, array $result, $lookup) {
        $this->transaction(function () use ($row, $operation, $result, $lookup) {
            $latest = $this->find($row['ENVIRONMENT'], $row['GSTIN'], $row['ID'], true);
            if (!$latest || (int)$latest['OPERATION_ID'] !== $operation || $latest['OPERATION_STATE'] !== 'SENDING') {
                throw new DomainException('A newer operation updated this document. Reload the register.');
            }
            $outcome = $result['outcome'];
            $message = isset($result['message']) ? $result['message'] : '';
            if ($outcome === 'CONFIRMED') {
                $validUntil = self::field($result, 'valid_until');
                list($partA, $validUntilAt) = GstDocumentStatus::registerFields(array_replace($latest, [
                    'STATUS' => $result['status'], 'VALID_UNTIL' => $validUntil ?? $latest['VALID_UNTIL'],
                ]));
                $this->execute('UPDATE GST_DOCUMENTS SET STATUS = ?, REFERENCE = ?, ISSUED_AT = COALESCE(?, ISSUED_AT), VALID_UNTIL = COALESCE(?, VALID_UNTIL),
                    IS_PART_A = ?, VALID_UNTIL_AT = ?, ACK_NUMBER = COALESCE(?, ACK_NUMBER), CANCELLED_AT = COALESCE(?, CANCELLED_AT),
                    SIGNED_INVOICE = COALESCE(?, SIGNED_INVOICE), SIGNED_QR = COALESCE(?, SIGNED_QR) WHERE ID = ?', [
                    $result['status'], $result['reference'], self::field($result, 'issued_at'), $validUntil, $partA, $validUntilAt,
                    self::field($result, 'ack_number'), self::field($result, 'cancelled_at'), self::field($result, 'signed_invoice'), self::field($result, 'signed_qr'), $row['ID'],
                ]);
                if ($this->includeLegacy && (int)$latest['COMPANY_ID'] === $this->companyId && $latest['SALE_ID'] && $latest['ENVIRONMENT'] === 'production' &&
                    GstDocumentWritePolicy::isManaged($this->companyId, $latest['ENVIRONMENT'], $latest['GSTIN'], $latest['KIND'])) {
                    $this->projectSale($latest, $result);
                }
            }
            $state = ['CONFIRMED' => 'READY', 'REJECTED' => 'REJECTED', 'UNKNOWN' => 'REVIEW'][$outcome];
            if ($lookup && $outcome !== 'CONFIRMED') {
                $state = $row['OPERATION_STATE'] === 'SENDING' ? 'REVIEW' : $row['OPERATION_STATE'];
            }
            $this->execute('UPDATE GST_DOCUMENT_EVENTS SET OUTCOME = ?, MESSAGE = ? WHERE ID = ?', [$outcome, $message, $operation]);
            $clearEffect = $outcome === 'CONFIRMED' || (!$lookup && $outcome === 'REJECTED');
            $this->execute('UPDATE GST_DOCUMENTS SET OPERATION_STATE = ?, MESSAGE = ?, UPDATED_AT = ?, PENDING_EFFECT = ? WHERE ID = ?', [
                $state, $message, time(), $clearEffect ? null : $latest['PENDING_EFFECT'], $row['ID'],
            ]);
        });
    }

    private function projectSale(array $row, array $result) {
        if ($row['KIND'] === 'IRN') {
            $this->execute('UPDATE ' . tableName::T_INV_VOUCHER_MASTER . ' SET IRN_NO = ?, E_INVOICE_STATUS = ?,
                ACK_NO = COALESCE(?, ACK_NO), ACK_DATE = COALESCE(?, ACK_DATE), QR_CODE_STRING = COALESCE(?, QR_CODE_STRING) WHERE ID = ? AND VCH_TYPE = ? AND IS_ACTIVE = 1', [
                $result['reference'], $result['status'] === 'CANCELLED' ? 'CANCELLED' : 'CONVERTED', self::field($result, 'ack_number'),
                self::field($result, 'issued_at'), self::field($result, 'signed_qr'), $row['SALE_ID'], 'SALE',
            ]);
            return;
        }
        $this->execute('UPDATE ' . tableName::T_INV_VOUCHER_MASTER . ' SET EWAY_BILL_NO = ?, EWAY_BILL_STATUS = ?,
            EWAY_BILL_DATE = COALESCE(?, EWAY_BILL_DATE), EWAY_BILL_VALID_TILL = COALESCE(?, EWAY_BILL_VALID_TILL),
            EWAY_BILL_VALID_UPTO = COALESCE(?, EWAY_BILL_VALID_UPTO), EWAY_BILL_CANCEL_DATE = COALESCE(?, EWAY_BILL_CANCEL_DATE)
            WHERE ID = ? AND VCH_TYPE = ? AND IS_ACTIVE = 1', [
            $result['reference'], ['REGISTERED' => 'ACT', 'CANCELLED' => 'CNL', 'PART_A' => 'PART_A'][$result['status']] ?? $result['status'],
            self::field($result, 'issued_at'), self::field($result, 'valid_until'), self::field($result, 'valid_until'),
            self::field($result, 'cancelled_at'), $row['SALE_ID'], 'SALE',
        ]);
    }

    private static function field(array $result, $key) {
        return !empty($result[$key]) ? $result[$key] : null;
    }

    private function companyCondition($alias = '') {
        return $alias . 'COMPANY_ID ' . ($this->includeLegacy ? 'IN (0, ?)' : '= ?');
    }

    private function execute($sql, array $values) {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($values);
        return $statement;
    }
}
