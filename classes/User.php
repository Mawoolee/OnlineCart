<?php
require_once __DIR__ . '/Database.php';

// Define the maximum number of login attempts
define('MAX_LOGIN_ATTEMPTS', 5);

// Define the lockout time in seconds (e.g., 300 seconds = 5 minutes)
define('LOGIN_LOCKOUT_TIME', 300);

class User {
    private $conn;
    private $table = 'users';

    public function __construct($conn = null) {
        if ($conn === null) {
            // Use the singleton instance instead of direct instantiation
            $this->conn = Database::getInstance()->getConnection();
        } else {
            $this->conn = $conn;
        }
    }

    public function register($email, $username, $password, $name, $phone, $gender, $dob) {
        // Validate input
        $this->validateEmail($email);
        $this->validateUsername($username);
        $this->validatePassword($password);
        
        // Check if username or email exists
        $stmt = $this->conn->prepare("SELECT id FROM {$this->table} WHERE username = ? OR email = ?");
        $stmt->bind_param('ss', $username, $email);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception("Username or email already exists");
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Insert user
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} 
            (email, username, password, name, phone, gender, dob) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssssss', $email, $username, $hashed_password, $name, $phone, $gender, $dob);
        
        if (!$stmt->execute()) {
            throw new Exception("Registration failed: " . $stmt->error);
        }

        return $this->conn->insert_id;
    }

    public function login($email, $password) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Invalid email or password");
        }
        
        $user = $result->fetch_assoc();
        
        if (!password_verify($password, $user['password'])) {
            throw new Exception("Invalid email or password");
        }
        
        return $user;
    }

    public function updateProfile($user_id, $name, $phone, $gender, $dob) {
        $sql = "UPDATE {$this->table} SET name = ?, phone = ?, gender = ?, dob = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ssssi', $name, $phone, $gender, $dob, $user_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Profile update failed: " . $stmt->error);
        }
        
        return $stmt->affected_rows > 0;
    }
    
    public function changePassword($user_id, $current_password, $new_password) {
        $this->validatePassword($new_password);
        
        if (!$this->verifyPassword($user_id, $current_password)) {
            throw new Exception("Current password is incorrect");
        }
        
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);
        return $this->updatePassword($user_id, $hashed_password);
    }
    
    public function deleteAccount($user_id) {
        try {
            $this->conn->begin_transaction();
            
            // Delete related data first (addresses, cart items, etc.)
            $this->conn->query("DELETE FROM user_addresses WHERE user_id = $user_id");
            $this->conn->query("DELETE FROM cart WHERE user_id = $user_id");
            
            // Then delete the user
            $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            
            $this->conn->commit();
            return $stmt->affected_rows > 0;
        } catch (Exception $e) {
            $this->conn->rollback();
            throw new Exception("Account deletion failed: " . $e->getMessage());
        }
    }
    
    public function getUserById($user_id) {
        $sql = "SELECT id, username, email, name, phone, gender, dob, role FROM {$this->table} WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            return $result->fetch_assoc();
        }
        
        return null;
    }

    public function verifyPassword($user_id, $password) {
        $sql = "SELECT password FROM {$this->table} WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            return password_verify($password, $user['password']);
        }
        
        return false;
    }

    public function getAllUsers($page = 1, $perPage = 10) {
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT id, username, email, name, phone, role, created_at FROM {$this->table} LIMIT ?, ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ii', $offset, $perPage);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function countUsers() {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $stmt = $this->conn->query($sql);
        return $stmt->fetch_assoc()['count'];
    }

    private function updatePassword($user_id, $hashed_password) {
        $sql = "UPDATE {$this->table} SET password = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('si', $hashed_password, $user_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Password update failed: " . $stmt->error);
        }
        
        return $stmt->affected_rows > 0;
    }

    private function validateEmail($email) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }
    }

    private function validateUsername($username) {
        if (strlen($username) < 4 || strlen($username) > 50) {
            throw new Exception("Username must be between 4 and 50 characters");
        }
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            throw new Exception("Username can only contain letters, numbers and underscores");
        }
    }

    private function validatePassword($password) {
        if (strlen($password) < 8) {
            throw new Exception("Password must be at least 8 characters");
        }
    }

    private function checkLoginAttempts($email) {
        $sql = "SELECT attempts, last_attempt FROM login_attempts WHERE email = ? AND last_attempt > DATE_SUB(NOW(), INTERVAL ? SECOND)";
        $stmt = $this->conn->prepare($sql);
        $lockoutTime = defined('LOGIN_LOCKOUT_TIME') ? LOGIN_LOCKOUT_TIME : 300; // Default to 300 seconds if not defined
        $stmt->bind_param('si', $email, $lockoutTime);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $attempt = $result->fetch_assoc();
            if ($attempt['attempts'] >= MAX_LOGIN_ATTEMPTS) {
                $remainingTime = strtotime($attempt['last_attempt']) + LOGIN_LOCKOUT_TIME - time();
                throw new Exception("Too many failed attempts. Try again in " . ceil($remainingTime / 60) . " minutes.");
            }
        }
    }

    private function recordFailedLoginAttempt($email) {
        $sql = "INSERT INTO login_attempts (email, attempts, last_attempt) 
                VALUES (?, 1, NOW()) 
                ON DUPLICATE KEY UPDATE 
                attempts = IF(last_attempt < DATE_SUB(NOW(), INTERVAL ? SECOND), 1, attempts + 1), 
                last_attempt = NOW()";
        
        $stmt = $this->conn->prepare($sql);
        $lockoutTime = LOGIN_LOCKOUT_TIME;
        $stmt->bind_param('si', $email, $lockoutTime);
        $stmt->execute();
    }

    private function clearFailedLoginAttempts($email) {
        $sql = "DELETE FROM login_attempts WHERE email = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('s', $email);
        $stmt->execute();
    }
}