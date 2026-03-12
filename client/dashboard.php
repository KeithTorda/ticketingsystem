<?php
require_once '../config/database.php';
checkAuth('client');

$page_title = 'Client Dashboard';
$breadcrumbs = [
    ['title' => 'Dashboard']
];

// Get client statistics
$client_id = $_SESSION['user_id'];

try {
    // Total tickets count
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE client_id = ?");
    $stmt->execute([$client_id]);
    $total_tickets = $stmt->fetchColumn();

    // Pending/submitted tickets
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE client_id = ? AND status IN ('submitted', 'pending')");
    $stmt->execute([$client_id]);
    $pending_tickets = $stmt->fetchColumn();

    // In progress tickets
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE client_id = ? AND status IN ('assigned', 'in_progress')");
    $stmt->execute([$client_id]);
    $active_tickets = $stmt->fetchColumn();

    // Resolved/closed tickets (include legacy completed)
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE client_id = ? AND status IN ('resolved', 'completed', 'confirmed', 'closed')");
    $stmt->execute([$client_id]);
    $completed_tickets = $stmt->fetchColumn();

    // Recent tickets
    $stmt = $conn->prepare("
        SELECT t.*, u.name as assigned_name 
        FROM tickets t 
        LEFT JOIN users u ON t.assigned_to = u.id 
        WHERE t.client_id = ? 
        ORDER BY t.created_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$client_id]);
    $recent_tickets = $stmt->fetchAll();

} catch (Exception $e) {
    $error = "Error loading dashboard data";
}

include '../includes/header.php';
?>

