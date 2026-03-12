<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo $page_title ?? 'ICT Service Request System - ASC-Luna Campus'; ?></title>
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
            --color-sidebar: #1F2937;
            --color-sidebar-hover: #374151;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        }

        [data-theme="dark"] {
            --color-bg: #1E1E2F;
            --color-card: #2C2C3C;
            --color-text: #FFFFFF;
            --color-text-muted: #D1D5DB;
            --color-border: #374151;
            --color-sidebar: #1E1E2F;
            --color-sidebar-hover: #2C2C3C;
        }

        * {
            transition: all 0.3s ease-in-out;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--color-bg);
            color: var(--color-text);
            margin: 0;
            padding: 0;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 260px;
            background: var(--color-sidebar);
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
            border-right: 1px solid var(--color-border);
        }

        .sidebar.collapsed {
            transform: translateX(-100%);
        }
        
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .sidebar-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: var(--color-border);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: var(--color-text-muted);
        }

        .sidebar-header {
            padding: 1.5rem 1.25rem;
            border-bottom: 1px solid var(--color-border);
            text-align: center;
        }

        .sidebar-header .logo {
            color: var(--color-primary);
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .sidebar-header h5 {
            color: #FFFFFF;
            margin: 0;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .sidebar-header p {
            color: var(--color-text-muted);
            margin: 0.25rem 0 0;
            font-size: 0.875rem;
        }

        .sidebar-nav {
            padding: 1rem 0;
        }

        .nav-item {
            margin-bottom: 0.25rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.875rem 1.25rem;
            color: #D1D5DB;
            text-decoration: none;
            border-radius: 0;
            transition: all 0.2s ease;
            position: relative;
        }

        .nav-link:hover {
            background: var(--color-sidebar-hover);
            color: #FFFFFF;
            transform: translateX(4px);
        }

        .nav-link.active {
            background: var(--color-primary);
            color: #FFFFFF;
        }

        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--color-accent);
        }

        .nav-link i {
            width: 20px;
            margin-right: 0.75rem;
            font-size: 1.1rem;
        }

        .nav-link .badge {
            margin-left: auto;
            background: var(--color-error);
            font-size: 0.75rem;
        }

        .nav-link.logout-mobile {
            color: var(--color-error) !important;
            border-top: 1px solid var(--color-border);
            margin-top: 1rem;
            padding-top: 1rem;
        }

        .nav-link.logout-mobile:hover {
            background: rgba(239, 68, 68, 0.1);
            color: var(--color-error) !important;
        }

        .main-content {
            margin-left: 260px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }

        .main-content.full-width {
            margin-left: 0;
        }

        .top-navbar {
            background: var(--color-card);
            border-bottom: 1px solid var(--color-border);
            padding: 1rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 999;
            flex-wrap: wrap;
            gap: 1rem;
            margin: 0 -1.5rem 1.5rem -1.5rem;
        }

        .navbar-brand {
            display: none;
            color: var(--color-text);
            font-weight: 700;
            font-size: 1.25rem;
            text-decoration: none;
            margin-right: 1rem;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: var(--color-text);
            font-size: 1.25rem;
            padding: 0.5rem;
            border-radius: 8px;
            transition: all 0.2s ease;
            margin-right: 1rem;
        }

        .sidebar-toggle:hover {
            background: var(--color-bg);
            color: var(--color-primary);
        }

        .breadcrumb {
            background: transparent;
            padding: 0;
            margin: 0;
        }

        .breadcrumb-item {
            color: var(--color-text-muted);
        }

        .breadcrumb-item.active {
            color: var(--color-text);
        }

        .breadcrumb-item + .breadcrumb-item::before {
            color: var(--color-text-muted);
        }

        .navbar-tools {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-left: auto;
        }

        .search-container {
            position: relative;
            display: none;
        }

        .search-input {
            background: var(--color-bg);
            border: 2px solid var(--color-border);
            border-radius: 20px;
            padding: 0.5rem 1rem 0.5rem 2.5rem;
            width: 300px;
            color: var(--color-text);
            font-size: 0.9rem;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-text-muted);
        }

        .notification-btn {
            position: relative;
            background: none;
            border: none;
            color: var(--color-text);
            font-size: 1.25rem;
            padding: 0.5rem;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .notification-btn:hover {
            background: var(--color-bg);
            color: var(--color-primary);
        }

        .notification-btn .badge {
            position: absolute;
            top: 0.25rem;
            right: 0.25rem;
            background: var(--color-error);
            color: white;
            font-size: 0.7rem;
            min-width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .theme-toggle {
            background: none;
            border: none;
            color: var(--color-text);
            font-size: 1.25rem;
            padding: 0.5rem;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .theme-toggle:hover {
            background: var(--color-bg);
            color: var(--color-primary);
        }

        .user-dropdown {
            position: relative;
        }

        .user-btn {
            background: none;
            border: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            border-radius: 12px;
            transition: all 0.2s ease;
            color: var(--color-text);
        }

        .user-btn:hover {
            background: var(--color-bg);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--color-primary), var(--color-accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .user-info {
            display: none;
        }

        .user-info .name {
            font-weight: 600;
            font-size: 0.9rem;
            line-height: 1.2;
        }

        .user-info .role {
            font-size: 0.8rem;
            color: var(--color-text-muted);
            text-transform: capitalize;
        }
        
        /* Dark mode specific fixes */
        [data-theme="dark"] .dropdown-menu {
            background: var(--color-card);
            border: 1px solid var(--color-border);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .dropdown-item {
            color: var(--color-text);
        }
        
        [data-theme="dark"] .dropdown-item:hover {
            background: var(--color-bg);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .breadcrumb-item a {
            color: var(--color-text-muted);
        }
        
        [data-theme="dark"] .breadcrumb-item.active {
            color: var(--color-text);
        }
        
        [data-theme="dark"] .search-input {
            background: var(--color-bg);
            border: 1px solid var(--color-border);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .search-input::placeholder {
            color: var(--color-text-muted);
        }
        
        [data-theme="dark"] .form-control {
            background: var(--color-bg);
            border: 1px solid var(--color-border);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .form-control:focus {
            background: var(--color-bg);
            border-color: var(--color-primary);
            color: var(--color-text);
            box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.25);
        }
        
        [data-theme="dark"] .form-label {
            color: var(--color-text);
        }
        
        [data-theme="dark"] .text-muted {
            color: var(--color-text-muted) !important;
        }
        
        [data-theme="dark"] .card {
            background: var(--color-card);
            border: 1px solid var(--color-border);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .table {
            color: var(--color-text);
            background: var(--color-card);
        }
        
        [data-theme="dark"] .table th {
            border-color: var(--color-border);
            color: var(--color-text);
            background: var(--color-bg);
        }
        
        [data-theme="dark"] .table td {
            border-color: var(--color-border);
            color: var(--color-text);
            background: var(--color-card);
        }
        
        [data-theme="dark"] .table-striped > tbody > tr:nth-of-type(odd) > td {
            background: var(--color-bg);
        }
        
        [data-theme="dark"] .table-hover > tbody > tr:hover > td {
            background: var(--color-sidebar-hover);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .progress {
            background: var(--color-bg);
        }
        
        [data-theme="dark"] .badge {
            border: 1px solid var(--color-border);
        }
        
        [data-theme="dark"] .list-group-item {
            background: var(--color-card);
            border-color: var(--color-border);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .list-group-item:hover {
            background: var(--color-bg);
        }
        
        [data-theme="dark"] .pagination .page-link {
            background: var(--color-card);
            border-color: var(--color-border);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .pagination .page-link:hover {
            background: var(--color-bg);
            border-color: var(--color-border);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .pagination .page-item.active .page-link {
            background: var(--color-primary);
            border-color: var(--color-primary);
            color: white;
        }
        
        [data-theme="dark"] .btn-outline-secondary {
            border-color: var(--color-border);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .btn-outline-secondary:hover {
            background: var(--color-bg);
            border-color: var(--color-border);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .modal-content {
            background: var(--color-card);
            color: var(--color-text);
        }
        
        [data-theme="dark"] .modal-header {
            border-bottom: 1px solid var(--color-border);
        }
        
        [data-theme="dark"] .modal-footer {
            border-top: 1px solid var(--color-border);
        }

        .dropdown-menu {
            background: var(--color-card);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            box-shadow: var(--shadow-lg);
            padding: 0.5rem 0;
            min-width: 200px;
        }

        .dropdown-item {
            color: var(--color-text);
            padding: 0.625rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.2s ease;
        }

        .dropdown-item:hover {
            background: var(--color-bg);
            color: var(--color-primary);
        }

        .dropdown-divider {
            border-color: var(--color-border);
            margin: 0.5rem 0;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .navbar-brand {
                display: block;
            }

            .search-container {
                display: none !important;
            }

            .user-info {
                display: none !important;
            }

            .top-navbar {
                padding: 0.75rem 1rem;
                flex-wrap: nowrap;
                margin: 0 -1rem 1rem -1rem !important;
            }

            .navbar-tools {
                gap: 0.5rem;
            }

            .breadcrumb {
                display: none;
            }
        }

        @media (min-width: 992px) {
            .search-container {
                display: block;
            }

            .user-info {
                display: block;
            }
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .overlay.show {
            opacity: 1;
            visibility: visible;
        }
    </style>
</head>
<body>
    <div class="overlay" id="sidebarOverlay"></div>
    
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-ticket-alt"></i>
            </div>
            <h5>ICT Service Request</h5>
            <p>ASC-Luna Campus</p>
        </div>
        
        <ul class="sidebar-nav">
            <?php 
            $current_page = basename($_SERVER['PHP_SELF']);
            $user_role = $_SESSION['user_role'] ?? '';
            ?>
            
            <?php if ($user_role === 'admin'): ?>
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="tickets.php" class="nav-link <?php echo $current_page === 'tickets.php' ? 'active' : ''; ?>">
                        <i class="fas fa-ticket-alt"></i>
                        All Tickets
                        <?php
                        try {
                            $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE status IN ('submitted', 'pending')");
                            $stmt->execute();
                            $pending_count = $stmt->fetchColumn();
                            if ($pending_count > 0) {
                                echo '<span class="badge">' . $pending_count . '</span>';
                            }
                        } catch (Exception $e) {}
                        ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="users.php" class="nav-link <?php echo $current_page === 'users.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        User Management
                    </a>
                </li>
                <li class="nav-item">
                    <a href="reports.php" class="nav-link <?php echo $current_page === 'reports.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar"></i>
                        Reports
                    </a>
                </li>
                <li class="nav-item">
                    <a href="notifications.php" class="nav-link <?php echo $current_page === 'notifications.php' ? 'active' : ''; ?>">
                        <i class="fas fa-bell"></i>
                        Notifications
                        <?php
                        try {
                            $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE status IN ('submitted', 'resolved', 'confirmed')");
                            $stmt->execute();
                            $notification_count = $stmt->fetchColumn();
                            if ($notification_count > 0) {
                                echo '<span class="badge">' . $notification_count . '</span>';
                            }
                        } catch (Exception $e) {}
                        ?>
                    </a>
                </li>
            <?php elseif ($user_role === 'staff'): ?>
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="tickets.php" class="nav-link <?php echo $current_page === 'tickets.php' ? 'active' : ''; ?>">
                        <i class="fas fa-ticket-alt"></i>
                        My Tickets
                        <?php
                        try {
                            $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status IN ('assigned', 'in_progress')");
                            $stmt->execute([$_SESSION['user_id']]);
                            $active_count = $stmt->fetchColumn();
                            if ($active_count > 0) {
                                echo '<span class="badge">' . $active_count . '</span>';
                            }
                        } catch (Exception $e) {}
                        ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="notifications.php" class="nav-link <?php echo $current_page === 'notifications.php' ? 'active' : ''; ?>">
                        <i class="fas fa-bell"></i>
                        Notifications
                        <?php
                        try {
                            $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'assigned'");
                            $stmt->execute([$_SESSION['user_id']]);
                            $notification_count = $stmt->fetchColumn();
                            if ($notification_count > 0) {
                                echo '<span class="badge">' . $notification_count . '</span>';
                            }
                        } catch (Exception $e) {}
                        ?>
                    </a>
                </li>
            <?php elseif ($user_role === 'client'): ?>
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a href="tickets.php" class="nav-link <?php echo $current_page === 'tickets.php' ? 'active' : ''; ?>">
                        <i class="fas fa-ticket-alt"></i>
                        My Requests
                        <?php
                        try {
                            $stmt = $conn->prepare("SELECT COUNT(*) FROM tickets WHERE client_id = ? AND status IN ('assigned', 'in_progress', 'completed')");
                            $stmt->execute([$_SESSION['user_id']]);
                            $updated_count = $stmt->fetchColumn();
                            if ($updated_count > 0) {
                                echo '<span class="badge">' . $updated_count . '</span>';
                            }
                        } catch (Exception $e) {}
                        ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="create-ticket.php" class="nav-link <?php echo $current_page === 'create-ticket.php' ? 'active' : ''; ?>">
                        <i class="fas fa-plus-circle"></i>
                        New Request
                    </a>
                </li>
                <li class="nav-item">
                    <a href="notifications.php" class="nav-link <?php echo $current_page === 'notifications.php' ? 'active' : ''; ?>">
                        <i class="fas fa-bell"></i>
                        Notifications
                        <?php
                        try {
                            // Count unread notifications for client
                            $stmt = $conn->prepare("
                                SELECT COUNT(*) FROM ticket_updates tu 
                                JOIN tickets t ON tu.ticket_id = t.id 
                                WHERE t.client_id = ? AND tu.created_at > COALESCE(
                                    (SELECT last_notification_check FROM users WHERE id = ?), 
                                    '1970-01-01 00:00:00'
                                )
                            ");
                            $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
                            $notification_count = $stmt->fetchColumn();
                            if ($notification_count > 0) {
                                echo '<span class="badge">' . $notification_count . '</span>';
                            }
                        } catch (Exception $e) {}
                        ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="help.php" class="nav-link <?php echo $current_page === 'help.php' ? 'active' : ''; ?>">
                        <i class="fas fa-question-circle"></i>
                        Help & Support
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="nav-item">
                <a href="profile.php" class="nav-link <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
                    <i class="fas fa-user-circle"></i>
                    Profile
                </a>
            </li>
            
            <li class="nav-item">
                <a href="settings.php" class="nav-link <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
            </li>
            
            <!-- Desktop and Mobile logout link -->
            <li class="nav-item">
                <a href="<?php echo getAssetUrl('logout.php'); ?>" class="nav-link logout-mobile">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </li>
        </ul>
    </nav>
    
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navbar -->
        <nav class="top-navbar">
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <a href="#" class="navbar-brand">
                <i class="fas fa-ticket-alt me-2"></i>
                ICT Service Request - ASC-Luna
            </a>

            <?php if (isset($breadcrumbs)): ?>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <?php foreach ($breadcrumbs as $breadcrumb): ?>
                            <?php if (isset($breadcrumb['url'])): ?>
                                <li class="breadcrumb-item">
                                    <a href="<?php echo $breadcrumb['url']; ?>"><?php echo $breadcrumb['title']; ?></a>
                                </li>
                            <?php else: ?>
                                <li class="breadcrumb-item active"><?php echo $breadcrumb['title']; ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>
            <?php endif; ?>

            <div class="navbar-tools">
                <div class="search-container">
                    <div class="search-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <input type="text" class="search-input" placeholder="Search tickets, users...">
                </div>

                <div class="dropdown">
                    <button class="notification-btn" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-bell"></i>
                        <?php
                        // Get notification count based on user role
                        $notification_count = 0;
                        try {
                            if ($_SESSION['user_role'] === 'client') {
                                $stmt = $conn->prepare("
                                    SELECT COUNT(*) FROM ticket_updates tu 
                                    JOIN tickets t ON tu.ticket_id = t.id 
                                    WHERE t.client_id = ? AND tu.created_at > COALESCE(
                                        (SELECT last_notification_check FROM users WHERE id = ?), 
                                        '1970-01-01 00:00:00'
                                    )
                                ");
                                $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
                                $notification_count = $stmt->fetchColumn();
                            } elseif ($_SESSION['user_role'] === 'staff') {
                                $stmt = $conn->prepare("
                                    SELECT COUNT(*) FROM tickets 
                                    WHERE assigned_to = ? AND status = 'assigned'
                                ");
                                $stmt->execute([$_SESSION['user_id']]);
                                $notification_count = $stmt->fetchColumn();
                            } elseif ($_SESSION['user_role'] === 'admin') {
                                $stmt = $conn->prepare("
                                    SELECT COUNT(*) FROM tickets 
                                    WHERE status IN ('submitted', 'resolved', 'confirmed')
                                ");
                                $stmt->execute();
                                $notification_count = $stmt->fetchColumn();
                            }
                        } catch (Exception $e) {}
                        
                        if ($notification_count > 0) {
                            echo '<span class="badge">' . $notification_count . '</span>';
                        }
                        ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header">
                            <strong>Recent Notifications</strong>
                        </li>
                        <?php
                        // Get recent notifications for dropdown
                        $recent_notifications = [];
                        try {
                            if ($_SESSION['user_role'] === 'client') {
                                $stmt = $conn->prepare("
                                    SELECT 
                                        CASE 
                                            WHEN tu.new_status = 'assigned' THEN 'Request assigned'
                                            WHEN tu.new_status = 'in_progress' THEN 'Work started'
                                            WHEN tu.new_status = 'resolved' THEN 'Service completed'
                                            WHEN tu.new_status = 'confirmed' THEN 'Request confirmed'
                                            ELSE 'Status updated'
                                        END as title,
                                        CONCAT('Ticket #', t.ticket_id) as message,
                                        tu.created_at,
                                        CASE 
                                            WHEN tu.new_status = 'resolved' THEN 'fa-check-circle text-success'
                                            WHEN tu.new_status = 'confirmed' THEN 'fa-check-double text-success'
                                            WHEN tu.new_status = 'assigned' THEN 'fa-user-check text-info'
                                            WHEN tu.new_status = 'in_progress' THEN 'fa-cog text-primary'
                                            ELSE 'fa-info-circle text-info'
                                        END as icon_class
                                    FROM ticket_updates tu
                                    JOIN tickets t ON tu.ticket_id = t.id
                                    WHERE t.client_id = ?
                                    ORDER BY tu.created_at DESC
                                    LIMIT 3
                                ");
                                $stmt->execute([$_SESSION['user_id']]);
                                $recent_notifications = $stmt->fetchAll();
                            } elseif ($_SESSION['user_role'] === 'staff') {
                                $stmt = $conn->prepare("
                                    SELECT 
                                        'New assignment' as title,
                                        CONCAT('Ticket #', t.ticket_id) as message,
                                        t.updated_at as created_at,
                                        'fa-ticket-alt text-primary' as icon_class
                                    FROM tickets t
                                    WHERE t.assigned_to = ? AND t.status = 'assigned'
                                    ORDER BY t.updated_at DESC
                                    LIMIT 3
                                ");
                                $stmt->execute([$_SESSION['user_id']]);
                                $recent_notifications = $stmt->fetchAll();
                            } elseif ($_SESSION['user_role'] === 'admin') {
                                $stmt = $conn->prepare("
                                    SELECT 
                                        CASE 
                                            WHEN status = 'submitted' THEN 'Needs assignment'
                                            WHEN status = 'resolved' THEN 'Awaiting confirmation'
                                            WHEN status = 'confirmed' THEN 'Ready to close'
                                            ELSE 'Needs attention'
                                        END as title,
                                        CONCAT('Ticket #', ticket_id) as message,
                                        updated_at as created_at,
                                        CASE 
                                            WHEN status = 'submitted' THEN 'fa-clock text-warning'
                                            WHEN status = 'resolved' THEN 'fa-hourglass-half text-info'
                                            WHEN status = 'confirmed' THEN 'fa-check-circle text-success'
                                            ELSE 'fa-info-circle text-info'
                                        END as icon_class
                                    FROM tickets
                                    WHERE status IN ('submitted', 'resolved', 'confirmed')
                                    ORDER BY updated_at DESC
                                    LIMIT 3
                                ");
                                $stmt->execute();
                                $recent_notifications = $stmt->fetchAll();
                            }
                        } catch (Exception $e) {}
                        
                        if (empty($recent_notifications)): ?>
                            <li>
                                <span class="dropdown-item-text text-muted text-center">
                                    No new notifications
                                </span>
                            </li>
                        <?php else: ?>
                            <?php foreach ($recent_notifications as $notif): ?>
                                <li>
                                    <a class="dropdown-item" href="notifications.php">
                                        <i class="fas <?php echo $notif['icon_class']; ?>"></i>
                                        <div>
                                            <div class="fw-medium"><?php echo htmlspecialchars($notif['title']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($notif['message']); ?></small>
                                        </div>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-center" href="notifications.php">
                                View All Notifications
                            </a>
                        </li>
                    </ul>
                </div>

                <button class="theme-toggle" onclick="toggleTheme()">
                    <i class="fas fa-moon" id="theme-icon"></i>
                </button>

                <div class="user-dropdown dropdown">
                    <button class="user-btn" data-bs-toggle="dropdown">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 2)); ?>
                        </div>
                        <div class="user-info">
                            <div class="name"><?php echo $_SESSION['user_name'] ?? 'User'; ?></div>
                            <div class="role"><?php echo $_SESSION['user_role'] ?? 'user'; ?></div>
                        </div>
                        <i class="fas fa-chevron-down ms-1"></i>
                    </button>
                    
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user"></i>
                                Profile
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="settings.php">
                                <i class="fas fa-cog"></i>
                                Settings
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="help.php">
                                <i class="fas fa-question-circle"></i>
                                Help & Support
                            </a>
                        </li>
                        <li class="d-none d-md-block"><hr class="dropdown-divider"></li>
                        <li class="d-none d-md-block">
                            <a class="dropdown-item" href="<?php echo getAssetUrl('logout.php'); ?>">
                                <i class="fas fa-sign-out-alt"></i>
                                Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="content-wrapper" style="padding: 0 1.5rem 1.5rem 1.5rem;">

<style>
    @media (max-width: 576px) {
        .content-wrapper {
            padding: 0 1rem 1rem 1rem !important;
        }
        
        .top-navbar {
            margin: 0 -1rem 1rem -1rem !important;
            padding: 0.75rem 1rem;
        }
        
        .h1, .h2, .h3, .h4, .h5, .h6,
        h1, h2, h3, h4, h5, h6 {
            font-size: calc(1rem + 0.5vw) !important;
        }
        
        .btn {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
        }
        
        .card {
            margin-bottom: 1rem;
        }
        
        .row.g-3 {
            --bs-gutter-x: 0.75rem;
        }
        
        .col-sm-6, .col-lg-3 {
            margin-bottom: 0.75rem;
        }
    }
    
    @media (max-width: 480px) {
        .content-wrapper {
            padding: 0 0.75rem 0.75rem 0.75rem !important;
        }
        
        .top-navbar {
            margin: 0 -0.75rem 0.75rem -0.75rem !important;
            padding: 0.5rem 0.75rem;
        }
        
        .navbar-tools {
            gap: 0.25rem;
        }
        
        .user-btn, .theme-toggle, .notification-btn {
            width: 35px;
            height: 35px;
            font-size: 1rem;
        }
        
        .user-avatar {
            width: 30px;
            height: 30px;
            font-size: 0.8rem;
        }
    }
</style> 