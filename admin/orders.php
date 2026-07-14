<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// admin/orders.php - Platform Orders Monitoring Control (CRUD)
// ==========================================

$page_title = "Global Orders Control";
require_once '../includes/db.php';

// Route protection: requires admin
require_admin();

$action = $_GET['action'] ?? 'list';
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Delete Order
if ($action === 'delete' && $order_id > 0) {
    $sql_del = "DELETE FROM orders WHERE id = ?";
    $stmt_del = mysqli_prepare($conn, $sql_del);
    mysqli_stmt_bind_param($stmt_del, "i", $order_id);

    if (mysqli_stmt_execute($stmt_del)) {
        $_SESSION['success_message'] = "Order #" . $order_id . " was deleted successfully from the database.";
    } else {
        $_SESSION['error_message'] = "Failed to delete the selected order.";
    }
    mysqli_stmt_close($stmt_del);
    header("Location: orders.php");
    exit();
}

// Default: Fetch all global orders
$sql_all = "SELECT o.*, b.name AS business_name FROM orders o
            JOIN businesses b ON o.business_id = b.id
            ORDER BY o.created_at DESC";
$orders_result = mysqli_query($conn, $sql_all);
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
        <div class="nav-buttons">
            <span style="font-size: 0.9rem; font-weight: bold; color: var(--secondary-color);">👤 Admin (<?php echo db_escape_html($_SESSION['username']); ?>)</span>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</header>

<div class="dashboard-wrapper animate-fade-in" style="margin-top: 0;">
    <?php include_once '../includes/admin_sidebar.php'; ?>

    <main class="dashboard-content">
        <div style="margin-bottom: 25px;">
            <h2 style="margin: 0;">📦 Platform Orders Control</h2>
            <p style="color: var(--light-text); font-size: 0.95rem;">Monitor transaction orders logged across the entire builder network.</p>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?php echo db_escape_html($_SESSION['success_message']); ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?php echo db_escape_html($_SESSION['error_message']); ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <div class="card">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Target Shop</th>
                            <th>Customer Name</th>
                            <th>Total Bill</th>
                            <th>Fulfillment Status</th>
                            <th>Date Placed</th>
                            <th style="text-align: right;">Moderator Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($orders_result) > 0): ?>
                            <?php while ($o = mysqli_fetch_assoc($orders_result)): ?>
                                <tr>
                                    <td style="font-weight: 700;">#<?php echo $o['id']; ?></td>
                                    <td style="font-weight: 600;">
                                        <a href="../store.php?business=<?php echo $o['business_id']; ?>" target="_blank" style="text-decoration: underline;">
                                            <?php echo db_escape_html($o['business_name']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600;"><?php echo db_escape_html($o['customer_name']); ?></div>
                                        <div style="font-size: 0.8rem; color: var(--light-text);"><?php echo db_escape_html($o['customer_phone']); ?></div>
                                    </td>
                                    <td style="font-weight: 700; color: var(--secondary-color);">NPR <?php echo number_format($o['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo strtolower($o['status']); ?>"><?php echo $o['status']; ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($o['created_at'])); ?></td>
                                    <td style="text-align: right;">
                                        <a href="orders.php?action=delete&id=<?php echo $o['id']; ?>" onclick="return confirm('WARNING: Are you sure you want to delete this order? All item invoices of this order will be permanently deleted from database!')" class="btn btn-danger btn-sm">🗑️ Delete Order</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--light-text); padding: 30px;">No transaction orders logged on the platform.</td>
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
