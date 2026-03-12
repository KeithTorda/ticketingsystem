<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    redirectTo('login.php');
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'] ?? '';

try {
    // Fetch user details
    $stmt = $conn->prepare("
        SELECT name, email, phone, office, role, status, created_at, last_login 
        FROM users 
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        throw new Exception('User not found');
    }

    // Build ticket query based on role
    switch ($userRole) {
        case 'staff':
            $ticketQuery = "
                SELECT 
                    t.ticket_id,
                    t.title,
                    t.category,
                    t.priority,
                    t.status,
                    c.name AS client_name,
                    COALESCE(s.name, 'Unassigned') AS staff_name,
                    t.created_at,
                    t.updated_at
                FROM tickets t
                LEFT JOIN users c ON t.client_id = c.id
                LEFT JOIN users s ON t.assigned_to = s.id
                WHERE t.assigned_to = ?
                ORDER BY t.created_at DESC
            ";
            $ticketParams = [$userId];
            break;

        case 'admin':
            $ticketQuery = "
                SELECT 
                    t.ticket_id,
                    t.title,
                    t.category,
                    t.priority,
                    t.status,
                    c.name AS client_name,
                    COALESCE(s.name, 'Unassigned') AS staff_name,
                    t.created_at,
                    t.updated_at
                FROM tickets t
                LEFT JOIN users c ON t.client_id = c.id
                LEFT JOIN users s ON t.assigned_to = s.id
                WHERE t.client_id = ? OR t.assigned_to = ?
                ORDER BY t.created_at DESC
            ";
            $ticketParams = [$userId, $userId];
            break;

        default: // client
            $ticketQuery = "
                SELECT 
                    t.ticket_id,
                    t.title,
                    t.category,
                    t.priority,
                    t.status,
                    c.name AS client_name,
                    COALESCE(s.name, 'Unassigned') AS staff_name,
                    t.created_at,
                    t.updated_at
                FROM tickets t
                LEFT JOIN users c ON t.client_id = c.id
                LEFT JOIN users s ON t.assigned_to = s.id
                WHERE t.client_id = ?
                ORDER BY t.created_at DESC
            ";
            $ticketParams = [$userId];
            break;
    }

    $stmt = $conn->prepare($ticketQuery);
    $stmt->execute($ticketParams);
    $tickets = $stmt->fetchAll();

    // Prepare CSV download
    $filename = 'user_data_' . date('Y-m-d_H-i-s') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // Add BOM for proper Excel UTF-8 support
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // User info section
    fputcsv($output, ['User Data Export']);
    fputcsv($output, ['Generated', date('Y-m-d H:i:s')]);
    fputcsv($output, []);

    fputcsv($output, ['Full Name', $user['name']]);
    fputcsv($output, ['Email', $user['email']]);
    fputcsv($output, ['Phone', $user['phone'] ?? '']);
    fputcsv($output, ['Office', $user['office'] ?? '']);
    fputcsv($output, ['Role', ucfirst($user['role'])]);
    fputcsv($output, ['Status', ucfirst($user['status'])]);
    fputcsv($output, ['Created At', date('Y-m-d H:i:s', strtotime($user['created_at']))]);
    fputcsv($output, ['Last Login', $user['last_login'] ? date('Y-m-d H:i:s', strtotime($user['last_login'])) : 'Never']);

    fputcsv($output, []);
    fputcsv($output, ['Tickets']);
    fputcsv($output, ['Ticket ID', 'Title', 'Category', 'Priority', 'Status', 'Client', 'Assigned Staff', 'Created At', 'Updated At']);

    foreach ($tickets as $ticket) {
        fputcsv($output, [
            $ticket['ticket_id'],
            $ticket['title'],
            $ticket['category'],
            ucfirst($ticket['priority']),
            ucfirst(str_replace('_', ' ', $ticket['status'])),
            $ticket['client_name'],
            $ticket['staff_name'],
            date('Y-m-d H:i:s', strtotime($ticket['created_at'])),
            date('Y-m-d H:i:s', strtotime($ticket['updated_at']))
        ]);
    }

    fclose($output);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo 'Failed to export data. Please try again.';
    exit;
}

