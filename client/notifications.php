<?php
require_once '../config/database.php';
checkAuth('client');

$page_title = 'Notifications';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Notifications']
];

// Get real notifications based on user role
$notifications = [];
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

try {
    if ($user_role === 'client') {
        // Get client-specific notifications
        $stmt = $conn->prepare("
            SELECT 
                tu.id,
                CASE 
                    WHEN tu.new_status = 'assigned' THEN 'Your request has been assigned'
                    WHEN tu.new_status = 'in_progress' THEN 'Work has started on your request'
                    WHEN tu.new_status = 'on_hold' THEN 'Your request has been put on hold'
                    WHEN tu.new_status = 'resolved' THEN 'Your request has been resolved'
                    WHEN tu.new_status = 'confirmed' THEN 'Your request has been confirmed'
                    WHEN tu.new_status = 'closed' THEN 'Your request has been closed'
                    ELSE 'Your request status has been updated'
                END as title,
                CONCAT('Ticket #', t.ticket_id, ' status has been changed to \"', REPLACE(tu.new_status, '_', ' '), '\"', 
                       CASE WHEN tu.remarks != '' THEN CONCAT('. ', tu.remarks) ELSE '' END) as message,
                'status' as type,
                CASE 
                    WHEN tu.new_status = 'resolved' THEN 'fa-check-circle'
                    WHEN tu.new_status = 'confirmed' THEN 'fa-check-double'
                    WHEN tu.new_status = 'assigned' THEN 'fa-user-check'
                    WHEN tu.new_status = 'in_progress' THEN 'fa-cog'
                    WHEN tu.new_status = 'on_hold' THEN 'fa-pause-circle'
                    ELSE 'fa-info-circle'
                END as icon,
                CASE 
                    WHEN tu.new_status IN ('resolved', 'confirmed') THEN 'success'
                    WHEN tu.new_status = 'assigned' THEN 'info'
                    WHEN tu.new_status = 'in_progress' THEN 'primary'
                    WHEN tu.new_status = 'on_hold' THEN 'warning'
                    ELSE 'info'
                END as color,
                tu.created_at as time,
                CASE WHEN tu.created_at > COALESCE(u.last_notification_check, '1970-01-01 00:00:00') THEN false ELSE true END as `read`
            FROM ticket_updates tu
            JOIN tickets t ON tu.ticket_id = t.id
            JOIN users u ON t.client_id = u.id
            WHERE t.client_id = ?
            ORDER BY tu.created_at DESC
            LIMIT 20
        ");
        $stmt->execute([$user_id]);
        $notifications = $stmt->fetchAll();
        
        // Add system notifications for clients
        $system_notifications = [
            [
                'id' => 'system_1',
                'title' => 'Welcome to ICT Service Request System',
                'message' => 'You can now submit and track your service requests easily.',
                'type' => 'system',
                'icon' => 'fa-info-circle',
                'color' => 'info',
                'time' => date('Y-m-d H:i:s', strtotime('-1 week')),
                'read' => true
            ]
        ];
        $notifications = array_merge($notifications, $system_notifications);
        
    } elseif ($user_role === 'staff') {
        // Get staff-specific notifications
        $stmt = $conn->prepare("
            SELECT 
                t.id,
                CASE 
                    WHEN t.status IN ('submitted', 'pending') AND t.assigned_to IS NULL THEN 'New ticket awaiting assignment'
                    WHEN t.assigned_to = ? AND t.status = 'assigned' THEN 'New ticket assigned to you'
                    ELSE 'Ticket requires attention'
                END as title,
                CONCAT('Ticket #', t.ticket_id, ' - ', t.title) as message,
                'ticket' as type,
                'fa-ticket-alt' as icon,
                'primary' as color,
                t.updated_at as time,
                false as `read`
            FROM tickets t
            WHERE (t.assigned_to = ? OR (t.status IN ('submitted', 'pending') AND t.assigned_to IS NULL))
            AND t.status IN ('submitted', 'pending', 'assigned')
            ORDER BY t.created_at DESC
            LIMIT 20
        ");
        $stmt->execute([$user_id, $user_id]);
        $notifications = $stmt->fetchAll();
        
    } elseif ($user_role === 'admin') {
        // Get admin-specific notifications
        $stmt = $conn->prepare("
            SELECT 
                t.id,
                CASE 
                    WHEN t.status IN ('submitted', 'pending') THEN 'New ticket needs assignment'
                    WHEN t.status IN ('resolved', 'confirmed') THEN 'Ticket resolved - ready to close'
                    ELSE 'Ticket requires attention'
                END as title,
                CONCAT('Ticket #', t.ticket_id, ' - ', t.title) as message,
                'ticket' as type,
                'fa-ticket-alt' as icon,
                CASE 
                    WHEN t.status IN ('submitted', 'pending') THEN 'warning'
                    WHEN t.status IN ('resolved', 'confirmed') THEN 'success'
                    ELSE 'info'
                END as color,
                t.updated_at as time,
                false as `read`
            FROM tickets t
            WHERE t.status IN ('submitted', 'pending', 'resolved', 'confirmed')
            ORDER BY t.created_at DESC
            LIMIT 15
        ");
        $stmt->execute();
        $ticket_notifications = $stmt->fetchAll();
        
        // Get user registration notifications
        $stmt = $conn->prepare("
            SELECT 
                u.id,
                'New user registered' as title,
                CONCAT('A new ', u.role, ' \"', u.name, '\" has registered in the system.') as message,
                'user' as type,
                'fa-user-plus' as icon,
                'info' as color,
                u.created_at as time,
                true as `read`
            FROM users u
            WHERE u.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY u.created_at DESC
            LIMIT 5
        ");
        $stmt->execute();
        $user_notifications = $stmt->fetchAll();
        
        $notifications = array_merge($ticket_notifications, $user_notifications);
    }
} catch (Exception $e) {
    // Fallback to empty notifications
    $notifications = [];
}

// Apply filters if specified
$type_filter = $_GET['type'] ?? '';
if ($type_filter) {
    $notifications = array_filter($notifications, function($n) use ($type_filter) {
        return $n['type'] === $type_filter;
    });
}

// Mark notifications as read when user visits this page
try {
    $stmt = $conn->prepare("UPDATE users SET last_notification_check = NOW() WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
} catch (Exception $e) {
    // Silently fail
}

include '../includes/header.php';
?>

<style>
    .notifications-container {
        max-width: 800px;
        margin: 0 auto;
    }

    .notifications-header {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        padding: 2rem;
        margin-bottom: 2rem;
        text-align: center;
    }

    .notifications-icon {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 2rem;
        margin: 0 auto 1rem;
    }

    .notifications-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--color-text);
        margin-bottom: 0.5rem;
    }

    .notifications-subtitle {
        color: var(--color-text-muted);
        margin-bottom: 0;
    }

    .notification-filters {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        padding: 1rem 1.5rem;
        margin-bottom: 2rem;
        display: flex;
        gap: 1rem;
        align-items: center;
        flex-wrap: wrap;
    }

    .filter-btn {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 20px;
        padding: 0.5rem 1rem;
        color: var(--color-text);
        text-decoration: none;
        font-size: 0.875rem;
        font-weight: 500;
        transition: all 0.3s ease;
        white-space: nowrap;
    }

    .filter-btn:hover {
        border-color: var(--color-primary);
        color: var(--color-primary);
    }

    .filter-btn.active {
        background: var(--color-primary);
        border-color: var(--color-primary);
        color: white;
    }

    .notifications-list {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
    }

    .notification-item {
        padding: 1.5rem;
        border-bottom: 1px solid var(--color-border);
        transition: all 0.2s ease;
        cursor: pointer;
        position: relative;
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notification-item:hover {
        background: var(--color-bg);
    }

    .notification-item.unread {
        background: rgba(99, 102, 241, 0.05);
        border-left: 4px solid var(--color-primary);
    }

    .notification-item.unread::before {
        content: '';
        position: absolute;
        top: 1.5rem;
        right: 1.5rem;
        width: 8px;
        height: 8px;
        background: var(--color-primary);
        border-radius: 50%;
    }

    .notification-content {
        display: flex;
        gap: 1rem;
        align-items: flex-start;
    }

    .notification-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: white;
        flex-shrink: 0;
    }

    .notification-icon.primary { background: var(--color-primary); }
    .notification-icon.success { background: var(--color-success); }
    .notification-icon.warning { background: var(--color-warning); }
    .notification-icon.info { background: var(--color-primary); }

    .notification-details {
        flex: 1;
    }

    .notification-title {
        font-weight: 600;
        color: var(--color-text);
        margin: 0 0 0.5rem;
        font-size: 1rem;
    }

    .notification-message {
        color: var(--color-text-muted);
        font-size: 0.9rem;
        margin: 0 0 0.75rem;
        line-height: 1.5;
    }

    .notification-meta {
        display: flex;
        gap: 1rem;
        align-items: center;
        font-size: 0.8rem;
        color: var(--color-text-muted);
    }

    .notification-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 0.75rem;
    }

    .action-btn {
        background: none;
        border: 1px solid var(--color-border);
        border-radius: 6px;
        padding: 0.25rem 0.5rem;
        color: var(--color-text-muted);
        font-size: 0.75rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .action-btn:hover {
        border-color: var(--color-primary);
        color: var(--color-primary);
    }

    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: var(--color-text-muted);
    }

    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        color: var(--color-border);
    }

    .empty-state h5 {
        margin-bottom: 0.5rem;
        color: var(--color-text);
    }

    @media (max-width: 768px) {
        .notifications-header {
            padding: 1.5rem 1rem;
        }

        .notifications-icon {
            width: 60px;
            height: 60px;
            font-size: 1.5rem;
        }

        .notifications-title {
            font-size: 1.25rem;
        }

        .notification-filters {
            padding: 1rem;
            flex-direction: column;
            align-items: stretch;
        }

        .filter-btn {
            text-align: center;
            flex: 1;
        }

        .notification-item {
            padding: 1rem;
        }

        .notification-content {
            gap: 0.75rem;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            font-size: 1rem;
        }

        .notification-meta {
            flex-direction: column;
            gap: 0.25rem;
            align-items: flex-start;
        }
    }
</style>

<div class="notifications-container">
    <!-- Notifications Header -->
    <div class="notifications-header">
        <div class="notifications-icon">
            <i class="fas fa-bell"></i>
        </div>
        <h2 class="notifications-title">Notifications</h2>
        <p class="notifications-subtitle">Stay updated with your system activities</p>
    </div>

    <!-- Notification Filters -->
    <div class="notification-filters">
        <span class="me-2 fw-medium">Filter by:</span>
        <a href="notifications.php" class="filter-btn active">All</a>
        <a href="notifications.php?type=ticket" class="filter-btn">Tickets</a>
        <a href="notifications.php?type=status" class="filter-btn">Status Updates</a>
        <?php if ($_SESSION['user_role'] === 'admin'): ?>
            <a href="notifications.php?type=user" class="filter-btn">User Activity</a>
            <a href="notifications.php?type=system" class="filter-btn">System</a>
        <?php endif; ?>
        
        <div class="ms-auto">
            <button class="btn btn-sm btn-outline-primary" onclick="markAllAsRead()">
                <i class="fas fa-check-double me-1"></i>
                Mark All Read
            </button>
        </div>
    </div>

    <!-- Notifications List -->
    <div class="notifications-list">
        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <i class="fas fa-bell-slash"></i>
                <h5>No notifications</h5>
                <p>You're all caught up! No new notifications to show.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notification): ?>
                <div class="notification-item <?php echo !$notification['read'] ? 'unread' : ''; ?>" 
                     onclick="markAsRead(<?php echo $notification['id']; ?>)">
                    <div class="notification-content">
                        <div class="notification-icon <?php echo $notification['color']; ?>">
                            <i class="fas <?php echo $notification['icon']; ?>"></i>
                        </div>
                        
                        <div class="notification-details">
                            <h6 class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></h6>
                            <p class="notification-message"><?php echo htmlspecialchars($notification['message']); ?></p>
                            
                            <div class="notification-meta">
                                <span>
                                    <i class="fas fa-clock me-1"></i>
                                    <?php 
                                    $time_diff = time() - strtotime($notification['time']);
                                    if ($time_diff < 60) {
                                        echo 'Just now';
                                    } elseif ($time_diff < 3600) {
                                        echo floor($time_diff / 60) . ' minutes ago';
                                    } elseif ($time_diff < 86400) {
                                        echo floor($time_diff / 3600) . ' hours ago';
                                    } else {
                                        echo date('M j, Y', strtotime($notification['time']));
                                    }
                                    ?>
                                </span>
                                
                                <span>
                                    <i class="fas fa-tag me-1"></i>
                                    <?php echo ucfirst($notification['type']); ?>
                                </span>
                                
                                <?php if (!$notification['read']): ?>
                                    <span class="badge bg-primary">New</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="notification-actions">
                                <?php if ($notification['type'] === 'ticket'): ?>
                                    <button class="action-btn" onclick="event.stopPropagation(); viewTicket(<?php echo $notification['id']; ?>)">
                                        <i class="fas fa-eye me-1"></i>View Ticket
                                    </button>
                                <?php endif; ?>
                                
                                <button class="action-btn" onclick="event.stopPropagation(); dismissNotification(<?php echo $notification['id']; ?>)">
                                    <i class="fas fa-times me-1"></i>Dismiss
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    function markAsRead(notificationId) {
        // In a real implementation, this would make an AJAX call to mark as read
        console.log('Marking notification as read:', notificationId);
        showToast('Notification marked as read', 'success');
    }

    function markAllAsRead() {
        // In a real implementation, this would make an AJAX call to mark all as read
        const unreadItems = document.querySelectorAll('.notification-item.unread');
        unreadItems.forEach(item => {
            item.classList.remove('unread');
        });
        showToast('All notifications marked as read', 'success');
    }

    function dismissNotification(notificationId) {
        // In a real implementation, this would make an AJAX call to dismiss
        const notificationElement = event.target.closest('.notification-item');
        notificationElement.style.opacity = '0';
        setTimeout(() => {
            notificationElement.remove();
        }, 300);
        showToast('Notification dismissed', 'info');
    }

    function viewTicket(ticketId) {
        // Redirect to appropriate ticket view based on user role
        const userRole = '<?php echo $_SESSION['user_role']; ?>';
        if (ticketId) {
            window.location.href = `view-ticket.php?id=${ticketId}`;
        } else {
            window.location.href = 'tickets.php';
        }
    }
</script>

<?php include '../includes/footer.php'; ?> 