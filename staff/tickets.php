<?php
require_once '../config/database.php';
checkAuth('staff');

$page_title = 'My Tickets';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'My Tickets']
];

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$legacy_status_map = [
    'pending'   => 'submitted',
    'completed' => 'resolved'
];

if (isset($legacy_status_map[$status_filter])) {
    $status_filter = $legacy_status_map[$status_filter];
}

$staff_id = $_SESSION['user_id'];

try {
    // Build query with filters
    $where_conditions = ["t.assigned_to = ?"];
    $params = [$staff_id];
    
    if ($status_filter) {
        if ($status_filter === 'submitted') {
            // Support legacy 'pending' values
            $where_conditions[] = "t.status IN (?, ?)";
            $params[] = 'submitted';
            $params[] = 'pending';
        } elseif ($status_filter === 'resolved') {
            // Include confirmed/closed as completed work plus legacy 'completed'
            $where_conditions[] = "t.status IN (?, ?, ?, ?)";
            $params[] = 'resolved';
            $params[] = 'completed';
            $params[] = 'confirmed';
            $params[] = 'closed';
        } else {
            $where_conditions[] = "t.status = ?";
            $params[] = $status_filter;
        }
    }
    
    if ($search) {
        $where_conditions[] = "(t.title LIKE ? OR t.description LIKE ? OR t.ticket_id LIKE ? OR c.name LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    // Get total count for pagination
    $count_query = "SELECT COUNT(*) FROM tickets t JOIN users c ON t.client_id = c.id $where_clause";
    $stmt = $conn->prepare($count_query);
    $stmt->execute($params);
    $total_tickets = $stmt->fetchColumn();
    $total_pages = ceil($total_tickets / $limit);
    
    // Get tickets with pagination
    $query = "
        SELECT t.*, c.name as client_name, c.office as client_office
        FROM tickets t 
        JOIN users c ON t.client_id = c.id 
        $where_clause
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
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = "Error loading tickets";
    $tickets = [];
}

include '../includes/header.php';
?>

<style>
    .filters-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .search-box {
        position: relative;
        flex: 1;
        max-width: 400px;
    }

    .search-input {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        padding: 0.75rem 1rem 0.75rem 2.75rem;
        width: 100%;
        color: var(--color-text);
        font-size: 0.95rem;
    }

    .search-input:focus {
        outline: none;
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }

    .search-icon {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--color-text-muted);
        font-size: 1rem;
    }

    .status-filters {
        display: flex;
        gap: 0.5rem;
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

    .tickets-list {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        margin-bottom: 2rem;
    }

    .list-header {
        padding: 1.5rem;
        border-bottom: 1px solid var(--color-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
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

    .status-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }

    .btn-status {
        padding: 0.375rem 0.75rem;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 500;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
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

    .badge {
        border-radius: 8px;
        padding: 0.375rem 0.75rem;
        font-weight: 500;
        font-size: 0.75rem;
    }

    @media (max-width: 768px) {
        .filters-card {
            padding: 1rem;
        }

        .d-flex.gap-3 {
            flex-direction: column;
            gap: 1rem !important;
        }

        .search-box {
            max-width: none;
        }

        .status-filters {
            justify-content: center;
        }

        .filter-btn {
            flex: 1;
            text-align: center;
            min-width: 80px;
        }

        .list-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }

        .ticket-meta {
            gap: 0.5rem;
        }

        .status-actions {
            flex-wrap: wrap;
            gap: 0.375rem;
        }

        .btn-status {
            flex: 1;
            justify-content: center;
            min-width: 80px;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">My Tickets</h1>
        <p class="text-muted mb-0">Manage your assigned service requests</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="fas fa-tachometer-alt me-2"></i>
        Dashboard
    </a>
</div>

<!-- Filters -->
<div class="filters-card">
    <div class="d-flex gap-3 align-items-center">
        <div class="search-box">
            <div class="search-icon">
                <i class="fas fa-search"></i>
            </div>
            <input 
                type="text" 
                class="search-input" 
                placeholder="Search tickets, clients..."
                value="<?php echo htmlspecialchars($search); ?>"
                onkeypress="if(event.key==='Enter') searchTickets()"
            >
        </div>
        
        <div class="status-filters">
            <a href="tickets.php" class="filter-btn <?php echo empty($status_filter) ? 'active' : ''; ?>">
                All
            </a>
            <a href="tickets.php?status=assigned" class="filter-btn <?php echo $status_filter === 'assigned' ? 'active' : ''; ?>">
                New
            </a>
            <a href="tickets.php?status=in_progress" class="filter-btn <?php echo $status_filter === 'in_progress' ? 'active' : ''; ?>">
                In Progress
            </a>
            <a href="tickets.php?status=on_hold" class="filter-btn <?php echo $status_filter === 'on_hold' ? 'active' : ''; ?>">
                On Hold
            </a>
            <a href="tickets.php?status=resolved" class="filter-btn <?php echo $status_filter === 'resolved' ? 'active' : ''; ?>">
                Resolved
            </a>
        </div>
    </div>
</div>

<!-- Tickets List -->
<div class="tickets-list">
    <div class="list-header">
        <h5 class="mb-0">
            <?php 
            if ($status_filter) {
                echo ucfirst(str_replace('_', ' ', $status_filter)) . ' Tickets';
            } else {
                echo 'All Assigned Tickets';
            }
            ?>
            <span class="badge bg-secondary ms-2"><?php echo $total_tickets; ?></span>
        </h5>
        
        <?php if ($search): ?>
            <small class="text-muted">
                Showing results for "<?php echo htmlspecialchars($search); ?>"
                <a href="tickets.php" class="ms-2">Clear search</a>
            </small>
        <?php endif; ?>
    </div>
    
    <?php if (empty($tickets)): ?>
        <div class="empty-state">
            <i class="fas fa-clipboard-list"></i>
            <h5>
                <?php 
                if ($search) {
                    echo 'No tickets found';
                } elseif ($status_filter) {
                    echo 'No ' . str_replace('_', ' ', $status_filter) . ' tickets';
                } else {
                    echo 'No tickets assigned';
                }
                ?>
            </h5>
            <p>
                <?php 
                if ($search) {
                    echo 'Try adjusting your search terms';
                } elseif ($status_filter) {
                    echo 'You have no tickets with this status';
                } else {
                    echo 'You don\'t have any tickets assigned to you yet';
                }
                ?>
            </p>
        </div>
    <?php else: ?>
        <?php foreach ($tickets as $ticket): ?>
            <div class="ticket-item <?php echo $ticket['priority']; ?>">
                <div class="ticket-header">
                    <div onclick="window.location.href='view-ticket.php?id=<?php echo $ticket['id']; ?>'" style="cursor: pointer; flex: 1;">
                        <h6 class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></h6>
                        <div class="ticket-id"><?php echo htmlspecialchars($ticket['ticket_id']); ?></div>
                    </div>
                    <span class="badge <?php echo getStatusBadgeClass($ticket['status']); ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                    </span>
                </div>
                
                <p class="text-muted mb-3" style="font-size: 0.9rem;" onclick="window.location.href='view-ticket.php?id=<?php echo $ticket['id']; ?>'" style="cursor: pointer;">
                    <?php echo htmlspecialchars(substr($ticket['description'], 0, 120)) . (strlen($ticket['description']) > 120 ? '...' : ''); ?>
                </p>
                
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
                            <i class="fas fa-play"></i>Start Work
                        </button>
                        <button class="btn btn-sm btn-outline-primary" onclick="showRemarksModal(<?php echo $ticket['id']; ?>, 'in_progress')">
                            <i class="fas fa-comment"></i>Add Note
                        </button>
                    <?php elseif ($ticket['status'] === 'in_progress'): ?>
                        <button class="btn-status btn-hold" onclick="showRemarksModal(<?php echo $ticket['id']; ?>, 'on_hold')">
                            <i class="fas fa-pause"></i>Put on Hold
                        </button>
                        <button class="btn-status btn-complete" onclick="showRemarksModal(<?php echo $ticket['id']; ?>, 'resolved')">
                            <i class="fas fa-check"></i>Mark Resolved
                        </button>
                        <button class="btn btn-sm btn-outline-primary" onclick="showRemarksModal(<?php echo $ticket['id']; ?>, 'in_progress')">
                            <i class="fas fa-comment"></i>Add Note
                        </button>
                    <?php elseif ($ticket['status'] === 'on_hold'): ?>
                        <button class="btn-status btn-start" onclick="updateTicketStatus(<?php echo $ticket['id']; ?>, 'in_progress')">
                            <i class="fas fa-play"></i>Resume Work
                        </button>
                        <button class="btn btn-sm btn-outline-primary" onclick="showRemarksModal(<?php echo $ticket['id']; ?>, 'on_hold')">
                            <i class="fas fa-comment"></i>Add Note
                        </button>
                    <?php endif; ?>
                    
                    <a href="view-ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-eye"></i>View Details
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
    <div class="d-flex justify-content-center">
        <nav aria-label="Tickets pagination">
            <ul class="pagination">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page-1; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page+1; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
<?php endif; ?>

<!-- Remarks Modal -->
<div class="modal fade" id="remarksModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Remarks</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="remarksForm">
                    <input type="hidden" id="modalTicketId" name="ticket_id">
                    <input type="hidden" id="modalStatus" name="status">
                    
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks/Notes</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="4" placeholder="Add your comments or notes about this ticket..."></textarea>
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
                    location.reload();
                }
            })
            .catch(error => {
                showToast('Error updating ticket status', 'danger');
                location.reload();
            });
        }
    }

    function showRemarksModal(ticketId, status) {
        document.getElementById('modalTicketId').value = ticketId;
        document.getElementById('modalStatus').value = status;
        document.getElementById('remarks').value = '';
        
        new bootstrap.Modal(document.getElementById('remarksModal')).show();
    }

    function submitRemarks() {
        const ticketId = document.getElementById('modalTicketId').value;
        const status = document.getElementById('modalStatus').value;
        const remarks = document.getElementById('remarks').value;
        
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
        })
        .catch(error => {
            showToast('Error updating ticket', 'danger');
        });
    }

    function searchTickets() {
        const searchInput = document.querySelector('.search-input');
        const searchValue = searchInput.value.trim();
        
        let url = 'tickets.php';
        const params = new URLSearchParams();
        
        if (searchValue) {
            params.append('search', searchValue);
        }
        
        <?php if ($status_filter): ?>
            params.append('status', '<?php echo $status_filter; ?>');
        <?php endif; ?>
        
        if (params.toString()) {
            url += '?' + params.toString();
        }
        
        window.location.href = url;
    }

    // Auto-search on input
    let searchTimeout;
    document.querySelector('.search-input').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            searchTickets();
        }, 1000);
    });
</script>

<?php include '../includes/footer.php'; ?> 