<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// store.php - Single Dynamic Storefront Engine with Custom Themes
// ==========================================

require_once 'includes/db.php';

// Retrieve and validate the business ID from query parameter
$business_id = isset($_GET['business']) ? (int)$_GET['business'] : 0;

if ($business_id <= 0) {
    die("<h1>Storefront Error</h1><p>Invalid business identifier. Please check your shop link.</p><p><a href='index.php'>Go Back to Platform Home</a></p>");
}

// Fetch business profile with prepared statement
$sql_biz = "SELECT b.*, u.username FROM businesses b
            JOIN users u ON b.user_id = u.id
            WHERE b.id = ? LIMIT 1";
$stmt_biz = mysqli_prepare($conn, $sql_biz);
mysqli_stmt_bind_param($stmt_biz, "i", $business_id);
mysqli_stmt_execute($stmt_biz);
$result_biz = mysqli_stmt_get_result($stmt_biz);
$store = mysqli_fetch_assoc($result_biz);
mysqli_stmt_close($stmt_biz);

if (!$store) {
    die("<h1>Storefront Error</h1><p>The shop storefront you are looking for does not exist or has been deactivated.</p><p><a href='index.php'>Go Back to Platform Home</a></p>");
}

// Store theme configuration
$theme = $store['theme']; // classic, modern, or minimal

// Fetch categories of this store for filtering sidebar
$sql_cats = "SELECT * FROM categories WHERE business_id = ? ORDER BY name ASC";
$stmt_cats = mysqli_prepare($conn, $sql_cats);
mysqli_stmt_bind_param($stmt_cats, "i", $business_id);
mysqli_stmt_execute($stmt_cats);
$result_cats = mysqli_stmt_get_result($stmt_cats);
$categories = [];
while ($cat_row = mysqli_fetch_assoc($result_cats)) {
    $categories[] = $cat_row;
}
mysqli_stmt_close($stmt_cats);

// Handle Search & Category Filter Query Parameters
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$selected_category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Dynamic Product Query Generation with prepared statements
$sql_prods = "SELECT p.*, c.name AS category_name
              FROM products p
              JOIN categories c ON p.category_id = c.id
              WHERE p.business_id = ? AND p.is_available = 1";

// Append filters if set
$bind_types = "i";
$bind_params = [$business_id];

if ($selected_category_id > 0) {
    $sql_prods .= " AND p.category_id = ?";
    $bind_types .= "i";
    $bind_params[] = $selected_category_id;
}

if (!empty($search_term)) {
    $sql_prods .= " AND (p.name LIKE ? OR c.name LIKE ?)";
    $bind_types .= "ss";
    $like_term = "%" . $search_term . "%";
    $bind_params[] = $like_term;
    $bind_params[] = $like_term;
}

$sql_prods .= " ORDER BY p.created_at DESC";

$stmt_prods = mysqli_prepare($conn, $sql_prods);
// Bind parameters dynamically
mysqli_stmt_bind_param($stmt_prods, $bind_types, ...$bind_params);
mysqli_stmt_execute($stmt_prods);
$products_result = mysqli_stmt_get_result($stmt_prods);

