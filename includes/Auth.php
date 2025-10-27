<?php
require_once dirname(__DIR__) . '/config/database.php';

class Auth {
    private static $instance = null;
    private $db = null;

    private function __construct() {
        global $db;
        $this->db = $db;
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function login($email, $password) {
        try {
            $user = $this->db->single(
                "SELECT * FROM users WHERE email = ?",
                [$email]
            );

            if ($user && password_verify($password, $user['password'])) {
                $this->createSession($user);
                return true;
            }
            return false;
        } catch (Exception $e) {
            throw new Exception("Login failed: " . $e->getMessage());
        }
    }

    public function register($userData) {
        try {
            $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            return $this->db->insert(
                "INSERT INTO users (username, password, email, full_name, user_type, phone) 
                 VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $userData['username'],
                    $hashedPassword,
                    $userData['email'],
                    $userData['full_name'],
                    $userData['user_type'],
                    $userData['phone']
                ]
            );
        } catch (Exception $e) {
            throw new Exception("Registration failed: " . $e->getMessage());
        }
    }

    private function createSession($user) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_type'] = $user['user_type'];
        $_SESSION['logged_in'] = true;
    }

    public function logout() {
        session_destroy();
        return true;
    }

    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        return $this->db->single(
            "SELECT * FROM users WHERE user_id = ?",
            [$_SESSION['user_id']]
        );
    }

    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: ' . BASE_URL . '/login.php');
            exit();
        }
    }

    public function requireRole($roles) {
        $this->requireLogin();
        
        if (!is_array($roles)) {
            $roles = [$roles];
        }

        if (!in_array($_SESSION['user_type'], $roles)) {
            header('Location: ' . BASE_URL . '/unauthorized.php');
            exit();
        }
    }
}