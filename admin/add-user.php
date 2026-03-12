<?php
require_once '../config/database.php';
checkAuth('admin');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $office = sanitizeInput($_POST['office'] ?? '');
    $role = sanitizeInput($_POST['role'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($name) || empty($email) || empty($role) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (!in_array($role, ['client', 'staff', 'admin'])) {
        $error = 'Invalid role selected';
    } else {
        try {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = 'Email address is already registered';
            } else {
                // Create user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $conn->prepare("
                    INSERT INTO users (name, email, phone, office, role, password, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())
                ");
                
                if ($stmt->execute([$name, $email, $phone, $office, $role, $hashed_password])) {
                    $success = 'User created successfully!';
                    // Clear form data
                    $name = $email = $phone = $office = $role = '';
                } else {
                    $error = 'Error creating user. Please try again.';
                }
            }
        } catch (Exception $e) {
            $error = 'Database error occurred';
        }
    }
}

$page_title = 'Add New User';
$breadcrumbs = [
    ['title' => 'Dashboard', 'url' => 'dashboard.php'],
    ['title' => 'Users', 'url' => 'users.php'],
    ['title' => 'Add User']
];

include '../includes/header.php';
?>

<style>
    .add-user-container {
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

    .form-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--color-text);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .form-subtitle {
        color: var(--color-text-muted);
        margin-bottom: 2rem;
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

    .form-label {
        font-weight: 600;
        color: var(--color-text);
        margin-bottom: 0.5rem;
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

    .role-icon {
        font-size: 1.5rem;
        margin-bottom: 0.5rem;
        display: block;
    }

    .role-name {
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .role-desc {
        font-size: 0.85rem;
        color: var(--color-text-muted);
    }

    .password-requirements {
        background: var(--color-bg);
        border-radius: 8px;
        padding: 1rem;
        margin-top: 0.5rem;
    }

    .requirement {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.85rem;
        margin-bottom: 0.25rem;
    }

    .requirement:last-child {
        margin-bottom: 0;
    }

    .requirement.valid {
        color: var(--color-success);
    }

    .requirement.invalid {
        color: var(--color-error);
    }

    .btn-create {
        background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
        border: none;
        border-radius: 12px;
        padding: 0.875rem 2rem;
        font-weight: 600;
        color: white;
        font-size: 1rem;
        transition: all 0.3s ease;
        width: 100%;
    }

    .btn-create:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
        color: white;
    }

    @media (max-width: 768px) {
        .form-card {
            padding: 1.5rem;
            margin: 0 0.5rem;
        }

        .role-options {
            grid-template-columns: 1fr;
        }

        .form-title {
            font-size: 1.25rem;
        }
    }
</style>

<div class="add-user-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h2 mb-1">Add New User</h1>
            <p class="text-muted mb-0">Create a new user account for the system</p>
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
        <div class="form-title">
            <i class="fas fa-user-plus"></i>
            User Information
        </div>
        <p class="form-subtitle">Fill in the details below to create a new user account</p>

        <form method="POST" id="addUserForm" autocomplete="off">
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
                                   value="<?php echo htmlspecialchars($name ?? ''); ?>" autocomplete="off" required>
                            <label for="name">Full Name *</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($email ?? ''); ?>" autocomplete="off" required>
                            <label for="email">Email Address *</label>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($phone ?? ''); ?>">
                            <label for="phone">Phone Number</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="office" name="office" 
                                   value="<?php echo htmlspecialchars($office ?? ''); ?>">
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

                <input type="hidden" name="role" id="selectedRole" value="<?php echo htmlspecialchars($role ?? ''); ?>">
                
                <div class="role-options">
                    <div class="role-option <?php echo ($role ?? '') === 'client' ? 'selected' : ''; ?>" onclick="selectRole('client')">
                        <i class="fas fa-user role-icon"></i>
                        <div class="role-name">Client</div>
                        <div class="role-desc">Can submit and track service requests</div>
                    </div>
                    
                    <div class="role-option <?php echo ($role ?? '') === 'staff' ? 'selected' : ''; ?>" onclick="selectRole('staff')">
                        <i class="fas fa-user-tie role-icon"></i>
                        <div class="role-name">Staff</div>
                        <div class="role-desc">Can manage assigned tickets and provide support</div>
                    </div>
                    
                    <div class="role-option <?php echo ($role ?? '') === 'admin' ? 'selected' : ''; ?>" onclick="selectRole('admin')">
                        <i class="fas fa-user-shield role-icon"></i>
                        <div class="role-name">Administrator</div>
                        <div class="role-desc">Full system access and user management</div>
                    </div>
                </div>
            </div>

            <!-- Password -->
            <div class="form-section">
                <div class="section-title">
                    <i class="fas fa-lock"></i>
                    Account Security
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" required>
                            <label for="password">Password *</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                            <label for="confirm_password">Confirm Password *</label>
                        </div>
                    </div>
                </div>

                <div class="password-requirements">
                    <h6 class="mb-2">
                        <i class="fas fa-shield-alt me-2"></i>
                        Password Requirements
                    </h6>
                    <div class="requirement" id="req-length">
                        <i class="fas fa-times"></i>
                        At least 6 characters long
                    </div>
                    <div class="requirement" id="req-match">
                        <i class="fas fa-times"></i>
                        Passwords match
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-create" id="createBtn" disabled>
                <i class="fas fa-user-plus me-2"></i>
                Create User Account
            </button>
        </form>
    </div>
</div>

<script>
    function selectRole(role) {
        // Remove selected class from all options
        document.querySelectorAll('.role-option').forEach(option => {
            option.classList.remove('selected');
        });
        
        // Add selected class to clicked option
        document.querySelector(`.role-option:nth-child(${role === 'client' ? '1' : role === 'staff' ? '2' : '3'})`).classList.add('selected');
        
        // Update hidden input
        document.getElementById('selectedRole').value = role;
        
        // Update form validation
        validateForm();
    }

    function validateForm() {
        const name = document.getElementById('name').value.trim();
        const email = document.getElementById('email').value.trim();
        const role = document.getElementById('selectedRole').value;
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        const isValid = name && email && role && password.length >= 6 && password === confirmPassword;
        
        document.getElementById('createBtn').disabled = !isValid;
        
        // Update password requirements
        const lengthReq = document.getElementById('req-length');
        const matchReq = document.getElementById('req-match');
        
        if (password.length >= 6) {
            lengthReq.classList.add('valid');
            lengthReq.classList.remove('invalid');
            lengthReq.querySelector('i').className = 'fas fa-check';
        } else {
            lengthReq.classList.add('invalid');
            lengthReq.classList.remove('valid');
            lengthReq.querySelector('i').className = 'fas fa-times';
        }
        
        if (password && confirmPassword && password === confirmPassword) {
            matchReq.classList.add('valid');
            matchReq.classList.remove('invalid');
            matchReq.querySelector('i').className = 'fas fa-check';
        } else {
            matchReq.classList.add('invalid');
            matchReq.classList.remove('valid');
            matchReq.querySelector('i').className = 'fas fa-times';
        }
    }

    // Add event listeners
    document.addEventListener('DOMContentLoaded', function() {
        const inputs = ['name', 'email', 'password', 'confirm_password'];
        inputs.forEach(inputId => {
            document.getElementById(inputId).addEventListener('input', validateForm);
        });
        
        // Initial validation
        validateForm();
    });

    // Form submission with loading state
    document.getElementById('addUserForm').addEventListener('submit', function(e) {
        const createBtn = document.getElementById('createBtn');
        createBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Creating User...';
        createBtn.disabled = true;
    });
</script>

<?php include '../includes/footer.php'; ?> 