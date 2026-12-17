<?php


class DbCompanyLoader {

    private static $transactionPdo = null;
    private $pdo;
    private $tableName = "";
    private $servername = "";
    private $username = "";
    private $password = "";
    private $dbname = "";

    function __construct($database, $transactionPdo = null) {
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

        $this->pdo = ($transactionPdo instanceof PDO)
                ? $transactionPdo
                : ((self::$transactionPdo instanceof PDO) ? self::$transactionPdo : DbManager::pdo($database));
    }

    public static function setTransactionPdo($pdo) {
        self::$transactionPdo = ($pdo instanceof PDO) ? $pdo : null;
    }

    public static function clearTransactionPdo() {
        self::$transactionPdo = null;
    }

    private $whereColumn = [];
    private $whereValues = [];
    private $query = "";

    public function select($columns, $table) {
        $this->resetQuery(); // 🧹 Clean state
        $this->tableName = $table;
        $this->query = "SELECT " . implode(", ", $columns) . " FROM " . $table . " ";
        return $this;
    }

    public function count($column, $table) {
        $this->resetQuery(); // 🧹 Clean state
        $this->query = "SELECT COUNT($column) AS TOTAL FROM $table ";
        return $this;
    }

    public function sum($column, $table) {
        $this->resetQuery(); // 🧹 Clean state
        $this->query = "SELECT SUM($column) AS TOTAL FROM $table ";
        return $this;
    }

    public function where($conditions) {
        if (count($conditions) > 0) {
            foreach ($conditions as $key => $val) {
                $this->whereColumn[] = $key;
                $this->whereValues[] = $val;
            }
            $this->query .= " WHERE " . implode("= ? AND ", $this->whereColumn) . "= ? ";
        }
        return $this;
    }

    public function filter($queryPart, $values = array()) {
        if ($values !== null && $values !== '') {
            if (is_array($values)) {
                foreach ($values as $val) {
                    $this->whereValues[] = $val;
                }
            } else {
                $this->whereValues[] = $values;
            }
        }

        if (stripos($this->query, 'WHERE') !== false) {
            $this->query .= " AND " . $queryPart;
        } else {
            $this->query .= " WHERE " . $queryPart;
        }
        return $this;
    }

    public function limit($limit) {
        $this->query .= " LIMIT $limit ";
        return $this;
    }

    public function offset($offset) {
        $this->query .= " OFFSET $offset ";
        return $this;
    }

    public function order($column, $orderType = 'ASC') {
        $orderTypeStr = !empty($orderType) ? " " . $orderType : "";
        $this->query .= " ORDER BY $column$orderTypeStr";
        return $this;
    }

    public function groupBy($columns) {
        $this->query .= " GROUP BY $columns";
        return $this;
    }

    public function innerJoin($table, $column1, $column2) {
        $this->query .= " INNER JOIN $table ON $column1 = $column2";
        return $this;
    }

    public function inner_join($table, $column1, $column2) {
        return $this->innerJoin($table, $column1, $column2);
    }

    public function leftJoin($table_1, $column_1, $column_2) {
        $this->query = $this->query . " LEFT JOIN " . $table_1 . " ON " . $column_1 . " = " . $column_2;
        return $this;
    }

    public function left_join($table_1, $column_1, $column_2) {
        return $this->leftJoin($table_1, $column_1, $column_2);
    }

    private function executeQuery() {
        try {
            $stmt = $this->prepare($this->query);
            $stmt->execute($this->whereValues);
            return $stmt;
        } catch (PDOException $ex) {
            if (class_exists("DbCompanySave", false) && DbCompanySave::usesStrictWrites($this->pdo)) {
                throw $ex;
            }
            error_log("Database read failed: " . $ex->getMessage());
            return null;
        }
    }

    public function fetchAll() {
        $stmt = $this->executeQuery();
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : null;
    }

    public function fetchRow() {
        $stmt = $this->executeQuery();
        return $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
    }

    public function fetchModel($modelName) {
        $stmt = $this->executeQuery();
        if ($stmt) {
            $stmt->setFetchMode(PDO::FETCH_CLASS, $modelName);
            return $stmt->fetch();
        }
        return null;
    }

    public function setQuery($query) {
        $this->query = $query;
        return $this;
    }

    public function tableExists($table) {
        try {
            $stmt = $this->prepare("SHOW TABLES LIKE ?");
            $stmt->execute(array($table));
            return $stmt->fetchColumn() !== false;
        } catch (Exception $e) {
            return false;
        }
    }

    public function columnExists($table, $column) {
        try {
            if (!$this->tableExists($table)) {
                return false;
            }
            $stmt = $this->prepare("SHOW COLUMNS FROM " . $table . " LIKE ?");
            $stmt->execute(array($column));
            return $stmt->fetchColumn() !== false;
        } catch (Exception $e) {
            return false;
        }
    }

    private function resetQuery() {
        $this->query = "";
        $this->whereColumn = [];
        $this->whereValues = [];
    }

    public function pdo() {
        return $this->pdo;
    }

    public function getPdo() {
        return $this->pdo;
    }

    public function __call($name, $arguments) {
        return call_user_func_array([$this->pdo, $name], $arguments);
    }

}
