<?php
if (!class_exists("DbManager")) {
    require_once __DIR__ . "/DbManager.php";
}

class Db_Loader_Comp {

    private $pdo;
    private $table          = "";
    private $where_column   = array();
    private $where_values   = array();
    private $query          = "";
    
    function __construct() {
        $database = Config::getDatabase();
        $this->pdo = DbManager::pdo($database);
    }

    public function select($column, $table) {
        $this->table = $table;
        $this->query = "SELECT " . implode(", ", $column) . " FROM " .$table ." ";
        return $this;
    }
    
    public function count($column, $table){
        $total = 0;
        $this->table = $table;
        $this->query = "SELECT COUNT( ". $column ." ) AS TOTAL FROM " .$table ." ";
        return $this;
    }
    
    public function sum($column, $table){
        $total = 0;
        $this->table = $table;
        $this->query = "SELECT SUM( ". $column ." ) AS TOTAL FROM " .$table ." ";
        return $this;
    }
    
    public function where($w) {
        if(count($w)> 0 ){
              foreach($w as $key => $val){
                  array_push($this->where_column, $key);
                  array_push($this->where_values, $val);
        }
         $this->query = $this->query . " WHERE ". implode("= ? AND ", $this->where_column) . "= ? ";
        }
        return $this;
    }
    
    public function filter($query_part, $values = array()) {
        if ($values !== null && $values !== '') {
            if (is_array($values)) {
                foreach($values as $val){
                    array_push($this->where_values, $val);
                }
            } else {
                array_push($this->where_values, $values);
            }
        }
        if (stripos($this->query, 'WHERE') !== false) {
            $this->query = $this->query . " AND " . $query_part;
        } else {
            $this->query = $this->query . " WHERE " . $query_part;
        }
        return $this;
    }
   
    public function limit($limit) {
         $this->query = $this->query . " LIMIT ". $limit ." ";
         return $this;
    }
    
    public function offset($offset) {
         $this->query = $this->query . " OFFSET ". $offset ." ";
         return $this;
    }
        
    public function order($column, $order_type) {
         $this->query = $this->query . " ORDER BY ". $column ." " . $order_type;
         return $this;
    }
    
    public function group_by($columns) {
         $this->query = $this->query . " GROUP BY ". $columns;
         return $this;
    }
    
    public function inner_join($table_1, $column_1, $column_2 ) {
         $this->query = $this->query . " INNER JOIN ". $table_1 ." ON " . $column_1 . " = " . $column_2;
         return $this;
    }
    
    public function fetch_all() {
        //echo $this->query;
        $row = null;
            try{
                $stmt = $this->prepare($this->query);
                
                if(count($this->where_values)>0){
                    $stmt->execute($this->where_values);
                }
                else{
                    $stmt->execute();
                }
                
                $row = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            catch(PDOException $ex){error_log("Database read failed: " . $ex->getMessage());}
        return $row;
    }
    
    public function fetch_row() {
        // echo $this->query;
        $row = null;
            try{
                $stmt = $this->prepare($this->query);
                if(count($this->where_values)>0){
                    $stmt->execute($this->where_values);
                }
                else{
                    $stmt->execute();
                }
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            catch(PDOException $ex){error_log("Database read failed: " . $ex->getMessage());}
        return $row;
    }
        
    public function fetch_model($model_name) {
        $row = null;
            try{
                $stmt = $this->prepare($this->query);
                if(count($this->where_values)>0){
                    $stmt->execute($this->where_values);
                }
                else{
                    $stmt->execute();
                }
                $stmt->setFetchMode(PDO::FETCH_CLASS, $model_name);
                $row = $stmt->fetch();
            }
            catch(PDOException $ex){error_log("Database read failed: " . $ex->getMessage());}
        return $row;
    }
    
    public function setQuery($query){
        $this->query = $query;
        return $this;
    }

    public function pdo() {
        return $this->pdo;
    }

    public function __call($name, $arguments) {
        return call_user_func_array([$this->pdo, $name], $arguments);
    }
    
}

class Db_Check_Comp {

    private $pdo;
    private $tableName          = "";
    private $servername         = "";
    private $username           = "";
    private $password           = "";
    private $dbname             = "";
    
    function __construct($servername, $username, $password, $dbname) {
        $this->servername   = $servername;
        $this->username     = $username;
        $this->password     = $password;
        $this->dbname       = $dbname;
        $database = array(
            "HOST_NAME" => $servername,
            "DB_USER_NAME" => $username,
            "DB_PASSWORD" => $password,
            "DATABASE_NAME" => $dbname,
        );
        $this->pdo = DbManager::pdo($database);
    }
    
    public function table($table) {
        $result = false;
        $this->tableName = $table;
        
        try {
            $sql = "SELECT 1 FROM information_schema.tables WHERE table_schema = :dbname AND table_name = :tableName LIMIT 1";
            $stmt = $this->prepare($sql);
            $stmt->bindParam(':dbname', $this->dbname);
            $stmt->bindParam(':tableName', $this->tableName);
            $stmt->execute();
            
            if($stmt->rowCount() > 0){
                $result = true;
            }
        } catch (Exception $exc) {
            echo $exc->getTraceAsString();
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

    public function getAllTableNames() {
        $result = [];
        try {
            $sql = "SELECT table_name FROM information_schema.tables WHERE table_schema = :dbname";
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
    
//    public function addMissingColumns(string $table, array $referenceColumns, array $targetColumns){
//        
//        if (empty($referenceColumns) || empty($targetColumns)) {
//            error_log("Reference table or target table does not exist.");
//            return;
//        }
//
//        $targetColumnNames = array_column($targetColumns, 'column_name');
//        $columnsToAdd = [];
//
//        foreach ($referenceColumns as $refColumn) {
//            if (!in_array($refColumn['column_name'], $targetColumnNames)) {
//                $columnsToAdd[] = $refColumn;
//            }
//        }
//
//        if (empty($columnsToAdd)) {
//            return;  // No columns to add
//        }
//
//        foreach ($columnsToAdd as $column) {
//            $sql = "ALTER TABLE $table ADD COLUMN " . $this->buildColumnDefinition($column);
//            try {
//                $this->pdo->exec($sql);
//            } catch (PDOException $e) {
//                error_log("Error adding column {$column['column_name']}: " . $e->getMessage());
//            }
//        }
//    }
//
//    private function buildColumnDefinition(array $column): string {
//        $definition = "{$column['column_name']} {$column['column_type']}";
//        if ($column['is_nullable'] === 'NO') {
//            $definition .= " NOT NULL";
//        }
//        if ($column['column_default'] !== null) {
//            $definition .= " DEFAULT {$column['column_default']}";
//        }
//        if (!empty($column['extra'])) {
//            $definition .= " {$column['extra']}";
//        }
//        return $definition;
//    }

    public function pdo() {
        return $this->pdo;
    }

    public function __call($name, $arguments) {
        return call_user_func_array([$this->pdo, $name], $arguments);
    }
}
