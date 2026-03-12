<?php
require_once 'config/database.php';

// If user is already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['user_role']) {
        case 'admin':
            redirectTo('admin/dashboard.php');
            break;
        case 'staff':
            redirectTo('staff/dashboard.php');
            break;
        case 'client':
            redirectTo('client/dashboard.php');
            break;
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $office = sanitizeInput($_POST['office']);
    $phone = sanitizeInput($_POST['phone']);
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        try {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = 'Email address already registered';
            } else {
                // Create new user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, office, phone) VALUES (?, ?, ?, 'client', ?, ?)");
                
                if ($stmt->execute([$name, $email, $hashed_password, $office, $phone])) {
                    $success = 'Account created successfully! You can now login.';
                } else {
                    $error = 'An error occurred while creating your account';
                }
            }
        } catch (Exception $e) {
            $error = 'An error occurred. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Register - ICT Service Request System | ASC-Luna Campus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?php echo getAssetUrl('assets/css/mobile-fixes.css'); ?>" rel="stylesheet">
    
    <style>
        :root {
            --color-bg: #F9FAFB;
            --color-card: #FFFFFF;
            --color-text: #111827;
            --color-text-muted: #6B7280;
            --color-primary: #6366F1;
            --color-accent: #8B5CF6;
            --color-success: #10B981;
            --color-warning: #F59E0B;
            --color-error: #EF4444;
            --color-border: #E5E7EB;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        [data-theme="dark"] {
            --color-bg: #1E1E2F;
            --color-card: #2C2C3C;
            --color-text: #F9FAFB;
            --color-text-muted: #9CA3AF;
            --color-border: #374151;
        }

        * {
            transition: all 0.3s ease-in-out;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--color-bg);
            color: var(--color-text);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--color-primary)15, var(--color-accent)15);
            z-index: -1;
        }

        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-card {
            background: var(--color-card);
            border-radius: 20px;
            box-shadow: var(--shadow-xl);
            padding: 2.5rem;
            width: 100%;
            max-width: 500px;
            border: 1px solid var(--color-border);
            position: relative;
            backdrop-filter: blur(10px);
            margin: 20px 0;
        }

        .logo {
            text-align: center;
            margin-bottom: 2rem;
        }

        .logo i {
            font-size: 3rem;
            background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
            display: block;
        }

        .logo h1 {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
            color: var(--color-text);
        }

        .logo p {
            color: var(--color-text-muted);
            font-size: 0.9rem;
            margin: 0.5rem 0 0;
        }

        .form-floating {
            margin-bottom: 1.25rem;
            position: relative;
        }

        .form-control {
            background: var(--color-bg);
            border: 2px solid var(--color-border);
            border-radius: 12px;
            color: var(--color-text);
            font-size: 1rem;
            height: 3.5rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            background: var(--color-card);
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
            color: var(--color-text);
        }

        .form-floating label {
            color: var(--color-text-muted);
            font-weight: 500;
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

        .btn-register {
            background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 600;
            height: 3.5rem;
            font-size: 1rem;
            width: 100%;
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .btn-register .spinner-border {
            width: 1.2rem;
            height: 1.2rem;
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--color-error);
            border-left: 4px solid var(--color-error);
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--color-success);
            border-left: 4px solid var(--color-success);
        }

        .links {
            text-align: center;
            margin-top: 1.5rem;
        }

        .links a {
            color: var(--color-primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .links a:hover {
            color: var(--color-accent);
            text-decoration: underline;
        }

        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--color-card);
            border: 2px solid var(--color-border);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow-md);
            color: var(--color-text);
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }

        .theme-toggle:hover {
            transform: scale(1.1);
            box-shadow: var(--shadow-lg);
        }

        .row.g-3 > * {
            padding-left: 0.5rem;
            padding-right: 0.5rem;
        }

        @media (max-width: 576px) {
            .register-card {
                padding: 2rem 1.5rem;
                margin: 0.5rem;
                border-radius: 16px;
                max-width: calc(100vw - 1rem);
            }

            .logo i {
                font-size: 2.5rem;
            }

            .logo h1 {
                font-size: 1.2rem;
            }

            .row.g-3 > * {
                padding-left: 0;
                padding-right: 0;
            }

            .register-container {
                padding: 10px;
            }
        }

        @media (max-width: 480px) {
            .register-card {
                padding: 1.5rem 1rem;
                margin: 0.25rem;
            }

            .theme-toggle {
                width: 45px;
                height: 45px;
                top: 15px;
                right: 15px;
                font-size: 1.1rem;
            }

            .form-control {
                height: 3rem;
                font-size: 0.95rem;
            }

            .btn-register {
                height: 3rem;
                font-size: 0.95rem;
            }
        }

        .password-strength {
            margin-top: 0.5rem;
            font-size: 0.875rem;
        }

        .strength-bar {
            height: 4px;
            border-radius: 2px;
            background: var(--color-border);
            margin-top: 0.25rem;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-weak { background: var(--color-error); width: 25%; }
        .strength-fair { background: var(--color-warning); width: 50%; }
        .strength-good { background: var(--color-primary); width: 75%; }
        .strength-strong { background: var(--color-success); width: 100%; }
    </style>
</head>
<body>
    <div class="theme-toggle" onclick="toggleTheme()">
        <i class="fas fa-moon" id="theme-icon"></i>
    </div>

    <div class="register-container">
        <div class="register-card">
            <div class="logo">
                <i class="fas fa-user-plus"></i>
                <h1>Create Account</h1>
                <p>Join our service management platform</p>
            </div>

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

            <form method="POST" id="registerForm" autocomplete="off">
                <div class="form-floating">
                    <input type="text" class="form-control" id="name" name="name" placeholder="Full Name" required>
                    <label for="name">Full Name</label>
                </div>

                <div class="form-floating">
                    <input type="email" class="form-control" id="email" name="email" placeholder="Email Address" autocomplete="off" required>
                    <label for="email">Email Address</label>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="text" class="form-control" id="office" name="office" placeholder="Office/Department">
                            <label for="office">Office/Department</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-floating">
                            <input type="tel" class="form-control" id="phone" name="phone" placeholder="Phone Number">
                            <label for="phone">Phone Number</label>
                        </div>
                    </div>
                </div>

                <div class="form-floating position-relative">
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password" autocomplete="new-password" required>
                    <label for="password">Password</label>
                    <button type="button" class="password-toggle" onclick="togglePassword('password', 'password-icon')">
                        <i class="fas fa-eye" id="password-icon"></i>
                    </button>
                </div>

                <div class="password-strength" id="password-strength" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Password strength:</span>
                        <span id="strength-text" class="fw-medium"></span>
                    </div>
                    <div class="strength-bar">
                        <div class="strength-fill" id="strength-fill"></div>
                    </div>
                </div>

                <div class="form-floating position-relative">
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="Confirm Password" autocomplete="new-password" required>
                    <label for="confirm_password">Confirm Password</label>
                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', 'confirm-password-icon')">
                        <i class="fas fa-eye" id="confirm-password-icon"></i>
                    </button>
                </div>

                <button type="submit" class="btn btn-register" id="registerBtn">
                    <span id="btn-text">
                        <i class="fas fa-user-plus me-2"></i>
                        Create Account
                    </span>
                    <span id="btn-loading" style="display: none;">
                        <span class="spinner-border me-2"></span>
                        Creating Account...
                    </span>
                </button>
            </form>

            <div class="links">
                <p class="mb-0">
                    Already have an account? 
                    <a href="login.php">Sign In</a>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Theme toggle functionality
        function toggleTheme() {
            const body = document.body;
            const icon = document.getElementById('theme-icon');
            
            if (body.getAttribute('data-theme') === 'dark') {
                body.removeAttribute('data-theme');
                icon.className = 'fas fa-moon';
                localStorage.setItem('theme', 'light');
            } else {
                body.setAttribute('data-theme', 'dark');
                icon.className = 'fas fa-sun';
                localStorage.setItem('theme', 'dark');
            }
        }

        // Load saved theme
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme');
            const icon = document.getElementById('theme-icon');
            
            if (savedTheme === 'dark') {
                document.body.setAttribute('data-theme', 'dark');
                icon.className = 'fas fa-sun';
            }
        });

        // Password toggle functionality
        function togglePassword(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const passwordIcon = document.getElementById(iconId);
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                passwordIcon.className = 'fas fa-eye';
            }
        }

        // Password strength checker
        function checkPasswordStrength(password) {
            let strength = 0;
            let text = '';
            let className = '';

            if (password.length >= 6) strength++;
            if (password.match(/[a-z]+/)) strength++;
            if (password.match(/[A-Z]+/)) strength++;
            if (password.match(/[0-9]+/)) strength++;
            if (password.match(/[$@#&!]+/)) strength++;

            switch (strength) {
                case 0:
                case 1:
                    text = 'Weak';
                    className = 'strength-weak';
                    break;
                case 2:
                    text = 'Fair';
                    className = 'strength-fair';
                    break;
                case 3:
                case 4:
                    text = 'Good';
                    className = 'strength-good';
                    break;
                case 5:
                    text = 'Strong';
                    className = 'strength-strong';
                    break;
            }

            return { strength, text, className };
        }

        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthContainer = document.getElementById('password-strength');
            const strengthText = document.getElementById('strength-text');
            const strengthFill = document.getElementById('strength-fill');

            if (password.length > 0) {
                strengthContainer.style.display = 'block';
                const result = checkPasswordStrength(password);
                strengthText.textContent = result.text;
                strengthFill.className = 'strength-fill ' + result.className;
            } else {
                strengthContainer.style.display = 'none';
            }
        });

        // Form submission with loading state
        document.getElementById('registerForm').addEventListener('submit', function() {
            const btnText = document.getElementById('btn-text');
            const btnLoading = document.getElementById('btn-loading');
            const registerBtn = document.getElementById('registerBtn');
            
            btnText.style.display = 'none';
            btnLoading.style.display = 'inline-block';
            registerBtn.disabled = true;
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
</body>
</html> 