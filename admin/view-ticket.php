<?php
require_once '../config/database.php';
checkAuth('admin');

$ticket_id = intval($_GET['id'] ?? 0);

if (!$ticket_id) {
    redirectTo('tickets.php');
}

try {
    // Get ticket details with all related information
    $stmt = $conn->prepare("
        SELECT t.*, 
               c.name as client_name, c.email as client_email, c.office as client_office, c.phone as client_phone,
               s.name as staff_name, s.email as staff_email, s.office as staff_office
        FROM tickets t 
        JOIN users c ON t.client_id = c.id 
        LEFT JOIN users s ON t.assigned_to = s.id 
        WHERE t.id = ?
    ");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        redirectTo('tickets.php');
    }
    
    // Get ticket updates/history
    $stmt = $conn->prepare("
        SELECT tu.*, u.name as staff_name, u.role as staff_role
        FROM ticket_updates tu
        JOIN users u ON tu.staff_id = u.id
        WHERE tu.ticket_id = ?
        ORDER BY tu.created_at DESC
    ");
    $stmt->execute([$ticket_id]);
    $updates = $stmt->fetchAll();
    
    // Get available staff for assignment
    $stmt = $conn->prepare("SELECT id, name, office FROM users WHERE role = 'staff' AND status = 'active' ORDER BY name");
    $stmt->execute();
    $staff_list = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = "Error loading ticket details";
    redirectTo('tickets.php');
}

$page_title = 'Ticket Management - ' . $ticket['ticket_id'];
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Tickets', 'url' => 'tickets.php'],
    ['title' => $ticket['ticket_id']]
];

include '../includes/header.php';
?>

<style>
    .admin-controls {
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
        border: 1px solid rgba(99, 102, 241, 0.2);
        border-radius: 16px;
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .control-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }

    .control-btn {
        background: var(--color-card);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
        color: var(--color-text);
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
    }

    .control-btn:hover {
        border-color: var(--color-primary);
        color: var(--color-primary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .control-btn.assign {
        border-color: var(--color-primary);
        background: rgba(99, 102, 241, 0.1);
    }

    .control-btn.reassign {
        border-color: var(--color-warning);
        background: rgba(245, 158, 11, 0.1);
    }

    .control-btn.close {
        border-color: var(--color-success);
        background: rgba(16, 185, 129, 0.1);
    }

    .control-btn.delete {
        border-color: var(--color-error);
        background: rgba(239, 68, 68, 0.1);
    }

    .ticket-detail-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        margin-bottom: 2rem;
    }

    .ticket-header {
        padding: 2rem;
        border-bottom: 1px solid var(--color-border);
    }

    .ticket-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--color-text);
        margin-bottom: 0.5rem;
    }

    .ticket-meta-row {
        display: flex;
        gap: 2rem;
        align-items: center;
        flex-wrap: wrap;
        margin-top: 1rem;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        color: var(--color-text-muted);
    }

    .meta-item i {
        width: 16px;
        text-align: center;
    }

    .ticket-content {
        padding: 2rem;
    }

    .section-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--color-text);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .description-box {
        background: var(--color-bg);
        border-radius: 12px;
        padding: 1.5rem;
        border: 1px solid var(--color-border);
        line-height: 1.6;
        color: var(--color-text);
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin: 2rem 0;
    }

    .info-card {
        background: var(--color-bg);
        border-radius: 12px;
        padding: 1.5rem;
        border: 1px solid var(--color-border);
    }

    .info-card h6 {
        color: var(--color-text);
        font-weight: 600;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .client-avatar, .staff-avatar {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 1.5rem;
        margin-bottom: 1rem;
    }

    .contact-info {
        font-size: 0.9rem;
        color: var(--color-text-muted);
    }

    .contact-info strong {
        color: var(--color-text);
        display: block;
        margin-bottom: 0.25rem;
    }

    .timeline-container {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
    }

    .timeline-header {
        padding: 1.5rem 2rem 1rem;
        border-bottom: 1px solid var(--color-border);
    }

    .timeline-item {
        padding: 1.5rem 2rem;
        border-bottom: 1px solid var(--color-border);
        position: relative;
    }

    .timeline-item:last-child {
        border-bottom: none;
    }

    .timeline-item::before {
        content: '';
        position: absolute;
        left: 2rem;
        top: 0;
        bottom: 0;
        width: 2px;
        background: var(--color-border);
    }

    .timeline-item:last-child::before {
        display: none;
    }

    .timeline-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--color-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1rem;
        position: relative;
        z-index: 2;
        margin-bottom: 1rem;
    }

    .timeline-icon.success { background: var(--color-success); }
    .timeline-icon.warning { background: var(--color-warning); }
    .timeline-icon.info { background: var(--color-primary); }
    .timeline-icon.danger { background: var(--color-error); }

    .timeline-content {
        margin-left: 3rem;
        margin-top: -3rem;
        padding-top: 0.5rem;
    }

    .timeline-title {
        font-weight: 600;
        color: var(--color-text);
        margin-bottom: 0.25rem;
    }

    .timeline-desc {
        color: var(--color-text-muted);
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
    }

    .timeline-meta {
        font-size: 0.8rem;
        color: var(--color-text-muted);
        display: flex;
        gap: 1rem;
        align-items: center;
        flex-wrap: wrap;
    }

    @media (max-width: 768px) {
        .admin-controls {
            padding: 1rem;
        }

        .control-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
        }

        .control-btn {
            padding: 0.75rem 0.5rem;
            font-size: 0.85rem;
        }

        .ticket-header, .ticket-content, .timeline-header {
            padding: 1.5rem 1rem;
        }

        .timeline-item {
            padding: 1.5rem 1rem;
        }

        .timeline-item::before {
            left: 1rem;
        }

        .timeline-content {
            margin-left: 2.5rem;
        }

        .info-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">Ticket Management</h1>
        <p class="text-muted mb-0">Full administrative control and oversight</p>
    </div>
    <a href="tickets.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>
        Back to Tickets
    </a>
