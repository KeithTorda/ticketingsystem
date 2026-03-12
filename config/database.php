<?php
// Set timezone to Philippines
date_default_timezone_set('Asia/Manila');

class Database {
    private $host = 'localhost';
    private $db_name = 'u525340418_ticket';
    private $username = 'u525340418_ticket';
    private $password = 'Keith082703';
    private $conn;

    public function connect() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4; SET time_zone = '+08:00';"
                )
            );
        } catch(PDOException $e) {
            // Log error instead of displaying it in production
            error_log("Database connection error: " . $e->getMessage());
            
            // Show generic error to user
            if (php_sapi_name() !== 'cli') {
                http_response_code(500);
                die('Database connection failed. Please try again later.');
            }
        }

        return $this->conn;
    }
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    // Secure session settings for hosting
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');
    ini_set('session.cookie_samesite', 'Strict');
    
    session_start();
}

// Create database instance
$database = new Database();
$conn = $database->connect();

// Helper functions
function generateTicketId() {
    return 'TK' . date('Y') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $script = $_SERVER['SCRIPT_NAME'];
    $path = dirname($script);
    
    // Remove /admin, /staff, /client from path to get base
    $basePath = preg_replace('#/(admin|staff|client)$#', '', $path);
    
    return $protocol . $host . $basePath;
}

function redirectTo($location) {
    // Simple, no-loop redirect function
    header("Location: $location");
    exit();
}

function checkAuth($required_role = null) {
    if (!isset($_SESSION['user_id'])) {
        redirectTo('../login.php');
    }
    
    if ($required_role && $_SESSION['user_role'] !== $required_role) {
        redirectTo('../unauthorized.php');
    }
}

function getAssetUrl($path) {
    $baseUrl = getBaseUrl();
    return $baseUrl . '/' . ltrim($path, '/');
}

function getStatusBadgeClass($status) {
    switch($status) {
        case 'submitted': return 'bg-warning text-dark';
        case 'assigned': return 'bg-info';
        case 'in_progress': return 'bg-primary';
        case 'on_hold': return 'bg-secondary';
        case 'resolved': return 'bg-success';
        case 'confirmed': return 'bg-success';
        case 'closed': return 'bg-dark';
        default: return 'bg-secondary';
    }
}

function getStatusDisplayName($status) {
    switch($status) {
        case 'submitted': return 'Submitted';
        case 'assigned': return 'Assigned';
        case 'in_progress': return 'In Progress';
        case 'on_hold': return 'On Hold';
        case 'resolved': return 'Resolved';
        case 'confirmed': return 'Confirmed';
        case 'closed': return 'Closed';
        default: return ucfirst(str_replace('_', ' ', $status));
    }
}

function getPriorityBadgeClass($priority) {
    switch($priority) {
        case 'low': return 'bg-success';
        case 'medium': return 'bg-warning text-dark';
        case 'high': return 'bg-orange';
        case 'urgent': return 'bg-danger';
        default: return 'bg-secondary';
    }
}?> 
