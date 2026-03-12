<?php
require_once '../config/database.php';
checkAuth('admin');

$user_id = intval($_GET['id'] ?? 0);

if (!$user_id) {
    redirectTo('users.php');
}

$error = '';
$success = '';

// Get user details
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        redirectTo('users.php');
    }
} catch (Exception $e) {
    redirectTo('users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $office = sanitizeInput($_POST['office'] ?? '');
    $role = sanitizeInput($_POST['role'] ?? '');
    $status = sanitizeInput($_POST['status'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($role) || empty($status)) {
        $error = 'Please fill in all required fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (!in_array($role, ['client', 'staff', 'admin'])) {
        $error = 'Invalid role selected';
    } elseif (!in_array($status, ['active', 'inactive'])) {
        $error = 'Invalid status selected';
    } elseif ($password && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password && $password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        try {
            // Check if email already exists (excluding current user)
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            
            if ($stmt->fetch()) {
                $error = 'Email address is already registered';
            } else {
                // Update user
                if ($password) {
                    // Update with new password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, phone = ?, office = ?, role = ?, status = ?, password = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $result = $stmt->execute([$name, $email, $phone, $office, $role, $status, $hashed_password, $user_id]);
                } else {
                    // Update without changing password
                    $stmt = $conn->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, phone = ?, office = ?, role = ?, status = ?, updated_at = NOW()
                        WHERE id = ?
                    ");
                    $result = $stmt->execute([$name, $email, $phone, $office, $role, $status, $user_id]);
                }
                
                if ($result) {
                    $success = 'User updated successfully!';
                    // Refresh user data
                    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $user = $stmt->fetch();
                } else {
                    $error = 'Error updating user. Please try again.';
                }
            }
        } catch (Exception $e) {
            $error = 'Database error occurred';
        }
    }
}

$page_title = 'Edit User - ' . $user['name'];
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Users', 'url' => 'users.php'],
    ['title' => 'Edit User']
];

include '../includes/header.php';
?>

<style>
    .edit-user-container {
        max-width: 800px;
        margin: 0 auto;
    }

    .form-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        padding: 2rem;
    }

    .user-header {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 2rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid var(--color-border);
    }

    .user-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 2rem;
    }

    .user-info h3 {
        margin-bottom: 0.25rem;
        color: var(--color-text);
    }

    .user-info .text-muted {
        font-size: 0.9rem;
    }

    .form-section {
        margin-bottom: 2rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid var(--color-border);
    }

    .form-section:last-child {
        border-bottom: none;
        margin-bottom: 0;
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

    .form-floating {
        margin-bottom: 1.5rem;
    }

    .form-control, .form-select {
        border-radius: 12px;
        border: 2px solid var(--color-border);
        padding: 1rem;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--color-primary);
        box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.25);
    }

    .role-options {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1rem;
        margin-top: 0.5rem;
    }

    .role-option {
        border: 2px solid var(--color-border);
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background: var(--color-bg);
    }

    .role-option:hover {
        border-color: var(--color-primary);
        background: rgba(99, 102, 241, 0.1);
    }

    .role-option.selected {
        border-color: var(--color-primary);
        background: rgba(99, 102, 241, 0.1);
        color: var(--color-primary);
    }

    .status-options {
        display: flex;
        gap: 1rem;
        margin-top: 0.5rem;
    }

    .status-option {
        flex: 1;
        border: 2px solid var(--color-border);
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background: var(--color-bg);
    }

    .status-option:hover {
        border-color: var(--color-primary);
    }

    .status-option.selected {
        border-color: var(--color-primary);
        background: rgba(99, 102, 241, 0.1);
        color: var(--color-primary);
    }

    .status-option.active.selected {
        border-color: var(--color-success);
        background: rgba(16, 185, 129, 0.1);
        color: var(--color-success);
    }

    .status-option.inactive.selected {
        border-color: var(--color-error);
        background: rgba(239, 68, 68, 0.1);
        color: var(--color-error);
    }

    .password-section {
        background: var(--color-bg);
        border-radius: 12px;
        padding: 1.5rem;
        border: 1px solid var(--color-border);
    }

    .password-toggle-btn {
        background: none;
        border: 2px solid var(--color-border);
        border-radius: 8px;
        padding: 0.5rem 1rem;
        color: var(--color-primary);
        font-size: 0.9rem;
        transition: all 0.3s ease;
        margin-bottom: 1rem;
    }

    .password-toggle-btn:hover {
        border-color: var(--color-primary);
        background: rgba(99, 102, 241, 0.1);
    }

    .btn-update {
        background: linear-gradient(135deg, var(--color-success), #10b981);
        border: none;
        border-radius: 12px;
        padding: 0.875rem 2rem;
        font-weight: 600;
        color: white;
        font-size: 1rem;
        transition: all 0.3s ease;
        width: 100%;
    }

    .btn-update:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
        color: white;
    }

    .btn-update:disabled {
        background: var(--color-border);
        color: var(--color-text-muted);
        transform: none;
        box-shadow: none;
    }

    @media (max-width: 768px) {
        .form-card {
            padding: 1.5rem;
            margin: 0 0.5rem;
        }

        .user-header {
            flex-direction: column;
            text-align: center;
        }

        .role-options {
            grid-template-columns: 1fr;
        }

        .status-options {
            flex-direction: column;
        }
    }
</style>

