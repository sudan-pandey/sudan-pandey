<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// dashboard.php - Business Owner Main Dashboard Hub
// ==========================================

$page_title = "Business Owner Dashboard";
require_once 'includes/db.php';

// Route protection: requires standard business owner role
require_owner();

// Fetch the owner's business profile
$business = get_owner_business();

if (!$business) {
    // If somehow a business row does not exist, redirect them to profile setup page
    $_SESSION['error_message'] = "Please set up your business profile first to activate your dashboard.";
    header("Location: business/profile.php");
    exit();
}

$business_id = (int)$business['id'];

// Fetch Statistics counts using secure prepared statements
// 1. Product Count
$sql_prod_count = "SELECT COUNT(*) FROM products WHERE business_id = ?";
$stmt_prod = mysqli_prepare($conn, $sql_prod_count);
mysqli_stmt_bind_param($stmt_prod, "i", $business_id);
mysqli_stmt_execute($stmt_prod);
mysqli_stmt_bind_result($stmt_prod, $product_count);
mysqli_stmt_fetch($stmt_prod);
mysqli_stmt_close($stmt_prod);

// 2. Category Count
$sql_cat_count = "SELECT COUNT(*) FROM categories WHERE business_id = ?";
$stmt_cat = mysqli_prepare($conn, $sql_cat_count);
mysqli_stmt_bind_param($stmt_cat, "i", $business_id);
mysqli_stmt_execute($stmt_cat);
mysqli_stmt_bind_result($stmt_cat, $category_count);
mysqli_stmt_fetch($stmt_cat);
mysqli_stmt_close($stmt_cat);

// 3. Order Count
$sql_ord_count = "SELECT COUNT(*) FROM orders WHERE business_id = ?";
$stmt_ord = mysqli_prepare($conn, $sql_ord_count);
mysqli_stmt_bind_param($stmt_ord, "i", $business_id);
mysqli_stmt_execute($stmt_ord);
mysqli_stmt_bind_result($stmt_ord, $order_count);
mysqli_stmt_fetch($stmt_ord);
mysqli_stmt_close($stmt_ord);

// 4. Recent Products (Fetch latest 5 products)
$sql_recent_prods = "SELECT p.*, c.name AS category_name
                     FROM products p
                     JOIN categories c ON p.category_id = c.id
                     WHERE p.business_id = ?
                     ORDER BY p.created_at DESC LIMIT 5";
$stmt_recent = mysqli_prepare($conn, $sql_recent_prods);
mysqli_stmt_bind_param($stmt_recent, "i", $business_id);
mysqli_stmt_execute($stmt_recent);
$recent_products_result = mysqli_stmt_get_result($stmt_recent);

include_once 'includes/header.php';
?>

<div class="dashboard-wrapper animate-fade-in" style="margin-top: 0;">
    <!-- Sidebar component -->
    <?php include_once 'includes/business_sidebar.php'; ?>

    <!-- Main Content Area -->
    <main class="dashboard-content">
        <!-- Welcome Card -->
        <div class="card" style="margin-bottom: 30px; background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%); color: white; border: none;">
            <h1 style="color: white; margin-bottom: 8px; font-size: 1.8rem;">Namaste, <?php echo db_escape_html($_SESSION['username']); ?>! 👋</h1>
            <p style="color: #cbd5e1; font-size: 1rem;">Welcome to your store control center. Here you can configure your business profile, add catalogs, choose themes, and process customer orders.</p>
            <div style="margin-top: 15px; display: flex; gap: 10px;">
                <a href="store.php?business=<?php echo $business_id; ?>" target="_blank" class="btn btn-primary btn-sm" style="background-color: var(--primary-color); border-color: var(--primary-color);">🌐 View My Live Storefront</a>
                <a href="business/profile.php" class="btn btn-outline btn-sm" style="border-color: #cbd5e1; color: #cbd5e1;">⚙️ Edit Profile</a>
            </div>
        </div>

        <!-- Stats Counters -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $product_count; ?></h3>
                    <p>Total Products</p>
                </div>
                <div class="stat-icon">🛍️</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $category_count; ?></h3>
                    <p>Categories</p>
                </div>
                <div class="stat-icon">📁</div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3><?php echo $order_count; ?></h3>
                    <p>Order Requests</p>
                </div>
                <div class="stat-icon">📦</div>
            </div>

            <div class="stat-card" style="border-left: 4px solid var(--success-color);">
                <div class="stat-info">
                    <h3 style="font-size: 1.25rem; color: var(--success-color);"><?php echo ucfirst($business['theme']); ?></h3>
                    <p>Selected Theme</p>
                </div>
                <div class="stat-icon">🎨</div>
            </div>
        </div>

        <!-- Recent Products Section -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin: 0; font-size: 1.25rem;">🆕 Recently Listed Products</h3>
                <a href="business/products.php" class="btn btn-outline btn-sm">Manage Products</a>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($recent_products_result) > 0): ?>
                            <?php while ($prod = mysqli_fetch_assoc($recent_products_result)): ?>
                                <tr>
                                    <td style="display: flex; align-items: center; gap: 10px; font-weight: 600;">
                                        <?php if ($prod['image']): ?>
                                            <img src="uploads/<?php echo db_escape_html($prod['image']); ?>" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;" alt="">
                                        <?php else: ?>
                                            <div style="width: 40px; height: 40px; background-color: #cbd5e1; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 0.8rem;">No Image</div>
                                        <?php endif; ?>
                                        <?php echo db_escape_html($prod['name']); ?>
                                    </td>
                                    <td><?php echo db_escape_html($prod['category_name']); ?></td>
                                    <td style="font-weight: 700;">NPR <?php echo number_format($prod['price'], 2); ?></td>
                                    <td>
                                        <?php if ($prod['is_available'] && $prod['stock'] > 0): ?>
                                            <span class="badge badge-delivered" style="font-size: 0.75rem;">In Stock (<?php echo $prod['stock']; ?>)</span>
                                        <?php else: ?>
                                            <span class="badge badge-cancelled" style="font-size: 0.75rem;">Out of Stock (<?php echo $prod['stock']; ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="business/products.php?action=edit&id=<?php echo $prod['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: var(--light-text); padding: 30px;">
                                    No products found. Start by listing your first product!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php
mysqli_stmt_close($stmt_recent);
include_once 'includes/footer.php';
?>
