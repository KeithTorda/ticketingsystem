<?php
require_once '../config/database.php';
checkAuth('staff');

$ticket_id = intval($_GET['id'] ?? 0);

if (!$ticket_id) {
    redirectTo('tickets.php');
}

try {
    // Get ticket details
    $stmt = $conn->prepare("
        SELECT t.*, c.name as client_name, c.email as client_email, c.office as client_office, c.phone as client_phone
        FROM tickets t 
        JOIN users c ON t.client_id = c.id 
        WHERE t.id = ? AND t.assigned_to = ?
    ");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        redirectTo('tickets.php');
    }
    
    // Get ticket updates/history
    $stmt = $conn->prepare("
        SELECT tu.*, u.name as staff_name
        FROM ticket_updates tu
        JOIN users u ON tu.staff_id = u.id
        WHERE tu.ticket_id = ?
        ORDER BY tu.created_at DESC
    ");
    $stmt->execute([$ticket_id]);
    $updates = $stmt->fetchAll();
    
    // Get service action steps
    $stmt = $conn->prepare("
        SELECT * FROM service_action_steps 
        WHERE ticket_id = ?
        ORDER BY step_number ASC
    ");
    $stmt->execute([$ticket_id]);
    $action_steps = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = "Error loading ticket details";
    redirectTo('tickets.php');
}

$page_title = 'Ticket Details - ' . $ticket['ticket_id'];
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'My Tickets', 'url' => 'tickets.php'],
    ['title' => $ticket['ticket_id']]
];

include '../includes/header.php';
?>

