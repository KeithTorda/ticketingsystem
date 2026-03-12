<?php
require_once '../config/database.php';
checkAuth('client');

$ticket_id = intval($_GET['id'] ?? 0);

if (!$ticket_id) {
    redirectTo('tickets.php');
}

try {
    // Get ticket details
    $stmt = $conn->prepare("
        SELECT t.*, c.name as client_name, c.office as client_office, s.name as staff_name, s.office as staff_office
        FROM tickets t 
        JOIN users c ON t.client_id = c.id 
        LEFT JOIN users s ON t.assigned_to = s.id 
        WHERE t.id = ? AND t.client_id = ?
    ");
    $stmt->execute([$ticket_id, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        redirectTo('tickets.php');
    }
    
    // Get ticket updates/history including client comments
    $stmt = $conn->prepare("
        SELECT tu.*, u.name as staff_name, u.role as user_role
        FROM ticket_updates tu
        JOIN users u ON tu.staff_id = u.id
        WHERE tu.ticket_id = ?
        ORDER BY tu.created_at ASC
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
    ['title' => 'My Requests', 'url' => 'tickets.php'],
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
        padding: 2rem 2rem 1rem;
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

    .status-timeline {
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

    .timeline-icon.success {
        background: var(--color-success);
    }

    .timeline-icon.warning {
        background: var(--color-warning);
    }

    .timeline-icon.info {
        background: var(--color-primary);
    }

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

    .status-badge-large {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.9rem;
    }

    .priority-badge-large {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-weight: 500;
        font-size: 0.85rem;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .info-item {
        background: var(--color-bg);
        border-radius: 12px;
        padding: 1rem;
        border: 1px solid var(--color-border);
    }

    .info-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--color-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.5rem;
    }

    .info-value {
        font-weight: 600;
        color: var(--color-text);
    }

    .back-btn {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        color: var(--color-text);
        padding: 0.75rem 1.5rem;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .back-btn:hover {
        border-color: var(--color-primary);
        color: var(--color-primary);
        transform: translateY(-2px);
    }

    @media (max-width: 768px) {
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

        .ticket-meta-row {
            gap: 1rem;
        }

        .info-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .ticket-title {
            font-size: 1.25rem;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">Service Request Details</h1>
        <p class="text-muted mb-0">View your ICT service request details and progress</p>
    </div>
    <a href="tickets.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
        Back to Requests
    </a>
</div>

<!-- Confirmation Alert (for resolved tickets) -->
<?php if ($ticket['status'] === 'resolved' && $ticket['awaiting_confirmation']): ?>
<div class="alert alert-success border-start border-5 border-success">
    <div class="d-flex align-items-start">
        <div class="flex-grow-1">
            <h5 class="alert-heading">
                <i class="fas fa-check-circle me-2"></i>
                Service Completed - Action Required
            </h5>
            <p class="mb-3">Your ICT service request has been resolved. Please confirm completion after receiving and verifying that the unit/service is working properly.</p>
            <button class="btn btn-success" onclick="showConfirmationModal()">
                <i class="fas fa-check-double me-2"></i>
                Confirm Completion
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($ticket['status'] === 'confirmed'): ?>
<div class="alert alert-info">
    <i class="fas fa-info-circle me-2"></i>
    <strong>Confirmed:</strong> You confirmed this service on <?php echo date('M j, Y g:i A', strtotime($ticket['confirmed_at'])); ?>
</div>
<?php endif; ?>

<!-- Ticket Details -->
<div class="ticket-detail-card">
    <div class="ticket-header">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <div>
                <h2 class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></h2>
                <div class="h5 text-muted mb-0"><?php echo htmlspecialchars($ticket['ticket_id']); ?></div>
            </div>
            <span class="status-badge-large <?php echo getStatusBadgeClass($ticket['status']); ?>">
                <i class="fas fa-circle-dot"></i>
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
            
            <span class="priority-badge-large <?php echo getPriorityBadgeClass($ticket['priority']); ?>">
                <i class="fas fa-flag"></i>
                <?php echo ucfirst($ticket['priority']); ?> Priority
            </span>
        </div>
    </div>
    
    <div class="ticket-content">
        <div class="section-title">
            <i class="fas fa-file-alt"></i>
            Description
        </div>
        
        <div class="description-box">
            <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
        </div>
        
        <!-- Additional Info Grid -->
        <div class="info-grid mt-4">
            <div class="info-item">
                <div class="info-label">Requestor</div>
                <div class="info-value"><?php echo htmlspecialchars($ticket['client_name']); ?></div>
            </div>
            
            <?php if ($ticket['client_office']): ?>
                <div class="info-item">
                    <div class="info-label">Office/Department</div>
                    <div class="info-value"><?php echo htmlspecialchars($ticket['client_office']); ?></div>
                </div>
            <?php endif; ?>
            
            <?php if ($ticket['staff_name']): ?>
                <div class="info-item">
                    <div class="info-label">Assigned To</div>
                    <div class="info-value"><?php echo htmlspecialchars($ticket['staff_name']); ?></div>
                </div>
            <?php else: ?>
                <div class="info-item">
                    <div class="info-label">Assignment Status</div>
                    <div class="info-value text-warning">Awaiting Assignment</div>
                </div>
            <?php endif; ?>
            
            <div class="info-item">
                <div class="info-label">Current Status</div>
                <div class="info-value">
                    <span class="badge <?php echo getStatusBadgeClass($ticket['status']); ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Service Action Steps (if resolved) -->
<?php if (count($action_steps) > 0): ?>
<div class="ticket-detail-card">
    <div class="ticket-header">
        <h3 class="section-title">
            <i class="fas fa-tools me-2"></i>
            Service Actions Performed
        </h3>
        <p class="text-muted mb-0">Technical tasks completed by ICT Personnel</p>
    </div>
    <div class="ticket-content">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th width="60">Step</th>
                        <th>Action Taken / Technical Task Performed</th>
                        <th>Tools Used / Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($action_steps as $step): ?>
                        <tr>
                            <td class="text-center"><strong><?php echo $step['step_number']; ?></strong></td>
                            <td><?php echo nl2br(htmlspecialchars($step['action_taken'])); ?></td>
                            <td><?php echo nl2br(htmlspecialchars($step['tools_used'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($ticket['remarks']): ?>
        <div class="mt-4">
            <h5 class="mb-3">
                <i class="fas fa-comment-dots me-2"></i>
                Remarks / Recommendations
            </h5>
            <div class="alert alert-light">
                <?php echo nl2br(htmlspecialchars($ticket['remarks'])); ?>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($ticket['time_started'] && $ticket['time_ended']): ?>
        <div class="mt-3">
            <h6><i class="fas fa-clock me-2"></i>Service Duration:</h6>
            <p class="mb-0">
                <strong>Started:</strong> <?php echo date('M j, Y g:i A', strtotime($ticket['time_started'])); ?><br>
                <strong>Ended:</strong> <?php echo date('M j, Y g:i A', strtotime($ticket['time_ended'])); ?><br>
                <?php
                $start = new DateTime($ticket['time_started']);
                $end = new DateTime($ticket['time_ended']);
                $duration = $start->diff($end);
                $hours = $duration->h + ($duration->days * 24);
                $minutes = $duration->i;
                $seconds = $duration->s;
                $total_minutes = ($hours * 60) + $minutes;
                ?>
                <strong>Total Time:</strong> 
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
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Status Timeline -->
<div class="status-timeline">
    <div class="timeline-header">
        <h3 class="section-title">
            <i class="fas fa-history"></i>
            Status History
        </h3>
        <p class="text-muted mb-0">Track the progress of your request</p>
    </div>
    
    <?php if (empty($updates)): ?>
        <div class="timeline-item">
            <div class="timeline-icon info">
                <i class="fas fa-plus"></i>
            </div>
            <div class="timeline-content">
                <div class="timeline-title">Request Submitted</div>
                <div class="timeline-desc">Your service request has been submitted and is awaiting review.</div>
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
    <?php else: ?>
        <!-- Initial creation -->
        <div class="timeline-item">
            <div class="timeline-icon info">
                <i class="fas fa-plus"></i>
            </div>
            <div class="timeline-content">
                <div class="timeline-title">Request Submitted</div>
                <div class="timeline-desc">Service request was created and submitted for review.</div>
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
            <?php 
            $is_client_comment = strpos($update['remarks'], 'CLIENT COMMENT:') === 0;
            $is_status_change = $update['previous_status'] !== $update['new_status'];
            ?>
            <div class="timeline-item">
                <div class="timeline-icon <?php 
                    if ($is_client_comment) {
                        echo 'info';
                    } elseif ($is_status_change) {
                        switch($update['new_status']) {
                            case 'assigned':
                                echo 'info';
                                break;
                            case 'in_progress':
                                echo 'primary';
                                break;
                            case 'on_hold':
                                echo 'warning';
                                break;
                            case 'completed':
                                echo 'success';
                                break;
                            default:
                                echo 'info';
                                break;
                        }
                    } else {
                        echo 'secondary';
                    }
                ?>">
                    <i class="fas <?php 
                        if ($is_client_comment) {
                            echo 'fa-comment';
                        } elseif ($is_status_change) {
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
                                case 'completed':
                                    echo 'fa-check';
                                    break;
                                default:
                                    echo 'fa-edit';
                                    break;
                            }
                        } else {
                            echo 'fa-edit';
                        }
                    ?>"></i>
                </div>
                <div class="timeline-content">
                    <div class="timeline-title">
                        <?php if ($is_client_comment): ?>
                            <?php echo $update['user_role'] === 'client' ? 'Your Comment' : 'Comment Added'; ?>
                        <?php elseif ($is_status_change): ?>
                            Status Changed to <?php echo ucfirst(str_replace('_', ' ', $update['new_status'])); ?>
                        <?php else: ?>
                            Update Added
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($update['remarks']): ?>
                        <div class="timeline-desc">
                            <?php 
                            if ($is_client_comment) {
                                echo nl2br(htmlspecialchars(substr($update['remarks'], 15))); // Remove "CLIENT COMMENT: " prefix
                            } else {
                                echo nl2br(htmlspecialchars($update['remarks'])); 
                            }
                            ?>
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
                            <?php if ($update['user_role'] === 'client'): ?>
                                <span class="badge bg-primary ms-1">You</span>
                            <?php endif; ?>
                        </span>
                        <?php if ($is_status_change && $update['previous_status']): ?>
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
    <?php endif; ?>
</div>

<!-- Client Comment Section -->
<?php if ($ticket['status'] !== 'closed'): ?>
<div class="ticket-detail-card">
    <div class="ticket-header">
        <h4 class="section-title">
            <i class="fas fa-comment"></i>
            Add Comment
        </h4>
        <p class="text-muted mb-0">Provide additional information or ask questions about your request</p>
    </div>
    
    <div class="ticket-content">
        <form id="commentForm">
            <div class="form-floating mb-3">
                <textarea 
                    class="form-control" 
                    id="clientComment" 
                    placeholder="Enter your comment or question..."
                    style="height: 100px"
                    maxlength="500"
                    required
                ></textarea>
                <label for="clientComment">Your Comment</label>
                <div class="text-muted text-end mt-1">
                    <small><span id="comment-count">0</span>/500 characters</small>
                </div>
            </div>
            
            <div class="d-grid">
                <button type="submit" class="btn btn-primary" id="submitComment">
                    <span id="comment-text">
                        <i class="fas fa-paper-plane me-2"></i>
                        Add Comment
                    </span>
                    <span id="comment-loading" style="display: none;">
                        <span class="spinner-border spinner-border-sm me-2"></span>
                        Adding...
                    </span>
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Action Buttons -->
<div class="d-flex gap-2 justify-content-center">
    <a href="tickets.php" class="btn btn-outline-secondary">
        <i class="fas fa-list me-2"></i>
        View All Requests
    </a>
    
    <?php if ($ticket['status'] !== 'completed' && $ticket['status'] !== 'closed'): ?>
        <a href="create-ticket.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>
            New Request
        </a>
    <?php endif; ?>
</div>

<script>
    // Character counter for comment
    const commentInput = document.getElementById('clientComment');
    const commentCounter = document.getElementById('comment-count');
    
    if (commentInput && commentCounter) {
        commentInput.addEventListener('input', function() {
            const length = this.value.length;
            commentCounter.textContent = length;
            
            if (length > 400) {
                commentCounter.style.color = 'var(--color-warning)';
            } else {
                commentCounter.style.color = 'var(--color-text-muted)';
            }
        });
    }
    
    // Comment form submission
    document.getElementById('commentForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const comment = document.getElementById('clientComment').value.trim();
        if (!comment) {
            showToast('Please enter a comment', 'warning');
            return;
        }
        
        const submitBtn = document.getElementById('submitComment');
        const submitText = document.getElementById('comment-text');
        const submitLoading = document.getElementById('comment-loading');
        
        // Show loading state
        submitText.style.display = 'none';
        submitLoading.style.display = 'inline-block';
        submitBtn.disabled = true;
        
        // Submit comment
        fetch('add-comment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                ticket_id: <?php echo $ticket_id; ?>,
                comment: comment
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Comment added successfully', 'success');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                showToast(data.message || 'Error adding comment', 'danger');
                // Reset button state
                submitText.style.display = 'inline-block';
                submitLoading.style.display = 'none';
                submitBtn.disabled = false;
            }
        })
        .catch(error => {
            showToast('Error adding comment', 'danger');
            // Reset button state
            submitText.style.display = 'inline-block';
            submitLoading.style.display = 'none';
            submitBtn.disabled = false;
        });
    });
    
    // Confirmation Functions
    function showConfirmationModal() {
        const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
        modal.show();
    }
    
    function confirmCompletion() {
        const feedback = document.getElementById('confirmationFeedback').value.trim();
        
        if (confirm('Have you received and verified that the unit/service is working properly?')) {
            fetch('confirm-ticket.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    ticket_id: <?php echo $ticket_id; ?>,
                    feedback: feedback
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Thank you for confirming! Your ticket has been marked as confirmed.', 'success');
                    bootstrap.Modal.getInstance(document.getElementById('confirmationModal')).hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast(data.error || 'Error confirming ticket', 'danger');
                }
            })
            .catch(error => {
                showToast('Error confirming ticket', 'danger');
            });
        }
    }
</script>

<!-- Confirmation Modal -->
<div class="modal fade" id="confirmationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-check-circle me-2"></i>
                    Confirm Service Completion
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Please confirm that you have received your unit/equipment from the stock room and verified that it is working properly.
                </div>
                
                <div class="mb-3">
                    <label for="confirmationFeedback" class="form-label">
                        Additional Feedback (Optional)
                    </label>
                    <textarea 
                        class="form-control" 
                        id="confirmationFeedback" 
                        rows="3" 
                        placeholder="Any additional comments or feedback about the service..."
                    ></textarea>
                </div>
                
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="confirmCheckbox" required>
                    <label class="form-check-label" for="confirmCheckbox">
                        I confirm that I have received the unit/service and it is working properly
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="confirmCompletion()" id="confirmBtn">
                    <i class="fas fa-check-double me-2"></i>
                    Confirm Completion
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 