<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// admin/categories.php - Platform Categories Moderation Control (CRUD)
// ==========================================

$page_title = "Global Categories Control";
require_once '../includes/db.php';

// Route protection: requires admin
require_admin();

$action = $_GET['action'] ?? 'list';
$cat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Delete Category
if ($action === 'delete' && $cat_id > 0) {
    $sql_del = "DELETE FROM categories WHERE id = ?";
    $stmt_del = mysqli_prepare($conn, $sql_del);
    mysqli_stmt_bind_param($stmt_del, "i", $cat_id);

    if (mysqli_stmt_execute($stmt_del)) {
        $_SESSION['success_message'] = "Category deleted successfully from the platform.";
    } else {
        $_SESSION['error_message'] = "Failed to delete the selected category.";
    }
    mysqli_stmt_close($stmt_del);
    header("Location: categories.php");
    exit();
}

// Fetch all global categories
$sql_all = "SELECT c.*, b.name AS business_name FROM categories c
            JOIN businesses b ON c.business_id = b.id
            ORDER BY b.name ASC, c.name ASC";
$categories_result = mysqli_query($conn, $sql_all);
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
            <h2 style="margin: 0;">📁 Platform Categories Control</h2>
            <p style="color: var(--light-text); font-size: 0.95rem;">Review product catalog categories listed by registered store owners.</p>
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
                            <th>Category ID</th>
                            <th>Category Name</th>
                            <th>Belongs to Business</th>
                            <th>Date Created</th>
                            <th style="text-align: right;">Moderator Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($categories_result) > 0): ?>
                            <?php while ($c = mysqli_fetch_assoc($categories_result)): ?>
                                <tr>
                                    <td style="font-weight: 700;">#<?php echo $c['id']; ?></td>
                                    <td style="font-weight: 600;"><?php echo db_escape_html($c['name']); ?></td>
                                    <td>
                                        <a href="../store.php?business=<?php echo $c['business_id']; ?>" target="_blank" style="font-weight: 600; text-decoration: underline;">
                                            <?php echo db_escape_html($c['business_name']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($c['created_at'])); ?></td>
                                    <td style="text-align: right;">
                                        <a href="categories.php?action=delete&id=<?php echo $c['id']; ?>" onclick="return confirm('WARNING: Deleting this category will instantly delete all products listed under it across this store! Are you sure you want to proceed?')" class="btn btn-danger btn-sm">🗑️ Delete Category</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--light-text); padding: 30px;">No listed categories found on the platform.</td>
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
