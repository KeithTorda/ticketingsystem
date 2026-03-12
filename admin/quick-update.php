<?php
require_once '../config/database.php';
checkAuth('admin');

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

$ticket_id = intval($input['ticket_id'] ?? 0);
$new_status = sanitizeInput($input['status'] ?? '');
$remarks = sanitizeInput($input['remarks'] ?? '');

// Map legacy statuses to the current enum to prevent invalid updates
$legacy_status_map = [
    'pending'   => 'submitted',
    'completed' => 'resolved'
];

if (isset($legacy_status_map[$new_status])) {
    $new_status = $legacy_status_map[$new_status];
}

if (!$ticket_id || !$new_status) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Validate status
$valid_statuses = ['submitted', 'assigned', 'in_progress', 'on_hold', 'resolved', 'confirmed', 'closed'];
if (!in_array($new_status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    // Get current ticket status
    $stmt = $conn->prepare("SELECT status FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
    $current_status = $stmt->fetchColumn();
    
    if (!$current_status) {
        echo json_encode(['success' => false, 'message' => 'Ticket not found']);
        exit;
    }
    
    // Update ticket status
    $stmt = $conn->prepare("UPDATE tickets SET status = ?, updated_at = NOW() WHERE id = ?");
    
    if ($stmt->execute([$new_status, $ticket_id])) {
        // Log the status change
        $stmt = $conn->prepare("
            INSERT INTO ticket_updates (ticket_id, staff_id, previous_status, new_status, remarks) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$ticket_id, $_SESSION['user_id'], $current_status, $new_status, $remarks]);
        
        echo json_encode(['success' => true, 'message' => 'Ticket status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update ticket status']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?> 