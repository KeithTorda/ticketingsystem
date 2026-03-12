<?php
// TEMP: show errors on page for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';
checkAuth('staff');

$page_title = 'Staff Dashboard';
$breadcrumbs = [
    ['title' => 'Dashboard']
];

// Get staff statistics
$staff_id = $_SESSION['user_id'];

try {
    // Get current availability status
    $stmt = $conn->prepare("SELECT availability_status FROM users WHERE id = ?");
    $stmt->execute([$staff_id]);
    $availability_status = $stmt->fetchColumn() ?: 'available';

    // Total assigned tickets
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ?");
    $stmt->execute([$staff_id]);
    $total_assigned = $stmt->fetchColumn();

    // Active tickets (assigned + in_progress)
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status IN ('assigned', 'in_progress')");
    $stmt->execute([$staff_id]);
    $active_tickets = $stmt->fetchColumn();

    // On hold tickets
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'on_hold'");
    $stmt->execute([$staff_id]);
    $on_hold_tickets = $stmt->fetchColumn();

    // Resolved/closed tickets (include legacy 'completed')
    $stmt = $conn->prepare("
        SELECT COUNT(*) 
        FROM tickets 
        WHERE assigned_to = ? 
        AND status IN ('resolved', 'completed', 'confirmed', 'closed')
    ");
    $stmt->execute([$staff_id]);
    $completed_tickets = $stmt->fetchColumn();

    // Recent assigned tickets
    $stmt = $conn->prepare("
        SELECT t.*, c.name as client_name, c.office as client_office
        FROM tickets t 
        JOIN users c ON t.client_id = c.id 
        WHERE t.assigned_to = ? 
        ORDER BY 
            CASE t.status 
                WHEN 'assigned' THEN 1 
                WHEN 'in_progress' THEN 2 
                WHEN 'on_hold' THEN 3 
                ELSE 4 
            END,
            t.priority = 'urgent' DESC,
            t.priority = 'high' DESC,
            t.created_at ASC
        LIMIT 8
    ");
    $stmt->execute([$staff_id]);
    $assigned_tickets = $stmt->fetchAll();

    // Recent activity/updates
    $stmt = $conn->prepare("
        SELECT tu.*, t.title, t.ticket_id
        FROM ticket_updates tu
        JOIN tickets t ON tu.ticket_id = t.id
        WHERE tu.staff_id = ?
        ORDER BY tu.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$staff_id]);
    $recent_updates = $stmt->fetchAll();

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

    .stats-card.primary::before { background: linear-gradient(90deg, var(--color-primary), var(--color-accent)); }
    .stats-card.info::before { background: var(--color-primary); }
    .stats-card.warning::before { background: var(--color-warning); }
    .stats-card.success::before { background: var(--color-success); }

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

    .stats-icon.primary { background: linear-gradient(135deg, var(--color-primary), var(--color-accent)); }
    .stats-icon.info { background: var(--color-primary); }
    .stats-icon.warning { background: var(--color-warning); }
    .stats-icon.success { background: var(--color-success); }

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
        display: flex;
        justify-content: space-between;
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
        flex-wrap: wrap;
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

    .status-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 0.75rem;
    }

    .btn-status {
        padding: 0.375rem 0.75rem;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 500;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-start {
        background: var(--color-primary);
        color: white;
    }

    .btn-hold {
        background: var(--color-warning);
        color: white;
    }

    .btn-complete {
        background: var(--color-success);
        color: white;
    }

    .btn-status:hover {
        transform: translateY(-1px);
        box-shadow: var(--shadow-sm);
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

    .activity-item {
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--color-border);
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .activity-item:last-child {
        border-bottom: none;
    }

    .activity-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: var(--color-bg);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--color-primary);
        font-size: 1rem;
    }

    .activity-content {
        flex: 1;
    }

    .activity-title {
        font-weight: 600;
        color: var(--color-text);
        margin: 0 0 0.25rem;
        font-size: 0.9rem;
    }

    .activity-desc {
        color: var(--color-text-muted);
        font-size: 0.8rem;
        margin: 0;
    }

    .activity-time {
        color: var(--color-text-muted);
        font-size: 0.8rem;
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
            gap: 0.5rem;
        }

        .section-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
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

    @media (max-width: 576px) {
        .status-actions {
            flex-direction: column;
            gap: 0.5rem;
        }

        .btn-status {
            width: 100%;
            justify-content: center;
        }
    }

    /* Availability Toggle Styles */
    .availability-toggle-container {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        background: var(--color-card);
        padding: 0.5rem 1rem;
        border-radius: 12px;
        border: 2px solid var(--color-border);
    }

    .availability-label {
        font-size: 0.9rem;
        font-weight: 500;
        color: var(--color-text-muted);
    }

    .availability-btn {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        border: none;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .availability-btn.available {
        background: linear-gradient(135deg, var(--color-success), #059669);
        color: white;
    }

    .availability-btn.available:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    }

    .availability-btn.unavailable {
        background: linear-gradient(135deg, #6B7280, #4B5563);
        color: white;
    }

    .availability-btn.unavailable:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(107, 114, 128, 0.3);
    }

    @media (max-width: 768px) {
        .d-flex.justify-content-between.align-items-center.mb-4 > div:last-child {
            flex-direction: column;
            gap: 0.75rem;
            width: 100%;
        }

        .availability-toggle-container {
            width: 100%;
            justify-content: space-between;
        }

        .d-flex.justify-content-between.align-items-center.mb-4 > div:last-child .btn {
            width: 100%;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">Staff Dashboard</h1>
        <p class="text-muted mb-0">Manage your assigned tickets and track progress</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <!-- Availability Toggle -->
        <div class="availability-toggle-container">
            <span class="availability-label">Availability:</span>
            <button class="availability-btn <?php echo $availability_status === 'available' ? 'available' : 'unavailable'; ?>" 
                    id="availabilityToggle" 
                    onclick="toggleAvailability()">
                <i class="fas <?php echo $availability_status === 'available' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                <span id="availabilityText"><?php echo ucfirst($availability_status); ?></span>
            </button>
        </div>
        <a href="tickets.php" class="btn btn-primary">
            <i class="fas fa-list me-2"></i>
            View All Tickets
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="stats-card primary">
            <div class="stats-icon primary">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="stats-number"><?php echo $total_assigned; ?></div>
            <div class="stats-label">Total Assigned</div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stats-card info">
            <div class="stats-icon info">
                <i class="fas fa-cog"></i>
            </div>
            <div class="stats-number"><?php echo $active_tickets; ?></div>
            <div class="stats-label">Active Tickets</div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stats-card warning">
            <div class="stats-icon warning">
                <i class="fas fa-pause-circle"></i>
            </div>
            <div class="stats-number"><?php echo $on_hold_tickets; ?></div>
            <div class="stats-label">On Hold</div>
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
    <a href="tickets.php?status=assigned" class="action-card">
        <div class="action-icon">
            <i class="fas fa-tasks"></i>
        </div>
        <div class="action-content">
            <h6>New Assignments</h6>
            <p>View newly assigned tickets</p>
        </div>
    </a>
    
    <a href="tickets.php?status=in_progress" class="action-card">
        <div class="action-icon">
            <i class="fas fa-spinner"></i>
        </div>
        <div class="action-content">
            <h6>In Progress</h6>
            <p>Continue working on tickets</p>
        </div>
    </a>
    
                    <a href="profile.php" class="action-card">
        <div class="action-icon">
            <i class="fas fa-user"></i>
        </div>
        <div class="action-content">
            <h6>Profile Settings</h6>
            <p>Update your information</p>
        </div>
    </a>
</div>

<div class="row">
    <!-- Assigned Tickets -->
    <div class="col-lg-8">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h3 class="section-title">My Tickets</h3>
                    <p class="section-subtitle">Tickets assigned to you, sorted by priority and status</p>
                </div>
                <a href="tickets.php" class="btn btn-outline-primary btn-sm">
                    View All
                </a>
            </div>
            
            <?php if (empty($assigned_tickets)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <h5>No Tickets Assigned</h5>
                    <p>You don't have any tickets assigned to you at the moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($assigned_tickets as $ticket): ?>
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
                        </div>

                        <div class="status-actions" onclick="event.stopPropagation();">
                            <?php if ($ticket['status'] === 'assigned'): ?>
                                <button class="btn-status btn-start" onclick="updateTicketStatus(<?php echo $ticket['id']; ?>, 'in_progress')">
                                    <i class="fas fa-play me-1"></i>Start Work
                                </button>
                            <?php elseif ($ticket['status'] === 'in_progress'): ?>
                                <button class="btn-status btn-hold" onclick="updateTicketStatus(<?php echo $ticket['id']; ?>, 'on_hold')">
                                    <i class="fas fa-pause me-1"></i>Hold
                                </button>
                                <button class="btn-status btn-complete" onclick="updateTicketStatus(<?php echo $ticket['id']; ?>, 'completed')">
                                    <i class="fas fa-check me-1"></i>Complete
                                </button>
                            <?php elseif ($ticket['status'] === 'on_hold'): ?>
                                <button class="btn-status btn-start" onclick="updateTicketStatus(<?php echo $ticket['id']; ?>, 'in_progress')">
                                    <i class="fas fa-play me-1"></i>Resume
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="col-lg-4">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h3 class="section-title">Recent Activity</h3>
                    <p class="section-subtitle">Your latest updates and actions</p>
                </div>
            </div>
            
            <?php if (empty($recent_updates)): ?>
                <div class="empty-state">
                    <i class="fas fa-history"></i>
                    <h6>No Recent Activity</h6>
                    <p class="small">Your recent ticket updates will appear here.</p>
                </div>
            <?php else: ?>
                <?php foreach ($recent_updates as $update): ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-edit"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">
                                Updated <?php echo htmlspecialchars($update['ticket_id']); ?>
                            </div>
                            <div class="activity-desc">
                                Changed status from <?php echo htmlspecialchars($update['previous_status']); ?> 
                                to <?php echo htmlspecialchars($update['new_status']); ?>
                            </div>
                        </div>
                        <div class="activity-time">
                            <?php echo date('M j', strtotime($update['created_at'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    let currentAvailabilityStatus = '<?php echo $availability_status; ?>';

    function toggleAvailability() {
        const newStatus = currentAvailabilityStatus === 'available' ? 'unavailable' : 'available';
        const btn = document.getElementById('availabilityToggle');
        const text = document.getElementById('availabilityText');
        const icon = btn.querySelector('i');
        
        // Show loading state
        btn.disabled = true;
        text.textContent = 'Updating...';
        
        // Make AJAX request
        fetch('update-availability.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                availability_status: newStatus
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentAvailabilityStatus = newStatus;
                
                // Update button appearance
                btn.className = 'availability-btn ' + newStatus;
                text.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                icon.className = 'fas ' + (newStatus === 'available' ? 'fa-check-circle' : 'fa-times-circle');
                btn.disabled = false;
                
                showToast('Availability status updated to ' + newStatus, 'success');
            } else {
                showToast('Error updating availability status', 'danger');
                btn.disabled = false;
                text.textContent = currentAvailabilityStatus.charAt(0).toUpperCase() + currentAvailabilityStatus.slice(1);
            }
        })
        .catch(error => {
            showToast('Error updating availability status', 'danger');
            btn.disabled = false;
            text.textContent = currentAvailabilityStatus.charAt(0).toUpperCase() + currentAvailabilityStatus.slice(1);
        });
    }

    function updateTicketStatus(ticketId, newStatus) {
        if (confirm(`Are you sure you want to change this ticket status to "${newStatus.replace('_', ' ')}"?`)) {
            // Show loading state
            event.target.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Updating...';
            event.target.disabled = true;
            
            // Make AJAX request
            fetch('update-ticket-status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    ticket_id: ticketId,
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Ticket status updated successfully', 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showToast('Error updating ticket status', 'danger');
                    // Restore button
                    location.reload();
                }
            })
            .catch(error => {
                showToast('Error updating ticket status', 'danger');
                location.reload();
            });
        }
    }
</script>

<?php include '../includes/footer.php'; ?> 