<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// admin/products.php - Platform Products Moderation Control (CRUD)
// ==========================================

$page_title = "Global Products Control";
require_once '../includes/db.php';

// Route protection: requires admin
require_admin();

$action = $_GET['action'] ?? 'list';
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Delete Product
if ($action === 'delete' && $product_id > 0) {
    // Delete physical file if exists
    $sql_img = "SELECT image FROM products WHERE id = ? LIMIT 1";
    $stmt_img = mysqli_prepare($conn, $sql_img);
    mysqli_stmt_bind_param($stmt_img, "i", $product_id);
    mysqli_stmt_execute($stmt_img);
    $res_img = mysqli_stmt_get_result($stmt_img);
    if ($prod_img = mysqli_fetch_assoc($res_img)) {
        if ($prod_img['image'] && file_exists('../uploads/' . $prod_img['image'])) {
            unlink('../uploads/' . $prod_img['image']);
        }
    }
    mysqli_stmt_close($stmt_img);

    // Delete database record
    $sql_del = "DELETE FROM products WHERE id = ?";
    $stmt_del = mysqli_prepare($conn, $sql_del);
    mysqli_stmt_bind_param($stmt_del, "i", $product_id);

    if (mysqli_stmt_execute($stmt_del)) {
        $_SESSION['success_message'] = "Product was deleted successfully from the platform.";
    } else {
        $_SESSION['error_message'] = "Failed to delete the selected product.";
    }
    mysqli_stmt_close($stmt_del);
    header("Location: products.php");
    exit();
}

// Fetch all global products
$sql_all = "SELECT p.*, b.name AS business_name, c.name AS category_name
            FROM products p
            JOIN businesses b ON p.business_id = b.id
            JOIN categories c ON p.category_id = c.id
            ORDER BY p.created_at DESC";
$products_result = mysqli_query($conn, $sql_all);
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
            <h2 style="margin: 0;">🛍️ Platform Products Control</h2>
            <p style="color: var(--light-text); font-size: 0.95rem;">Monitor product stock, details and imagery uploaded by businesses. Delete inappropriate items.</p>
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
                            <th>Product Info</th>
                            <th>Belongs to Business</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Availability</th>
                            <th style="text-align: right;">Moderator Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($products_result) > 0): ?>
                            <?php while ($p = mysqli_fetch_assoc($products_result)): ?>
                                <tr>
                                    <td style="display: flex; align-items: center; gap: 10px; font-weight: 600;">
                                        <?php if ($p['image']): ?>
                                            <img src="../uploads/<?php echo db_escape_html($p['image']); ?>" style="width: 45px; height: 45px; object-fit: cover; border-radius: 4px;" alt="">
                                        <?php else: ?>
                                            <div style="width: 45px; height: 45px; background-color: #cbd5e1; border-radius: 4px;"></div>
                                        <?php endif; ?>
                                        <div>
                                            <div><?php echo db_escape_html($p['name']); ?></div>
                                            <div style="font-size: 0.8rem; color: var(--light-text); font-weight: normal; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo db_escape_html($p['description']); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="../store.php?business=<?php echo $p['business_id']; ?>" target="_blank" style="font-weight: 600; text-decoration: underline;">
                                            <?php echo db_escape_html($p['business_name']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo db_escape_html($p['category_name']); ?></td>
                                    <td style="font-weight: 700; color: var(--secondary-color);">NPR <?php echo number_format($p['price'], 2); ?></td>
                                    <td><?php echo $p['stock']; ?> pcs</td>
                                    <td>
                                        <?php if ($p['is_available'] && $p['stock'] > 0): ?>
                                            <span class="badge badge-delivered" style="font-size: 0.7rem;">Available</span>
                                        <?php else: ?>
                                            <span class="badge badge-cancelled" style="font-size: 0.7rem;">Sold Out</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: right;">
                                        <a href="products.php?action=delete&id=<?php echo $p['id']; ?>" onclick="return confirm('Are you sure you want to delete this product? All active shopper charts containing this item will automatically update.')" class="btn btn-danger btn-sm">🗑️ Delete Product</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--light-text); padding: 30px;">No listed products found on the platform.</td>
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
