<?php
require_once '../config/database.php';
checkAuth('admin');

$type = $_GET['type'] ?? '';
$format = $_GET['format'] ?? 'csv';
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

$allowed_types = ['categories', 'staff', 'trends', 'tickets', 'users', 'performance'];
$isValidDate = function($date) {
    return $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
};

// Validate dates; fallback to current month if invalid
if (!$isValidDate($start_date) || !$isValidDate($end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-d');
}

if (!$type || !in_array($type, $allowed_types, true)) {
    redirectTo('reports.php');
}

$startDateTime = $start_date . ' 00:00:00';
$endDateTime = $end_date . ' 23:59:59';

try {
    $filename = '';
    $data = [];
    $headers = [];
    
    switch ($type) {
        case 'categories':
            $filename = 'category_report_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = ['Category', 'Total Tickets', 'Completed', 'Success Rate (%)', 'Avg Resolution Hours'];
            
            $stmt = $conn->prepare("
                SELECT 
                    category,
                    COUNT(*) as total,
                    SUM(CASE WHEN status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as completed,
                    AVG(
                        CASE 
                            WHEN status IN ('resolved', 'completed', 'confirmed', 'closed') 
                            THEN TIMESTAMPDIFF(HOUR, created_at, updated_at) 
                            ELSE NULL 
                        END
                    ) as avg_resolution_hours
                FROM tickets 
                WHERE created_at BETWEEN ? AND ?
                GROUP BY category
                ORDER BY total DESC
            ");
            $stmt->execute([$startDateTime, $endDateTime]);
            
            while ($row = $stmt->fetch()) {
                $success_rate = $row['total'] > 0 ? round(($row['completed'] / $row['total']) * 100, 1) : 0;
                $data[] = [
                    $row['category'],
                    $row['total'],
                    $row['completed'],
                    $success_rate,
                    $row['avg_resolution_hours'] ? round($row['avg_resolution_hours'], 1) : 'N/A'
                ];
            }
            break;
            
        case 'staff':
            $filename = 'staff_performance_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = ['Staff Name', 'Office', 'Assigned Tickets', 'Completed Tickets', 'Active Tickets', 'Completion Rate (%)', 'Avg Resolution Hours'];
            
            $stmt = $conn->prepare("
                SELECT 
                    u.name,
                    u.office,
                    COUNT(t.id) as total_assigned,
                    SUM(CASE WHEN t.status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN t.status IN ('assigned', 'in_progress') THEN 1 ELSE 0 END) as active,
                    AVG(
                        CASE 
                            WHEN t.status IN ('resolved', 'completed', 'confirmed', 'closed') 
                            THEN TIMESTAMPDIFF(HOUR, t.created_at, t.updated_at) 
                            ELSE NULL 
                        END
                    ) as avg_resolution_hours
                FROM users u
                LEFT JOIN tickets t ON u.id = t.assigned_to AND t.created_at BETWEEN ? AND ?
                WHERE u.role = 'staff' AND u.status = 'active'
                GROUP BY u.id, u.name, u.office
                ORDER BY total_assigned DESC
            ");
            $stmt->execute([$startDateTime, $endDateTime]);
            
            while ($row = $stmt->fetch()) {
                $completion_rate = $row['total_assigned'] > 0 ? round(($row['completed'] / $row['total_assigned']) * 100, 1) : 0;
                $data[] = [
                    $row['name'],
                    $row['office'] ?? '',
                    $row['total_assigned'],
                    $row['completed'],
                    $row['active'],
                    $completion_rate,
                    $row['avg_resolution_hours'] ? round($row['avg_resolution_hours'], 1) : 'N/A'
                ];
            }
            break;
            
        case 'trends':
            $filename = 'daily_trends_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = ['Date', 'Tickets Created', 'Tickets Completed', 'Net Change'];
            
            $stmt = $conn->prepare("
                SELECT 
                    DATE(created_at) as date,
                    COUNT(*) as tickets_created,
                    SUM(CASE WHEN status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as tickets_completed
                FROM tickets 
                WHERE created_at BETWEEN ? AND ?
                GROUP BY DATE(created_at)
                ORDER BY date DESC
            ");
            $stmt->execute([$startDateTime, $endDateTime]);
            
            while ($row = $stmt->fetch()) {
                $net_change = $row['tickets_created'] - $row['tickets_completed'];
                $data[] = [
                    $row['date'],
                    $row['tickets_created'],
                    $row['tickets_completed'],
                    $net_change
                ];
            }
            break;
            
        case 'tickets':
            $filename = 'tickets_report_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = ['Ticket ID', 'Title', 'Category', 'Priority', 'Status', 'Client', 'Assigned Staff', 'Created Date', 'Updated Date'];
            
            $stmt = $conn->prepare("
                SELECT 
                    t.ticket_id,
                    t.title,
                    t.category,
                    t.priority,
                    t.status,
                    c.name as client_name,
                    COALESCE(s.name, 'Unassigned') as staff_name,
                    t.created_at,
                    t.updated_at
                FROM tickets t
                JOIN users c ON t.client_id = c.id
                LEFT JOIN users s ON t.assigned_to = s.id
                WHERE t.created_at BETWEEN ? AND ?
                ORDER BY t.created_at DESC
            ");
            $stmt->execute([$startDateTime, $endDateTime]);
            
            while ($row = $stmt->fetch()) {
                $data[] = [
                    $row['ticket_id'],
                    $row['title'],
                    $row['category'],
                    ucfirst($row['priority']),
                    ucfirst(str_replace('_', ' ', $row['status'])),
                    $row['client_name'],
                    $row['staff_name'],
                    date('Y-m-d H:i:s', strtotime($row['created_at'])),
                    date('Y-m-d H:i:s', strtotime($row['updated_at']))
                ];
            }
            break;
            
        case 'users':
            $filename = 'users_report_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = ['Name', 'Email', 'Phone', 'Office', 'Role', 'Status', 'Created Date', 'Last Login'];
            
            $stmt = $conn->prepare("
                SELECT 
                    name,
                    email,
                    phone,
                    office,
                    role,
                    status,
                    created_at,
                    last_login
                FROM users
                ORDER BY created_at DESC
            ");
            $stmt->execute();
            
            while ($row = $stmt->fetch()) {
                $data[] = [
                    $row['name'],
                    $row['email'],
                    $row['phone'] ?? '',
                    $row['office'] ?? '',
                    ucfirst($row['role']),
                    ucfirst($row['status']),
                    date('Y-m-d H:i:s', strtotime($row['created_at'])),
                    $row['last_login'] ? date('Y-m-d H:i:s', strtotime($row['last_login'])) : 'Never'
                ];
            }
            break;
            
        case 'performance':
            $filename = 'performance_report_' . date('Y-m-d_H-i-s') . '.csv';
            $headers = ['Staff Name', 'Office', 'Assigned Tickets', 'Completed Tickets', 'In Progress', 'Avg Resolution Hours', 'Performance Score'];
            
            $stmt = $conn->prepare("
                SELECT 
                    u.name,
                    u.office,
                    COUNT(t.id) as total_assigned,
                    SUM(CASE WHEN t.status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    AVG(
                        CASE 
                            WHEN t.status IN ('resolved', 'completed', 'confirmed', 'closed') 
                            THEN TIMESTAMPDIFF(HOUR, t.created_at, t.updated_at) 
                            ELSE NULL 
                        END
                    ) as avg_resolution_hours
                FROM users u
                LEFT JOIN tickets t ON u.id = t.assigned_to AND t.created_at BETWEEN ? AND ?
                WHERE u.role = 'staff' AND u.status = 'active'
                GROUP BY u.id, u.name, u.office
                ORDER BY completed DESC, total_assigned DESC
            ");
            $stmt->execute([$startDateTime, $endDateTime]);
            
            while ($row = $stmt->fetch()) {
                $completion_rate = $row['total_assigned'] > 0 ? round(($row['completed'] / $row['total_assigned']) * 100, 1) : 0;
                $avg_hours = $row['avg_resolution_hours'] ? round($row['avg_resolution_hours'], 1) : 'N/A';
                
                $performance_score = $completion_rate >= 80 ? 'Excellent' : 
                    ($completion_rate >= 60 ? 'Good' : 
                    ($completion_rate >= 40 ? 'Average' : 'Needs Improvement'));
                
                $data[] = [
                    $row['name'],
                    $row['office'] ?? '',
                    $row['total_assigned'],
                    $row['completed'],
                    $row['in_progress'],
                    $avg_hours,
                    $performance_score . ' (' . $completion_rate . '%)'
                ];
            }
            break;
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for proper Excel UTF-8 support
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
    
} catch (Exception $e) {
    redirectTo('reports.php?error=export_failed');
}
?> 