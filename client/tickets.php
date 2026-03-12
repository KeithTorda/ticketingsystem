<?php
require_once '../config/database.php';
checkAuth('client');

$page_title = 'My Requests';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'My Requests']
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

$client_id = $_SESSION['user_id'];

try {
    // Build query with filters
    $where_conditions = ["t.client_id = ?"];
    $params = [$client_id];
    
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
    
    if ($search) {
        $where_conditions[] = "(t.title LIKE ? OR t.description LIKE ? OR t.ticket_id LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    // Get total count for pagination
    $count_query = "SELECT COUNT(*) FROM tickets t $where_clause";
    $stmt = $conn->prepare($count_query);
    $stmt->execute($params);
    $total_tickets = $stmt->fetchColumn();
    $total_pages = ceil($total_tickets / $limit);
    
    // Get tickets with pagination
    $query = "
        SELECT t.*, u.name as assigned_name 
        FROM tickets t 
        LEFT JOIN users u ON t.assigned_to = u.id 
        $where_clause
        ORDER BY t.created_at DESC 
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
        flex-wrap: wrap;
    }

    .pagination-wrapper {
        display: flex;
        justify-content: center;
        margin-top: 2rem;
    }

    .pagination .page-link {
        background: var(--color-card);
        border: 1px solid var(--color-border);
        color: var(--color-text);
        padding: 0.5rem 0.75rem;
        margin: 0 2px;
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .pagination .page-link:hover {
        background: var(--color-primary);
        border-color: var(--color-primary);
        color: white;
    }

    .pagination .page-item.active .page-link {
        background: var(--color-primary);
        border-color: var(--color-primary);
        color: white;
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
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">My Requests</h1>
        <p class="text-muted mb-0">Track and manage your service requests</p>
    </div>
    <a href="create-ticket.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>
        New Request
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
                placeholder="Search tickets..."
                value="<?php echo htmlspecialchars($search); ?>"
                onkeypress="if(event.key==='Enter') searchTickets()"
            >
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
            <a href="tickets.php?status=resolved" class="filter-btn <?php echo $status_filter === 'resolved' ? 'active' : ''; ?>">
                Resolved
            </a>
            <a href="tickets.php?status=confirmed" class="filter-btn <?php echo $status_filter === 'confirmed' ? 'active' : ''; ?>">
                Confirmed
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
                echo 'All Tickets';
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
            <i class="fas fa-ticket-alt"></i>
            <h5>
                <?php 
                if ($search) {
                    echo 'No tickets found';
                } elseif ($status_filter) {
                    echo 'No ' . str_replace('_', ' ', $status_filter) . ' tickets';
                } else {
                    echo 'No requests yet';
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
                    echo 'Create your first service request to get started';
                }
                ?>
            </p>
            <?php if (!$search && !$status_filter): ?>
                <a href="create-ticket.php" class="btn btn-primary mt-3">
                    <i class="fas fa-plus me-2"></i>
                    Create Request
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php foreach ($tickets as $ticket): ?>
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
                
                <p class="text-muted mb-3" style="font-size: 0.9rem;">
                    <?php echo htmlspecialchars(substr($ticket['description'], 0, 120)) . (strlen($ticket['description']) > 120 ? '...' : ''); ?>
                </p>
                
                <div class="ticket-meta">
                    <span>
                        <i class="fas fa-calendar me-1"></i>
                        <?php echo date('M j, Y g:i A', strtotime($ticket['created_at'])); ?>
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
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
    <div class="pagination-wrapper">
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

<script>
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