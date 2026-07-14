<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// cart.php - Customer Shopping Cart Manager (Session-based, Store-specific)
// ==========================================

require_once 'includes/db.php';

$errors = [];
$action = $_GET['action'] ?? 'view';

// Ensure session cart is initialized
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// 1. ADD TO CART ACTION
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $business_id = (int)$_POST['business_id'];

    // Check if cart contains items from a DIFFERENT business
    if (isset($_SESSION['cart_business_id']) && (int)$_SESSION['cart_business_id'] !== $business_id && !empty($_SESSION['cart'])) {
        // Fetch current active business name for user-friendly alert
        $prev_biz_id = (int)$_SESSION['cart_business_id'];
        $sql_prev = "SELECT name FROM businesses WHERE id = ? LIMIT 1";
        $stmt_prev = mysqli_prepare($conn, $sql_prev);
        mysqli_stmt_bind_param($stmt_prev, "i", $prev_biz_id);
        mysqli_stmt_execute($stmt_prev);
        mysqli_stmt_bind_result($stmt_prev, $prev_name);
        mysqli_stmt_fetch($stmt_prev);
        mysqli_stmt_close($stmt_prev);

        $_SESSION['error_message'] = "Your cart contains items from another store ('" . ($prev_name ?? 'Previous Store') . "'). Please checkout or empty that cart first before shopping here.";
        header("Location: store.php?business=" . $business_id);
        exit();
    }

    // Set active cart business tenancy
    $_SESSION['cart_business_id'] = $business_id;

    // Fetch product stock from database to verify
    $sql_prod = "SELECT stock FROM products WHERE id = ? AND business_id = ? LIMIT 1";
    $stmt_p = mysqli_prepare($conn, $sql_prod);
    mysqli_stmt_bind_param($stmt_p, "ii", $product_id, $business_id);
    mysqli_stmt_execute($stmt_p);
    mysqli_stmt_bind_result($stmt_p, $db_stock);
    mysqli_stmt_fetch($stmt_p);
    mysqli_stmt_close($stmt_p);

    // Add or increment item
    $current_qty = isset($_SESSION['cart'][$product_id]) ? $_SESSION['cart'][$product_id] : 0;
    if ($current_qty + 1 > $db_stock) {
        $_SESSION['error_message'] = "Cannot add more items. Maximum available stock reached!";
    } else {
        $_SESSION['cart'][$product_id] = $current_qty + 1;
        $_SESSION['success_message'] = "Product added successfully to your shopping cart!";
    }

    header("Location: store.php?business=" . $business_id);
    exit();
}

// 2. UPDATE QUANTITY ACTION
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $qty = (int)$_POST['quantity'];
    $business_id = (int)$_SESSION['cart_business_id'];

    if ($qty <= 0) {
        unset($_SESSION['cart'][$product_id]);
    } else {
        // Fetch product stock from database to verify
        $sql_prod = "SELECT stock FROM products WHERE id = ? AND business_id = ? LIMIT 1";
        $stmt_p = mysqli_prepare($conn, $sql_prod);
        mysqli_stmt_bind_param($stmt_p, "ii", $product_id, $business_id);
        mysqli_stmt_execute($stmt_p);
        mysqli_stmt_bind_result($stmt_p, $db_stock);
        mysqli_stmt_fetch($stmt_p);
        mysqli_stmt_close($stmt_p);

        if ($qty > $db_stock) {
            $_SESSION['error_message'] = "Requested quantity exceeds available inventory stock of " . $db_stock . " items.";
            $_SESSION['cart'][$product_id] = $db_stock; // cap at max stock
        } else {
            $_SESSION['cart'][$product_id] = $qty;
            $_SESSION['success_message'] = "Shopping cart quantity updated successfully!";
        }
    }

    header("Location: cart.php");
    exit();
}

// 3. REMOVE SINGLE ITEM ACTION
if ($action === 'remove' && isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    unset($_SESSION['cart'][$product_id]);
    $_SESSION['success_message'] = "Product removed from cart.";
    header("Location: cart.php");
    exit();
}

// 4. CLEAR ENTIRE CART ACTION
if ($action === 'clear') {
    $_SESSION['cart'] = [];
    unset($_SESSION['cart_business_id']);
    $_SESSION['success_message'] = "Your shopping cart has been cleared.";
    header("Location: index.php");
    exit();
}

// Default: View Cart list of items
$cart_items = [];
$total_bill = 0.00;
$store_info = null;