<div class="edit-user-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h2 mb-1">Edit User</h1>
            <p class="text-muted mb-0">Modify user account information and permissions</p>
        </div>
        <a href="users.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>
            Back to Users
        </a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="form-card">
        <!-- User Header -->
        <div class="user-header">
            <div class="user-avatar">
                <?php echo strtoupper(substr($user['name'], 0, 2)); ?>
            </div>
            <div class="user-info">
                <h3><?php echo htmlspecialchars($user['name']); ?></h3>
                <p class="text-muted mb-1"><?php echo htmlspecialchars($user['email']); ?></p>
                <span class="badge <?php echo $user['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?>">
                    <?php echo ucfirst($user['status']); ?>
                </span>
                <span class="badge bg-primary ms-2">
                    <?php echo ucfirst($user['role']); ?>
                </span>
            </div>
        </div>

        <form method="POST" id="editUserForm">
            <!-- Basic Information -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fas fa-id-card"></i>
                    Basic Information
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            <label for="name">Full Name *</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            <label for="email">Email Address *</label>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            <label for="phone">Phone Number</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="office" name="office" 
                                   value="<?php echo htmlspecialchars($user['office'] ?? ''); ?>">
                            <label for="office">Office/Department</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Role Selection -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fas fa-user-tag"></i>
                    User Role
                </div>

                <input type="hidden" name="role" id="selectedRole" value="<?php echo $user['role']; ?>">
                
                <div class="role-options">
                    <div class="role-option <?php echo $user['role'] === 'client' ? 'selected' : ''; ?>" onclick="selectRole('client')">
                        <i class="fas fa-user role-icon"></i>
                        <div class="role-name">Client</div>
                        <div class="role-desc">Can submit and track service requests</div>
                    </div>
                    
                    <div class="role-option <?php echo $user['role'] === 'staff' ? 'selected' : ''; ?>" onclick="selectRole('staff')">
                        <i class="fas fa-user-tie role-icon"></i>
                        <div class="role-name">Staff</div>
                        <div class="role-desc">Can manage assigned tickets and provide support</div>
                    </div>
                    
                    <div class="role-option <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>" onclick="selectRole('admin')">
                        <i class="fas fa-user-shield role-icon"></i>
                        <div class="role-name">Administrator</div>
                        <div class="role-desc">Full system access and user management</div>
                    </div>
                </div>
            </div>

            <!-- Account Status -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fas fa-toggle-on"></i>
                    Account Status
                </div>

                <input type="hidden" name="status" id="selectedStatus" value="<?php echo $user['status']; ?>">
                
                <div class="status-options">
                    <div class="status-option active <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>" onclick="selectStatus('active')">
                        <i class="fas fa-check-circle fa-lg mb-2"></i>
                        <div class="fw-bold">Active</div>
                        <div class="small">User can login and access system</div>
                    </div>
                    
                    <div class="status-option inactive <?php echo $user['status'] === 'inactive' ? 'selected' : ''; ?>" onclick="selectStatus('inactive')">
                        <i class="fas fa-ban fa-lg mb-2"></i>
                        <div class="fw-bold">Inactive</div>
                        <div class="small">User cannot login or access system</div>
                    </div>
                </div>
            </div>

            <!-- Password Section -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fas fa-lock"></i>
                    Password (Optional)
                </div>

                <div class="password-section">
                    <button type="button" class="password-toggle-btn" onclick="togglePasswordSection()">
                        <i class="fas fa-key me-2"></i>
                        <span id="passwordToggleText">Change Password</span>
                    </button>

                    <div id="passwordFields" style="display: none;">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="password" class="form-control" id="password" name="password">
                                    <label for="password">New Password</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                    <label for="confirm_password">Confirm Password</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Leave password fields empty to keep current password unchanged.
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-3">
                <button type="submit" class="btn-update" id="updateBtn">
                    <i class="fas fa-save me-2"></i>
                    Update User
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function selectRole(role) {
        document.querySelectorAll('.role-option').forEach(option => {
            option.classList.remove('selected');
        });
        
        document.querySelector(`.role-option:nth-child(${role === 'client' ? '1' : role === 'staff' ? '2' : '3'})`).classList.add('selected');
        document.getElementById('selectedRole').value = role;
    }

    function selectStatus(status) {
        document.querySelectorAll('.status-option').forEach(option => {
            option.classList.remove('selected');
        });
        
        document.querySelector(`.status-option.${status}`).classList.add('selected');
        document.getElementById('selectedStatus').value = status;
    }

    function togglePasswordSection() {
        const passwordFields = document.getElementById('passwordFields');
        const toggleText = document.getElementById('passwordToggleText');
        
        if (passwordFields.style.display === 'none') {
            passwordFields.style.display = 'block';
            toggleText.textContent = 'Cancel Password Change';
        } else {
            passwordFields.style.display = 'none';
            toggleText.textContent = 'Change Password';
            document.getElementById('password').value = '';
            document.getElementById('confirm_password').value = '';
        }
    }

    // Form submission with loading state
    document.getElementById('editUserForm').addEventListener('submit', function(e) {
        const updateBtn = document.getElementById('updateBtn');
        updateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Updating User...';
        updateBtn.disabled = true;
    });

    // Password validation
    document.getElementById('password').addEventListener('input', function() {
        const password = this.value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (password && password.length < 6) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
        
        if (confirmPassword && password !== confirmPassword) {
            document.getElementById('confirm_password').classList.add('is-invalid');
        } else {
            document.getElementById('confirm_password').classList.remove('is-invalid');
        }
    });

    document.getElementById('confirm_password').addEventListener('input', function() {
        const password = document.getElementById('password').value;
        const confirmPassword = this.value;
        
        if (confirmPassword && password !== confirmPassword) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
    });
</script>

<?php include '../includes/footer.php'; ?> 