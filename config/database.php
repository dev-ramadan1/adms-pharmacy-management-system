<?php
// Set timezone to Ghana (West Africa Time)
date_default_timezone_set('Africa/Accra');

session_start();

// Set security headers to allow API calls and proper CORS
// These headers must be set before any output
if (!headers_sent()) {
    // Allow API requests from same origin
    header('Access-Control-Allow-Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? '*'));
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Allow-Credentials: true');
    
    // More permissive CSP for internal API calls
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; img-src 'self' data:; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com; connect-src 'self' https:; frame-ancestors 'none';");
    
    // Security headers
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
}

// Define site URL - adjust according to your setup
// For local development:
define('SITE_URL', 'http://localhost/adms-pharmacy-management-system/');
// For live/production:
// define('SITE_URL', 'https://yourdomain.com/');
// Note: Make sure the URL ends with a trailing slash

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'adms_pharmacynew');

class Database {
    private $conn;
    
    public function __construct() {
        $this->connect();
    }
    
    private function connect() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($this->conn->connect_error) {
            die("Connection failed: " . $this->conn->connect_error);
        }
        
        $this->conn->set_charset("utf8mb4");
        
        // Set MySQL timezone to Ghana (UTC+0)
        $this->conn->query("SET time_zone = '+00:00'");
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function executeQuery($sql, $params = []) {
        $stmt = $this->conn->prepare($sql);
        
        if (!empty($params)) {
            // Build type string and handle NULL values
            $types = '';
            $bindParams = [];
            
            foreach ($params as $param) {
                if ($param === null) {
                    $types .= 's'; // NULL will be sent as string NULL
                    $bindParams[] = null;
                } elseif (is_int($param)) {
                    $types .= 'i';
                    $bindParams[] = $param;
                } elseif (is_float($param)) {
                    $types .= 'd';
                    $bindParams[] = $param;
                } else {
                    $types .= 's';
                    $bindParams[] = (string)$param;
                }
            }
            
            // Use call_user_func_array for variable number of parameters
            $bind_params = array_merge([$types], $bindParams);
            call_user_func_array([$stmt, 'bind_param'], $this->refValues($bind_params));
        }
        
        $stmt->execute();
        return $stmt;
    }
    
    // Helper method to pass parameters by reference
    private function refValues($arr) {
        $refs = [];
        foreach ($arr as $key => $value) {
            $refs[$key] = &$arr[$key];
        }
        return $refs;
    }
    
    public function fetchAll($sql, $params = []) {
        $stmt = $this->executeQuery($sql, $params);
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    public function fetchOne($sql, $params = []) {
        $stmt = $this->executeQuery($sql, $params);
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    public function insert($table, $data) {
        $keys = array_keys($data);
        $values = array_values($data);
        $placeholders = str_repeat('?,', count($values) - 1) . '?';
        
        $sql = "INSERT INTO $table (" . implode(',', $keys) . ") VALUES ($placeholders)";
        $stmt = $this->executeQuery($sql, $values);
        
        return $stmt->insert_id;
    }
    
    public function update($table, $data, $where, $whereParams) {
        $set = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            $set[] = "$key = ?";
            $values[] = $value;
        }
        
        $values = array_merge($values, $whereParams);
        $sql = "UPDATE $table SET " . implode(', ', $set) . " WHERE $where";
        
        $stmt = $this->executeQuery($sql, $values);
        return $stmt->affected_rows;
    }
}

$db = new Database();
$conn = $db->getConnection();

// Authentication check function
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isSales() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'sales';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . 'auth/login.php');
        exit();
    }
}

function redirectIfNotAdmin() {
    redirectIfNotLoggedIn();
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . 'sales/dashboard.php');
        exit();
    }
}

function redirectIfNotSales() {
    redirectIfNotLoggedIn();
    if (!isSales()) {
        header('Location: ' . SITE_URL . 'admin/dashboard.php');
        exit();
    }
}

// Activity logging
function logActivity($action, $details = '') {
    global $db;
    
    if (isset($_SESSION['user_id'])) {
        $data = [
            'user_id' => $_SESSION['user_id'],
            'user_name' => $_SESSION['full_name'],
            'action' => $action,
            'details' => $details,
            'ip_address' => $_SERVER['REMOTE_ADDR']
        ];
        
        $db->insert('activity_log', $data);
    }
}

// Date/Time formatting functions for Ghana timezone (12-hour format)
function formatDateGH($dateString) {
    return date('M d, Y', strtotime($dateString));
}

function formatTimeGH($dateString) {
    return date('g:i A', strtotime($dateString));
}

function formatDateTimeGH($dateString) {
    return date('M d, Y \a\t g:i A', strtotime($dateString));
}

function formatDateTimeLongGH($dateString) {
    return date('Y-m-d g:i A', strtotime($dateString));
}

// Helper function to get full URL
function getFullUrl($path = '') {
    return SITE_URL . ltrim($path, '/');
}

// Helper function to redirect using SITE_URL
function redirect($path) {
    header('Location: ' . SITE_URL . ltrim($path, '/'));
    exit();
}