</div>

<!-- Admin Controls -->
<div class="admin-controls">
    <h5 class="mb-3">
        <i class="fas fa-tools me-2"></i>
        Administrative Actions
    </h5>
    <div class="control-grid">
        <?php if (!$ticket['assigned_to']): ?>
            <button class="control-btn assign" onclick="showAssignModal()">
                <i class="fas fa-user-plus fa-lg"></i>
                <span>Assign Staff</span>
            </button>
        <?php else: ?>
            <button class="control-btn reassign" onclick="showAssignModal()">
                <i class="fas fa-user-edit fa-lg"></i>
                <span>Reassign Staff</span>
            </button>
        <?php endif; ?>
        
        <button class="control-btn" onclick="showStatusModal()">
            <i class="fas fa-edit fa-lg"></i>
            <span>Update Status</span>
        </button>
        
        <?php if ($ticket['status'] !== 'closed'): ?>
            <button class="control-btn close" onclick="closeTicket()">
                <i class="fas fa-check-circle fa-lg"></i>
                <span>Close Ticket</span>
            </button>
        <?php endif; ?>
        
        <button class="control-btn delete" onclick="deleteTicket()">
            <i class="fas fa-trash fa-lg"></i>
            <span>Delete Ticket</span>
        </button>
    </div>
</div>

