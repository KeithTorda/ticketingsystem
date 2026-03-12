<?php
require_once 'config/database.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';

if (!$token) {
    redirectTo('login.php');
}

// Check if token is valid
try {
    $stmt = $conn->prepare("SELECT id, email FROM users WHERE reset_token = ? AND reset_expires > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $error = 'Invalid or expired reset link. Please request a new password reset.';
    }
} catch (Exception $e) {
    $error = 'Database error occurred';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all fields';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("
                UPDATE users 
                SET password = ?, reset_token = NULL, reset_expires = NULL, updated_at = NOW()
                WHERE id = ?
            ");
            
            if ($stmt->execute([$hashed_password, $user['id']])) {
                $success = 'Password reset successfully! You can now login with your new password.';
            } else {
                $error = 'Error updating password. Please try again.';
            }
        } catch (Exception $e) {
            $error = 'Database error occurred';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Reset Password - ICT Service Request System | ASC-Luna Campus</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?php echo getAssetUrl('assets/css/mobile-fixes.css'); ?>" rel="stylesheet">
    
    <style>
        :root {
            --color-primary: #6366f1;
            --color-primary-dark: #4f46e5;
            --color-secondary: #8b5cf6;
            --color-accent: #06b6d4;
            --color-success: #10b981;
            --color-warning: #f59e0b;
            --color-error: #ef4444;
            --color-info: #3b82f6;
            --color-bg: #f8fafc;
            --color-card: #ffffff;
            --color-border: #e2e8f0;
            --color-text: #1e293b;
            --color-text-muted: #64748b;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        [data-theme="dark"] {
            --color-bg: #0f172a;
            --color-card: #1e293b;
            --color-border: #334155;
            --color-text: #f1f5f9;
            --color-text-muted: #94a3b8;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--color-bg);
            color: var(--color-text);
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .reset-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, 
                rgba(99, 102, 241, 0.1), 
                rgba(139, 92, 246, 0.1), 
                rgba(6, 182, 212, 0.1)
            );
        }

        .reset-card {
            background: var(--color-card);
            border-radius: 20px;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--color-border);
            width: 100%;
            max-width: 480px;
            padding: 2.5rem;
            position: relative;
            overflow: hidden;
        }

        .reset-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--color-primary), var(--color-accent));
        }

        .reset-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .reset-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 2rem;
            box-shadow: var(--shadow-lg);
        }

        .reset-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--color-text);
            margin-bottom: 0.5rem;
        }

        .reset-subtitle {
            color: var(--color-text-muted);
            font-size: 1rem;
        }

        .form-floating {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-control {
            background: var(--color-bg);
            border: 2px solid var(--color-border);
            border-radius: 12px;
            padding: 1rem;
            font-size: 1rem;
            height: auto;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            background: var(--color-card);
            border-color: var(--color-primary);
            box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.25);
        }

        .form-floating > label {
            padding: 1rem;
            font-weight: 500;
            color: var(--color-text-muted);
        }

        .password-requirements {
            background: var(--color-bg);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border: 1px solid var(--color-border);
        }

        .requirement {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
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

        .btn-reset {
            background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
            border: none;
            border-radius: 12px;
            padding: 1rem;
            font-weight: 600;
            color: white;
            font-size: 1rem;
            width: 100%;
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
        }

        .btn-reset:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: white;
        }

        .btn-reset:disabled {
            background: var(--color-border);
            color: var(--color-text-muted);
            transform: none;
            box-shadow: none;
        }

        .back-link {
            text-align: center;
            margin-top: 1rem;
        }

        .back-link a {
            color: var(--color-primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-link a:hover {
            color: var(--color-primary-dark);
        }

        .theme-toggle {
            position: absolute;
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
            color: var(--color-text);
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1.2rem;
        }

        .theme-toggle:hover {
            border-color: var(--color-primary);
            color: var(--color-primary);
            transform: rotate(15deg);
        }

        .success-state {
            text-align: center;
        }

        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, var(--color-success), #10b981);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: white;
            font-size: 3rem;
            box-shadow: var(--shadow-lg);
        }

        /* Mobile Responsiveness */
        @media (max-width: 576px) {
            .reset-container {
                padding: 10px;
            }
            
            .reset-card {
                padding: 2rem 1.5rem;
                margin: 10px;
                max-width: none;
            }
            
            .reset-title {
                font-size: 1.5rem;
            }
            
            .reset-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }
            
            .theme-toggle {
                top: 15px;
                right: 15px;
                width: 45px;
                height: 45px;
                font-size: 1.1rem;
            }
            
            .form-control {
                font-size: 16px; /* Prevents zoom on iOS */
                height: 3.5rem;
            }
        }

        @media (max-width: 480px) {
            .reset-card {
                padding: 1.5rem 1rem;
            }
            
            .reset-title {
                font-size: 1.25rem;
            }
        }
    </style>
