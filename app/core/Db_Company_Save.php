<?php


class DbCompanySave {

    private static $transactionPdo = null;
    private static $strictWritePdo = null;
    private $pdo;

    public static function usesStrictWrites(PDO $pdo) {
        return self::$strictWritePdo === $pdo;
    }

    public static function setStrictWritePdo(PDO $pdo = null) {
        self::$strictWritePdo = $pdo;
    }
    private $table = "";
    private $columns = "";
    private $query = "";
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

    public function set_table($table_name) {
        $this->table = $table_name;
        return $this;
    }

    public function set_columns($columns) {
        $this->columns = $columns;
        return $this;
    }

    public function insert($throwOnError = false) {
        if (empty($this->table) || empty($this->columns)) {
            return 0;
        }
        $success = 0;
        $table_columns = array();
        $place_holder = array();
        $column_values = array();

        foreach ($this->columns as $key => $val) {
            array_push($table_columns, $key);
            array_push($place_holder, "?");
            array_push($column_values, $val);
        }
        $this->query = "INSERT INTO "
                . $this->table
                . " ( " . implode(', ', $table_columns) . " ) VALUES ("
                . implode(',', $place_holder) . ")";

        try {
            $stmt = $this->prepare($this->query);
            $_column_count = count($column_values);
            $param_count = 0;
            for ($i = 0; $i < $_column_count; $i++) {
                $param_count++;
                $stmt->bindValue($param_count, $column_values[$i]);
            }
            $stmt->execute();
            $success = $this->lastInsertId();
        } catch (PDOException $ex) {
            if ($throwOnError || self::usesStrictWrites($this->pdo)) {
                throw $ex;
            }
            error_log("Database write failed: " . $ex->getMessage());
        }

        return $success;
    }

    public function update($where) {
        if (empty($this->table) || empty($this->columns) || empty($where)) {
            return 0;
        }
        $table_columns = array();
        $column_values = array();

        $w_columns = array();
        $w_values = array();

        $success = 0;

        foreach ($this->columns as $key => $val) {
            array_push($table_columns, $key);
            array_push($column_values, $val);
        }

        foreach ($where as $key => $val) {
            array_push($w_columns, $key);
            array_push($w_values, $val);
        }

        $this->query = "UPDATE " . $this->table . " SET "
                . " " . implode(" = ?, ", $table_columns) . " = ? WHERE "
                . implode(" = ?  AND ", $w_columns) . " = ? ";

        try {
            $param = 0;
            $_cCount = count($table_columns);
            $_wCount = count($w_columns);
            $stmt = $this->prepare($this->query);

            for ($i = 0; $i < $_cCount; $i++) {
                $param++;
                $stmt->bindValue($param, $column_values[$i]);
            }

            for ($i = 0; $i < $_wCount; $i++) {
                $param++;
                $stmt->bindValue($param, $w_values[$i]);
            }

            if ($stmt->execute()) {
                $success = 1;
            }
        } catch (PDOException $ex) {
            if (self::usesStrictWrites($this->pdo)) {
                throw $ex;
            }
            error_log("Database write failed: " . $ex->getMessage());
        }
        return $success;
    }

    public function update_all() {
        if (empty($this->table) || empty($this->columns)) {
            return 0;
        }

        $set_parts = [];
        $set_values = [];

        foreach ($this->columns as $key => $value) {
            $set_parts[] = "$key = ?";
            $set_values[] = $value;
        }

        $this->query = "UPDATE {$this->table} SET " . implode(", ", $set_parts);

        try {
            $stmt = $this->prepare($this->query);
            $paramIndex = 1;

            foreach ($set_values as $val) {
                $stmt->bindValue($paramIndex++, $val);
            }

            $res = $stmt->execute();

            if ($res) {
                return 1;
            }
            return 0;
        } catch (PDOException $ex) {
            if (self::usesStrictWrites($this->pdo)) {
                throw $ex;
            }
            error_log("Database write failed: " . $ex->getMessage());
            return 0;
        }
    }

    public function update_temp($where) {
        if (empty($this->table) || empty($this->columns) || empty($where)) {
            return array('affected_rows' => 0, 'last_inserted_id' => 0);
        }
        $table_columns = array();
        $column_values = array();

        $w_columns = array();
        $w_values = array();

        $success = 0;
        $affected_rows = 0;
        $last_inserted_id = 0;

        foreach ($this->columns as $key => $val) {
            array_push($table_columns, $key . " = ?");
            array_push($column_values, $val);
        }

        foreach ($where as $key => $val) {
            array_push($w_columns, $key);
            array_push($w_values, $val);
        }

        $this->query = "UPDATE " . $this->table . " SET "
                . implode(", ", $table_columns) . " WHERE "
                . implode(" = ? AND ", $w_columns) . " = ?";

        try {
            $param = 0;
            $_cCount = count($table_columns);
            $_wCount = count($w_columns);
            $stmt = $this->prepare($this->query);

            for ($i = 0; $i < $_cCount; $i++) {
                $param++;
                $stmt->bindValue($param, $column_values[$i]);
            }

            for ($i = 0; $i < $_wCount; $i++) {
                $param++;
                $stmt->bindValue($param, $w_values[$i]);
            }

            if ($stmt->execute()) {
                $success = $stmt->rowCount(); // Get the number of affected rows
                $affected_rows = $stmt->rowCount();
                $last_inserted_id = $this->lastInsertId();
            }
        } catch (PDOException $ex) {
            if (self::usesStrictWrites($this->pdo)) {
                throw $ex;
            }
            error_log("Database write failed: " . $ex->getMessage());
        }
        return array('affected_rows' => $affected_rows, 'last_inserted_id' => $last_inserted_id);
    }

    /* ----------------------------------------------------------------------- */

    public function delete($where) {
        if (empty($this->table) || empty($where)) {
            return 0;
        }
        $w_columns = array();
        $w_values = array();
        $success = 0;

        foreach ($where as $key => $val) {
            array_push($w_columns, $key);
            array_push($w_values, $val);
        }

        $this->query = "DELETE FROM " . $this->table . " WHERE "
                . implode(' = ? AND ', $w_columns) . " = ? ";

        try {
            $_wCount = count($w_columns);
            $stmt = $this->prepare($this->query);
            for ($i = 0; $i < $_wCount; $i++) {
                $stmt->bindValue($i + 1, $w_values[$i]);
            }
            if ($stmt->execute()) {
                $success = 1;
            }
        } catch (PDOException $ex) {
            if (self::usesStrictWrites($this->pdo)) {
                throw $ex;
            }
            error_log("Database write failed: " . $ex->getMessage());
        }
        return $success;
    }

    public function pdo() {
        return $this->pdo;
    }

    public function __call($name, $arguments) {
        return call_user_func_array([$this->pdo, $name], $arguments);
    }

}