<style>
    .stats-card {
        background: var(--color-card);
        border-radius: 16px;
        padding: 1.5rem;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .stats-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-lg);
    }

    .stats-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
    }

    .stats-card.primary::before {
        background: linear-gradient(90deg, var(--color-primary), var(--color-accent));
    }

    .stats-card.warning::before {
        background: var(--color-warning);
    }

    .stats-card.info::before {
        background: var(--color-primary);
    }

    .stats-card.success::before {
        background: var(--color-success);
    }

    .stats-icon {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
        margin-bottom: 1rem;
    }

    .stats-icon.primary {
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
    }

    .stats-icon.warning {
        background: var(--color-warning);
    }

    .stats-icon.info {
        background: var(--color-primary);
    }

    .stats-icon.success {
        background: var(--color-success);
    }

    .stats-number {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--color-text);
        line-height: 1;
        margin-bottom: 0.5rem;
    }

    .stats-label {
        color: var(--color-text-muted);
        font-weight: 500;
        font-size: 0.9rem;
    }

    .section-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        margin-bottom: 2rem;
    }

    .section-header {
        padding: 1.5rem 1.5rem 0;
        border-bottom: 1px solid var(--color-border);
        margin-bottom: 0;
    }

    .section-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--color-text);
        margin: 0;
    }

    .section-subtitle {
        color: var(--color-text-muted);
        font-size: 0.9rem;
        margin: 0.25rem 0 1.5rem;
    }

    .ticket-item {
        padding: 1.5rem;
        border-bottom: 1px solid var(--color-border);
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .ticket-item:last-child {
        border-bottom: none;
    }

    .ticket-item:hover {
        background: var(--color-bg);
    }

    .ticket-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 0.75rem;
    }

    .ticket-title {
        font-weight: 600;
        color: var(--color-text);
        margin: 0 0 0.25rem;
        font-size: 1rem;
    }

    .ticket-id {
        color: var(--color-text-muted);
        font-size: 0.875rem;
        font-family: 'Monaco', 'Consolas', monospace;
    }

    .ticket-meta {
        display: flex;
        gap: 1rem;
        align-items: center;
        font-size: 0.875rem;
        color: var(--color-text-muted);
        margin-top: 0.75rem;
    }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .action-card {
        background: var(--color-card);
        border: 2px solid var(--color-border);
        border-radius: 16px;
        padding: 1.5rem;
        text-decoration: none;
        color: var(--color-text);
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .action-card:hover {
        border-color: var(--color-primary);
        color: var(--color-primary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .action-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.25rem;
    }

    .action-content h6 {
        margin: 0 0 0.25rem;
        font-weight: 600;
    }

    .action-content p {
        margin: 0;
        font-size: 0.875rem;
        color: var(--color-text-muted);
    }

    .empty-state {
        text-align: center;
        padding: 3rem 1.5rem;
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

    .btn-primary {
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        border: none;
        border-radius: 12px;
        padding: 0.75rem 1.5rem;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .badge {
        border-radius: 8px;
        padding: 0.375rem 0.75rem;
        font-weight: 500;
        font-size: 0.75rem;
    }

    @media (max-width: 768px) {
        .stats-number {
            font-size: 2rem;
        }

        .ticket-header {
            flex-direction: column;
            gap: 0.5rem;
        }

        .ticket-meta {
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .d-flex.justify-content-between {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start !important;
        }

        .d-flex.justify-content-between .btn {
            width: 100%;
        }

        .quick-actions {
            grid-template-columns: 1fr;
        }

        .action-card {
            padding: 1rem;
        }

        .action-icon {
            width: 40px;
            height: 40px;
            font-size: 1rem;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
        <p class="text-muted mb-0">Track your service requests and manage your account</p>
    </div>
    <a href="create-ticket.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>
        New Request
    </a>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="stats-card primary">
            <div class="stats-icon primary">
                <i class="fas fa-ticket-alt"></i>
            </div>
            <div class="stats-number"><?php echo $total_tickets; ?></div>
            <div class="stats-label">Total Requests</div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stats-card warning">
            <div class="stats-icon warning">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stats-number"><?php echo $pending_tickets; ?></div>
            <div class="stats-label">Pending</div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stats-card info">
            <div class="stats-icon info">
                <i class="fas fa-cog"></i>
            </div>
            <div class="stats-number"><?php echo $active_tickets; ?></div>
            <div class="stats-label">In Progress</div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stats-card success">
            <div class="stats-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stats-number"><?php echo $completed_tickets; ?></div>
            <div class="stats-label">Completed</div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="quick-actions">
    <a href="create-ticket.php" class="action-card">
        <div class="action-icon">
            <i class="fas fa-plus"></i>
        </div>
        <div class="action-content">
            <h6>New Request</h6>
            <p>Submit a new service request</p>
        </div>
    </a>
    
    <a href="tickets.php" class="action-card">
        <div class="action-icon">
            <i class="fas fa-list"></i>
        </div>
        <div class="action-content">
            <h6>View All Requests</h6>
            <p>Track your request history</p>
        </div>
    </a>
    
    <a href="notifications.php" class="action-card">
        <div class="action-icon">
            <i class="fas fa-bell"></i>
        </div>
        <div class="action-content">
            <h6>Notifications</h6>
            <p>Check ticket updates and alerts</p>
        </div>
    </a>
    
    <a href="help.php" class="action-card">
        <div class="action-icon">
            <i class="fas fa-question-circle"></i>
        </div>
        <div class="action-content">
            <h6>Help & Support</h6>
            <p>Get help with your requests</p>
        </div>
    </a>
</div>

<!-- Recent Tickets -->
<div class="section-card">
    <div class="section-header">
        <h3 class="section-title">Recent Requests</h3>
        <p class="section-subtitle">Your latest service requests and their current status</p>
    </div>
    
    <?php if (empty($recent_tickets)): ?>
        <div class="empty-state">
            <i class="fas fa-ticket-alt"></i>
            <h5>No Requests Yet</h5>
            <p>You haven't submitted any service requests. Click "New Request" to get started.</p>
            <a href="create-ticket.php" class="btn btn-primary mt-3">
                <i class="fas fa-plus me-2"></i>
                Create Your First Request
            </a>
        </div>
    <?php else: ?>
        <?php foreach ($recent_tickets as $ticket): ?>
            <div class="ticket-item" onclick="window.location.href='view-ticket.php?id=<?php echo $ticket['id']; ?>'">
                <div class="ticket-header">
                    <div>
                        <h6 class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></h6>
                        <div class="ticket-id"><?php echo htmlspecialchars($ticket['ticket_id']); ?></div>
                    </div>
                    <span class="badge <?php echo getStatusBadgeClass($ticket['status']); ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                    </span>
                </div>
                
                <div class="ticket-meta">
                    <span>
                        <i class="fas fa-calendar me-1"></i>
                        <?php echo date('M j, Y', strtotime($ticket['created_at'])); ?>
                    </span>
                    
                    <span>
                        <i class="fas fa-tag me-1"></i>
                        <?php echo htmlspecialchars($ticket['category']); ?>
                    </span>
                    
                    <?php if ($ticket['assigned_name']): ?>
                        <span>
                            <i class="fas fa-user me-1"></i>
                            <?php echo htmlspecialchars($ticket['assigned_name']); ?>
                        </span>
                    <?php endif; ?>
                    
                    <span class="badge <?php echo getPriorityBadgeClass($ticket['priority']); ?>">
                        <?php echo ucfirst($ticket['priority']); ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="p-3 text-center">
            <a href="tickets.php" class="btn btn-outline-primary">
                View All Requests
                <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?> 