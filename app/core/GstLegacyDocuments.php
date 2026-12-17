<?php

require_once __DIR__ . '/GstDocumentInput.php';
require_once __DIR__ . '/GstDocumentMigrations.php';

final class GstLegacyDocuments {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function run($companyId, $environment, $gstin, $provider, $after, $through, $limit, $write) {
        $validGstin = $environment === 'sandbox' && is_string($gstin)
            ? preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D', $gstin) : GstDocumentInput::isGstin($gstin);
        if ($companyId <= 0 || !in_array($environment, ['production', 'sandbox'], true)
            || !$validGstin || !in_array($provider, ['mygstcafe', 'clear'], true)
            || $after < 0 || $limit < 1 || $limit > 100 || ($through !== null && $through < $after) || ($write && $through === null)) {
            throw new InvalidArgumentException('Supply a company, environment, GSTIN, provider, valid ID range and a batch size from 1 to 100.');
        }
        if (!GstDocumentMigrations::isCurrent($this->pdo)) {
            throw new RuntimeException('Apply the GST document schema before reconciliation.');
        }
        if ($through === null) {
            $through = (int)$this->execute('SELECT COALESCE(MAX(ID), 0) FROM EWAYBILL_EINVOICE
                WHERE (COMPANY_ID = ? OR COMPANY_ID IS NULL OR COMPANY_ID = 0) AND SELLER_GSTIN = ?',
                [$companyId, $gstin])->fetchColumn();
            $through = max($through, $after);
        }

        $ids = $this->execute('SELECT ID FROM EWAYBILL_EINVOICE WHERE COMPANY_ID = ? AND SELLER_GSTIN = ? AND ID > ? AND ID <= ? ORDER BY ID LIMIT ' . ($limit + 1),
            [$companyId, $gstin, $after, $through])->fetchAll(PDO::FETCH_COLUMN);
        $hasMore = count($ids) > $limit;
        $rows = [];
        $scopedStore = new GstDocumentStore($this->pdo, $companyId);
        foreach (array_slice($ids, 0, $limit) as $id) {
            $id = (int)$id;
            try {
                $work = function () use ($companyId, $environment, $gstin, $provider, $id, $write) {
                    return $this->inspectRow($companyId, $environment, $gstin, $provider, $id, $write);
                };
                $rows[] = $write ? $scopedStore->transaction($work) : $work();
            } catch (DomainException $error) {
                $rows[] = ['id' => $id, 'outcome' => 'conflict', 'reason' => $error->getMessage()];
            } catch (PDOException $error) {
                if ((string)$error->getCode() !== '23000') {
                    throw $error;
                }
                $rows[] = ['id' => $id, 'outcome' => 'conflict', 'reason' => 'concurrent_register_conflict'];
            }
        }
        $unscoped = (int)$this->execute('SELECT COUNT(*) FROM EWAYBILL_EINVOICE
            WHERE SELLER_GSTIN = ? AND (COMPANY_ID IS NULL OR COMPANY_ID = 0) AND ID > ? AND ID <= ?',
            [$gstin, 0, $through])->fetchColumn();
        return [
            'mode' => $write ? 'backfill' : 'reconcile',
            'company_id' => $companyId, 'environment' => $environment, 'gstin' => $gstin, 'provider' => $provider,
            'after_id' => $after, 'through_id' => $through, 'next_after_id' => $hasMore ? end($rows)['id'] : null,
            'unscoped_legacy_rows_through_id' => $unscoped, 'rows' => $rows,
        ];
    }

