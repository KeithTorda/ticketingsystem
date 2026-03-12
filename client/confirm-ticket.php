<?php
require_once '../config/database.php';
checkAuth('client');

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$ticket_id = intval($data['ticket_id'] ?? 0);
$feedback = sanitizeInput($data['feedback'] ?? '');

if (!$ticket_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid ticket ID']);
    exit;
}

try {
    // Verify ticket belongs to this client
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE id = ? AND client_id = ?");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'error' => 'Ticket not found']);
        exit;
    }
    
    if ($ticket['status'] !== 'resolved') {
        echo json_encode(['success' => false, 'error' => 'Ticket must be resolved before confirmation']);
        exit;
    }
    
    if (!$ticket['awaiting_confirmation']) {
        echo json_encode(['success' => false, 'error' => 'Ticket not awaiting confirmation']);
        exit;
    }
    
    // Update ticket
    $stmt = $conn->prepare("
        UPDATE tickets 
        SET status = 'confirmed',
            awaiting_confirmation = FALSE,
            confirmed_by = ?,
            confirmed_at = NOW(),
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $ticket_id]);
    
    // Log update
    $remarks = 'Service confirmed by requester';
    if ($feedback) {
        $remarks .= '. Feedback: ' . $feedback;
    }
    
    $stmt = $conn->prepare("
        INSERT INTO ticket_updates (ticket_id, staff_id, previous_status, new_status, remarks)
        VALUES (?, ?, 'resolved', 'confirmed', ?)
    ");
    $stmt->execute([$ticket_id, $_SESSION['user_id'], $remarks]);
    
    // Notification system will handle alerts (no email needed)
    
    echo json_encode([
        'success' => true, 
        'message' => 'Thank you for confirming! Your ticket has been marked as confirmed.'
    ]);
    
} catch (Exception $e) {
    error_log("Confirmation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error occurred']);
}
?> 