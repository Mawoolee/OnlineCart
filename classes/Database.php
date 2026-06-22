<?php
require_once __DIR__ . '/../config/constant.php';

class Database {
    private static $instance = null;
    private $connection;
    private $transactionCount = 0;
    
    public function __construct() {
    try {
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($this->connection->connect_error) {
            throw new Exception(
                "Connection failed: " . $this->connection->connect_error . 
                " [Host: " . DB_HOST . ", User: " . DB_USER . "]"
            );
        }
        
        // Set charset to utf8mb4 for proper encoding support
        $this->connection->set_charset("utf8mb4");
        
    } catch (Exception $e) {
        // Log the error for debugging
        error_log("Database connection error: " . $e->getMessage());
        
        // Display a user-friendly message
        die("Could not connect to database. Please try again later.");
    }
    }
    
    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }

    public function query($sql, $params = [], $types = "") {
        $stmt = $this->connection->prepare($sql);
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $this->connection->error);
        }

        if (!empty($params)) {
            if (empty($types)) {
                $types = $this->detectParamTypes($params);
            }
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }

        return $stmt;
    }

    public function fetchAll($sql, $params = [], $types = "") {
        $stmt = $this->query($sql, $params, $types);
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function fetchOne($sql, $params = [], $types = "") {
        $stmt = $this->query($sql, $params, $types);
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function insert($table, $data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $types = $this->detectParamTypes(array_values($data));
        
        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        $stmt = $this->query($sql, array_values($data), $types);
        
        return $this->connection->insert_id;
    }

    public function update($table, $data, $where, $whereParams = [], $whereTypes = "") {
        $setParts = [];
        $params = [];
        $types = "";
        
        foreach ($data as $column => $value) {
            $setParts[] = "$column = ?";
            $params[] = $value;
            $types .= $this->detectParamTypes([$value]);
        }
        
        $params = array_merge($params, $whereParams);
        $types .= $whereTypes;
        
        $sql = "UPDATE $table SET " . implode(', ', $setParts) . " WHERE $where";
        $stmt = $this->query($sql, $params, $types);
        
        return $stmt->affected_rows;
    }

    public function delete($table, $where, $whereParams = [], $whereTypes = "") {
        $sql = "DELETE FROM $table WHERE $where";
        $stmt = $this->query($sql, $whereParams, $whereTypes);
        return $stmt->affected_rows;
    }

    public function beginTransaction() {
        if ($this->transactionCount === 0) {
            $this->connection->begin_transaction();
        }
        $this->transactionCount++;
    }

    public function commit() {
        if ($this->transactionCount === 1) {
            $this->connection->commit();
        }
        $this->transactionCount = max(0, $this->transactionCount - 1);
    }

    public function rollback() {
        if ($this->transactionCount === 1) {
            $this->connection->rollback();
        }
        $this->transactionCount = max(0, $this->transactionCount - 1);
    }

    public function close() {
        $this->connection->close();
    }

    private function detectParamTypes(array $params): string {
        $types = '';
        foreach ($params as $param) {
            switch (gettype($param)) {
                case 'integer': $types .= 'i'; break;
                case 'double':  $types .= 'd'; break;
                case 'string':  $types .= 's'; break;
                case 'boolean': $types .= 'i'; break; // MySQL treats boolean as tinyint
                case 'NULL':     $types .= 's'; break;
                default:        $types .= 's'; // default to string
            }
        }
        return $types;
    }
}