    private function inspectRow($companyId, $environment, $gstin, $provider, $id, $write) {
        $lock = $write ? ' FOR UPDATE' : '';
        $source = $this->execute('SELECT ID, INVOICE_ID, USER_GSTIN, DOCUMENT_TYPE, DOCUMENT_NUMBER, DOCUMENT_DATE,
            IRN, IRN_STATUS, ACK_NO, ACK_DATE, IRN_CANCEL_DATE, IS_CANCELLED, SIGNED_INVOICE, SIGNED_QR_CODE,
            EWB_NO, EWB_STATUS, EWB_DATE, EWB_VALID_TILL, EWAY_BILL_CANCEL_DATE, API_STATUS, LAST_API_CALL,
            IS_ACTIVE, API_REQUEST_RAW, TRANSPORT_DISTANCE
            FROM EWAYBILL_EINVOICE WHERE ID = ? AND COMPANY_ID = ? AND SELLER_GSTIN = ?' . $lock,
            [$id, $companyId, $gstin])->fetch(PDO::FETCH_ASSOC);
        if (!$source) {
            throw new DomainException('legacy_scope_changed');
        }
        $otherOrigin = $this->execute('SELECT ID FROM GST_DOCUMENTS WHERE COMPANY_ID = ? AND LEGACY_SOURCE_ID = ?
            AND (ENVIRONMENT <> ? OR GSTIN <> ? OR PROVIDER <> ?) LIMIT 1' . $lock,
            [$companyId, $id, $environment, $gstin, $provider])->fetchColumn();
        if ($otherOrigin) {
            throw new DomainException('legacy_origin_conflict');
        }
        $read = function ($field) use ($source) { return GstDocumentInput::text($source, $field); };
        $irn = strtolower($read('IRN'));
        $ewb = $read('EWB_NO');
        $hasIrn = $irn !== '' && $irn !== '0';
        $hasEwb = $ewb !== '' && $ewb !== '0';
        if (!$hasIrn && !$hasEwb) {
            if ((int)$source['LAST_API_CALL'] > 0 || !in_array(strtoupper($read('API_STATUS')), ['', 'PENDING'], true)) {
                throw new DomainException('submission_without_confirmed_reference');
            }
            return ['id' => $id, 'outcome' => 'skipped', 'reason' => 'no_submission_evidence'];
        }
        if (($hasIrn && !preg_match('/^[a-f0-9]{64}$/D', $irn)) || ($hasEwb && !GstDocumentInput::isEwayBillNumber($ewb))) {
            throw new DomainException('invalid_reference');
        }
        if ($read('USER_GSTIN') !== '' && strtoupper($read('USER_GSTIN')) !== $gstin) {
            throw new DomainException('ambiguous_registration');
        }
        $type = strtoupper($read('DOCUMENT_TYPE'));
        $number = $read('DOCUMENT_NUMBER');
        $date = self::documentDate($read('DOCUMENT_DATE'));
        if (!$date || !preg_match('~^[A-Za-z0-9][A-Za-z0-9/-]{0,15}$~D', $number)
            || ($hasIrn && !in_array($type, ['INV', 'CRN', 'DBN'], true))
            || ($hasEwb && !in_array($type, ['INV', 'BOS', 'CHL', 'OTH'], true))) {
            throw new DomainException('invalid_document_identity');
        }
        $year = self::financialYear($date);
        $saleId = (int)$source['INVOICE_ID'] ?: null;
        if ($saleId !== null) {
            $sale = $this->execute('SELECT VCH_NO, LONGDATE FROM INV_VOUCHER_MASTER WHERE ID = ? AND COMPANY_ID = ?' . $lock,
                [$saleId, $companyId])->fetch(PDO::FETCH_ASSOC);
            $saleTime = $sale ? (int)$sale['LONGDATE'] : 0;
            if ($saleTime > 9999999999) {
                $saleTime = intdiv($saleTime, 1000);
            }
            if ($saleTime <= 0 || strtoupper(trim((string)$sale['VCH_NO'])) !== strtoupper($number)
                || $date->format('Y-m-d') !== $date->setTimestamp($saleTime)->format('Y-m-d')) {
                throw new DomainException('voucher_identity_mismatch');
            }
        }
        $this->checkSourceConflicts($companyId, $gstin, $id, $type, $number, $year, $saleId, $hasIrn ? $irn : null, $hasEwb ? $ewb : null);

        $identity = [
            'COMPANY_ID' => $companyId, 'ENVIRONMENT' => $environment, 'GSTIN' => $gstin, 'PROVIDER' => $provider,
            'FINANCIAL_YEAR' => $year, 'DOCUMENT_TYPE' => $type, 'DOCUMENT_KEY' => strtoupper($number),
            'DOCUMENT_NUMBER' => $number, 'DOCUMENT_DATE' => $date->format('Y-m-d'), 'SALE_ID' => $saleId,
        ];
        $candidates = [];
        if ($hasIrn) {
            $status = GstDocumentInput::ewayBillStatus($read('IRN_STATUS'));
            if ((int)$source['IS_CANCELLED'] === 1 && ($status === '' || $status === 'CANCELLED')) {
                $status = 'CANCELLED';
            } elseif ((int)$source['IS_CANCELLED'] === 1) {
                throw new DomainException('conflicting_irn_status');
            }
            if (!in_array($status, ['REGISTERED', 'CANCELLED'], true) || ((int)$source['IS_ACTIVE'] !== 1 && $status !== 'CANCELLED')) {
                throw new DomainException('unverified_irn_status');
            }
            $payload = ['DocDtls' => ['Typ' => $type, 'No' => $number, 'Dt' => $date->format('d/m/Y')], 'SellerDtls' => ['Gstin' => $gstin]];
            $hasGoods = $hasEwb;
            $invoiceDetails = self::invoiceDetails($read('API_REQUEST_RAW'), $type, $number, $date, $gstin);
            if ($invoiceDetails) {
                $payload += $invoiceDetails;
                $hasGoods = $hasGoods || in_array('N', array_column($invoiceDetails['ItemList'], 'IsServc'), true);
            }
            $candidates[] = $identity + [
                'KIND' => 'IRN', 'STATUS' => $status, 'REFERENCE' => $irn, 'ISSUED_AT' => self::optional($read('ACK_DATE'), 40),
                'VALID_UNTIL' => null, 'ACK_NUMBER' => self::optional($read('ACK_NO'), 32),
                'CANCELLED_AT' => self::optional($read('IRN_CANCEL_DATE'), 40),
                'SIGNED_INVOICE' => self::optional($read('SIGNED_INVOICE'), 16777215),
                'SIGNED_QR' => self::optional($read('SIGNED_QR_CODE'), 65535), 'OPERATION_STATE' => 'READY',
                'PAYLOAD' => GstDocumentInput::encodeJson($payload), 'HAS_GOODS' => (int)$hasGoods,
            ];
        }
        if ($hasEwb) {
            $status = GstDocumentInput::ewayBillStatus($read('EWB_STATUS'));
            if ($status === '' || ((int)$source['IS_ACTIVE'] !== 1 && $status !== 'CANCELLED')) {
                throw new DomainException('unverified_eway_bill_status');
            }
            $validity = self::optional($read('EWB_VALID_TILL'), 40);
            $requiresReview = $status === 'REGISTERED' && !GstDocumentStatus::portalTime($validity, true);
            $payload = ['docType' => $type, 'docNo' => $number, 'docDate' => $date->format('d/m/Y'), 'fromGstin' => $gstin];
            if (ctype_digit($read('TRANSPORT_DISTANCE'))) {
                $payload['transDistance'] = $read('TRANSPORT_DISTANCE');
            }
            $candidates[] = $identity + [
                'KIND' => 'EWB', 'STATUS' => $status, 'REFERENCE' => $ewb, 'ISSUED_AT' => self::optional($read('EWB_DATE'), 40),
                'VALID_UNTIL' => $validity, 'ACK_NUMBER' => null, 'CANCELLED_AT' => self::optional($read('EWAY_BILL_CANCEL_DATE'), 40),
                'SIGNED_INVOICE' => null, 'SIGNED_QR' => null,
                'OPERATION_STATE' => $requiresReview ? 'REVIEW' : 'READY',
                // A synthetic payload with no transport fields would be read as a Part-A request.
                'PAYLOAD' => $requiresReview ? 'null' : GstDocumentInput::encodeJson($payload), 'HAS_GOODS' => 1,
            ];
        }

        $existing = [];
        foreach ($candidates as $candidate) {
            $existing[$candidate['KIND']] = $this->existing($candidate, $id, $lock);
        }
        if ($hasEwb && $existing['EWB'] && (int)$existing['EWB']['LINKED_IRN_ID'] !== (int)($existing['IRN']['ID'] ?? 0)) {
            throw new DomainException('register_irn_link_conflict');
        }
        $changed = $linked = false;
        foreach ($candidates as $candidate) {
            $kind = $candidate['KIND'];
            if (!$existing[$kind]) {
                $changed = true;
                if ($write) {
                    $candidate['LINKED_IRN_ID'] = $kind === 'EWB' ? ($existing['IRN']['ID'] ?? null) : null;
                    $existing[$kind] = ['ID' => $this->import($candidate, $id)];
                }
            } elseif (empty($existing[$kind]['LEGACY_SOURCE_ID'])) {
                $linked = true;
                if ($write) {
                    $this->execute('UPDATE GST_DOCUMENTS SET LEGACY_SOURCE_ID = ? WHERE ID = ?', [$id, $existing[$kind]['ID']]);
                    $this->recordEvent($existing[$kind]['ID'], $id, 'legacy_link', 'LINKED', time());
                }
            } elseif ((int)$existing[$kind]['LEGACY_SOURCE_ID'] !== $id) {
                throw new DomainException('register_legacy_source_conflict');
            }
        }
        $outcome = $changed ? 'imported' : ($linked ? 'linked' : 'matched');
        $outcome = !$write && $outcome !== 'matched' ? ['imported' => 'would_import', 'linked' => 'would_link'][$outcome] : $outcome;
        return ['id' => $id, 'outcome' => $outcome, 'kinds' => array_keys($existing)];
    }

