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
$staff_id = intval($input['staff_id'] ?? 0);

if (!$ticket_id || !$staff_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid ticket or staff ID']);
    exit;
}

try {
    // Verify ticket exists and is pending
    $stmt = $conn->prepare("SELECT status FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'message' => 'Ticket not found']);
        exit;
    }
    
    // Verify staff member exists and is active
    $stmt = $conn->prepare("SELECT name, availability_status FROM users WHERE id = ? AND role = 'staff' AND status = 'active'");
    $stmt->execute([$staff_id]);
    $staff = $stmt->fetch();
    
    if (!$staff) {
        echo json_encode(['success' => false, 'message' => 'Staff member not found']);
        exit;
    }
    
    // Check if staff is available
    if ($staff['availability_status'] === 'unavailable') {
        echo json_encode(['success' => false, 'message' => 'Staff member is currently unavailable. Please choose another staff member.']);
        exit;
    }
    
    // Update ticket
    $stmt = $conn->prepare("UPDATE tickets SET assigned_to = ?, status = 'assigned', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$staff_id, $ticket_id]);
    
    // Log the assignment
    $stmt = $conn->prepare("
        INSERT INTO ticket_updates (ticket_id, staff_id, previous_status, new_status, remarks) 
        VALUES (?, ?, ?, 'assigned', 'Ticket assigned by admin')
    ");
    $stmt->execute([$ticket_id, $_SESSION['user_id'], $ticket['status']]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Ticket assigned successfully to ' . $staff['name']
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?> 