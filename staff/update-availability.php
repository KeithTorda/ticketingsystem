<?php
require_once '../config/database.php';
checkAuth('staff');

header('Content-Type: application/json');

// Enable error reporting for debugging but suppress output
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$availability_status = $input['availability_status'] ?? '';

// Validate availability status
if (!in_array($availability_status, ['available', 'unavailable'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid availability status']);
    exit;
}

try {
    $staff_id = $_SESSION['user_id'];
    
    // Update availability status
    $stmt = $conn->prepare("UPDATE users SET availability_status = ? WHERE id = ? AND role = 'staff'");
    $stmt->execute([$availability_status, $staff_id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Availability status updated to ' . $availability_status,
            'status' => $availability_status
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update availability status']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>