    private function checkSourceConflicts($companyId, $gstin, $id, $type, $number, $year, $saleId, $irn, $ewb) {
        $matches = $this->execute('SELECT DOCUMENT_DATE, DOCUMENT_TYPE, DOCUMENT_NUMBER, INVOICE_ID, IRN, EWB_NO
            FROM EWAYBILL_EINVOICE WHERE (COMPANY_ID = ? OR COMPANY_ID IS NULL OR COMPANY_ID = 0) AND SELLER_GSTIN = ? AND ID <> ?
            AND (DOCUMENT_NUMBER = ? OR INVOICE_ID = ? OR IRN = ? OR EWB_NO = ?)
            AND ((IRN IS NOT NULL AND IRN NOT IN (\'\', \'0\')) OR (EWB_NO IS NOT NULL AND EWB_NO NOT IN (\'\', \'0\')))',
            [$companyId, $gstin, $id, $number, $saleId, $irn, $ewb]);
        while ($other = $matches->fetch(PDO::FETCH_ASSOC)) {
            $otherDate = self::documentDate(GstDocumentInput::text($other, 'DOCUMENT_DATE'));
            $sameDocument = strtoupper(GstDocumentInput::text($other, 'DOCUMENT_TYPE')) === $type
                && strtoupper(GstDocumentInput::text($other, 'DOCUMENT_NUMBER')) === strtoupper($number)
                && (!$otherDate || self::financialYear($otherDate) === $year);
            if ($sameDocument || ($saleId !== null && (int)$other['INVOICE_ID'] === $saleId)
                || ($irn !== null && strtolower(GstDocumentInput::text($other, 'IRN')) === $irn)
                || ($ewb !== null && GstDocumentInput::text($other, 'EWB_NO') === $ewb)) {
                throw new DomainException('multiple_legacy_claims');
            }
        }
    }

    private function existing(array $document, $legacyId, $lock) {
        $rows = $this->execute('SELECT ID, COMPANY_ID, GSTIN, PROVIDER, FINANCIAL_YEAR, DOCUMENT_TYPE, DOCUMENT_KEY, DOCUMENT_DATE,
            SALE_ID, LINKED_IRN_ID, LEGACY_SOURCE_ID, STATUS, REFERENCE, ISSUED_AT, VALID_UNTIL, ACK_NUMBER, CANCELLED_AT, OPERATION_STATE,
            SHA2(SIGNED_INVOICE, 256) AS SIGNED_INVOICE_HASH, SHA2(SIGNED_QR, 256) AS SIGNED_QR_HASH
            FROM GST_DOCUMENTS WHERE COMPANY_ID IN (0, ?) AND ENVIRONMENT = ? AND KIND = ?
            AND ((GSTIN = ? AND ((FINANCIAL_YEAR = ? AND DOCUMENT_TYPE = ? AND DOCUMENT_KEY = ?) OR REFERENCE = ?))
            OR (COMPANY_ID = ? AND (SALE_ID = ? OR LEGACY_SOURCE_ID = ?)))' . $lock,
            [$document['COMPANY_ID'], $document['ENVIRONMENT'], $document['KIND'], $document['GSTIN'],
                $document['FINANCIAL_YEAR'], $document['DOCUMENT_TYPE'], $document['DOCUMENT_KEY'], $document['REFERENCE'],
                $document['COMPANY_ID'], $document['SALE_ID'], $legacyId])->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            return null;
        }
        $row = $rows[0];
        foreach (['COMPANY_ID', 'GSTIN', 'PROVIDER', 'FINANCIAL_YEAR', 'DOCUMENT_TYPE', 'DOCUMENT_KEY', 'DOCUMENT_DATE',
            'SALE_ID', 'STATUS', 'REFERENCE', 'ISSUED_AT', 'VALID_UNTIL', 'ACK_NUMBER', 'CANCELLED_AT', 'OPERATION_STATE'] as $field) {
            if (count($rows) !== 1 || (string)$row[$field] !== (string)$document[$field]) {
                throw new DomainException('register_' . strtolower($field) . '_conflict');
            }
        }
        foreach (['SIGNED_INVOICE', 'SIGNED_QR'] as $field) {
            if ($document[$field] !== null && hash('sha256', $document[$field]) !== $row[$field . '_HASH']) {
                throw new DomainException('register_artifact_conflict');
            }
        }
        return $row;
    }

    private function import(array $document, $legacyId) {
        $now = time();
        $document['UPDATED_AT'] = $now;
        $document['LAST_ACTION'] = 'legacy_import';
        $document['LEGACY_SOURCE_ID'] = $legacyId;
        list($document['IS_PART_A'], $document['VALID_UNTIL_AT']) = GstDocumentStatus::registerFields($document);
        $columns = implode(', ', array_keys($document));
        $values = implode(', ', array_fill(0, count($document), '?'));
        $this->execute("INSERT INTO GST_DOCUMENTS ($columns) VALUES ($values)", array_values($document));
        $id = (int)$this->pdo->lastInsertId();
        $this->recordEvent($id, $legacyId, 'legacy_import', 'IMPORTED', $now);
        return $id;
    }

    private function recordEvent($id, $legacyId, $action, $outcome, $now) {
        $this->execute("INSERT INTO GST_DOCUMENT_EVENTS (DOCUMENT_ID, ACTOR_ID, ACTION, OUTCOME, MESSAGE, CREATED_AT)
            VALUES (?, 0, ?, ?, ?, ?)", [$id, $action, $outcome, 'Legacy source record ' . $legacyId . ' verified during reconciliation.', $now]);
    }

    private static function invoiceDetails($raw, $type, $number, DateTimeImmutable $date, $gstin) {
        $request = strlen($raw) <= GstDocumentInput::MAX_JSON_BYTES ? json_decode($raw, true, 48) : null;
        if (!is_array($request) || !is_array($request['ItemList'] ?? null)) {
            return [];
        }
        $document = $request['DocDtls'] ?? [];
        $sourceDate = self::documentDate(GstDocumentInput::text($document, 'Dt'));
        $buyer = GstDocumentInput::text($request['BuyerDtls'] ?? [], 'Gstin');
        $total = $request['ValDtls']['TotInvVal'] ?? null;
        if (GstDocumentInput::text($request['SellerDtls'] ?? [], 'Gstin') !== $gstin
            || GstDocumentInput::text($document, 'Typ') !== $type || strtoupper(GstDocumentInput::text($document, 'No')) !== strtoupper($number)
            || !$sourceDate || $sourceDate != $date || ($buyer !== 'URP' && !GstDocumentInput::isGstin($buyer)) || !is_numeric($total)) {
            return [];
        }
        $lines = [];
        foreach ($request['ItemList'] as $line) {
            $hsn = GstDocumentInput::text($line, 'HsnCd');
            $service = GstDocumentInput::text($line, 'IsServc');
            if (!GstDocumentInput::isHsn($hsn) || !in_array($service, ['Y', 'N'], true)) {
                return [];
            }
            $lines[] = ['HsnCd' => $hsn, 'IsServc' => $service];
        }
        return $lines ? ['BuyerDtls' => ['Gstin' => $buyer], 'ValDtls' => ['TotInvVal' => $total], 'ItemList' => $lines] : [];
    }

    private static function documentDate($value) {
        if (strlen($value) !== 10 || strpos($value, "\0") !== false) {
            return null;
        }
        $zone = new DateTimeZone('Asia/Kolkata');
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value, $zone);
            if ($date && $date->format($format) === $value && (int)$date->format('Y') >= 1000) {
                return $date;
            }
        }
        return null;
    }

    private static function financialYear(DateTimeImmutable $date) {
        return (int)$date->format('Y') - ((int)$date->format('n') < 4 ? 1 : 0);
    }

    private static function optional($value, $maximumLength) {
        if ($value === '' || $value === '0') {
            return null;
        }
        if (strlen($value) > $maximumLength) {
            throw new DomainException('value_too_large_for_register');
        }
        return $value;
    }

    private function execute($sql, array $params) {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
