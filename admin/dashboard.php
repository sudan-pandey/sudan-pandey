<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// admin/dashboard.php - Platform Administrator Core Control Hub
// ==========================================

$page_title = "Administrator Platform Dashboard";
require_once '../includes/db.php';

// Route protection: strictly requires administrator privileges
require_admin();

// Fetch Platform Stats using prepared or general secure statements
// 1. Total Registered Users
$sql_users = "SELECT COUNT(*) FROM users";
$res_users = mysqli_query($conn, $sql_users);
$total_users = mysqli_fetch_row($res_users)[0];

// 2. Total Businesses (Created online stores)
$sql_biz = "SELECT COUNT(*) FROM businesses";
$res_biz = mysqli_query($conn, $sql_biz);
$total_businesses = mysqli_fetch_row($res_biz)[0];

// 3. Total Products
$sql_prods = "SELECT COUNT(*) FROM products";
$res_prods = mysqli_query($conn, $sql_prods);
$total_products = mysqli_fetch_row($res_prods)[0];

// 4. Total Placed Orders
$sql_orders = "SELECT COUNT(*) FROM orders";
$res_orders = mysqli_query($conn, $sql_orders);
$total_orders = mysqli_fetch_row($res_orders)[0];

// 5. Total Categories
$sql_cats = "SELECT COUNT(*) FROM categories";
$res_cats = mysqli_query($conn, $sql_cats);
$total_categories = mysqli_fetch_row($res_cats)[0];

// Fetch Recent Businesses registered on the platform
$sql_recent_biz = "SELECT b.*, u.username, u.email AS owner_email
                   FROM businesses b
                   JOIN users u ON b.user_id = u.id
                   ORDER BY b.created_at DESC LIMIT 5";
$recent_biz_result = mysqli_query($conn, $sql_recent_biz);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo db_escape_html($page_title); ?> | Admin Console</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>

<header class="site-header">
    <div class="container navbar">
        <a href="../index.php" class="logo-brand">
            🚀 LocalBiz <span>Admin Control</span>
        </a>
        <ul class="nav-links">
            <li><a href="../index.php">View Landing Page</a></li>
        </ul>
        <div class="nav-buttons">
            <span style="font-size: 0.9rem; font-weight: bold; color: var(--secondary-color);">👤 Admin (<?php echo db_escape_html($_SESSION['username']); ?>)</span>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</header>

<div class="dashboard-wrapper animate-fade-in" style="margin-top: 0;">
    <!-- Include platform admin sidebar navigation -->
    <?php include_once '../includes/admin_sidebar.php'; ?>

    <main class="dashboard-content">
        <!-- Dashboard Header -->
        <div class="card" style="margin-bottom: 30px; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: white; border: none;">
            <h1 style="color: #38bdf8; margin-bottom: 8px; font-size: 1.8rem;">Platform Administration Console 🛠️</h1>
            <p style="color: #94a3b8; font-size: 1rem;">Central moderator hub. Keep track of user signups, evaluate business products, monitor global orders across Nepal, and manage active shops.</p>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?php echo db_escape_html($_SESSION['success_message']); ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?php echo db_escape_html($_SESSION['error_message']); ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Stats Counters Dashboard Grid -->
        <div class="stats-grid">
            <div class="stat-card" style="border-left: 4px solid #3b82f6;">
                <div class="stat-info">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Total Users</p>
                </div>
                <div class="stat-icon" style="color: #3b82f6; background-color: rgba(59, 130, 246, 0.1);">👥</div>
            </div>

            <div class="stat-card" style="border-left: 4px solid #10b981;">
                <div class="stat-info">
                    <h3><?php echo $total_businesses; ?></h3>
                    <p>Active Shops</p>
                </div>
                <div class="stat-icon" style="color: #10b981; background-color: rgba(16, 185, 129, 0.1);">🏢</div>
            </div>

            <div class="stat-card" style="border-left: 4px solid #f59e0b;">
                <div class="stat-info">
                    <h3><?php echo $total_products; ?></h3>
                    <p>Listed Products</p>
                </div>
                <div class="stat-icon" style="color: #f59e0b; background-color: rgba(245, 158, 11, 0.1);">🛍️</div>
            </div>

            <div class="stat-card" style="border-left: 4px solid #8b5cf6;">
                <div class="stat-info">
                    <h3><?php echo $total_orders; ?></h3>
                    <p>Total Orders</p>
                </div>
                <div class="stat-icon" style="color: #8b5cf6; background-color: rgba(139, 92, 246, 0.1);">📦</div>
            </div>
        </div>

        <!-- Moderation Quick Guide / Recent Registrations -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <h3 style="margin: 0; font-size: 1.25rem; color: var(--secondary-color);">🏢 Recently Registered Shops</h3>
                <a href="admin/businesses.php" class="btn btn-outline btn-sm">Moderate All Businesses</a>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Shop / Business Name</th>
                            <th>Owner Username</th>
                            <th>Contact Email</th>
                            <th>Theme</th>
                            <th>Date Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($recent_biz_result) > 0): ?>
                            <?php while ($b = mysqli_fetch_assoc($recent_biz_result)): ?>
                                <tr>
                                    <td style="font-weight: 600; color: var(--secondary-color);">
                                        <a href="../store.php?business=<?php echo $b['id']; ?>" target="_blank" style="display: flex; align-items: center; gap: 8px;">
                                            <span><?php echo db_escape_html($b['name']); ?></span>
                                            <span style="font-size: 0.8rem;">🔗</span>
                                        </a>
                                    </td>
                                    <td>@<?php echo db_escape_html($b['username']); ?></td>
                                    <td><?php echo db_escape_html($b['email']); ?></td>
                                    <td><span class="badge badge-confirmed" style="font-size: 0.75rem; background-color: #f1f5f9; color: #475569;"><?php echo strtoupper($b['theme']); ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($b['created_at'])); ?></td>
                                    <td>
                                        <a href="businesses.php?action=edit&id=<?php echo $b['id']; ?>" class="btn btn-outline btn-sm">Edit / Moderate</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--light-text); padding: 30px;">No registered businesses found in the platform.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<footer class="main-footer" style="margin-top: 50px;">
    <div class="container footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> LocalBiz Builder. Developed for Tribhuvan University BCA 4th Semester Project. Procedural PHP & Custom CSS.</p>
    </div>
</footer>

</body>
</html>
