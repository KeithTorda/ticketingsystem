<?php
require_once '../config/database.php';
checkAuth('admin');

$page_title = 'Ticket Management';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Tickets']
];

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$staff_filter = $_GET['staff'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

$legacy_status_map = [
    'pending'   => 'submitted',
    'completed' => 'resolved'
];

if (isset($legacy_status_map[$status_filter])) {
    $status_filter = $legacy_status_map[$status_filter];
}

try {
    // Build query with filters
    $where_conditions = ["1=1"];
    $params = [];
    
    if ($status_filter) {
        if ($status_filter === 'submitted') {
            $where_conditions[] = "t.status IN (?, ?)";
            $params[] = 'submitted';
            $params[] = 'pending';
        } elseif ($status_filter === 'resolved') {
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
    
    if ($staff_filter) {
        if ($staff_filter === 'unassigned') {
            $where_conditions[] = "t.assigned_to IS NULL";
        } else {
            $where_conditions[] = "t.assigned_to = ?";
            $params[] = $staff_filter;
        }
    }
    
    if ($priority_filter) {
        $where_conditions[] = "t.priority = ?";
        $params[] = $priority_filter;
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
        SELECT t.*, c.name as client_name, c.office as client_office, s.name as staff_name
        FROM tickets t 
        JOIN users c ON t.client_id = c.id 
        LEFT JOIN users s ON t.assigned_to = s.id 
        $where_clause
        ORDER BY 
            CASE 
                WHEN t.status IN ('submitted', 'pending') THEN 1
                WHEN t.status = 'assigned' THEN 2
                WHEN t.status = 'in_progress' THEN 3
                WHEN t.status = 'on_hold' THEN 4
                ELSE 5
            END,
            t.priority = 'urgent' DESC,
            t.priority = 'high' DESC,
            t.created_at ASC
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();
    
    // Get staff list for assignment with availability
    $stmt = $conn->prepare("SELECT id, name, availability_status FROM users WHERE role = 'staff' AND status = 'active' ORDER BY availability_status DESC, name");
    $stmt->execute();
    $staff_list = $stmt->fetchAll();
    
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

    .filter-row {
        display: grid;
        grid-template-columns: 2fr 1fr 1fr;
        gap: 1rem;
        align-items: end;
    }

    .search-box {
        position: relative;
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

    .filter-select {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        color: var(--color-text);
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
    }

    .filter-select:focus {
        outline: none;
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
    }

    .status-filters {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-top: 1rem;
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

    .tickets-table {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        overflow: hidden;
        margin-bottom: 2rem;
    }

    .table-header {
        padding: 1.5rem;
        border-bottom: 1px solid var(--color-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .table {
        margin: 0;
    }

    .table th {
        background: var(--color-bg);
        border: none;
        padding: 1rem;
        font-weight: 600;
        color: var(--color-text);
        font-size: 0.9rem;
    }

    .table td {
        border: none;
        padding: 1rem;
        vertical-align: middle;
        border-bottom: 1px solid var(--color-border);
    }

    .table tbody tr:hover {
        background: var(--color-bg);
    }

    .ticket-title-cell {
        max-width: 250px;
    }

    .ticket-title-link {
        font-weight: 600;
        color: var(--color-text);
        text-decoration: none;
        display: block;
        margin-bottom: 0.25rem;
    }

    .ticket-title-link:hover {
        color: var(--color-primary);
    }

    .ticket-id-small {
        color: var(--color-text-muted);
        font-size: 0.8rem;
        font-family: 'Monaco', 'Consolas', monospace;
    }

    .client-info {
        font-size: 0.9rem;
    }

    .client-name {
        font-weight: 500;
        color: var(--color-text);
        display: block;
        margin-bottom: 0.25rem;
    }

    .client-office {
        color: var(--color-text-muted);
        font-size: 0.8rem;
    }

    .assign-dropdown {
        min-width: 150px;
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
    }

    .reassign-btn {
        background: var(--color-warning);
        color: white;
        border: none;
        border-radius: 8px;
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .reassign-btn:hover {
        background: var(--color-error);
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

    .bulk-actions {
        background: var(--color-bg);
        border-radius: 12px;
        padding: 1rem;
        border: 1px solid var(--color-border);
        margin-bottom: 1rem;
        display: none;
    }

    .bulk-actions.show {
        display: block;
    }

    @media (max-width: 768px) {
        .filter-row {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .status-filters {
            justify-content: center;
        }

        .filter-btn {
            flex: 1;
            text-align: center;
            min-width: 70px;
        }

        .table-responsive {
            border-radius: 12px;
        }

        .table th, .table td {
            padding: 0.75rem 0.5rem;
            font-size: 0.85rem;
        }

        .ticket-title-cell {
            max-width: 200px;
        }

        .table-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">Ticket Management</h1>
        <p class="text-muted mb-0">Assign, monitor, and manage all service requests</p>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="fas fa-tachometer-alt me-2"></i>
        Dashboard
    </a>
</div>

<!-- Filters -->
<div class="filters-card">
    <div class="filter-row">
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
        
        <select class="filter-select" onchange="filterByStaff(this.value)">
            <option value="">All Staff</option>
            <option value="unassigned" <?php echo $staff_filter === 'unassigned' ? 'selected' : ''; ?>>Unassigned</option>
            <?php foreach ($staff_list as $staff): ?>
                <option value="<?php echo $staff['id']; ?>" <?php echo $staff_filter == $staff['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($staff['name']); ?> 
                    <?php echo $staff['availability_status'] === 'available' ? '✓' : '✗'; ?>
                </option>
            <?php endforeach; ?>
        </select>
        
        <select class="filter-select" onchange="filterByPriority(this.value)">
            <option value="">All Priorities</option>
            <option value="urgent" <?php echo $priority_filter === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
            <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
            <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
            <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
        </select>
    </div>
    
    <div class="status-filters">
        <a href="tickets.php" class="filter-btn <?php echo empty($status_filter) ? 'active' : ''; ?>">
            All
        </a>
        <a href="tickets.php?status=submitted" class="filter-btn <?php echo $status_filter === 'submitted' ? 'active' : ''; ?>">
            Submitted
        </a>
        <a href="tickets.php?status=assigned" class="filter-btn <?php echo $status_filter === 'assigned' ? 'active' : ''; ?>">
            Assigned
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
        <a href="tickets.php?status=confirmed" class="filter-btn <?php echo $status_filter === 'confirmed' ? 'active' : ''; ?>">
            Confirmed
        </a>
        <a href="tickets.php?status=closed" class="filter-btn <?php echo $status_filter === 'closed' ? 'active' : ''; ?>">
            Closed
        </a>
    </div>
</div>

<!-- Tickets Table -->
<div class="tickets-table">
    <div class="table-header">
        <h5 class="mb-0">
            All Tickets
            <span class="badge bg-secondary ms-2"><?php echo $total_tickets; ?></span>
        </h5>
        
        <?php if ($search || $status_filter || $staff_filter || $priority_filter): ?>
            <a href="tickets.php" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-times me-1"></i>
                Clear Filters
            </a>
        <?php endif; ?>
    </div>
    
    <?php if (empty($tickets)): ?>
        <div class="empty-state">
            <i class="fas fa-ticket-alt"></i>
            <h5>No tickets found</h5>
            <p>No tickets match your current filters</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Client</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Assigned To</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr class="<?php echo $ticket['priority'] === 'urgent' ? 'table-danger' : ($ticket['priority'] === 'high' ? 'table-warning' : ''); ?>">
                            <td class="ticket-title-cell">
                                <a href="view-ticket.php?id=<?php echo $ticket['id']; ?>" class="ticket-title-link">
                                    <?php echo htmlspecialchars($ticket['title']); ?>
                                </a>
                                <div class="ticket-id-small"><?php echo htmlspecialchars($ticket['ticket_id']); ?></div>
                            </td>
                            
                            <td>
                                <div class="client-info">
                                    <span class="client-name"><?php echo htmlspecialchars($ticket['client_name']); ?></span>
                                    <?php if ($ticket['client_office']): ?>
                                        <span class="client-office"><?php echo htmlspecialchars($ticket['client_office']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo htmlspecialchars($ticket['category']); ?>
                                </span>
                            </td>
                            
                            <td>
                                <span class="badge <?php echo getPriorityBadgeClass($ticket['priority']); ?>">
                                    <?php echo ucfirst($ticket['priority']); ?>
                                </span>
                            </td>
                            
                            <td>
                                <span class="badge <?php echo getStatusBadgeClass($ticket['status']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                                </span>
                            </td>
                            
                            <td>
                                <?php if ($ticket['staff_name']): ?>
                                    <div class="d-flex align-items-center gap-2">
                                        <span><?php echo htmlspecialchars($ticket['staff_name']); ?></span>
                                        <button class="reassign-btn" onclick="showAssignModal(<?php echo $ticket['id']; ?>, '<?php echo htmlspecialchars($ticket['staff_name']); ?>')">
                                            <i class="fas fa-exchange-alt"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <button class="assign-btn" onclick="showAssignModal(<?php echo $ticket['id']; ?>)">
                                        <i class="fas fa-user-plus me-1"></i>Assign
                                    </button>
                                <?php endif; ?>
                            </td>
                            
                            <td>
                                <div style="font-size: 0.85rem;">
                                    <?php echo date('M j, Y', strtotime($ticket['created_at'])); ?>
                                    <br>
                                    <span class="text-muted"><?php echo date('g:i A', strtotime($ticket['created_at'])); ?></span>
                                </div>
                            </td>
                            
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="view-ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <?php if (!in_array($ticket['status'], ['resolved', 'completed', 'confirmed', 'closed'])): ?>
                                        <button class="btn btn-sm btn-outline-success" onclick="quickStatusUpdate(<?php echo $ticket['id']; ?>, 'resolved')">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
    <div class="d-flex justify-content-center">
        <nav aria-label="Tickets pagination">
            <ul class="pagination">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page-1; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $staff_filter ? '&staff='.$staff_filter : ''; ?><?php echo $priority_filter ? '&priority='.$priority_filter : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $staff_filter ? '&staff='.$staff_filter : ''; ?><?php echo $priority_filter ? '&priority='.$priority_filter : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page+1; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $staff_filter ? '&staff='.$staff_filter : ''; ?><?php echo $priority_filter ? '&priority='.$priority_filter : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
<?php endif; ?>

<!-- Assign Ticket Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <span id="assignText">Select a staff member to assign this ticket to.</span>
                </div>
                
                <form id="assignForm">
                    <input type="hidden" id="assignTicketId" name="ticket_id">
                    
                    <div class="mb-3">
                        <label for="staffSelect" class="form-label">Staff Member</label>
                        <select class="form-select" id="staffSelect" name="staff_id" required>
                            <option value="">Choose staff member...</option>
                            <?php foreach ($staff_list as $staff): ?>
                                <option value="<?php echo $staff['id']; ?>" 
                                        class="<?php echo $staff['availability_status'] === 'unavailable' ? 'text-muted' : ''; ?>"
                                        data-availability="<?php echo $staff['availability_status']; ?>">
                                    <?php echo htmlspecialchars($staff['name']); ?> 
                                    <?php if ($staff['availability_status'] === 'available'): ?>
                                        - ✓ Available
                                    <?php else: ?>
                                        - ✗ Unavailable
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted mt-1 d-block">
                            <i class="fas fa-info-circle me-1"></i>
                            Staff marked as unavailable cannot be assigned tickets
                        </small>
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
    function showAssignModal(ticketId, currentStaff = null) {
        document.getElementById('assignTicketId').value = ticketId;
        document.getElementById('staffSelect').value = '';
        
        const assignText = document.getElementById('assignText');
        if (currentStaff) {
            assignText.textContent = `Reassign this ticket from ${currentStaff} to another staff member.`;
        } else {
            assignText.textContent = 'Select a staff member to assign this ticket to.';
        }
        
        new bootstrap.Modal(document.getElementById('assignModal')).show();
    }

    function assignTicket() {
        const ticketId = document.getElementById('assignTicketId').value;
        const staffSelect = document.getElementById('staffSelect');
        const staffId = staffSelect.value;
        
        if (!staffId) {
            alert('Please select a staff member');
            return;
        }
        
        // Check if staff is unavailable
        const selectedOption = staffSelect.options[staffSelect.selectedIndex];
        const availability = selectedOption.getAttribute('data-availability');
        
        if (availability === 'unavailable') {
            if (!confirm('This staff member is marked as unavailable. Do you still want to assign this ticket to them?')) {
                return;
            }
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
        });
    }

    function quickStatusUpdate(ticketId, status) {
        if (confirm(`Are you sure you want to mark this ticket as ${status}?`)) {
            fetch('quick-update.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    ticket_id: ticketId,
                    status: status
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Ticket status updated', 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showToast('Error updating ticket', 'danger');
                }
            });
        }
    }

    function searchTickets() {
        const searchInput = document.querySelector('.search-input');
        const searchValue = searchInput.value.trim();
        
        updateURL({ search: searchValue || null });
    }

    function filterByStaff(staffId) {
        updateURL({ staff: staffId || null });
    }

    function filterByPriority(priority) {
        updateURL({ priority: priority || null });
    }

    function updateURL(newParams) {
        const url = new URL(window.location);
        
        // Update or remove parameters
        Object.keys(newParams).forEach(key => {
            if (newParams[key]) {
                url.searchParams.set(key, newParams[key]);
            } else {
                url.searchParams.delete(key);
            }
        });
        
        // Reset page to 1 when filtering
        url.searchParams.delete('page');
        
        window.location.href = url.toString();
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