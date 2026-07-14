<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// includes/admin_sidebar.php - Sidebar for Platform Administrators
// ==========================================

$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar" style="background-color: #1e293b;">
    <div style="text-align: center; padding: 10px 20px 25px; border-bottom: 1px solid #334155;">
        <div style="font-size: 1.25rem; font-weight: bold; color: #38bdf8; margin-bottom: 5px;">
            🛠️ Admin Panel
        </div>
        <div style="font-size: 0.8rem; color: #94a3b8;">
            Platform Control
        </div>
    </div>

    <div class="sidebar-title">Analytics</div>
    <ul class="sidebar-menu">
        <li class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <a href="dashboard.php">📊 Platform Stats</a>
        </li>
    </ul>

    <div class="sidebar-title" style="margin-top: 20px;">Platform CRUDs</div>
    <ul class="sidebar-menu">
        <li class="<?php echo $current_page === 'users.php' ? 'active' : ''; ?>">
            <a href="users.php">👥 Manage Users</a>
        </li>
        <li class="<?php echo $current_page === 'businesses.php' ? 'active' : ''; ?>">
            <a href="businesses.php">🏢 Manage Businesses</a>
        </li>
        <li class="<?php echo $current_page === 'categories.php' ? 'active' : ''; ?>">
            <a href="categories.php">📁 Categories Control</a>
        </li>
        <li class="<?php echo $current_page === 'products.php' ? 'active' : ''; ?>">
            <a href="products.php">🛍️ Products Control</a>
        </li>
        <li class="<?php echo $current_page === 'orders.php' ? 'active' : ''; ?>">
            <a href="orders.php">📦 Orders Control</a>
        </li>
    </ul>

    <div class="sidebar-title" style="margin-top: 20px;">Account</div>
    <ul class="sidebar-menu">
        <li>
            <a href="../logout.php">🚪 Platform Logout</a>
        </li>
    </ul>
</aside>