</head>

<body>
    <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme">
        <i class="fas fa-moon" id="theme-icon"></i>
    </button>

    <div class="reset-container">
        <div class="reset-card">
            <?php if ($success): ?>
                <!-- Success State -->
                <div class="success-state">
                    <div class="success-icon">
                        <i class="fas fa-check"></i>
                    </div>
                    <h1 class="reset-title">Password Reset Complete!</h1>
                    <p class="reset-subtitle mb-4">Your password has been successfully updated.</p>
                    
                    <a href="login.php" class="btn-reset">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Login to Your Account
                    </a>
                </div>
            <?php elseif ($error && !$user): ?>
                <!-- Invalid Token State -->
                <div class="text-center">
                    <div class="reset-icon" style="background: linear-gradient(135deg, var(--color-error), #dc2626);">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h1 class="reset-title">Invalid Reset Link</h1>
                    <p class="reset-subtitle mb-4"><?php echo $error; ?></p>
                    
                    <a href="forgot-password.php" class="btn-reset">
                        <i class="fas fa-redo me-2"></i>
                        Request New Reset Link
                    </a>
                    
                    <div class="back-link">
                        <a href="login.php">
                            <i class="fas fa-arrow-left me-1"></i>
                            Back to Login
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Reset Form -->
                <div class="reset-header">
                    <div class="reset-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h1 class="reset-title">Reset Password</h1>
                    <p class="reset-subtitle">Enter your new password below</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="resetForm">
                    <div class="form-floating">
                        <input type="password" class="form-control" id="password" name="password" required>
                        <label for="password">New Password</label>
                    </div>

                    <div class="form-floating">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        <label for="confirm_password">Confirm New Password</label>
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

                    <button type="submit" class="btn-reset" id="resetBtn" disabled>
                        <i class="fas fa-key me-2"></i>
                        Reset Password
                    </button>
                </form>

                <div class="back-link">
                    <a href="login.php">
                        <i class="fas fa-arrow-left me-1"></i>
                        Back to Login
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Theme Management
        function toggleTheme() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            const icon = document.getElementById('theme-icon');
            icon.className = newTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        }

        // Load saved theme
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            
            const icon = document.getElementById('theme-icon');
            icon.className = savedTheme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        });

        // Password validation
        function validatePasswords() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const resetBtn = document.getElementById('resetBtn');
            
            const lengthReq = document.getElementById('req-length');
            const matchReq = document.getElementById('req-match');
            
            // Length requirement
            if (password.length >= 6) {
                lengthReq.classList.add('valid');
                lengthReq.classList.remove('invalid');
                lengthReq.querySelector('i').className = 'fas fa-check';
            } else {
                lengthReq.classList.add('invalid');
                lengthReq.classList.remove('valid');
                lengthReq.querySelector('i').className = 'fas fa-times';
            }
            
            // Match requirement
            if (password && confirmPassword && password === confirmPassword) {
                matchReq.classList.add('valid');
                matchReq.classList.remove('invalid');
                matchReq.querySelector('i').className = 'fas fa-check';
            } else {
                matchReq.classList.add('invalid');
                matchReq.classList.remove('valid');
                matchReq.querySelector('i').className = 'fas fa-times';
            }
            
            // Enable/disable submit button
            const isValid = password.length >= 6 && password === confirmPassword;
            resetBtn.disabled = !isValid;
        }

        // Add event listeners
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            
            if (passwordInput && confirmPasswordInput) {
                passwordInput.addEventListener('input', validatePasswords);
                confirmPasswordInput.addEventListener('input', validatePasswords);
            }
        });

        // Form submission
        document.getElementById('resetForm')?.addEventListener('submit', function(e) {
            const resetBtn = document.getElementById('resetBtn');
            resetBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Resetting Password...';
            resetBtn.disabled = true;
        });
    </script>
</body>
</html> 