<?php

require_once __DIR__ . '/GstDocumentStore.php';

final class GstDocumentMigrations {
    const CURRENT_VERSION = 3;

    public static function version(PDO $pdo) {
        try {
            $versions = $pdo->query('SELECT VERSION FROM GST_DOCUMENT_MIGRATIONS ORDER BY VERSION')->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $error) {
            if ((string)$error->getCode() === '42S02') {
                return 0;
            }
            throw $error;
        }

        $current = 0;
        foreach ($versions as $version) {
            if ((int)$version !== $current + 1) {
                throw new RuntimeException('GST document migration history has a gap.');
            }
            $current++;
        }
        return $current;
    }

    public static function isCurrent(PDO $pdo) {
        return self::version($pdo) >= self::CURRENT_VERSION;
    }

    public static function apply(PDO $pdo) {
        $database = $pdo->query('SELECT DATABASE()')->fetchColumn();
        if (!$database) {
            throw new RuntimeException('Select a database before applying GST document migrations.');
        }
        $lockName = 'gst_document_migrations_' . substr(hash('sha256', $database), 0, 32);
        $lock = $pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lock->execute([$lockName]);
        if ((int)$lock->fetchColumn() !== 1) {
            throw new RuntimeException('Could not obtain the GST document migration lock.');
        }

        try {
            $pdo->exec('CREATE TABLE IF NOT EXISTS GST_DOCUMENT_MIGRATIONS (
                VERSION SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
                APPLIED_AT BIGINT UNSIGNED NOT NULL
            ) ENGINE=InnoDB');
            $version = self::version($pdo);
            if ($version < 1) {
                (new GstDocumentStore($pdo))->install();
                $column = $pdo->query("SHOW COLUMNS FROM GST_DOCUMENTS WHERE Field = 'LEGACY_SOURCE_ID'")->fetchColumn();
                if (!$column) {
                    $pdo->exec('ALTER TABLE GST_DOCUMENTS ADD COLUMN LEGACY_SOURCE_ID BIGINT UNSIGNED NULL');
                }
                $index = $pdo->query("SHOW INDEX FROM GST_DOCUMENTS WHERE Key_name = 'UQ_GST_LEGACY_SOURCE'")->fetchColumn();
                if (!$index) {
                    $pdo->exec('ALTER TABLE GST_DOCUMENTS ADD UNIQUE KEY UQ_GST_LEGACY_SOURCE (COMPANY_ID, KIND, LEGACY_SOURCE_ID),
                        ADD KEY IDX_GST_LEGACY_SCOPE (COMPANY_ID, LEGACY_SOURCE_ID)');
                }
                $pdo->prepare('INSERT INTO GST_DOCUMENT_MIGRATIONS (VERSION, APPLIED_AT) VALUES (?, ?)')->execute([1, time()]);
            }
            if ($version < 2) {
                self::upgradeRegisterStatus($pdo);
                $pdo->prepare('INSERT INTO GST_DOCUMENT_MIGRATIONS (VERSION, APPLIED_AT) VALUES (?, ?)')->execute([2, time()]);
            }
            if ($version < 3) {
                self::indexRegisterFilters($pdo);
                $pdo->prepare('INSERT INTO GST_DOCUMENT_MIGRATIONS (VERSION, APPLIED_AT) VALUES (?, ?)')->execute([3, time()]);
            }
            return self::version($pdo);
        } finally {
            $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
        }
    }

    private static function upgradeRegisterStatus(PDO $pdo) {
        if (!$pdo->query("SHOW COLUMNS FROM GST_DOCUMENTS WHERE Field = 'IS_PART_A'")->fetchColumn()) {
            $pdo->exec('ALTER TABLE GST_DOCUMENTS ADD COLUMN IS_PART_A TINYINT NOT NULL DEFAULT 0');
        }
        if (!$pdo->query("SHOW COLUMNS FROM GST_DOCUMENTS WHERE Field = 'VALID_UNTIL_AT'")->fetchColumn()) {
            $pdo->exec('ALTER TABLE GST_DOCUMENTS ADD COLUMN VALID_UNTIL_AT BIGINT NULL');
        }
        $select = $pdo->prepare("SELECT ID, KIND, STATUS, PROVIDER, LINKED_IRN_ID, VALID_UNTIL, IS_PART_A, VALID_UNTIL_AT FROM GST_DOCUMENTS
            WHERE ID > CAST(? AS UNSIGNED) AND KIND = 'EWB' AND (STATUS IN ('PART_A', 'REGISTERED') OR VALID_UNTIL IS NOT NULL) ORDER BY ID LIMIT 250");
        $readPayload = $pdo->prepare('SELECT PAYLOAD FROM GST_DOCUMENTS WHERE ID = ?');
        $update = $pdo->prepare('UPDATE GST_DOCUMENTS SET IS_PART_A = ?, VALID_UNTIL_AT = ? WHERE ID = ? AND STATUS = ? AND VALID_UNTIL <=> ?');
        $after = 0;
        do {
            $select->execute([$after]);
            $rows = $select->fetchAll(PDO::FETCH_ASSOC);
            $select->closeCursor();
            foreach ($rows as $row) {
                $after = $row['ID'];
                $row['PAYLOAD'] = null;
                if ($row['STATUS'] === 'REGISTERED' && ($row['PROVIDER'] === 'mygstcafe' || $row['LINKED_IRN_ID']) && !GstDocumentStatus::portalTime($row['VALID_UNTIL'])) {
                    // Only an older registered bill without a valid expiry needs its request inspected for a Part A slip.
                    $readPayload->execute([$row['ID']]);
                    $row['PAYLOAD'] = $readPayload->fetchColumn();
                    $readPayload->closeCursor();
                }
                list($partA, $validUntilAt) = GstDocumentStatus::registerFields($row);
                $savedValidity = $row['VALID_UNTIL_AT'] === null ? null : (int)$row['VALID_UNTIL_AT'];
                if ($partA !== (int)$row['IS_PART_A'] || $validUntilAt !== $savedValidity) {
                    $update->execute([$partA, $validUntilAt, $row['ID'], $row['STATUS'], $row['VALID_UNTIL']]);
                }
            }
        } while (count($rows) === 250);
    }

    private static function indexRegisterFilters(PDO $pdo) {
        $existing = array_column($pdo->query('SHOW INDEX FROM GST_DOCUMENTS')->fetchAll(PDO::FETCH_ASSOC), 'Key_name');
        $indexes = [
            'IDX_GST_REGISTER_NUMBER' => 'DOCUMENT_KEY',
            'IDX_GST_REGISTER_DATE' => 'DOCUMENT_DATE',
            'IDX_GST_REGISTER_OPERATION' => 'OPERATION_STATE',
            'IDX_GST_REGISTER_PART_A' => 'IS_PART_A',
            'IDX_GST_REGISTER_VALIDITY' => 'VALID_UNTIL_AT',
        ];
        $missing = [];
        foreach (array_diff_key($indexes, array_flip($existing)) as $index => $field) {
            $missing[] = "ADD KEY $index (COMPANY_ID, ENVIRONMENT, GSTIN, $field, ID)";
        }
        if ($missing) {
            $pdo->exec('ALTER TABLE GST_DOCUMENTS ' . implode(', ', $missing));
        }
    }
}
