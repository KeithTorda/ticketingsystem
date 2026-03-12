<?php
require_once '../config/database.php';
checkAuth('admin');

$page_title = 'Admin Dashboard';
$breadcrumbs = [
    ['title' => 'Dashboard']
];

try {
    // Overall Statistics
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets");
    $stmt->execute();
    $total_tickets = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE status IN ('submitted', 'pending')");
    $stmt->execute();
    $pending_tickets = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE status IN ('assigned', 'in_progress')");
    $stmt->execute();
    $active_tickets = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE status IN ('resolved', 'completed', 'confirmed', 'closed')");
    $stmt->execute();
    $completed_tickets = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'client' AND status = 'active'");
    $stmt->execute();
    $total_clients = $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'staff' AND status = 'active'");
    $stmt->execute();
    $total_staff = $stmt->fetchColumn();

    // Recent tickets requiring attention
    $stmt = $conn->prepare("
        SELECT t.*, c.name as client_name, c.office as client_office, s.name as staff_name
        FROM tickets t 
        JOIN users c ON t.client_id = c.id 
        LEFT JOIN users s ON t.assigned_to = s.id 
        WHERE t.status IN ('submitted', 'pending', 'assigned')
        ORDER BY 
            t.priority = 'urgent' DESC,
            t.priority = 'high' DESC,
            t.created_at ASC
        LIMIT 10
    ");
    $stmt->execute();
    $priority_tickets = $stmt->fetchAll();

    // Staff performance overview
    $stmt = $conn->prepare("
        SELECT 
            u.name,
            u.id,
            COUNT(t.id) as total_assigned,
            SUM(CASE WHEN t.status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as completed,
            SUM(CASE WHEN t.status IN ('assigned', 'in_progress') THEN 1 ELSE 0 END) as active
        FROM users u
        LEFT JOIN tickets t ON u.id = t.assigned_to
        WHERE u.role = 'staff' AND u.status = 'active'
        GROUP BY u.id, u.name
        ORDER BY total_assigned DESC
        LIMIT 5
    ");
    $stmt->execute();
    $staff_performance = $stmt->fetchAll();

    // Weekly statistics
    $stmt = $conn->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as count
        FROM tickets 
        WHERE created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $stmt->execute();
    $weekly_stats = $stmt->fetchAll();

    // Category breakdown
    $stmt = $conn->prepare("
        SELECT 
            category,
            COUNT(*) as count,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM tickets), 1) as percentage
        FROM tickets 
        GROUP BY category 
        ORDER BY count DESC
        LIMIT 5
    ");
    $stmt->execute();
    $category_stats = $stmt->fetchAll();

} catch (Exception $e) {
    $error = "Error loading dashboard data";
}

include '../includes/header.php';
?>

<style>
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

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

    .stats-card.primary::before { background: linear-gradient(90deg, var(--color-primary), var(--color-accent)); }
    .stats-card.warning::before { background: var(--color-warning); }
    .stats-card.info::before { background: var(--color-primary); }
    .stats-card.success::before { background: var(--color-success); }
    .stats-card.users::before { background: var(--color-accent); }

    .stats-header {
        display: flex;
        justify-content: between;
        align-items: flex-start;
        margin-bottom: 1rem;
    }

    .stats-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: white;
    }

    .stats-icon.primary { background: linear-gradient(135deg, var(--color-primary), var(--color-accent)); }
    .stats-icon.warning { background: var(--color-warning); }
    .stats-icon.info { background: var(--color-primary); }
    .stats-icon.success { background: var(--color-success); }
    .stats-icon.users { background: var(--color-accent); }

    .stats-number {
        font-size: 2rem;
        font-weight: 700;
        color: var(--color-text);
        line-height: 1;
        margin-bottom: 0.25rem;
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
        display: flex;
        justify-content: between;
        align-items: center;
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
        position: relative;
    }

    .ticket-item:last-child {
        border-bottom: none;
    }

    .ticket-item:hover {
        background: var(--color-bg);
    }

    .ticket-item.urgent {
        border-left: 4px solid var(--color-error);
    }

    .ticket-item.high {
        border-left: 4px solid var(--color-warning);
    }

    .ticket-header {
        display: flex;
        justify-content: between;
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
        flex-wrap: wrap;
    }

    .assign-btn {
        background: var(--color-primary);
        color: white;
        border: none;
        border-radius: 8px;
        padding: 0.375rem 0.75rem;
        font-size: 0.8rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .assign-btn:hover {
        background: var(--color-accent);
        transform: translateY(-1px);
    }

    .staff-item {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--color-border);
        display: flex;
        justify-content: between;
        align-items: center;
    }

    .staff-item:last-child {
        border-bottom: none;
    }

    .staff-info {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .staff-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 0.9rem;
    }

    .staff-details h6 {
        margin: 0;
        font-weight: 600;
        color: var(--color-text);
        font-size: 0.9rem;
    }

    .staff-stats {
        display: flex;
        gap: 1rem;
        font-size: 0.8rem;
        color: var(--color-text-muted);
    }

    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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

    .category-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 1.5rem;
        border-bottom: 1px solid var(--color-border);
    }

    .category-item:last-child {
        border-bottom: none;
    }

    .category-name {
        font-weight: 500;
        color: var(--color-text);
    }

    .category-stats {
        display: flex;
        align-items: center;
        gap: 1rem;
        font-size: 0.875rem;
        color: var(--color-text-muted);
    }

    .progress-bar {
        width: 60px;
        height: 6px;
        background: var(--color-border);
        border-radius: 3px;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        background: var(--color-primary);
        transition: width 0.3s ease;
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

    .badge {
        border-radius: 8px;
        padding: 0.375rem 0.75rem;
        font-weight: 500;
        font-size: 0.75rem;
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .ticket-header {
            flex-direction: column;
            gap: 0.5rem;
        }

        .ticket-meta {
            gap: 0.5rem;
        }

        .section-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }

        .staff-stats {
            flex-direction: column;
            gap: 0.25rem;
        }

        .d-flex.justify-content-between {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start !important;
        }

        .d-flex.gap-2 {
            width: 100%;
            gap: 0.5rem !important;
        }

        .d-flex.gap-2 .btn {
            flex: 1;
            font-size: 0.9rem;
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

    @media (max-width: 576px) {
        .stats-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .category-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }

        .category-stats {
            width: 100%;
            justify-content: space-between;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">Admin Dashboard</h1>
        <p class="text-muted mb-0">System overview and management console</p>
    </div>
    <div class="d-flex gap-2">
        <a href="tickets.php" class="btn btn-outline-primary">
            <i class="fas fa-ticket-alt me-2"></i>
            Manage Tickets
        </a>
        <a href="users.php" class="btn btn-primary">
            <i class="fas fa-users me-2"></i>
            Manage Users
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stats-card primary">
        <div class="stats-header">
            <div class="stats-icon primary">
                <i class="fas fa-ticket-alt"></i>
            </div>
        </div>
        <div class="stats-number"><?php echo $total_tickets; ?></div>
        <div class="stats-label">Total Tickets</div>
    </div>
    
    <div class="stats-card warning">
        <div class="stats-header">
            <div class="stats-icon warning">
                <i class="fas fa-clock"></i>
            </div>
        </div>
        <div class="stats-number"><?php echo $pending_tickets; ?></div>
        <div class="stats-label">Pending</div>
    </div>
    
    <div class="stats-card info">
        <div class="stats-header">
            <div class="stats-icon info">
                <i class="fas fa-cog"></i>
            </div>
        </div>
        <div class="stats-number"><?php echo $active_tickets; ?></div>
        <div class="stats-label">Active</div>
    </div>
    
    <div class="stats-card success">
        <div class="stats-header">
            <div class="stats-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <div class="stats-number"><?php echo $completed_tickets; ?></div>
        <div class="stats-label">Completed</div>
    </div>
    
    <div class="stats-card users">
        <div class="stats-header">
            <div class="stats-icon users">
                <i class="fas fa-users"></i>
            </div>
        </div>
        <div class="stats-number"><?php echo $total_clients; ?></div>
        <div class="stats-label">Active Clients</div>
    </div>
    
    <div class="stats-card users">
        <div class="stats-header">
            <div class="stats-icon users">
                <i class="fas fa-user-tie"></i>
            </div>
        </div>
        <div class="stats-number"><?php echo $total_staff; ?></div>
        <div class="stats-label">Staff Members</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="quick-actions">
    <a href="tickets.php?status=submitted" class="action-card">
        <div class="action-icon">
            <i class="fas fa-clipboard-list"></i>
        </div>
        <div class="action-content">
            <h6>Assign Tickets</h6>
            <p>Review and assign submitted tickets</p>
        </div>
    </a>
    
    <a href="users.php?role=staff" class="action-card">
        <div class="action-icon">
            <i class="fas fa-user-plus"></i>
        </div>
        <div class="action-content">
            <h6>Manage Staff</h6>
            <p>Add or manage staff members</p>
        </div>
    </a>
    
    <a href="reports.php" class="action-card">
        <div class="action-icon">
            <i class="fas fa-chart-bar"></i>
        </div>
        <div class="action-content">
            <h6>View Reports</h6>
            <p>Generate performance reports</p>
        </div>
    </a>
</div>

<div class="row">
    <!-- Priority Tickets -->
    <div class="col-lg-8">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h3 class="section-title">Priority Tickets</h3>
                    <p class="section-subtitle">Pending and high-priority tickets requiring attention</p>
                </div>
                <a href="tickets.php" class="btn btn-outline-primary btn-sm">
                    View All
                </a>
            </div>
            
            <?php if (empty($priority_tickets)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h5>All Caught Up!</h5>
                    <p>No submitted/pending tickets requiring immediate attention.</p>
                </div>
            <?php else: ?>
                <?php foreach ($priority_tickets as $ticket): ?>
                    <div class="ticket-item <?php echo $ticket['priority']; ?>" onclick="window.location.href='view-ticket.php?id=<?php echo $ticket['id']; ?>'">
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
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($ticket['client_name']); ?>
                            </span>
                            
                            <?php if ($ticket['client_office']): ?>
                                <span>
                                    <i class="fas fa-building me-1"></i>
                                    <?php echo htmlspecialchars($ticket['client_office']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <span>
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo date('M j, Y', strtotime($ticket['created_at'])); ?>
                            </span>
                            
                            <span>
                                <i class="fas fa-tag me-1"></i>
                                <?php echo htmlspecialchars($ticket['category']); ?>
                            </span>
                            
                            <span class="badge <?php echo getPriorityBadgeClass($ticket['priority']); ?>">
                                <?php echo ucfirst($ticket['priority']); ?>
                            </span>
                            
                            <?php if ($ticket['staff_name']): ?>
                                <span>
                                    <i class="fas fa-user-tie me-1"></i>
                                    <?php echo htmlspecialchars($ticket['staff_name']); ?>
                                </span>
                            <?php else: ?>
                                <button class="assign-btn" onclick="event.stopPropagation(); showAssignModal(<?php echo $ticket['id']; ?>)">
                                    <i class="fas fa-user-plus me-1"></i>Assign
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Staff Performance & Category Stats -->
    <div class="col-lg-4">
        <!-- Staff Performance -->
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h3 class="section-title">Staff Performance</h3>
                    <p class="section-subtitle">Workload and completion rates</p>
                </div>
            </div>
            
            <?php if (empty($staff_performance)): ?>
                <div class="empty-state">
                    <i class="fas fa-user-tie"></i>
                    <h6>No Staff Data</h6>
                    <p class="small">Staff performance data will appear here.</p>
                </div>
            <?php else: ?>
                <?php foreach ($staff_performance as $staff): ?>
                    <div class="staff-item">
                        <div class="staff-info">
                            <div class="staff-avatar">
                                <?php echo strtoupper(substr($staff['name'], 0, 2)); ?>
                            </div>
                            <div class="staff-details">
                                <h6><?php echo htmlspecialchars($staff['name']); ?></h6>
                                <div class="staff-stats">
                                    <span><?php echo $staff['total_assigned']; ?> assigned</span>
                                    <span><?php echo $staff['completed']; ?> completed</span>
                                    <span><?php echo $staff['active']; ?> active</span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Category Breakdown -->
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h3 class="section-title">Category Breakdown</h3>
                    <p class="section-subtitle">Ticket distribution by category</p>
                </div>
            </div>
            
            <?php foreach ($category_stats as $category): ?>
                <div class="category-item">
                    <div class="category-name">
                        <?php echo htmlspecialchars($category['category']); ?>
                    </div>
                    <div class="category-stats">
                        <span><?php echo $category['count']; ?></span>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $category['percentage']; ?>%"></div>
                        </div>
                        <span><?php echo $category['percentage']; ?>%</span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Assign Ticket Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="assignForm">
                    <input type="hidden" id="ticketId" name="ticket_id">
                    <div class="mb-3">
                        <label for="staffSelect" class="form-label">Select Staff Member</label>
                        <select class="form-select" id="staffSelect" name="staff_id" required>
                            <option value="">Choose staff member...</option>
                            <?php
                            try {
                                $stmt = $conn->prepare("SELECT id, name FROM users WHERE role = 'staff' AND status = 'active' ORDER BY name");
                                $stmt->execute();
                                $staff_list = $stmt->fetchAll();
                                foreach ($staff_list as $staff) {
                                    echo '<option value="' . $staff['id'] . '">' . htmlspecialchars($staff['name']) . '</option>';
                                }
                            } catch (Exception $e) {}
                            ?>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="assignTicket()">Assign Ticket</button>
            </div>
        </div>
    </div>
</div>

<script>
    function showAssignModal(ticketId) {
        document.getElementById('ticketId').value = ticketId;
        new bootstrap.Modal(document.getElementById('assignModal')).show();
    }

    function assignTicket() {
        const ticketId = document.getElementById('ticketId').value;
        const staffId = document.getElementById('staffSelect').value;
        
        if (!staffId) {
            alert('Please select a staff member');
            return;
        }
        
        fetch('assign-ticket.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                ticket_id: ticketId,
                staff_id: staffId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Ticket assigned successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('assignModal')).hide();
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showToast('Error assigning ticket', 'danger');
            }
        })
        .catch(error => {
            showToast('Error assigning ticket', 'danger');
        });
    }
</script>

<?php include '../includes/footer.php'; ?> 