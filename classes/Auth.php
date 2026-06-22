<?php
require_once __DIR__ . '/Database.php';

class Auth {
    private $db;

    public function __construct() {
        // Use the singleton instance instead of direct instantiation
        $this->db = Database::getInstance()->getConnection();
    }

    public function register($userData) {
        // Validate input
        if (empty($userData['username']) || empty($userData['email']) || empty($userData['password'])) {
            throw new Exception('All fields are required');
        }

        if (!filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email format');
        }

        if (strlen($userData['password']) < 8) {
            throw new Exception('Password must be at least 8 characters');
        }

        // Check if user exists
        if ($this->userExists($userData['email'], $userData['username'])) {
            throw new Exception('Username or email already exists');
        }

        // Hash password
        $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);

        // Prepare user data
        $data = [
            'username' => $userData['username'],
            'email' => $userData['email'],
            'password' => $hashedPassword,
            'first_name' => $userData['first_name'] ?? null,
            'last_name' => $userData['last_name'] ?? null,
            'address' => $userData['address'] ?? null,
            'phone' => $userData['phone'] ?? null
        ];

        // Insert into database
        $sql = "INSERT INTO users (username, email, password, first_name, last_name, address, phone) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param(
            'sssssss',
            $data['username'],
            $data['email'],
            $data['password'],
            $data['first_name'],
            $data['last_name'],
            $data['address'],
            $data['phone']
        );
        $stmt->execute();
        $userId = $stmt->insert_id;
        $stmt->close();

        return $userId;
    }

    public function login($emailOrUsername, $password) {
        // Find user by email or username
        $sql = "SELECT * FROM users WHERE email = ? OR username = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ss', $emailOrUsername, $emailOrUsername);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password'])) {
            throw new Exception('Invalid credentials');
        }

        // Start session and set user data
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name']
        ];

        return true;
    }

    public function logout() {
        // Unset all session variables
        $_SESSION = array();

        // Destroy the session
        session_destroy();
    }

    public function isLoggedIn() {
        return isset($_SESSION['user']);
    }

    public function getUser() {
        return $_SESSION['user'] ?? null;
    }

    private function userExists($email, $username) {
        $sql = "SELECT COUNT(*) as count FROM users WHERE email = ? OR username = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('ss', $email, $username);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $result['count'] > 0;
    }
}