<style>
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

    .client-info-card {
        background: linear-gradient(135deg, rgba(99, 102, 241, 0.1), rgba(139, 92, 246, 0.1));
        border: 1px solid rgba(99, 102, 241, 0.2);
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .client-avatar {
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
    }

    .status-actions-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        padding: 2rem;
        margin-bottom: 2rem;
    }

    .status-btn {
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        border: none;
        border-radius: 12px;
        color: white;
        font-weight: 600;
        padding: 1rem 1.5rem;
        font-size: 1rem;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .status-btn:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }

    .status-btn.warning {
        background: var(--color-warning);
    }

    .status-btn.success {
        background: var(--color-success);
    }

    .quick-update-form {
        background: var(--color-bg);
        border-radius: 12px;
        padding: 1.5rem;
        border: 1px solid var(--color-border);
        margin-top: 1.5rem;
    }

    .form-control {
        background: var(--color-card);
        border: 2px solid var(--color-border);
        border-radius: 8px;
        color: var(--color-text);
    }

    .form-control:focus {
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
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
    }

    @media (max-width: 768px) {
        .ticket-header, .ticket-content, .timeline-header, .status-actions-card {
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

        .ticket-meta-row {
            gap: 1rem;
        }

        .client-info-card {
            padding: 1rem;
        }

        .d-flex.gap-3 {
            flex-direction: column;
            gap: 1rem !important;
        }

        .status-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">Ticket Management</h1>
        <p class="text-muted mb-0">Update ticket status and add progress notes</p>
    </div>
    <a href="tickets.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>
        Back to Tickets
    </a>
</div>

<!-- Client Information -->
<div class="client-info-card">
    <div class="d-flex gap-3 align-items-center">
        <div class="client-avatar">
            <?php echo strtoupper(substr($ticket['client_name'], 0, 2)); ?>
        </div>
        <div>
            <h5 class="mb-1"><?php echo htmlspecialchars($ticket['client_name']); ?></h5>
            <p class="mb-1 text-muted"><?php echo htmlspecialchars($ticket['client_email']); ?></p>
            <?php if ($ticket['client_office']): ?>
                <p class="mb-0 small text-muted">
                    <i class="fas fa-building me-1"></i>
                    <?php echo htmlspecialchars($ticket['client_office']); ?>
                </p>
            <?php endif; ?>
        </div>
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
    </div>
</div>

<!-- Status Actions -->
<div class="status-actions-card">
    <h3 class="section-title">
        <i class="fas fa-tasks"></i>
        Service Management
    </h3>
    
    <!-- Time Tracking Display -->
    <?php if ($ticket['time_started'] || $ticket['time_ended']): ?>
    <div class="alert alert-info mb-3">
        <i class="fas fa-clock me-2"></i>
        <strong>Time Tracking:</strong><br>
        <?php if ($ticket['time_started']): ?>
            Started: <?php echo date('M j, Y g:i A', strtotime($ticket['time_started'])); ?><br>
        <?php endif; ?>
        <?php if ($ticket['time_ended']): ?>
            Ended: <?php echo date('M j, Y g:i A', strtotime($ticket['time_ended'])); ?><br>
            <?php
            $start = new DateTime($ticket['time_started']);
            $end = new DateTime($ticket['time_ended']);
            $duration = $start->diff($end);
            $hours = $duration->h + ($duration->days * 24);
            $minutes = $duration->i;
            $seconds = $duration->s;
            $total_minutes = ($hours * 60) + $minutes;
            ?>
            <strong>Duration:</strong> 
            <?php 
            if ($total_minutes == 0 && $seconds > 0) {
                echo $seconds . ' second' . ($seconds != 1 ? 's' : '');
            } else {
                if ($hours > 0) {
                    echo $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ';
                }
                if ($minutes > 0 || $hours > 0) {
                    echo $minutes . ' minute' . ($minutes != 1 ? 's' : '');
                }
                if ($total_minutes == 0 && $seconds == 0) {
                    echo '0 seconds';
                }
            }
            ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <div class="d-flex gap-3 mb-3">
        <?php if ($ticket['status'] === 'assigned'): ?>
            <button class="status-btn" onclick="startService()">
                <i class="fas fa-play-circle"></i>
                Start Service
            </button>
        <?php elseif ($ticket['status'] === 'in_progress'): ?>
            <?php if (!$ticket['time_ended']): ?>
                <button class="status-btn warning" onclick="endService()">
                    <i class="fas fa-stop-circle"></i>
                    End Service
                </button>
            <?php endif; ?>
            <button class="status-btn warning" onclick="showRemarksModal(<?php echo $ticket['id']; ?>, 'on_hold')">
                <i class="fas fa-pause"></i>
                Put on Hold
            </button>
        <?php elseif ($ticket['status'] === 'on_hold'): ?>
            <button class="status-btn" onclick="resumeWork()">
                <i class="fas fa-play"></i>
                Resume Work
            </button>
        <?php endif; ?>
    </div>
    
    <!-- Quick Update Form -->
    <div class="quick-update-form">
        <h6 class="mb-3">
            <i class="fas fa-comment me-2"></i>
            Add Progress Note
        </h6>
        <form id="quickUpdateForm">
            <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
            <input type="hidden" name="status" value="<?php echo $ticket['status']; ?>">
            
            <div class="mb-3">
                <textarea 
                    class="form-control" 
                    name="remarks" 
                    rows="3" 
                    placeholder="Add notes about your progress, findings, or next steps..."
                    required
                ></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>
                Add Note
            </button>
        </form>
    </div>
</div>

<!-- Action Steps Form (shown when service ended) -->
<?php if ($ticket['time_ended'] && $ticket['status'] === 'in_progress'): ?>
<div class="ticket-detail-card mt-4">
    <div class="ticket-header">
        <h3 class="section-title">
            <i class="fas fa-list-ol me-2"></i>
            Document Service Actions
        </h3>
        <p class="text-muted mb-0">Record the technical tasks performed and tools used</p>
    </div>
    <div class="ticket-content">
        <table class="table table-bordered" id="actionStepsTable">
            <thead>
                <tr>
                    <th width="60">Step</th>
                    <th>Action Taken / Technical Task Performed</th>
                    <th>Tools Used / Notes</th>
                    <th width="80">Action</th>
                </tr>
            </thead>
            <tbody id="stepsBody">
                <?php if (count($action_steps) > 0): ?>
                    <?php foreach ($action_steps as $step): ?>
                        <tr>
                            <td><?php echo $step['step_number']; ?></td>
                            <td>
                                <input type="text" class="form-control action-taken" 
                                    value="<?php echo htmlspecialchars($step['action_taken']); ?>" required>
                            </td>
                            <td>
                                <input type="text" class="form-control tools-used" 
                                    value="<?php echo htmlspecialchars($step['tools_used']); ?>">
                            </td>
                            <td>
                                <button class="btn btn-sm btn-danger" onclick="removeStep(this)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <button class="btn btn-secondary mb-3" onclick="addStep()">
            <i class="fas fa-plus me-2"></i>
            Add Step
        </button>
        
        <div class="mt-4">
            <label class="form-label"><strong>Remarks / Recommendations:</strong></label>
            <textarea class="form-control" id="serviceRemarks" rows="4" 
                placeholder="Enter recommendations, follow-ups needed, or observations..."><?php echo htmlspecialchars($ticket['remarks'] ?? ''); ?></textarea>
            <small class="text-muted">This will be visible to the requester and administrator</small>
        </div>
        
        <div class="mt-4">
            <button class="btn btn-success btn-lg" onclick="markAsResolved()">
                <i class="fas fa-check-circle me-2"></i>
                Mark as Resolved
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Status Timeline -->
<div class="timeline-container">
    <div class="timeline-header">
        <h3 class="section-title">
            <i class="fas fa-history"></i>
            Progress History
        </h3>
        <p class="text-muted mb-0">Complete timeline of ticket updates and notes</p>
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
                    <?php echo htmlspecialchars($ticket['client_name']); ?>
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
                        <?php echo htmlspecialchars($update['staff_name']); ?>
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

<!-- Remarks Modal -->
<div class="modal fade" id="remarksModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Ticket Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="remarksForm">
                    <input type="hidden" id="modalTicketId" name="ticket_id">
                    <input type="hidden" id="modalStatus" name="status">
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <span id="statusChangeText">You are about to update this ticket status.</span>
                    </div>
                    
                    <div class="mb-3">
                        <label for="modalRemarks" class="form-label">Remarks/Notes</label>
                        <textarea class="form-control" id="modalRemarks" name="remarks" rows="4" placeholder="Explain the reason for this status change or add progress notes..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitRemarks()">Update Status</button>
            </div>
        </div>
    </div>
</div>

<script>
    function updateTicketStatus(ticketId, newStatus) {
        if (confirm(`Are you sure you want to change this ticket status to "${newStatus.replace('_', ' ')}"?`)) {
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
                }
            });
        }
    }

    function showRemarksModal(ticketId, status) {
        document.getElementById('modalTicketId').value = ticketId;
        document.getElementById('modalStatus').value = status;
        document.getElementById('modalRemarks').value = '';
        
        const statusText = document.getElementById('statusChangeText');
        statusText.textContent = `You are about to change this ticket status to "${status.replace('_', ' ')}".`;
        
        new bootstrap.Modal(document.getElementById('remarksModal')).show();
    }

    function submitRemarks() {
        const ticketId = document.getElementById('modalTicketId').value;
        const status = document.getElementById('modalStatus').value;
        const remarks = document.getElementById('modalRemarks').value;
        
        fetch('update-ticket-status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                ticket_id: ticketId,
                status: status,
                remarks: remarks
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Ticket updated successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('remarksModal')).hide();
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showToast('Error updating ticket', 'danger');
            }
        });
    }

    // Quick update form
    document.getElementById('quickUpdateForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const data = {
            ticket_id: formData.get('ticket_id'),
            status: formData.get('status'),
            remarks: formData.get('remarks')
        };
        
        fetch('update-ticket-status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Note added successfully', 'success');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showToast('Error adding note', 'danger');
            }
        });
    });
    
    // Time Tracking Functions
    function startService() {
        if (confirm('Start service on this ticket? This will record the start time.')) {
            fetch('start-service.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ticket_id: <?php echo $ticket['id']; ?>})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Service started successfully', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.error || 'Error starting service', 'danger');
                }
            });
        }
    }
    
    function endService() {
        if (confirm('End service time tracking? You can then document the actions taken.')) {
            fetch('end-service.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ticket_id: <?php echo $ticket['id']; ?>})
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Service ended. Please document your actions below.', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.error || 'Error ending service', 'danger');
                }
            });
        }
    }
    
    function resumeWork() {
        updateTicketStatus(<?php echo $ticket['id']; ?>, 'in_progress');
    }
    
    // Action Steps Management
    let stepCounter = <?php echo count($action_steps) > 0 ? count($action_steps) + 1 : 1; ?>;
    
    function addStep() {
        const tbody = document.getElementById('stepsBody');
        const row = tbody.insertRow();
        row.innerHTML = `
            <td>${stepCounter}</td>
            <td><input type="text" class="form-control action-taken" placeholder="Action taken" required></td>
            <td><input type="text" class="form-control tools-used" placeholder="Tools used"></td>
            <td><button type="button" class="btn btn-sm btn-danger" onclick="removeStep(this)"><i class="fas fa-trash"></i></button></td>
        `;
        stepCounter++;
    }
    
    function removeStep(button) {
        button.closest('tr').remove();
        updateStepNumbers();
    }
    
    function updateStepNumbers() {
        const rows = document.querySelectorAll('#stepsBody tr');
        rows.forEach((row, index) => {
            row.cells[0].textContent = index + 1;
        });
        stepCounter = rows.length + 1;
    }
    
    function markAsResolved() {
        const steps = [];
        const rows = document.querySelectorAll('#stepsBody tr');
        
        if (rows.length === 0) {
            showToast('Please add at least one action step', 'warning');
            return;
        }
        
        let hasEmptyActions = false;
        rows.forEach((row, index) => {
            const actionTaken = row.querySelector('.action-taken').value.trim();
            const toolsUsed = row.querySelector('.tools-used').value.trim();
            
            if (!actionTaken) {
                hasEmptyActions = true;
                return;
            }
            
            steps.push({
                step_number: index + 1,
                action_taken: actionTaken,
                tools_used: toolsUsed
            });
        });
        
        if (hasEmptyActions) {
            showToast('Please fill in all action steps', 'warning');
            return;
        }
        
        const remarks = document.getElementById('serviceRemarks').value.trim();
        
        if (!remarks) {
            if (!confirm('No remarks added. Continue without remarks?')) return;
        }
        
        if (confirm('Mark this ticket as resolved? The requester will be notified.')) {
            fetch('mark-resolved.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    ticket_id: <?php echo $ticket['id']; ?>,
                    steps: steps,
                    remarks: remarks
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Ticket marked as resolved!', 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(data.error || 'Error marking as resolved', 'danger');
                }
            });
        }
    }
</script>

<?php include '../includes/footer.php'; ?> 