<?php
require_once '../config/database.php';
checkAuth('staff');

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$ticket_id = intval($data['ticket_id'] ?? 0);

if (!$ticket_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid ticket ID']);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE id = ? AND assigned_to = ?");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'error' => 'Ticket not found or not assigned to you']);
        exit;
    }
    
    if ($ticket['status'] !== 'in_progress') {
        echo json_encode(['success' => false, 'error' => 'Service must be in progress']);
        exit;
    }
    
    if ($ticket['time_ended']) {
        echo json_encode(['success' => false, 'error' => 'Service already ended']);
        exit;
    }
    
    // Update ticket
    $stmt = $conn->prepare("UPDATE tickets SET time_ended = NOW(), updated_at = NOW() WHERE id = ?");
    $stmt->execute([$ticket_id]);
    
    // Log update
    $stmt = $conn->prepare("
        INSERT INTO ticket_updates (ticket_id, staff_id, remarks, time_ended)
        VALUES (?, ?, 'Service work completed - Time tracking ended', NOW())
    ");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    
    echo json_encode(['success' => true, 'message' => 'Service ended successfully. Please document your actions.']);
    
} catch (Exception $e) {
    error_log("End service error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error occurred']);
}
?> 