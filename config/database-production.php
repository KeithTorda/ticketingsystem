<?php
/**
 * PRODUCTION DATABASE CONFIGURATION
 * For Hostinger Deployment
 * 
 * INSTRUCTIONS:
 * 1. Rename this file to database.php when deploying
 * 2. Update the credentials with your Hostinger database details
 * 3. Enable error logging (not display)
 * 4. Set secure session settings
 */

// Set timezone to Philippines
date_default_timezone_set('Asia/Manila');

class Database {
    // =====================================================
    // HOSTINGER DATABASE CREDENTIALS
    // Update these with your actual Hostinger database info
    // =====================================================
    
    // Format: uXXXXXXX_dbname (Hostinger format)
    private $host = 'localhost';  // Usually 'localhost' on Hostinger
    private $db_name = 'uXXXXXXX_ticketing';  // Replace with your actual DB name
    private $username = 'uXXXXXXX_dbuser';     // Replace with your DB username
    private $password = 'YOUR_STRONG_PASSWORD'; // Replace with your DB password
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
            // PRODUCTION: Log error, don't display
            error_log("Database connection error: " . $e->getMessage());
            
            // Show generic error to user
            if (php_sapi_name() !== 'cli') {
                http_response_code(500);
                die('Service temporarily unavailable. Please try again later.');
            }
        }

        return $this->conn;
    }
}

// =====================================================
// SESSION CONFIGURATION (PRODUCTION)
// =====================================================
if (session_status() == PHP_SESSION_NONE) {
    // Secure session settings for production
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 1);  // HTTPS only
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.gc_maxlifetime', 7200); // 2 hours
    
    session_start();
}

// Create database instance
$database = new Database();
$conn = $database->connect();

// =====================================================
// HELPER FUNCTIONS
// =====================================================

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
}
?> 