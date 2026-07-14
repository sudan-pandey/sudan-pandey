<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// logout.php - End Session and Logout User
// ==========================================

require_once 'includes/db.php';

// Unset all session variables
$_SESSION = [];

// Destroy the session cookie if it exists
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Start a clean session to transmit a logout success alert
session_start();
$_SESSION['success_message'] = "You have been logged out successfully. Have a great day!";

header("Location: index.php");
exit();
?>
