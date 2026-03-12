<?php
require_once '../config/database.php';
checkAuth('client');

$page_title = 'Profile Settings';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Profile']
];

$error = '';
$success = '';

// Get current user data
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user) {
        session_destroy();
        redirectTo('../login.php');
    }
} catch (Exception $e) {
    $error = "Error loading profile data";
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        $office = sanitizeInput($_POST['office']);
        $phone = sanitizeInput($_POST['phone']);
        
        if (empty($name) || empty($email)) {
            $error = 'Name and email are required';
        } else {
            try {
                // Check if email exists for other users
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $_SESSION['user_id']]);
                
                if ($stmt->fetch()) {
                    $error = 'Email address is already in use';
                } else {
                    // Update profile
                    $stmt = $conn->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, office = ?, phone = ?, updated_at = NOW() 
                        WHERE id = ?
                    ");
                    
                    if ($stmt->execute([$name, $email, $office, $phone, $_SESSION['user_id']])) {
                        $_SESSION['user_name'] = $name;
                        $_SESSION['user_email'] = $email;
                        $success = 'Profile updated successfully';
                        
                        // Refresh user data
                        $user['name'] = $name;
                        $user['email'] = $email;
                        $user['office'] = $office;
                        $user['phone'] = $phone;
                    } else {
                        $error = 'Failed to update profile';
                    }
                }
            } catch (Exception $e) {
                $error = 'An error occurred while updating profile';
            }
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters long';
        } else {
            try {
                // Verify current password
                if (password_verify($current_password, $user['password'])) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
                    
                    if ($stmt->execute([$hashed_password, $_SESSION['user_id']])) {
                        $success = 'Password changed successfully';
                    } else {
                        $error = 'Failed to change password';
                    }
                } else {
                    $error = 'Current password is incorrect';
                }
            } catch (Exception $e) {
                $error = 'An error occurred while changing password';
            }
        }
    }
}

include '../includes/header.php';
?>