// Count of items currently in the cart
$cart_count = 0;
if (isset($_SESSION['cart']) && isset($_SESSION['cart_business_id']) && (int)$_SESSION['cart_business_id'] === $business_id) {
    foreach ($_SESSION['cart'] as $qty) {
        $cart_count += $qty;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo db_escape_html($store['name']); ?> - Online Shop</title>

    <!-- Link dynamic selected theme stylesheet -->
    <link rel="stylesheet" href="css/<?php echo $theme; ?>.css">
</head>
<body class="theme-<?php echo $theme; ?>">

<!-- Store Navigation Header -->
<header class="store-header">
    <div class="store-navbar" style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
        <a href="store.php?business=<?php echo $business_id; ?>" class="store-logo">
            <?php if ($store['logo']): ?>
                <img src="uploads/<?php echo db_escape_html($store['logo']); ?>" style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%; border: 2px solid #fff;" alt="">
            <?php endif; ?>
            <?php echo db_escape_html($store['name']); ?>
        </a>

        <ul class="store-nav-links">
            <li><a href="store.php?business=<?php echo $business_id; ?>" class="active">Shop Products</a></li>
            <li><a href="#about-store">About Our Shop</a></li>
            <li><a href="#contact-store">Location & Contacts</a></li>
            <li>
                <a href="cart.php" style="position: relative; font-weight: bold; background-color: var(--classic-accent); padding: 5px 12px; border-radius: 4px; color: white;">
                    🛒 Cart (<?php echo $cart_count; ?>)
                </a>
            </li>
        </ul>
    </div>
</header>

<div style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
    <!-- Theme Specific Notifications -->
    <?php
    if (isset($_SESSION['success_message'])) {
        echo '<div style="background-color: #d1fae5; color: #047857; padding: 14px 20px; border-radius: 4px; margin-top: 20px; font-weight: bold; font-family: sans-serif;">' . db_escape_html($_SESSION['success_message']) . '</div>';
        unset($_SESSION['success_message']);
    }
    if (isset($_SESSION['error_message'])) {
        echo '<div style="background-color: #fee2e2; color: #b91c1c; padding: 14px 20px; border-radius: 4px; margin-top: 20px; font-weight: bold; font-family: sans-serif;">' . db_escape_html($_SESSION['error_message']) . '</div>';
        unset($_SESSION['error_message']);
    }
    ?>

    <!-- Store Hero Banner -->
    <?php
    $banner_url = $store['banner'] ? 'uploads/' . $store['banner'] : '';
    ?>
    <section class="store-hero" <?php if ($banner_url): ?>style="background-image: url('<?php echo $banner_url; ?>');"<?php endif; ?>>
        <div class="store-hero-content">
            <h1><?php echo db_escape_html($store['name']); ?></h1>
            <p><?php echo db_escape_html($store['description']); ?></p>
        </div>
    </section>

    <!-- Search & Filter Row -->
    <section style="background-color: #f1f5f9; padding: 15px 20px; border-radius: 8px; margin-bottom: 40px; font-family: sans-serif;">
        <form action="store.php" method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
            <input type="hidden" name="business" value="<?php echo $business_id; ?>">

            <!-- Category select -->
            <div style="flex-grow: 1; min-width: 200px;">
                <select name="category" onchange="this.form.submit()" style="width: 100%; padding: 10px; border-radius: 4px; border: 1px solid #cbd5e1;">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $selected_category_id === (int)$cat['id'] ? 'selected' : ''; ?>>
                            <?php echo db_escape_html($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Product search term input -->
            <div style="flex-grow: 2; min-width: 280px; display: flex; gap: 10px;">
                <input type="text" name="search" placeholder="Search products..." value="<?php echo db_escape_html($search_term); ?>" style="flex-grow: 1; padding: 10px; border-radius: 4px; border: 1px solid #cbd5e1;">
                <button type="submit" style="background-color: var(--classic-primary, #1e3a8a); color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold;">🔍 Search</button>
            </div>

            <?php if (!empty($search_term) || $selected_category_id > 0): ?>
                <a href="store.php?business=<?php echo $business_id; ?>" style="color: #ef4444; font-weight: 600;">Clear Filters</a>
            <?php endif; ?>
        </form>
    </section>

    <!-- Main Storefront Layout Grid -->
    <div class="store-layout">
        <!-- Sidebar Navigation categories lists -->
        <aside class="category-sidebar">
            <h3>📁 Shop Categories</h3>
            <ul class="category-list">
                <li>
                    <a href="store.php?business=<?php echo $business_id; ?>" class="<?php echo $selected_category_id === 0 ? 'active' : ''; ?>">All Categories</a>
                </li>
                <?php foreach ($categories as $cat): ?>
                    <li>
                        <a href="store.php?business=<?php echo $business_id; ?>&category=<?php echo $cat['id']; ?>" class="<?php echo $selected_category_id === (int)$cat['id'] ? 'active' : ''; ?>">
                            <?php echo db_escape_html($cat['name']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <!-- Right side: Products catalog -->
        <main>
            <div class="product-grid">
                <?php if (mysqli_num_rows($products_result) > 0): ?>
                    <?php while ($prod = mysqli_fetch_assoc($products_result)): ?>
                        <div class="product-card">
                            <div class="product-image-wrapper">
                                <?php if ($prod['image']): ?>
                                    <img src="uploads/<?php echo db_escape_html($prod['image']); ?>" alt="<?php echo db_escape_html($prod['name']); ?>">
                                <?php else: ?>
                                    <div style="height: 100%; display: flex; align-items: center; justify-content: center; background-color: #f1f5f9; color: #94a3b8; font-family: sans-serif;">🛍️ No Image Available</div>
                                <?php endif; ?>
                            </div>
                            <div class="product-details">
                                <span class="product-category-label"><?php echo db_escape_html($prod['category_name']); ?></span>
                                <h4 class="product-title"><?php echo db_escape_html($prod['name']); ?></h4>
                                <div class="product-price">NPR <?php echo number_format($prod['price'], 2); ?></div>

                                <form action="cart.php?action=add" method="POST">
                                    <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                                    <input type="hidden" name="business_id" value="<?php echo $business_id; ?>">

                                    <?php if ($prod['stock'] > 0): ?>
                                        <button type="submit" class="btn-buy">🛒 Add to Cart</button>
                                    <?php else: ?>
                                        <button type="button" class="btn-buy" style="background-color: #cbd5e1; color: #94a3b8; cursor: not-allowed;" disabled>Sold Out</button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="grid-column: 1 / -1; text-align: center; padding: 60px; border: 1px dashed #cbd5e1; border-radius: 4px; font-family: sans-serif;">
                        <span style="font-size: 3rem;">📦</span>
                        <h4 style="margin-top: 15px;">No Products Found</h4>
                        <p style="color: #64748b; margin-top: 5px;">There are no active products on shelf matching the search criteria.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- About Store Section -->
    <section id="about-store" style="margin-top: 80px; padding: 40px; background-color: #fff; border: 1px solid var(--classic-border, #e5e5e5); border-radius: 4px;">
        <h2 style="margin-bottom: 15px;">📜 About <?php echo db_escape_html($store['name']); ?></h2>
        <p style="font-size: 1.1rem; line-height: 1.8; color: #334155;"><?php echo nl2br(db_escape_html($store['description'])); ?></p>
    </section>

    <!-- Location & Contact channels -->
    <section id="contact-store" style="margin-top: 40px; margin-bottom: 80px; display: grid; grid-template-columns: 1.2fr 1fr; gap: 30px; font-family: sans-serif;">
        <div style="padding: 40px; background-color: #fff; border: 1px solid var(--classic-border, #e5e5e5); border-radius: 4px;">
            <h2 style="margin-bottom: 20px;">📞 Connect with Us</h2>
            <p style="margin-bottom: 15px;">We are happy to answer any questions about our inventory, pricing, or custom orders.</p>

            <div style="line-height: 2;">
                <?php if ($store['address']): ?>
                    <div>📍 <strong>Address:</strong> <?php echo db_escape_html($store['address']); ?></div>
                <?php endif; ?>
                <?php if ($store['phone']): ?>
                    <div>📞 <strong>Phone:</strong> <?php echo db_escape_html($store['phone']); ?></div>
                <?php endif; ?>
                <?php if ($store['email']): ?>
                    <div>✉️ <strong>Email:</strong> <?php echo db_escape_html($store['email']); ?></div>
                <?php endif; ?>
            </div>

            <!-- Direct WhatsApp API Integration -->
            <?php if ($store['whatsapp_number']): ?>
                <?php
                // Format whatsapp url safely
                $wa_cleaned = preg_replace('/[^0-9+]/', '', $store['whatsapp_number']);
                $wa_url = "https://api.whatsapp.com/send?phone=" . urlencode($wa_cleaned) . "&text=Hello%20" . urlencode($store['name']) . ",%20I%20am%20interested%20in%20your%20products!";
                ?>
                <div style="margin-top: 25px;">
                    <a href="<?php echo $wa_url; ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 8px; background-color: #25d366; color: white; padding: 12px 25px; border-radius: 4px; font-weight: bold; text-decoration: none;">
                        💬 Chat on WhatsApp
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div style="padding: 40px; background-color: #f8fafc; border: 1px solid var(--classic-border, #e5e5e5); border-radius: 4px; display: flex; flex-direction: column; justify-content: center;">
            <h3 style="margin-bottom: 15px;">🌐 Social Media Networks</h3>
            <p style="margin-bottom: 20px;">Follow our pages for regular updates, discount coupons, and new stock alerts.</p>

            <div style="display: flex; flex-direction: column; gap: 15px;">
                <?php if ($store['facebook_link']): ?>
                    <a href="<?php echo db_escape_html($store['facebook_link']); ?>" target="_blank" style="color: #1e3a8a; font-weight: 600; text-decoration: underline;">🔵 Visit Facebook Page</a>
                <?php endif; ?>
                <?php if ($store['instagram_link']): ?>
                    <a href="<?php echo db_escape_html($store['instagram_link']); ?>" target="_blank" style="color: #db2777; font-weight: 600; text-decoration: underline;">📸 Follow on Instagram</a>
                <?php endif; ?>
                <?php if (!$store['facebook_link'] && !$store['instagram_link']): ?>
                    <p style="color: #64748b; font-style: italic;">No social links configured yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<!-- Dynamic theme storefront footer -->
<footer class="store-footer">
    <div style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
        <h3><?php echo db_escape_html($store['name']); ?></h3>
        <p>&copy; <?php echo date('Y'); ?>. All Rights Reserved. Powered by <a href="index.php" style="font-weight: 700;">LocalBiz Builder Platform</a>.</p>
    </div>
</footer>

</body>
</html>
<?php
mysqli_stmt_close($stmt_prods);
?>
