<?php
require_once 'config/database.php';

// Destroy all session data
session_unset();
session_destroy();

// Remove any remember me cookies if they exist
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Redirect to login page
redirectTo('login.php');
?> 