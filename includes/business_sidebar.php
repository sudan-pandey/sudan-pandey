<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// includes/business_sidebar.php - Sidebar for Business Owners
// ==========================================

$current_page = basename($_SERVER['PHP_SELF']);
$owner_business = get_owner_business();

// Detect current execution directory level to dynamically adjust relative link paths
$is_in_subdir = (strpos($_SERVER['PHP_SELF'], '/business/') !== false);
$biz_prefix = $is_in_subdir ? '' : 'business/';
$root_prefix = $is_in_subdir ? '../' : '';
?>
<aside class="sidebar">
    <div style="text-align: center; padding: 10px 20px 25px; border-bottom: 1px solid #4338ca;">
        <div style="font-size: 1.2rem; font-weight: bold; color: #fff; margin-bottom: 5px;">
            💼 Store Manager
        </div>
        <div style="font-size: 0.85rem; color: #a5b4fc;">
            <?php echo $owner_business ? db_escape_html($owner_business['name']) : 'No Shop Created Yet'; ?>
        </div>
    </div>

    <div class="sidebar-title" style="margin-top: 15px;">Manage Store</div>
    <ul class="sidebar-menu">
        <li class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
            <a href="<?php echo $root_prefix; ?>dashboard.php">📊 General Stats</a>
        </li>
        <li class="<?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
            <a href="<?php echo $root_prefix . $biz_prefix; ?>profile.php">⚙️ Business Profile</a>
        </li>
        <li class="<?php echo $current_page === 'categories.php' ? 'active' : ''; ?>">
            <a href="<?php echo $root_prefix . $biz_prefix; ?>categories.php">📁 Categories</a>
        </li>
        <li class="<?php echo $current_page === 'products.php' ? 'active' : ''; ?>">
            <a href="<?php echo $root_prefix . $biz_prefix; ?>products.php">🛍️ Products List</a>
        </li>
        <li class="<?php echo $current_page === 'orders.php' ? 'active' : ''; ?>">
            <a href="<?php echo $root_prefix . $biz_prefix; ?>orders.php">📦 Order Requests</a>
        </li>
    </ul>

    <div class="sidebar-title" style="margin-top: 25px;">Storefront Link</div>
    <ul class="sidebar-menu">
        <?php if ($owner_business): ?>
            <li>
                <a href="<?php echo $root_prefix; ?>store.php?business=<?php echo $owner_business['id']; ?>" target="_blank">🌐 View Storefront</a>
            </li>
        <?php else: ?>
            <li>
                <a href="<?php echo $root_prefix . $biz_prefix; ?>profile.php">⚠️ Setup Profile First</a>
            </li>
        <?php endif; ?>
    </ul>

    <div class="sidebar-title" style="margin-top: 25px;">Account</div>
    <ul class="sidebar-menu">
        <li>
            <a href="<?php echo $root_prefix; ?>logout.php">🚪 Log Out</a>
        </li>
    </ul>
</aside>
