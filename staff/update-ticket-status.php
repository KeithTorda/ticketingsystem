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
$ticket_id = intval($input['ticket_id'] ?? 0);
$new_status = sanitizeInput($input['status'] ?? '');
$remarks = sanitizeInput($input['remarks'] ?? '');

// Map legacy statuses to current schema to avoid enum errors
$legacy_status_map = [
    'completed' => 'resolved',
    'pending'   => 'submitted'
];

if (isset($legacy_status_map[$new_status])) {
    $new_status = $legacy_status_map[$new_status];
}

if (!$ticket_id || !$new_status) {
    echo json_encode(['success' => false, 'message' => 'Invalid ticket ID or status']);
    exit;
}

// Validate status (allow only staff-accessible states)
$valid_statuses = ['assigned', 'in_progress', 'on_hold', 'resolved', 'submitted'];
if (!in_array($new_status, $valid_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    // Verify ticket exists and is assigned to this staff member
    $stmt = $conn->prepare("SELECT status, assigned_to FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'message' => 'Ticket not found']);
        exit;
    }
    
    if ($ticket['assigned_to'] != $_SESSION['user_id']) {
        echo json_encode(['success' => false, 'message' => 'Ticket not assigned to you']);
        exit;
    }
    
    $previous_status = $ticket['status'];
    
    // Update ticket status
    $stmt = $conn->prepare("UPDATE tickets SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$new_status, $ticket_id]);
    
    // Log the status change
    $stmt = $conn->prepare("
        INSERT INTO ticket_updates (ticket_id, staff_id, previous_status, new_status, remarks) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$ticket_id, $_SESSION['user_id'], $previous_status, $new_status, $remarks]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Ticket status updated successfully',
        'new_status' => $new_status
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?> 