<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// includes/header.php - Standard Site Header
// ==========================================
require_once __DIR__ . '/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? db_escape_html($page_title) . " | LocalBiz Builder" : "LocalBiz Builder - No-Code Website Builder for Local Businesses"; ?></title>

    <!-- Core CSS -->
    <link rel="stylesheet" href="css/main.css">
</head>
<body>

<header class="site-header">
    <div class="container navbar">
        <a href="index.php" class="logo-brand">
            🚀 LocalBiz <span>Builder</span>
        </a>

        <ul class="nav-links">
            <li><a href="index.php" class="<?php echo isset($active_nav) && $active_nav == 'home' ? 'active' : ''; ?>">Home</a></li>
            <li><a href="about.php" class="<?php echo isset($active_nav) && $active_nav == 'about' ? 'active' : ''; ?>">About</a></li>
            <li><a href="contact.php" class="<?php echo isset($active_nav) && $active_nav == 'contact' ? 'active' : ''; ?>">Contact</a></li>
        </ul>

        <div class="nav-buttons">
            <?php if (is_logged_in()): ?>
                <?php if (is_admin()): ?>
                    <a href="admin/dashboard.php" class="btn btn-secondary btn-sm">Admin Panel</a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn btn-primary btn-sm">My Dashboard</a>
                <?php endif; ?>
                <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline btn-sm">Login</a>
                <a href="register.php" class="btn btn-primary btn-sm">Register Business</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="container animate-fade-in" style="margin-top: 30px; min-height: 60vh;">

<?php
// Display alert messages if stored in session
if (isset($_SESSION['success_message'])) {
    echo '<div class="alert alert-success">' . db_escape_html($_SESSION['success_message']) . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    echo '<div class="alert alert-danger">' . db_escape_html($_SESSION['error_message']) . '</div>';
    unset($_SESSION['error_message']);
}
?>
