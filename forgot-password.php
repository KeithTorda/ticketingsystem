<?php
require_once 'config/database.php';

// Redirect if already logged in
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
    $email = sanitizeInput($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        try {
            // Check if user exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND status = 'active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate secure reset token
                $reset_token = bin2hex(random_bytes(32));
                $reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store token in database
                $stmt = $conn->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
                $stmt->execute([$reset_token, $reset_expires, $user['id']]);
                
                // In a real application, you would send an email here
                // For demo purposes, we'll show the reset link
                $reset_link = "reset-password.php?token=" . $reset_token;
                $success = "Password reset link generated! For demo purposes, use this link: <a href='$reset_link' class='text-primary fw-bold'>Reset Password</a>";
            } else {
                // Always show success message for security (don't reveal if email exists)
                $success = 'If an account with that email exists, you will receive a password reset link shortly.';
            }
        } catch (Exception $e) {
            $error = 'Error processing request. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Forgot Password - ICT Service Request System | ASC-Luna Campus</title>
    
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

        .forgot-container {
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

        .forgot-card {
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

        .forgot-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--color-primary), var(--color-accent));
        }

        .forgot-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .forgot-icon {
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

        .forgot-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--color-text);
            margin-bottom: 0.5rem;
        }

        .forgot-subtitle {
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

        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: white;
        }

        .back-links {
            text-align: center;
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .back-links a {
            color: var(--color-primary);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-links a:hover {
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

        .info-box {
            background: var(--color-bg);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid var(--color-border);
        }

        .info-box h6 {
            color: var(--color-text);
            margin-bottom: 1rem;
        }

        .info-box p {
            color: var(--color-text-muted);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .info-box p:last-child {
            margin-bottom: 0;
        }

        /* Mobile Responsiveness */
        @media (max-width: 576px) {
            .forgot-container {
                padding: 10px;
            }
            
            .forgot-card {
                padding: 2rem 1.5rem;
                margin: 10px;
                max-width: none;
            }
            
            .forgot-title {
                font-size: 1.5rem;
            }
            
            .forgot-icon {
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
            
            .back-links {
                flex-direction: column;
                gap: 0.5rem;
            }
        }

        @media (max-width: 480px) {
            .forgot-card {
                padding: 1.5rem 1rem;
            }
            
            .forgot-title {
                font-size: 1.25rem;
            }
        }
    </style>
</head>

<body>
    <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme">
        <i class="fas fa-moon" id="theme-icon"></i>
    </button>

    <div class="forgot-container">
        <div class="forgot-card">
            <div class="forgot-header">
                <div class="forgot-icon">
                    <i class="fas fa-key"></i>
                </div>
                <h1 class="forgot-title">Forgot Password?</h1>
                <p class="forgot-subtitle">
                    No worries! Enter your email address and we'll send you a reset link.
                </p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                </div>
            <?php else: ?>
                <form method="POST" id="forgotForm">
                    <div class="form-floating">
                        <input type="email" class="form-control" id="email" name="email" required 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        <label for="email">Email Address</label>
                    </div>

                    <div class="info-box">
                        <h6>
                            <i class="fas fa-info-circle me-2"></i>
                            What happens next?
                        </h6>
                        <p><i class="fas fa-envelope me-2 text-primary"></i>We'll send a secure reset link to your email</p>
                        <p><i class="fas fa-clock me-2 text-warning"></i>The link will expire in 1 hour for security</p>
                        <p><i class="fas fa-shield-alt me-2 text-success"></i>Your account remains secure during this process</p>
                    </div>

                    <button type="submit" class="btn-reset">
                        <i class="fas fa-paper-plane me-2"></i>
                        Send Reset Link
                    </button>
                </form>
            <?php endif; ?>

            <div class="back-links">
                <a href="login.php">
                    <i class="fas fa-arrow-left me-1"></i>
                    Back to Login
                </a>
                <span class="text-muted">•</span>
                <a href="register.php">
                    <i class="fas fa-user-plus me-1"></i>
                    Create Account
                </a>
            </div>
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

        // Form submission with loading state
        document.getElementById('forgotForm')?.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Sending Reset Link...';
            submitBtn.disabled = true;
        });

        // Auto-focus email input
        document.addEventListener('DOMContentLoaded', function() {
            const emailInput = document.getElementById('email');
            if (emailInput && !emailInput.value) {
                emailInput.focus();
            }
        });
    </script>
</body>
</html> 