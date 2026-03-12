<?php
require_once '../config/database.php';
checkAuth('client');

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
$comment = sanitizeInput($input['comment'] ?? '');

if (!$ticket_id || empty($comment)) {
    echo json_encode(['success' => false, 'message' => 'Missing ticket ID or comment']);
    exit;
}

if (strlen($comment) < 5) {
    echo json_encode(['success' => false, 'message' => 'Comment must be at least 5 characters long']);
    exit;
}

try {
    // Verify ticket belongs to this client
    $stmt = $conn->prepare("SELECT id, status FROM tickets WHERE id = ? AND client_id = ?");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'message' => 'Ticket not found or access denied']);
        exit;
    }
    
    // Don't allow comments on closed tickets
    if ($ticket['status'] === 'closed') {
        echo json_encode(['success' => false, 'message' => 'Cannot add comments to closed tickets']);
        exit;
    }
    
    // Add client comment as a ticket update with special type
    $stmt = $conn->prepare("
        INSERT INTO ticket_updates (ticket_id, staff_id, previous_status, new_status, remarks) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$ticket_id, $_SESSION['user_id'], $ticket['status'], $ticket['status'], "CLIENT COMMENT: " . $comment])) {
        echo json_encode(['success' => true, 'message' => 'Comment added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add comment']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?> 