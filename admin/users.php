<?php
require_once '../config/database.php';
checkAuth('admin');

$page_title = 'User Management';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Users']
];

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = intval($_POST['user_id'] ?? 0);
    
    try {
        if ($action === 'toggle_status' && $user_id) {
            $stmt = $conn->prepare("SELECT status FROM users WHERE id = ? AND id != ?");
            $stmt->execute([$user_id, $_SESSION['user_id']]);
            $current_status = $stmt->fetchColumn();
            
            if ($current_status) {
                $new_status = $current_status === 'active' ? 'inactive' : 'active';
                $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $user_id]);
                $success = "User status updated successfully";
            }
        } elseif ($action === 'delete_user' && $user_id) {
            // Check if user has tickets
            $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE client_id = ? OR assigned_to = ?");
            $stmt->execute([$user_id, $user_id]);
            $ticket_count = $stmt->fetchColumn();
            
            if ($ticket_count > 0) {
                $error = "Cannot delete user with existing tickets";
            } else {
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND id != ?");
                $stmt->execute([$user_id, $_SESSION['user_id']]);
                $success = "User deleted successfully";
            }
        }
    } catch (Exception $e) {
        $error = "Error performing action";
    }
}

// Get filter parameters
$role_filter = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

try {
    // Build query with filters
    $where_conditions = ["1=1"];
    $params = [];
    
    if ($role_filter) {
        $where_conditions[] = "role = ?";
        $params[] = $role_filter;
    }
    
    if ($status_filter) {
        $where_conditions[] = "status = ?";
        $params[] = $status_filter;
    }
    
    if ($search) {
        $where_conditions[] = "(name LIKE ? OR email LIKE ? OR office LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    // Get total count for pagination
    $count_query = "SELECT COUNT(*) FROM users $where_clause";
    $stmt = $conn->prepare($count_query);
    $stmt->execute($params);
    $total_users = $stmt->fetchColumn();
    $total_pages = ceil($total_users / $limit);
    
    // Get users with pagination
    $query = "
        SELECT u.*, 
        (SELECT COUNT(*) FROM tickets WHERE client_id = u.id) as client_tickets,
        (SELECT COUNT(*) FROM tickets WHERE assigned_to = u.id) as assigned_tickets,
        (SELECT COUNT(*) FROM tickets WHERE assigned_to = u.id AND status IN ('assigned', 'in_progress')) as active_tickets
        FROM users u 
        $where_clause
        ORDER BY u.role, 
                 CASE WHEN u.role = 'staff' THEN u.availability_status END DESC,
                 u.name
        LIMIT $limit OFFSET $offset
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    // Get role statistics
    $stmt = $conn->prepare("
        SELECT 
            role,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active
        FROM users 
        GROUP BY role
    ");
    $stmt->execute();
    $role_stats_raw = $stmt->fetchAll();
    
    // Convert to associative array
    $role_stats = [];
    foreach ($role_stats_raw as $stat) {
        $role_stats[$stat['role']] = [
            'total' => $stat['total'],
            'active' => $stat['active']
        ];
    }
    
} catch (Exception $e) {
    $error = "Error loading users";
    $users = [];
    $role_stats = [
        'admin' => ['total' => 0, 'active' => 0],
        'staff' => ['total' => 0, 'active' => 0],
        'client' => ['total' => 0, 'active' => 0]
    ];
}

include '../includes/header.php';
?>

<style>
    .stats-overview {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: var(--color-card);
        border-radius: 12px;
        border: 1px solid var(--color-border);
        padding: 1.5rem;
        text-align: center;
        transition: all 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        color: var(--color-primary);
        margin-bottom: 0.5rem;
    }

    .stat-label {
        color: var(--color-text-muted);
        font-weight: 500;
        text-transform: capitalize;
    }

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

    .users-table {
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

    .user-avatar {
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
        margin-right: 0.75rem;
    }

    .user-info {
        display: flex;
        align-items: center;
    }

    .user-details h6 {
        margin: 0 0 0.25rem;
        font-weight: 600;
        color: var(--color-text);
    }

    .user-details small {
        color: var(--color-text-muted);
        display: block;
    }

    .role-badge {
        padding: 0.375rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .role-admin {
        background: linear-gradient(135deg, var(--color-error), #DC2626);
        color: white;
    }

    .role-staff {
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        color: white;
    }

    .role-client {
        background: var(--color-success);
        color: white;
    }

    .status-toggle {
        background: none;
        border: none;
        padding: 0.25rem 0.5rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .status-active {
        background: rgba(16, 185, 129, 0.1);
        color: var(--color-success);
    }

    .status-inactive {
        background: rgba(107, 114, 128, 0.1);
        color: var(--color-text-muted);
    }

    .status-toggle:hover {
        transform: scale(1.05);
    }

    .action-btn {
        background: none;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        padding: 0.375rem;
        color: var(--color-text);
        cursor: pointer;
        transition: all 0.2s ease;
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .action-btn:hover {
        border-color: var(--color-primary);
        color: var(--color-primary);
    }

    .action-btn.danger:hover {
        border-color: var(--color-error);
        color: var(--color-error);
    }

    .ticket-stats {
        font-size: 0.8rem;
        color: var(--color-text-muted);
    }

    .ticket-stats .stat-item {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        margin-right: 1rem;
    }

    .alert {
        border-radius: 12px;
        border: none;
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
        font-weight: 500;
    }

    .alert-success {
        background: rgba(16, 185, 129, 0.1);
        color: var(--color-success);
        border-left: 4px solid var(--color-success);
    }

    .alert-danger {
        background: rgba(239, 68, 68, 0.1);
        color: var(--color-error);
        border-left: 4px solid var(--color-error);
    }

    /* Availability Badge Styles */
    .availability-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        padding: 0.375rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .availability-badge.available {
        background: rgba(16, 185, 129, 0.1);
        color: var(--color-success);
    }

    .availability-badge.unavailable {
        background: rgba(107, 114, 128, 0.1);
        color: var(--color-text-muted);
    }

    @media (max-width: 768px) {
        .filter-row {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .stats-overview {
            grid-template-columns: repeat(2, 1fr);
        }

        .table-responsive {
            border-radius: 12px;
        }

        .table th, .table td {
            padding: 0.75rem 0.5rem;
            font-size: 0.85rem;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            font-size: 0.8rem;
        }

        .table-header {
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }
    }
</style>

<?php if (isset($success)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $success; ?>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h2 mb-1">User Management</h1>
        <p class="text-muted mb-0">Manage system users and their access permissions</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="fas fa-user-plus me-2"></i>
        Add User
    </button>
</div>

<!-- Role Statistics -->
<div class="stats-overview">
    <div class="stat-card">
        <div class="stat-number"><?php echo ($role_stats['admin']['total'] ?? 0) + ($role_stats['staff']['total'] ?? 0) + ($role_stats['client']['total'] ?? 0); ?></div>
        <div class="stat-label">Total Users</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $role_stats['admin']['total'] ?? 0; ?></div>
        <div class="stat-label">Administrators</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $role_stats['staff']['total'] ?? 0; ?></div>
        <div class="stat-label">Staff Members</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $role_stats['client']['total'] ?? 0; ?></div>
        <div class="stat-label">Clients</div>
    </div>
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
                placeholder="Search users..."
                value="<?php echo htmlspecialchars($search); ?>"
                onkeypress="if(event.key==='Enter') searchUsers()"
            >
        </div>
        
        <select class="filter-select" onchange="filterByRole(this.value)">
            <option value="">All Roles</option>
            <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
            <option value="staff" <?php echo $role_filter === 'staff' ? 'selected' : ''; ?>>Staff</option>
            <option value="client" <?php echo $role_filter === 'client' ? 'selected' : ''; ?>>Client</option>
        </select>
        
        <select class="filter-select" onchange="filterByStatus(this.value)">
            <option value="">All Status</option>
            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
    </div>
</div>

<!-- Users Table -->
<div class="users-table">
    <div class="table-header">
        <h5 class="mb-0">
            System Users
            <span class="badge bg-secondary ms-2"><?php echo $total_users; ?></span>
        </h5>
        
        <?php if ($search || $role_filter || $status_filter): ?>
            <a href="users.php" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-times me-1"></i>
                Clear Filters
            </a>
        <?php endif; ?>
    </div>
    
    <?php if (empty($users)): ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <h5>No users found</h5>
            <p>No users match your current filters</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Office</th>
                        <th>Tickets</th>
                        <th>Status</th>
                        <th>Availability</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <?php echo strtoupper(substr($user['name'], 0, 2)); ?>
                                    </div>
                                    <div class="user-details">
                                        <h6><?php echo htmlspecialchars($user['name']); ?></h6>
                                        <small><?php echo htmlspecialchars($user['email']); ?></small>
                                    </div>
                                </div>
                            </td>
                            
                            <td>
                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            
                            <td>
                                <?php echo htmlspecialchars($user['office'] ?? 'Not specified'); ?>
                            </td>
                            
                            <td>
                                <div class="ticket-stats">
                                    <?php if ($user['role'] === 'client'): ?>
                                        <div class="stat-item">
                                            <i class="fas fa-ticket-alt"></i>
                                            <?php echo $user['client_tickets']; ?> requests
                                        </div>
                                    <?php elseif ($user['role'] === 'staff'): ?>
                                        <div class="stat-item">
                                            <i class="fas fa-tasks"></i>
                                            <?php echo $user['assigned_tickets']; ?> total
                                        </div>
                                        <div class="stat-item">
                                            <i class="fas fa-clock text-warning"></i>
                                            <?php echo $user['active_tickets']; ?> active
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            
                            <td>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <button 
                                        class="status-toggle status-<?php echo $user['status']; ?>" 
                                        onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo $user['status']; ?>')"
                                    >
                                        <?php echo ucfirst($user['status']); ?>
                                    </button>
                                <?php else: ?>
                                    <span class="badge bg-success">Current User</span>
                                <?php endif; ?>
                            </td>
                            
                            <td>
                                <?php if ($user['role'] === 'staff'): ?>
                                    <span class="availability-badge <?php echo $user['availability_status']; ?>">
                                        <i class="fas <?php echo $user['availability_status'] === 'available' ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>
                                        <?php echo ucfirst($user['availability_status']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            
                            <td>
                                <div style="font-size: 0.85rem;">
                                    <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                </div>
                            </td>
                            
                            <td>
                                <div class="d-flex gap-1">
                                    <button class="action-btn" onclick="editUser(<?php echo $user['id']; ?>)" title="Edit User">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <button class="action-btn danger" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name']); ?>')" title="Delete User">
                                            <i class="fas fa-trash"></i>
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
        <nav aria-label="Users pagination">
            <ul class="pagination">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page-1; ?><?php echo $role_filter ? '&role='.$role_filter : ''; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo $role_filter ? '&role='.$role_filter : ''; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?php echo $page+1; ?><?php echo $role_filter ? '&role='.$role_filter : ''; ?><?php echo $status_filter ? '&status='.$status_filter : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
<?php endif; ?>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="add-user.php">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="userName" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="userName" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="userEmail" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="userEmail" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label for="userRole" class="form-label">Role</label>
                            <select class="form-select" id="userRole" name="role" required>
                                <option value="">Choose role...</option>
                                <option value="admin">Administrator</option>
                                <option value="staff">Staff Member</option>
                                <option value="client">Client</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="userOffice" class="form-label">Office/Department</label>
                            <input type="text" class="form-control" id="userOffice" name="office">
                        </div>
                        <div class="col-md-6">
                            <label for="userPhone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="userPhone" name="phone">
                        </div>
                        <div class="col-md-6">
                            <label for="userPassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="userPassword" name="password" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function toggleUserStatus(userId, currentStatus) {
        const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
        const action = newStatus === 'active' ? 'activate' : 'deactivate';
        
        if (confirm(`Are you sure you want to ${action} this user?`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="user_id" value="${userId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function deleteUser(userId, userName) {
        if (confirm(`Are you sure you want to delete user "${userName}"? This action cannot be undone.`)) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="user_id" value="${userId}">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }

    function editUser(userId) {
        // This would open an edit modal - for now, redirect to edit page
        window.location.href = `edit-user.php?id=${userId}`;
    }

    function searchUsers() {
        const searchInput = document.querySelector('.search-input');
        const searchValue = searchInput.value.trim();
        
        updateURL({ search: searchValue || null });
    }

    function filterByRole(role) {
        updateURL({ role: role || null });
    }

    function filterByStatus(status) {
        updateURL({ status: status || null });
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
            searchUsers();
        }, 1000);
    });

    // Auto-hide alerts
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 300);
        });
    }, 5000);
</script>

<?php include '../includes/footer.php'; ?> 