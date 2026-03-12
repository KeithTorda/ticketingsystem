<?php
require_once '../config/database.php';
checkAuth('staff');

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$ticket_id = intval($data['ticket_id'] ?? 0);
$steps = $data['steps'] ?? [];
$remarks = sanitizeInput($data['remarks'] ?? '');

if (!$ticket_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid ticket ID']);
    exit;
}

if (empty($steps)) {
    echo json_encode(['success' => false, 'error' => 'At least one action step is required']);
    exit;
}

try {
    $conn->beginTransaction();
    
    // Verify ticket
    $stmt = $conn->prepare("SELECT * FROM tickets WHERE id = ? AND assigned_to = ?");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        throw new Exception('Ticket not found or not assigned to you');
    }
    
    if ($ticket['status'] !== 'in_progress') {
        throw new Exception('Ticket must be in progress');
    }
    
    if (!$ticket['time_ended']) {
        throw new Exception('Please end service time tracking first');
    }
    
    // Delete existing action steps (in case of re-submission)
    $stmt = $conn->prepare("DELETE FROM service_action_steps WHERE ticket_id = ?");
    $stmt->execute([$ticket_id]);
    
    // Save action steps
    foreach ($steps as $step) {
        $stmt = $conn->prepare("
            INSERT INTO service_action_steps (ticket_id, step_number, action_taken, tools_used)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $ticket_id,
            intval($step['step_number']),
            sanitizeInput($step['action_taken']),
            sanitizeInput($step['tools_used'] ?? '')
        ]);
    }
    
    // Update ticket
    $stmt = $conn->prepare("
        UPDATE tickets 
        SET status = 'resolved',
            remarks = ?,
            awaiting_confirmation = TRUE,
            updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$remarks, $ticket_id]);
    
    // Log update
    $stmt = $conn->prepare("
        INSERT INTO ticket_updates (ticket_id, staff_id, previous_status, new_status, remarks)
        VALUES (?, ?, 'in_progress', 'resolved', ?)
    ");
    $update_remarks = "Service completed. " . (strlen($remarks) > 100 ? substr($remarks, 0, 100) . "..." : $remarks);
    $stmt->execute([$ticket_id, $_SESSION['user_id'], $update_remarks]);
    
    $conn->commit();
    
    // Notification system will handle alerts (no email needed)
    
    echo json_encode(['success' => true, 'message' => 'Ticket marked as resolved successfully']);
    
} catch (Exception $e) {
    $conn->rollBack();
    error_log("Mark resolved error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 