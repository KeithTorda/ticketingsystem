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
    // Verify ticket is assigned to this staff
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE id = ? AND assigned_to = ?");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'error' => 'Ticket not found or not assigned to you']);
        exit;
    }
    
    if ($ticket['status'] !== 'assigned') {
        echo json_encode(['success' => false, 'error' => 'Ticket must be in assigned status']);
        exit;
    }
    
    // Update ticket
    $stmt = $conn->prepare("
        UPDATE tickets 
        SET status = 'in_progress',
            time_started = NOW(),
            date_rendered = CURDATE(),
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$ticket_id]);
    
    // Log update
    $stmt = $conn->prepare("
        INSERT INTO ticket_updates (ticket_id, staff_id, previous_status, new_status, remarks, time_started)
        VALUES (?, ?, 'assigned', 'in_progress', 'Service started - Time tracking began', NOW())
    ");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    
    // Notification system will handle alerts (no email needed)
    
    echo json_encode(['success' => true, 'message' => 'Service started successfully']);
    
} catch (Exception $e) {
    error_log("Start service error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error occurred']);
}
?> 