<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config and auth files
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Logout function
function logoutUser() {
    // Unset all session variables
    $_SESSION = array();
    
    // Delete the session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page with success message
    $_SESSION['success'] = "You have been successfully logged out.";
    header('Location: login.php');
    exit();
}

// Handle logout
logoutUser();
?>