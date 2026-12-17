<?php
if (!class_exists("DbManager")) {
    require_once __DIR__ . "/DbManager.php";
}

class DbHelper {

    private $pdo;
    private $tableName = "";
    private $servername = "";
    private $username = "";
    private $password = "";
    private $dbname = "";

    function __construct($database) {
        if (isset($database["HOST_NAME"]) &&
                isset($database["DB_USER_NAME"]) &&
                isset($database["DB_PASSWORD"]) &&
                isset($database["DATABASE_NAME"])) {
            $this->servername = $database["HOST_NAME"];
            $this->username = $database["DB_USER_NAME"];
            $this->password = $database["DB_PASSWORD"];
            $this->dbname = $database["DATABASE_NAME"];
        } else {
            throw new Exception("Database configuration is missing.");
        }

        $this->pdo = DbManager::pdo($database);
    }

    public function isTable($table) {
        $result = false;
        $this->tableName = $table;

        try {
            $sql = "SELECT 1 FROM information_schema.tables WHERE table_schema = :dbname AND table_name = :tableName LIMIT 1";
            $stmt = $this->prepare($sql);
            $stmt->bindParam(':dbname', $this->dbname);
            $stmt->bindParam(':tableName', $this->tableName);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $result = true;
            }
        } catch (Exception $exc) {
            echo $exc->getTraceAsString();
        }
        return $result;
    }

    public function getAllTableNames() {
        $result = [];
        try {
            $sql = "SELECT table_name FROM information_schema.tables 
                    WHERE table_schema = :dbname AND table_type = 'BASE TABLE'";
            $stmt = $this->prepare($sql);
            $stmt->bindParam(':dbname', $this->dbname);
            $stmt->execute();

            $result = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            echo "Error fetching table names: " . $e->getMessage();
        }

        return $result;
    }

    public function getColumns($table) {
        $result = [];
        try {
            $sql = "SELECT column_name, column_type, is_nullable, column_default, column_key, extra 
                    FROM information_schema.columns 
                    WHERE table_schema = :dbname AND table_name = :tableName";
            $stmt = $this->prepare($sql);
            $stmt->bindParam(':dbname', $this->dbname);
            $stmt->bindParam(':tableName', $table);
            $stmt->execute();

            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            echo "Error fetching columns: " . $e->getMessage();
        }

        return $result;
    }

    public function getAllViews() {
        $result = [];
        try {
            $sql = "SELECT table_name FROM information_schema.tables WHERE table_schema = :dbname AND table_type = 'VIEW'";
            $stmt = $this->prepare($sql);
            $stmt->bindParam(':dbname', $this->dbname);
            $stmt->execute();

            $result = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            echo "Error fetching views: " . $e->getMessage();
        }
        return $result;
    }

    public function create_table($table, $columns) {
        $result = false;
        $this->tableName = $table;
        try {
            $sql = "CREATE TABLE IF NOT EXISTS $this->tableName (";
            foreach ($columns as $column) {
                $sql .= $column['column_name'] . " " . $column['column_type'];

                if ($column['is_nullable'] === "NO") {
                    $sql .= " NOT NULL";
                } else {
                    $sql .= " NULL";
                }

                if ($column['column_default'] !== NULL) {
                    $sql .= " DEFAULT " . $column['column_default'];
                }

                // Add primary key constraint
                if ($column['column_key'] === "PRI") {
                    $sql .= " PRIMARY KEY";
                }

                // Add auto_increment option
                if ($column['extra'] === "auto_increment") {
                    $sql .= " AUTO_INCREMENT";
                }

                $sql .= ",";
            }

            // Remove the last comma
            $sql = rtrim($sql, ',');

            $sql .= ")";
            $stmt = $this->prepare($sql);
            $stmt->execute();

            $result = true;
        } catch (PDOException $e) {
            echo "Error creating table: " . $e->getMessage();
        }

        return $result;
    }

    public function dropTable($table) {
        $result = false;
        $this->tableName = $table;

        try {
            $sql = "DROP TABLE IF EXISTS $this->tableName";
            $stmt = $this->prepare($sql);
            $stmt->execute();

            $result = true;
        } catch (PDOException $e) {
            echo "Error dropping table: " . $e->getMessage();
        }

        return $result;
    }

    public function create_view($viewName, $selectQuery) {
        $result = false;
        try {
            $sql = "CREATE OR REPLACE VIEW $viewName AS $selectQuery";
            $stmt = $this->prepare($sql);
            $stmt->execute();
            $result = true;
        } catch (PDOException $e) {
            echo "Error creating view: " . $e->getMessage();
        }

        return $result;
    }

    public function addMissingColumn($table, $missing_column) {
        $result = 0;
            try {
                $sql = "ALTER TABLE $table ADD COLUMN " . $this->buildColumnDefinition($missing_column);
                $stmt = $this->prepare($sql);
                $stmt->execute();
                $result = 1;    
            } catch (PDOException $e) {
                error_log("Error adding column {$missing_column['column_name']}: " . $e->getMessage());
            }
        return $result;
    }

    public function backup_db() {
        $result = array();
        $backup_file = $this->dbname . '_' . date("Y-m-d-H-i-s") . '.sql';
        $command = "mysqldump --opt -h {$this->host} -u {$this->username} -p{$this->password} {$this->dbname} > {$backup_file}";
        system($command);

        $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/assets/backup/';
        $upload_file = $upload_dir . basename($backup_file);

        if (file_exists($backup_file)) {
            if (rename($backup_file, $upload_file)) {
                $download_link = 'http://wine.uniqitech.com/assets/backup/' . basename($backup_file);
                $result["BACKUP_URL"]     = $download_link;
                $result["LAST_BACKUP"]    = Dates::get_current_millis();
            }
        }
        return $result;
    }
    
    private function buildColumnDefinition($column){
        $definition = "{$column['column_name']} {$column['column_type']}";
        if ($column['is_nullable'] === 'NO') {
            $definition .= " NOT NULL";
        }
        if ($column['column_default'] !== null) {
            $definition .= " DEFAULT {$column['column_default']}";
        }
        if (!empty($column['extra'])) {
            $definition .= " {$column['extra']}";
        }
        return $definition;
    }

    public function pdo() {
        return $this->pdo;
    }

    public function __call($name, $arguments) {
        return call_user_func_array([$this->pdo, $name], $arguments);
    }

}
