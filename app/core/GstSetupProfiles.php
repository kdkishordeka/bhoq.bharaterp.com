<?php

require_once __DIR__ . '/GstProfilePassword.php';

final class GstSetupProfiles {
    const CONNECTION_COLUMNS = 'CONNECTION_CHECKED_AT, CONNECTION_CHECK_PASSED, CREDENTIAL_REVISION';

    public static function all(PDO $db, $companyId, $includeConnectionCheck = false) {
        $connectionColumns = $includeConnectionCheck ? ', ' . self::CONNECTION_COLUMNS : '';
        $query = $db->prepare('SELECT ID, API_ID, COMPANY_GSTIN, USERNAME, IS_LIVE_ENVIRONMENT, '
            . "CASE WHEN PASSWORD IS NOT NULL AND PASSWORD <> '' THEN 1 ELSE 0 END AS HAS_PASSWORD"
            . $connectionColumns . ' FROM ' . tableName::E_INVOICE_CREDENTIALS . " WHERE COMPANY_ID = ? AND API_ID IN ('EINVOICE', 'EWAYBILL') ORDER BY API_ID, ID");
        $query->execute([$companyId]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function connectionChecksAvailable(PDO $db) {
        try {
            return $db->query('SELECT ' . self::CONNECTION_COLUMNS . ' FROM ' . tableName::E_INVOICE_CREDENTIALS . ' WHERE 1 = 0') !== false;
        } catch (PDOException $error) {
            if ((string)$error->getCode() !== '42S22') {
                throw $error;
            }
            return false;
        }
    }

    public static function latestConnectionCheck(PDO $db, $companyId, $id) {
        $query = $db->prepare('SELECT ' . self::CONNECTION_COLUMNS . ' FROM ' . tableName::E_INVOICE_CREDENTIALS
            . " WHERE COMPANY_ID = ? AND ID = ? AND API_ID IN ('EINVOICE', 'EWAYBILL')");
        $query->execute([$companyId, $id]);
        return $query->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public static function recordConnectionCheck(PDO $db, $companyId, $id, $revision, $checkedAt, $passed) {
        $query = $db->prepare('UPDATE ' . tableName::E_INVOICE_CREDENTIALS . ' SET CONNECTION_CHECKED_AT = ?, CONNECTION_CHECK_PASSED = ?'
            . " WHERE COMPANY_ID = ? AND ID = ? AND API_ID IN ('EINVOICE', 'EWAYBILL') AND CREDENTIAL_REVISION = ?"
            . ' AND (CONNECTION_CHECKED_AT IS NULL OR CONNECTION_CHECKED_AT <= ?)');
        $query->execute([$checkedAt, (int)$passed, $companyId, $id, $revision, $checkedAt]);
        return self::latestConnectionCheck($db, $companyId, $id);
    }

    public static function save(PDO $db, $companyId, $id, $service, $environment, $gstin, $username, $password, $both) {
        if (!in_array($service, ['EINVOICE', 'EWAYBILL'], true) || !in_array($environment, ['0', '1'], true)
                || !preg_match('/^[0-9]{2}[A-Z0-9]{13}$/D', $gstin) || $username === '' || strlen($username) > 100
                || strlen($password) > 255 || preg_match('/[\x00-\x1f\x7f]/', $username . $password)) {
            throw new InvalidArgumentException('Enter a valid GSTIN, environment and API login.');
        }
        if ($both && $password === '') {
            throw new InvalidArgumentException('Enter the password to save the same login for both services.');
        }

        $table = tableName::E_INVOICE_CREDENTIALS;
        $now = (string) round(microtime(true) * 1000);
        $db->beginTransaction();
        try {
            $invalidateCheck = $password !== '' && self::connectionChecksAvailable($db);
            $current = null;
            if ($id > 0) {
                $query = $db->prepare('SELECT ID, COMPANY_GSTIN, USERNAME, IS_LIVE_ENVIRONMENT, '
                    . "CASE WHEN PASSWORD IS NOT NULL AND PASSWORD <> '' THEN 1 ELSE 0 END AS HAS_PASSWORD "
                    . "FROM $table WHERE COMPANY_ID = ? AND API_ID = ? AND ID = ? FOR UPDATE");
                $query->execute([$companyId, $service, $id]);
                $current = $query->fetch(PDO::FETCH_ASSOC);
                if (!$current) {
                    throw new InvalidArgumentException('Select a profile belonging to this company and service.');
                }
            }

            if ($password === '' && (!$current || !$current['HAS_PASSWORD'] || $current['COMPANY_GSTIN'] !== $gstin
                    || $current['USERNAME'] !== $username || (string) $current['IS_LIVE_ENVIRONMENT'] !== $environment)) {
                throw new InvalidArgumentException('Enter the API password when creating a profile or changing its GSTIN, username or environment.');
            }

            $services = $both ? ['EINVOICE', 'EWAYBILL'] : [$service];
            $savedId = 0;
            foreach ($services as $target) {
                $lookup = $db->prepare("SELECT ID FROM $table WHERE COMPANY_ID = ? AND API_ID = ? AND IS_LIVE_ENVIRONMENT = ? AND COMPANY_GSTIN = ? LIMIT 2 FOR UPDATE");
                $lookup->execute([$companyId, $target, $environment, $gstin]);
                $matches = $lookup->fetchAll(PDO::FETCH_COLUMN);
                $targetId = $target === $service ? $id : (empty($matches) ? 0 : (int) $matches[0]);
                if (count($matches) > 1 || ($matches && (int) $matches[0] !== $targetId)) {
                    throw new InvalidArgumentException('A profile already exists for that service, environment and GSTIN. Open the existing profile to edit it.');
                }

                $protectedPassword = $password === '' ? '' : GstProfilePassword::seal($password, [
                    'COMPANY_ID' => $companyId, 'API_ID' => $target, 'IS_LIVE_ENVIRONMENT' => $environment, 'COMPANY_GSTIN' => $gstin,
                ]);
                if ($targetId > 0) {
                    $columns = 'COMPANY_GSTIN = ?, USERNAME = ?, IS_LIVE_ENVIRONMENT = ?, UPDATED_ON = ?';
                    $values = [$gstin, $username, $environment, $now];
                    if ($password !== '') {
                        $columns .= ', PASSWORD = ?';
                        $values[] = $protectedPassword;
                    }
                    if ($invalidateCheck) {
                        $columns .= ', CREDENTIAL_REVISION = CREDENTIAL_REVISION + 1, CONNECTION_CHECKED_AT = NULL, CONNECTION_CHECK_PASSED = NULL';
                    }
                    $update = $db->prepare("UPDATE $table SET $columns WHERE COMPANY_ID = ? AND API_ID = ? AND ID = ?");
                    $update->execute(array_merge($values, [$companyId, $target, $targetId]));
                } else {
                    $insert = $db->prepare("INSERT INTO $table (COMPANY_ID, API_ID, IS_LIVE_ENVIRONMENT, COMPANY_GSTIN, USERNAME, PASSWORD, CREATED_ON, UPDATED_ON) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $insert->execute([$companyId, $target, $environment, $gstin, $username, $protectedPassword, $now, $now]);
                    $targetId = $db->lastInsertId();
                }
                if ($target === $service) {
                    $savedId = (int) $targetId;
                }
            }
            $db->commit();
            return $savedId;
        } finally {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
        }
    }
}
