<?php
require_once 'config/database.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect to appropriate dashboard based on role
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
        default:
            // Clear invalid session
            session_destroy();
            redirectTo('login.php');
    }
} else {
    // User not logged in, redirect to login page
    redirectTo('login.php');
}
?> 