<!-- Ticket Details -->
<div class="ticket-detail-card">
    <div class="ticket-header">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h2 class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></h2>
                <div class="h5 text-muted mb-0"><?php echo htmlspecialchars($ticket['ticket_id']); ?></div>
            </div>
            <span class="badge <?php echo getStatusBadgeClass($ticket['status']); ?>" style="font-size: 1rem; padding: 0.75rem 1rem;">
                <i class="fas fa-circle-dot me-2"></i>
                <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
            </span>
        </div>
        
        <div class="ticket-meta-row">
            <div class="meta-item">
                <i class="fas fa-calendar"></i>
                <span>Created: <?php echo date('M j, Y g:i A', strtotime($ticket['created_at'])); ?></span>
            </div>
            
            <div class="meta-item">
                <i class="fas fa-clock"></i>
                <span>Updated: <?php echo date('M j, Y g:i A', strtotime($ticket['updated_at'])); ?></span>
            </div>
            
            <div class="meta-item">
                <i class="fas fa-tag"></i>
                <span><?php echo htmlspecialchars($ticket['category']); ?></span>
            </div>
            
            <span class="badge <?php echo getPriorityBadgeClass($ticket['priority']); ?>" style="padding: 0.5rem 1rem;">
                <i class="fas fa-flag me-1"></i>
                <?php echo ucfirst($ticket['priority']); ?> Priority
            </span>
        </div>
    </div>
    
    <div class="ticket-content">
        <div class="section-title">
            <i class="fas fa-file-alt"></i>
            Request Description
        </div>
        
        <div class="description-box">
            <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
        </div>
        
        <!-- Client and Staff Information -->
        <div class="info-grid">
            <!-- Client Information -->
            <div class="info-card">
                <h6>
                    <i class="fas fa-user"></i>
                    Client Information
                </h6>
                <div class="client-avatar">
                    <?php echo strtoupper(substr($ticket['client_name'], 0, 2)); ?>
                </div>
                <div class="contact-info">
                    <strong><?php echo htmlspecialchars($ticket['client_name']); ?></strong>
                    <?php echo htmlspecialchars($ticket['client_email']); ?>
                    <?php if ($ticket['client_office']): ?>
                        <br><i class="fas fa-building me-1"></i><?php echo htmlspecialchars($ticket['client_office']); ?>
                    <?php endif; ?>
                    <?php if ($ticket['client_phone']): ?>
                        <br><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($ticket['client_phone']); ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Staff Information -->
            <div class="info-card">
                <h6>
                    <i class="fas fa-user-tie"></i>
                    Assigned Staff
                </h6>
                <?php if ($ticket['staff_name']): ?>
                    <div class="staff-avatar">
                        <?php echo strtoupper(substr($ticket['staff_name'], 0, 2)); ?>
                    </div>
                    <div class="contact-info">
                        <strong><?php echo htmlspecialchars($ticket['staff_name']); ?></strong>
                        <?php echo htmlspecialchars($ticket['staff_email']); ?>
                        <?php if ($ticket['staff_office']): ?>
                            <br><i class="fas fa-building me-1"></i><?php echo htmlspecialchars($ticket['staff_office']); ?>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-3">
                        <i class="fas fa-user-slash fa-2x text-muted mb-2"></i>
                        <p class="text-muted mb-0">No staff assigned</p>
                        <button class="btn btn-sm btn-primary mt-2" onclick="showAssignModal()">
                            <i class="fas fa-user-plus me-1"></i>
                            Assign Now
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Timeline -->
<div class="timeline-container">
    <div class="timeline-header">
        <h3 class="section-title">
            <i class="fas fa-history"></i>
            Complete Timeline
        </h3>
        <p class="text-muted mb-0">Full history of all ticket activities and changes</p>
    </div>
    
    <!-- Initial creation -->
    <div class="timeline-item">
        <div class="timeline-icon info">
            <i class="fas fa-plus"></i>
        </div>
        <div class="timeline-content">
            <div class="timeline-title">Request Submitted</div>
            <div class="timeline-desc">Client submitted this service request for technical support.</div>
            <div class="timeline-meta">
                <span>
                    <i class="fas fa-calendar me-1"></i>
                    <?php echo date('M j, Y g:i A', strtotime($ticket['created_at'])); ?>
                </span>
                <span>
                    <i class="fas fa-user me-1"></i>
                    <?php echo htmlspecialchars($ticket['client_name']); ?> (Client)
                </span>
            </div>
        </div>
    </div>
    
    <!-- Updates -->
    <?php foreach ($updates as $update): ?>
        <div class="timeline-item">
            <div class="timeline-icon <?php 
                switch($update['new_status']) {
                    case 'assigned':
                    case 'in_progress':
                        echo 'info';
                        break;
                    case 'on_hold':
                        echo 'warning';
                        break;
                    case 'resolved':
                    case 'confirmed':
                    case 'closed':
                        echo 'success';
                        break;
                    default:
                        echo 'info';
                        break;
                }
            ?>">
                <i class="fas <?php 
                    switch($update['new_status']) {
                        case 'assigned':
                            echo 'fa-user-check';
                            break;
                        case 'in_progress':
                            echo 'fa-cog';
                            break;
                        case 'on_hold':
                            echo 'fa-pause';
                            break;
                        case 'resolved':
                            echo 'fa-check';
                            break;
                        case 'confirmed':
                            echo 'fa-check-double';
                            break;
                        case 'closed':
                            echo 'fa-lock';
                            break;
                        default:
                            echo 'fa-edit';
                            break;
                    }
                ?>"></i>
            </div>
            <div class="timeline-content">
                <div class="timeline-title">
                    <?php if ($update['previous_status'] !== $update['new_status']): ?>
                        Status Changed to <?php echo ucfirst(str_replace('_', ' ', $update['new_status'])); ?>
                    <?php else: ?>
                        Progress Note Added
                    <?php endif; ?>
                </div>
                
                <?php if ($update['remarks']): ?>
                    <div class="timeline-desc">
                        <?php echo nl2br(htmlspecialchars($update['remarks'])); ?>
                    </div>
                <?php endif; ?>
                
                <div class="timeline-meta">
                    <span>
                        <i class="fas fa-calendar me-1"></i>
                        <?php echo date('M j, Y g:i A', strtotime($update['created_at'])); ?>
                    </span>
                    <span>
                        <i class="fas fa-user me-1"></i>
                        <?php echo htmlspecialchars($update['staff_name']); ?> (<?php echo ucfirst($update['staff_role']); ?>)
                    </span>
                    <?php if ($update['previous_status'] && $update['previous_status'] !== $update['new_status']): ?>
                        <span>
                            <i class="fas fa-exchange-alt me-1"></i>
                            <?php echo ucfirst(str_replace('_', ' ', $update['previous_status'])); ?> → 
                            <?php echo ucfirst(str_replace('_', ' ', $update['new_status'])); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Assignment Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <?php echo $ticket['assigned_to'] ? 'Reassign' : 'Assign'; ?> Ticket
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <?php if ($ticket['assigned_to']): ?>
                        Current assignment: <strong><?php echo htmlspecialchars($ticket['staff_name']); ?></strong>
                    <?php else: ?>
                        This ticket is currently unassigned.
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <label for="staffSelect" class="form-label">Select Staff Member</label>
                    <select class="form-select" id="staffSelect" required>
                        <option value="">Choose staff member...</option>
                        <?php foreach ($staff_list as $staff): ?>
                            <option value="<?php echo $staff['id']; ?>" <?php echo $staff['id'] == $ticket['assigned_to'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($staff['name']); ?>
                                <?php echo $staff['office'] ? ' - ' . htmlspecialchars($staff['office']) : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="assignTicket()">
                    <?php echo $ticket['assigned_to'] ? 'Reassign' : 'Assign'; ?> Ticket
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Ticket Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="statusSelect" class="form-label">New Status</label>
                    <select class="form-select" id="statusSelect" required>
                        <option value="">Choose status...</option>
                        <option value="submitted" <?php echo in_array($ticket['status'], ['submitted', 'pending']) ? 'selected' : ''; ?>>Submitted</option>
                        <option value="assigned" <?php echo $ticket['status'] === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                        <option value="in_progress" <?php echo $ticket['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="on_hold" <?php echo $ticket['status'] === 'on_hold' ? 'selected' : ''; ?>>On Hold</option>
                        <option value="resolved" <?php echo in_array($ticket['status'], ['resolved', 'completed']) ? 'selected' : ''; ?>>Resolved</option>
                        <option value="confirmed" <?php echo $ticket['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="closed" <?php echo $ticket['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label for="statusRemarks" class="form-label">Remarks</label>
                    <textarea class="form-control" id="statusRemarks" rows="3" placeholder="Add remarks about this status change..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="updateStatus()">Update Status</button>
            </div>
        </div>
    </div>
</div>

<script>
    function showAssignModal() {
        new bootstrap.Modal(document.getElementById('assignModal')).show();
    }

    function showStatusModal() {
        new bootstrap.Modal(document.getElementById('statusModal')).show();
    }

    function assignTicket() {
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
                ticket_id: <?php echo $ticket['id']; ?>,
                staff_id: staffId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Ticket assigned successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('assignModal')).hide();
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast('Error assigning ticket', 'danger');
            }
        });
    }

    function updateStatus() {
        const status = document.getElementById('statusSelect').value;
        const remarks = document.getElementById('statusRemarks').value;
        
        if (!status) {
            alert('Please select a status');
            return;
        }
        
        fetch('quick-update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                ticket_id: <?php echo $ticket['id']; ?>,
                status: status,
                remarks: remarks
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Status updated successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('statusModal')).hide();
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast('Error updating status', 'danger');
            }
        });
    }

    function closeTicket() {
        if (confirm('Are you sure you want to close this ticket? This will move it to Closed.')) {
            fetch('quick-update.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    ticket_id: <?php echo $ticket['id']; ?>,
                    status: 'closed',
                    remarks: 'Ticket closed by administrator'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Ticket closed successfully', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast('Error closing ticket', 'danger');
                }
            });
        }
    }

    function deleteTicket() {
        if (confirm('Are you sure you want to delete this ticket? This action cannot be undone.')) {
            if (confirm('This will permanently remove the ticket and all its history. Continue?')) {
                fetch('delete-ticket.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        ticket_id: <?php echo $ticket['id']; ?>
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('Ticket deleted successfully', 'success');
                        setTimeout(() => {
                            window.location.href = 'tickets.php';
                        }, 1000);
                    } else {
                        showToast('Error deleting ticket', 'danger');
                    }
                });
            }
        }
    }
</script>

<?php include '../includes/footer.php'; ?> 