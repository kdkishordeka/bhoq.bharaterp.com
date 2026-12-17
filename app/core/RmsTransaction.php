<?php

/**
 * Small transaction boundary used by RMS mutations.
 */
class RmsTransaction {

    /**
     * Legacy RMS adapters may be created inside a transaction callback. Bind
     * their request-local connection context for the duration of the boundary
     * so they cannot silently open a second connection and escape rollback.
     */
    private static function bindLegacyAdapters($pdo) {
        if (class_exists("DbCompanyLoader") && method_exists("DbCompanyLoader", "setTransactionPdo")) {
            DbCompanyLoader::setTransactionPdo($pdo);
        }
        if (class_exists("DbCompanySave") && method_exists("DbCompanySave", "setTransactionPdo")) {
            DbCompanySave::setTransactionPdo($pdo);
        }
    }

    private static function clearLegacyAdapters() {
        if (class_exists("DbCompanyLoader") && method_exists("DbCompanyLoader", "clearTransactionPdo")) {
            DbCompanyLoader::clearTransactionPdo();
        }
        if (class_exists("DbCompanySave") && method_exists("DbCompanySave", "clearTransactionPdo")) {
            DbCompanySave::clearTransactionPdo();
        }
    }

    public static function run($pdo, callable $callback) {
        return self::execute($pdo, $callback, false);
    }

    public static function runResponse($pdo, callable $callback) {
        return self::execute($pdo, $callback, true);
    }

    private static function execute($pdo, callable $callback, $rollbackOnFailureResponse) {
        if (!($pdo instanceof PDO)) {
            throw new InvalidArgumentException("RMS transaction requires a PDO connection.");
        }

        if ($pdo->inTransaction()) {
            throw new RuntimeException("Nested RMS transactions are not supported.");
        }
        $pdo->beginTransaction();

        try {
            self::bindLegacyAdapters($pdo);
            $response = call_user_func($callback, $pdo);
            $failed = $rollbackOnFailureResponse && is_array($response)
                    && array_key_exists("SUCCESS", $response) && intval($response["SUCCESS"]) <= 0;

            if (!$failed && $pdo->inTransaction()) {
                $pdo->commit();
            }
            return $response;
        } finally {
            try {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } finally {
                self::clearLegacyAdapters();
            }
        }
    }

}
