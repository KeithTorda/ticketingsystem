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

if (!$ticket_id) {
    echo json_encode(['success' => false, 'message' => 'Missing ticket ID']);
    exit;
}

try {
    $conn->beginTransaction();
    
    // Check if ticket exists
    $stmt = $conn->prepare("SELECT id FROM tickets WHERE id = ?");
    $stmt->execute([$ticket_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Ticket not found']);
        exit;
    }
    
    // Delete ticket updates first (due to foreign key constraint)
    $stmt = $conn->prepare("DELETE FROM ticket_updates WHERE ticket_id = ?");
    $stmt->execute([$ticket_id]);
    
    // Delete the ticket
    $stmt = $conn->prepare("DELETE FROM tickets WHERE id = ?");
    
    if ($stmt->execute([$ticket_id])) {
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Ticket deleted successfully']);
    } else {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to delete ticket']);
    }
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?> 