<style>
    .profile-container {
        max-width: 800px;
        margin: 0 auto;
    }

    .profile-header {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        padding: 2rem;
        margin-bottom: 2rem;
        text-align: center;
    }

    .profile-avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 2.5rem;
        margin: 0 auto 1rem;
    }

    .profile-name {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--color-text);
        margin-bottom: 0.5rem;
    }

    .profile-role {
        display: inline-block;
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.875rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .settings-card {
        background: var(--color-card);
        border-radius: 16px;
        border: 1px solid var(--color-border);
        box-shadow: var(--shadow-sm);
        margin-bottom: 2rem;
    }

    .card-header {
        padding: 1.5rem 2rem 1rem;
        border-bottom: 1px solid var(--color-border);
    }

    .card-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--color-text);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .card-subtitle {
        color: var(--color-text-muted);
        font-size: 0.9rem;
        margin: 0.5rem 0 0;
    }

    .card-body {
        padding: 2rem;
    }

    .form-floating {
        margin-bottom: 1.5rem;
    }

    .form-control, .form-select {
        background: var(--color-bg);
        border: 2px solid var(--color-border);
        border-radius: 12px;
        color: var(--color-text);
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus, .form-select:focus {
        background: var(--color-card);
        border-color: var(--color-primary);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        color: var(--color-text);
    }

    .form-floating label {
        color: var(--color-text-muted);
        font-weight: 500;
    }

    .btn-update {
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        border: none;
        border-radius: 12px;
        color: white;
        font-weight: 600;
        padding: 0.75rem 2rem;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .btn-update:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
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

    .password-toggle {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: var(--color-text-muted);
        cursor: pointer;
        font-size: 1.1rem;
        z-index: 5;
    }

    .password-toggle:hover {
        color: var(--color-primary);
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        margin-top: 1.5rem;
    }

    .stat-item {
        background: var(--color-bg);
        border-radius: 12px;
        padding: 1rem;
        text-align: center;
        border: 1px solid var(--color-border);
    }

    .stat-number {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--color-primary);
        margin-bottom: 0.25rem;
    }

    .stat-label {
        color: var(--color-text-muted);
        font-size: 0.8rem;
        font-weight: 500;
    }

    @media (max-width: 768px) {
        .profile-header, .card-header, .card-body {
            padding: 1.5rem 1rem;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            font-size: 2rem;
        }

        .profile-name {
            font-size: 1.25rem;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>

<div class="profile-container">
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-avatar">
            <?php echo strtoupper(substr($user['name'], 0, 2)); ?>
        </div>
        <h2 class="profile-name"><?php echo htmlspecialchars($user['name']); ?></h2>
        <div class="profile-role"><?php echo ucfirst($user['role']); ?></div>
        
        <?php if ($_SESSION['user_role'] === 'client'): ?>
            <?php
            try {
                $stmt = $conn->prepare("
                    SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status IN ('submitted', 'pending') THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status IN ('assigned', 'in_progress') THEN 1 ELSE 0 END) as active,
                        SUM(CASE WHEN status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as completed
                    FROM tickets WHERE client_id = ?
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $stats = $stmt->fetch();
            } catch (Exception $e) {
                $stats = ['total' => 0, 'pending' => 0, 'active' => 0, 'completed' => 0];
            }
            ?>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Requests</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['pending']; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['active']; ?></div>
                    <div class="stat-label">Active</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['completed']; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>
        <?php elseif ($_SESSION['user_role'] === 'staff'): ?>
            <?php
            try {
                $stmt = $conn->prepare("
                    SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
                        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                        SUM(CASE WHEN status IN ('resolved', 'completed', 'confirmed', 'closed') THEN 1 ELSE 0 END) as completed
                    FROM tickets WHERE assigned_to = ?
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $stats = $stmt->fetch();
            } catch (Exception $e) {
                $stats = ['total' => 0, 'assigned' => 0, 'in_progress' => 0, 'completed' => 0];
            }
            ?>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Assigned</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['assigned']; ?></div>
                    <div class="stat-label">New</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['in_progress']; ?></div>
                    <div class="stat-label">In Progress</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $stats['completed']; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Profile Information -->
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-user"></i>
                Profile Information
            </h3>
            <p class="card-subtitle">Update your personal information and contact details</p>
        </div>
        <div class="card-body">
            <form method="POST" id="profileForm">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input 
                                type="text" 
                                class="form-control" 
                                id="name" 
                                name="name" 
                                placeholder="Full Name"
                                value="<?php echo htmlspecialchars($user['name']); ?>"
                                required
                            >
                            <label for="name">Full Name</label>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input 
                                type="email" 
                                class="form-control" 
                                id="email" 
                                name="email" 
                                placeholder="Email Address"
                                value="<?php echo htmlspecialchars($user['email']); ?>"
                                required
                            >
                            <label for="email">Email Address</label>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input 
                                type="text" 
                                class="form-control" 
                                id="office" 
                                name="office" 
                                placeholder="Office/Department"
                                value="<?php echo htmlspecialchars($user['office'] ?? ''); ?>"
                            >
                            <label for="office">Office/Department</label>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input 
                                type="tel" 
                                class="form-control" 
                                id="phone" 
                                name="phone" 
                                placeholder="Phone Number"
                                value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                            >
                            <label for="phone">Phone Number</label>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid mt-4">
                    <button type="submit" class="btn-update">
                        <i class="fas fa-save me-2"></i>
                        Update Profile
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Change Password -->
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-lock"></i>
                Change Password
            </h3>
            <p class="card-subtitle">Update your account password for better security</p>
        </div>
        <div class="card-body">
            <form method="POST" id="passwordForm">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-floating position-relative">
                    <input 
                        type="password" 
                        class="form-control" 
                        id="current_password" 
                        name="current_password" 
                        placeholder="Current Password"
                        required
                    >
                    <label for="current_password">Current Password</label>
                    <button type="button" class="password-toggle" onclick="togglePassword('current_password', this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <div class="form-floating position-relative">
                    <input 
                        type="password" 
                        class="form-control" 
                        id="new_password" 
                        name="new_password" 
                        placeholder="New Password"
                        required
                    >
                    <label for="new_password">New Password</label>
                    <button type="button" class="password-toggle" onclick="togglePassword('new_password', this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <div class="form-floating position-relative">
                    <input 
                        type="password" 
                        class="form-control" 
                        id="confirm_password" 
                        name="confirm_password" 
                        placeholder="Confirm New Password"
                        required
                    >
                    <label for="confirm_password">Confirm New Password</label>
                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                
                <div class="d-grid">
                    <button type="submit" class="btn-update">
                        <i class="fas fa-key me-2"></i>
                        Change Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Account Information -->
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle"></i>
                Account Information
            </h3>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label">Account Status</div>
                        <div class="info-value">
                            <span class="badge bg-success">Active</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label">Last Updated</div>
                        <div class="info-value"><?php echo date('M j, Y g:i A', strtotime($user['updated_at'])); ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-item">
                        <div class="info-label">User ID</div>
                        <div class="info-value">#<?php echo str_pad($user['id'], 6, '0', STR_PAD_LEFT); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassword(inputId, button) {
        const passwordInput = document.getElementById(inputId);
        const icon = button.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.className = 'fas fa-eye-slash';
        } else {
            passwordInput.type = 'password';
            icon.className = 'fas fa-eye';
        }
    }

    // Password confirmation validation
    document.getElementById('confirm_password').addEventListener('input', function() {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = this.value;
        
        if (confirmPassword && newPassword !== confirmPassword) {
            this.setCustomValidity('Passwords do not match');
        } else {
            this.setCustomValidity('');
        }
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