<?php
if (!class_exists("DbManager")) {
    require_once __DIR__ . "/DbManager.php";
}

class TableMigrator {

    private $pdo;
    private $servername = "";
    private $username = "";
    private $password = "";
    private $dbname = "";

    public function __construct($database) {
        if (
                isset($database["HOST_NAME"]) &&
                isset($database["DB_USER_NAME"]) &&
                isset($database["DB_PASSWORD"]) &&
                isset($database["DATABASE_NAME"])
        ) {
            $this->servername = $database["HOST_NAME"];
            $this->username = $database["DB_USER_NAME"];
            $this->password = $database["DB_PASSWORD"];
            $this->dbname = $database["DATABASE_NAME"];
        } else {
            throw new Exception("Database configuration is missing.");
        }

        $database["DB_CHARSET"] = "utf8mb4";
        $this->pdo = DbManager::pdo($database);
    }

    public function getColumnType($table, $column) {
        $stmt = $this->prepare("
            SELECT DATA_TYPE
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = ?
              AND TABLE_NAME = ?
              AND LOWER(COLUMN_NAME) = LOWER(?)
        ");
        $stmt->execute([$this->dbname, $table, $column]);

        return $stmt->fetchColumn();
    }

    public function modifyColumn($table, $column, $definition) {
        if (!$this->tableExists($table)) {
            throw new RuntimeException("Table `$table` does not exist");
        }

        $existing = array_map('strtolower', $this->getColumns($table));
        if (in_array(strtolower($column), $existing, true)) {
            $sql = "ALTER TABLE `$table` MODIFY `$column` $definition";
            $this->exec($sql);
            return true;
        }
        return false;
    }

    public function tableExists($table) {
        $stmt = $this->prepare("
            SELECT COUNT(*)
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = ?
              AND TABLE_NAME = ?
        ");
        $stmt->execute([$this->dbname, $table]);

        return $stmt->fetchColumn();
    }

    public function getColumns($table) {
        $stmt = $this->prepare("
            SELECT COLUMN_NAME
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = ?
              AND TABLE_NAME = ?
        ");
        $stmt->execute([$this->dbname, $table]);

        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'COLUMN_NAME');
    }

    public function syncColumns($table, $expectedColumns) {
        if (!$this->tableExists($table)) {
            throw new RuntimeException("Table `$table` does not exist");
        }

        $existing = array_map('strtolower', $this->getColumns($table));
        $added = 0;

        foreach ($expectedColumns as $column => $definition) {
            if (!in_array(strtolower($column), $existing, true)) {
                $sql = "ALTER TABLE `$table` ADD `$column` $definition";
                $this->exec($sql);
                $added++;
            }
        }
        return $added;
    }

    public function indexExists($table, $index) {
        $stmt = $this->prepare("
            SELECT COUNT(*)
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = ?
              AND TABLE_NAME = ?
              AND INDEX_NAME = ?
        ");
        $stmt->execute([$this->dbname, $table, $index]);

        return $stmt->fetchColumn();
    }

    public function addIndex($table, $index, $columns) {
        if ($this->indexExists($table, $index)) {
            return false;
        }
        $sql = "CREATE INDEX `$index` ON `$table` ($columns)";
        $this->exec($sql);

        return true;
    }

    public function addUniqueIndex($table, $index, $columns) {
        if ($this->indexExists($table, $index)) {
            return false;
        }
        $sql = "CREATE UNIQUE INDEX `$index` ON `$table` ($columns)";
        $this->exec($sql);

        return true;
    }

    public function dropIndex($table, $index) {
        if (!$this->indexExists($table, $index)) {
            return false;
        }
        $sql = "ALTER TABLE `$table` DROP INDEX `$index`";
        $this->exec($sql);
        return true;
    }

    public function createTable($table, $columns, $primaryKey = 'ID', $engine = 'InnoDB', $charset = 'utf8mb4', $collation = 'utf8mb4_unicode_ci') {

        if ($this->tableExists($table)) {
            return false;
        }

        $defs = [];

        foreach ($columns as $column => $definition) {
            $defs[] = "`$column` $definition";
        }

        // Add PRIMARY KEY ONCE
        if ($primaryKey) {
            $defs[] = "PRIMARY KEY (`$primaryKey`)";
        }

        $sql = "
                CREATE TABLE `$table` (
                    " . implode(",\n", $defs) . "
                )
                ENGINE=InnoDB
                ROW_FORMAT=DYNAMIC
                DEFAULT CHARSET=utf8mb4
                COLLATE=utf8mb4_unicode_ci;
                ";

        $this->exec($sql);
        return true;
    }

    public function createOrReplaceView($viewName, $selectQuery) {
        // Basic safety check
        if (stripos(trim($selectQuery), 'select') !== 0) {
            throw new InvalidArgumentException("View query must be a SELECT statement.");
        }

        $sql = "CREATE OR REPLACE VIEW `$viewName` AS $selectQuery";
        $this->exec($sql);

        return true;
    }

    public function dropTable($table) {
        // Check if table exists
        if (!$this->tableExists($table)) {
            return false; // Table doesn't exist, nothing to drop
        }

        // Drop the table
        $sql = "DROP TABLE `$table`";
        $this->exec($sql);

        return true;
    }

    public function pdo() {
        return $this->pdo;
    }

    public function __call($name, $arguments) {
        return call_user_func_array([$this->pdo, $name], $arguments);
    }

}