if (!empty($_SESSION['cart']) && isset($_SESSION['cart_business_id'])) {
    $cart_business_id = (int)$_SESSION['cart_business_id'];

    // Fetch store profile
    $sql_store = "SELECT * FROM businesses WHERE id = ? LIMIT 1";
    $stmt_st = mysqli_prepare($conn, $sql_store);
    mysqli_stmt_bind_param($stmt_st, "i", $cart_business_id);
    mysqli_stmt_execute($stmt_st);
    $res_st = mysqli_stmt_get_result($stmt_st);
    $store_info = mysqli_fetch_assoc($res_st);
    mysqli_stmt_close($stmt_st);

    // Fetch added product details from DB
    $product_ids = array_keys($_SESSION['cart']);
    if (!empty($product_ids)) {
        // Since we are coding procedurally, let's make an IN clause safely
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $sql_prods = "SELECT * FROM products WHERE id IN ($placeholders) AND business_id = ?";

        $stmt_prods = mysqli_prepare($conn, $sql_prods);

        // Bind arguments dynamically
        $types = str_repeat('i', count($product_ids)) . 'i';
        $params = array_merge($product_ids, [$cart_business_id]);
        mysqli_stmt_bind_param($stmt_prods, $types, ...$params);
        mysqli_stmt_execute($stmt_prods);
        $result_prods = mysqli_stmt_get_result($stmt_prods);

        while ($prod = mysqli_fetch_assoc($result_prods)) {
            $qty = $_SESSION['cart'][$prod['id']];
            $subtotal = $prod['price'] * $qty;
            $total_bill += $subtotal;

            $prod['quantity'] = $qty;
            $prod['subtotal'] = $subtotal;
            $cart_items[] = $prod;
        }
        mysqli_stmt_close($stmt_prods);
    }
}

$page_title = "My Shopping Cart";
include_once 'includes/header.php';
?>

<div style="max-width: 900px; margin: 0 auto 50px;" class="animate-fade-in">
    <div style="text-align: center; margin-bottom: 40px;">
        <h1 style="font-size: 2rem; font-weight: 800; color: var(--secondary-color);">🛒 My Shopping Cart</h1>
        <?php if ($store_info): ?>
            <p style="color: var(--light-text); font-size: 1.1rem; margin-top: 5px;">Shopping from: <strong><?php echo db_escape_html($store_info['name']); ?></strong></p>
        <?php endif; ?>
    </div>

    <?php if (!empty($cart_items)): ?>
        <div class="grid" style="grid-template-columns: 2fr 12fr; gap: 30px;">
            <!-- Dummy columns override to standard list container -->
        </div>

        <div class="card" style="margin-bottom: 30px;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product Details</th>
                            <th>Unit Price</th>
                            <th style="width: 150px;">Quantity</th>
                            <th>Subtotal</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td style="display: flex; align-items: center; gap: 12px; font-weight: 600;">
                                    <?php if ($item['image']): ?>
                                        <img src="uploads/<?php echo db_escape_html($item['image']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" alt="">
                                    <?php else: ?>
                                        <div style="width: 50px; height: 50px; background-color: #cbd5e1; border-radius: 4px;"></div>
                                    <?php endif; ?>
                                    <?php echo db_escape_html($item['name']); ?>
                                </td>
                                <td>NPR <?php echo number_format($item['price'], 2); ?></td>
                                <td>
                                    <!-- Form to update quantity -->
                                    <form action="cart.php?action=update" method="POST" style="display: flex; gap: 5px;">
                                        <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                                        <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>" style="width: 60px; padding: 6px; border-radius: 4px; border: 1px solid #cbd5e1; font-weight: bold; text-align: center;" required>
                                        <button type="submit" class="btn btn-outline btn-sm" style="padding: 6px 10px;">💾</button>
                                    </form>
                                </td>
                                <td style="font-weight: 700; color: var(--secondary-color);">NPR <?php echo number_format($item['subtotal'], 2); ?></td>
                                <td style="text-align: right;">
                                    <a href="cart.php?action=remove&id=<?php echo $item['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove product from cart?')">🗑️ Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <tr style="background-color: #f8fafc; font-weight: 800; font-size: 1.1rem;">
                            <td colspan="3" style="text-align: right;">Total Amount Due:</td>
                            <td colspan="2" style="color: var(--primary-color); font-size: 1.25rem;">NPR <?php echo number_format($total_bill, 2); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Action Buttons -->
            <div style="margin-top: 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div style="display: flex; gap: 10px;">
                    <a href="store.php?business=<?php echo $_SESSION['cart_business_id']; ?>" class="btn btn-outline">🛍️ Continue Shopping</a>
                    <a href="cart.php?action=clear" onclick="return confirm('Are you sure you want to completely empty your cart?')" class="btn btn-danger btn-outline">🗑️ Clear Cart</a>
                </div>
                <div>
                    <a href="checkout.php" class="btn btn-success" style="padding: 12px 30px; font-size: 1.05rem;">📋 Proceed to Checkout (COD)</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="card" style="text-align: center; padding: 60px 40px; border: 1px dashed var(--border-color);">
            <span style="font-size: 4rem;">🛒</span>
            <h2 style="margin-top: 20px;">Your Shopping Cart is Empty</h2>
            <p style="color: var(--light-text); margin-top: 5px; max-width: 500px; margin-left: auto; margin-right: auto;">You haven't added any products to your cart yet. Explore our featured local stores and grab something organic or handcrafted!</p>
            <a href="index.php" class="btn btn-primary" style="margin-top: 25px;">🌐 Discover Local Shops</a>
        </div>
    <?php endif; ?>
</div>

<?php include_once 'includes/footer.php'; ?>
