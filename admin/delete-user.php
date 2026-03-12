<?php
require_once '../config/database.php';
checkAuth('admin');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$user_id = intval($input['user_id'] ?? 0);

if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Missing user ID']);
    exit;
}

// Prevent admin from deleting themselves
if ($user_id == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'You cannot delete your own account']);
    exit;
}

try {
    $conn->beginTransaction();
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT id, role, name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }
    
    // Check if user has assigned tickets
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status NOT IN ('resolved', 'completed', 'confirmed', 'closed')");
    $stmt->execute([$user_id]);
    $active_tickets = $stmt->fetchColumn();
    
    if ($active_tickets > 0) {
        echo json_encode([
            'success' => false, 
            'message' => "Cannot delete user. They have $active_tickets active ticket(s) assigned. Please reassign or complete these tickets first."
        ]);
        exit;
    }
    
    // Instead of deleting, deactivate the user to preserve data integrity
    $stmt = $conn->prepare("UPDATE users SET status = 'inactive', updated_at = NOW() WHERE id = ?");
    
    if ($stmt->execute([$user_id])) {
        $conn->commit();
        echo json_encode([
            'success' => true, 
            'message' => 'User account has been deactivated successfully'
        ]);
    } else {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to deactivate user']);
    }
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?> 