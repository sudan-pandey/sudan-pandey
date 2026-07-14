<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// checkout.php - Cash on Delivery (COD) Checkout Module
// ==========================================

require_once 'includes/db.php';

// Verify there are items in the cart
if (empty($_SESSION['cart']) || !isset($_SESSION['cart_business_id'])) {
    $_SESSION['error_message'] = "Your shopping cart is empty. Please add products before checking out.";
    header("Location: index.php");
    exit();
}

$cart_business_id = (int)$_SESSION['cart_business_id'];
$errors = [];
$success_order_id = 0;

// Fetch business profile associated with this cart session
$sql_st = "SELECT * FROM businesses WHERE id = ? LIMIT 1";
$stmt_st = mysqli_prepare($conn, $sql_st);
mysqli_stmt_bind_param($stmt_st, "i", $cart_business_id);
mysqli_stmt_execute($stmt_st);
$res_st = mysqli_stmt_get_result($stmt_st);
$store = mysqli_fetch_assoc($res_st);
mysqli_stmt_close($stmt_st);

if (!$store) {
    $_SESSION['error_message'] = "Associated shop not found. Cart session corrupted.";
    header("Location: cart.php?action=clear");
    exit();
}

// Fetch all product records in the cart to compile totals and inventory checks
$cart_products = [];
$total_bill_amount = 0.00;
$product_ids = array_keys($_SESSION['cart']);

if (!empty($product_ids)) {
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
    $sql_prods = "SELECT * FROM products WHERE id IN ($placeholders) AND business_id = ?";
    $stmt_prods = mysqli_prepare($conn, $sql_prods);

    $types = str_repeat('i', count($product_ids)) . 'i';
    $params = array_merge($product_ids, [$cart_business_id]);
    mysqli_stmt_bind_param($stmt_prods, $types, ...$params);
    mysqli_stmt_execute($stmt_prods);
    $result_prods = mysqli_stmt_get_result($stmt_prods);

    while ($p_row = mysqli_fetch_assoc($result_prods)) {
        $qty = $_SESSION['cart'][$p_row['id']];
        $p_row['quantity'] = $qty;
        $p_row['subtotal'] = $p_row['price'] * $qty;

        $total_bill_amount += $p_row['subtotal'];
        $cart_products[] = $p_row;
    }
    mysqli_stmt_close($stmt_prods);
}

// Handle Form Submission
$customer_name = '';
$customer_email = '';
$customer_phone = '';
$customer_address = '';
$order_notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_email = trim($_POST['customer_email'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_address = trim($_POST['customer_address'] ?? '');
    $order_notes = trim($_POST['order_notes'] ?? '');

    // 1. PHP Server-Side Validation
    if (empty($customer_name)) {
        $errors[] = "Customer Name is required.";
    }
    if (empty($customer_email) || !filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid Email address is required.";
    }
    if (empty($customer_phone)) {
        $errors[] = "Phone number is required for delivery scheduling.";
    }
    if (empty($customer_address)) {
        $errors[] = "Physical delivery address is required.";
    }

    // 2. Double-check stock before recording order
    foreach ($cart_products as $p) {
        if ($p['quantity'] > $p['stock']) {
            $errors[] = "Insufficient inventory! Only " . $p['stock'] . " units of '" . $p['name'] . "' are left. Please reduce your cart quantity.";
        }
    }

    // 3. Save Order and decrement stock using Transaction
    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            // Save main order record
            $sql_order = "INSERT INTO orders (business_id, customer_name, customer_email, customer_phone, customer_address, order_notes, total_amount, status)
                          VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')";
            $stmt_ord = mysqli_prepare($conn, $sql_order);
            mysqli_stmt_bind_param($stmt_ord, "isssssd",
                $cart_business_id, $customer_name, $customer_email, $customer_phone, $customer_address, $order_notes, $total_bill_amount);
            mysqli_stmt_execute($stmt_ord);
            $success_order_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt_ord);

            // Save individual items and deduct stock
            $sql_item = "INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)";
            $stmt_item = mysqli_prepare($conn, $sql_item);

            $sql_deduct = "UPDATE products SET stock = stock - ? WHERE id = ?";
            $stmt_deduct = mysqli_prepare($conn, $sql_deduct);

            foreach ($cart_products as $item) {
                // Insert item record
                mysqli_stmt_bind_param($stmt_item, "iisdi", $success_order_id, $item['id'], $item['name'], $item['price'], $item['quantity']);
                mysqli_stmt_execute($stmt_item);

                // Deduct inventory stock
                mysqli_stmt_bind_param($stmt_deduct, "ii", $item['quantity'], $item['id']);
                mysqli_stmt_execute($stmt_deduct);
            }

            mysqli_stmt_close($stmt_item);
            mysqli_stmt_close($stmt_deduct);

            // Commit on success
            mysqli_commit($conn);

            // Clear session cart
            $_SESSION['cart'] = [];
            unset($_SESSION['cart_business_id']);

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Database Transaction Failure: Failed to place order. " . $e->getMessage();
        }
    }
}

$page_title = "Checkout Order";
include_once 'includes/header.php';
?>

<div style="max-width: 1000px; margin: 0 auto 50px;" class="animate-fade-in">
    <?php if ($success_order_id > 0): ?>
        <!-- Order Success Message -->
        <div class="card" style="text-align: center; padding: 50px 30px; border-top: 5px solid var(--success-color);">
            <span style="font-size: 4.5rem;">🎉</span>
            <h2 style="color: var(--success-color); margin-top: 15px;">Order Placed Successfully!</h2>
            <p style="font-size: 1.15rem; color: var(--secondary-color); margin-top: 10px;">Thank you for shopping local with <strong><?php echo db_escape_html($store['name']); ?></strong>!</p>

            <div style="background-color: #f8fafc; border: 1px solid var(--border-color); border-radius: 8px; padding: 25px; margin: 30px auto; max-width: 500px; text-align: left;">
                <p><strong>Order ID Reference:</strong> #<?php echo $success_order_id; ?></p>
                <p style="margin-top: 5px;"><strong>Fulfillment Method:</strong> Cash on Delivery (COD) only</p>
                <p style="margin-top: 5px;"><strong>Delivery Status:</strong> Pending confirmation</p>
                <p style="margin-top: 5px;"><strong>Total Invoice Amount:</strong> NPR <?php echo number_format($total_bill_amount, 2); ?></p>
            </div>

            <p style="color: var(--light-text); font-size: 0.95rem; max-width: 600px; margin: 0 auto 30px;">
                The store owner has been notified of your order and will contact you shortly on your phone to schedule delivery.
            </p>
            <a href="store.php?business=<?php echo $cart_business_id; ?>" class="btn btn-primary" style="padding: 12px 30px;">🛍️ Back to Storefront</a>
        </div>
    <?php else: ?>
        <div style="text-align: center; margin-bottom: 40px;">
            <h1 style="font-size: 2rem; font-weight: 800; color: var(--secondary-color);">📋 Checkout Shipping & Delivery</h1>
            <p style="color: var(--light-text); font-size: 1.1rem; margin-top: 5px;">Complete your Cash on Delivery (COD) order for <strong><?php echo db_escape_html($store['name']); ?></strong>.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" style="flex-direction: column; align-items: flex-start;">
                <ul style="padding-left: 20px; margin: 0;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo db_escape_html($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="grid" style="grid-template-columns: 1.2fr 1fr; gap: 30px;">
            <!-- Checkout Form Card -->
            <div class="card">
                <h3 style="font-size: 1.25rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; color: var(--secondary-color);">👤 Delivery Details</h3>

                <form action="checkout.php" method="POST" id="checkoutForm" onsubmit="return validateCheckoutForm()">
                    <div class="form-group">
                        <label for="customer_name">Your Full Name <span style="color: red;">*</span></label>
                        <input type="text" name="customer_name" id="customer_name" class="form-control" placeholder="e.g. Binod Adhikari" value="<?php echo db_escape_html($customer_name); ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="customer_email">Email Address <span style="color: red;">*</span></label>
                            <input type="email" name="customer_email" id="customer_email" class="form-control" placeholder="e.g. binod@gmail.com" value="<?php echo db_escape_html($customer_email); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="customer_phone">Phone / Mobile Number <span style="color: red;">*</span></label>
                            <input type="text" name="customer_phone" id="customer_phone" class="form-control" placeholder="e.g. 9841XXXXXX" value="<?php echo db_escape_html($customer_phone); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="customer_address">Detailed Delivery Address <span style="color: red;">*</span></label>
                        <textarea name="customer_address" id="customer_address" class="form-control" placeholder="House number, street name, city, landmark (e.g. House 42, Lakeside Marg, Pokhara)" required><?php echo db_escape_html($customer_address); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="order_notes">Order Notes (Optional)</label>
                        <textarea name="order_notes" id="order_notes" class="form-control" placeholder="Any specific requirements for packaging, timing or directions..."><?php echo db_escape_html($order_notes); ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-success" style="width: 100%; padding: 14px; font-size: 1.05rem; margin-top: 15px; font-weight: bold;">✔️ Place Cash on Delivery Order</button>
                </form>
            </div>

            <!-- Cart Summary Card -->
            <div>
                <div class="card" style="position: sticky; top: 90px;">
                    <h3 style="font-size: 1.25rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; color: var(--secondary-color);">🛍️ Cart Summary</h3>

                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach ($cart_products as $p): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.95rem;">
                                <div>
                                    <div style="font-weight: 600; color: var(--secondary-color);"><?php echo db_escape_html($p['name']); ?></div>
                                    <div style="color: var(--light-text); font-size: 0.85rem;">Qty: <?php echo $p['quantity']; ?> x NPR <?php echo number_format($p['price'], 2); ?></div>
                                </div>
                                <div style="font-weight: 700; color: var(--secondary-color);">NPR <?php echo number_format($p['subtotal'], 2); ?></div>
                            </div>
                        <?php endforeach; ?>

                        <div style="border-top: 2px dashed var(--border-color); padding-top: 15px; margin-top: 10px; display: flex; justify-content: space-between; align-items: center; font-weight: bold; font-size: 1.1rem;">
                            <div>Total Bill Due:</div>
                            <div style="color: var(--primary-color); font-size: 1.2rem;">NPR <?php echo number_format($total_bill_amount, 2); ?></div>
                        </div>

                        <div style="background-color: #ebf5fb; color: #2980b9; padding: 12px; border-radius: 6px; font-size: 0.85rem; line-height: 1.4; display: flex; gap: 8px; margin-top: 15px;">
                            <span>ℹ️</span>
                            <span><strong>Note:</strong> We support Cash on Delivery (COD) payment options only. There are no online processing fees or card validation requirements.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function validateCheckoutForm() {
    const name = document.getElementById('customer_name').value.trim();
    const email = document.getElementById('customer_email').value.trim();
    const phone = document.getElementById('customer_phone').value.trim();
    const address = document.getElementById('customer_address').value.trim();

    if (!name) {
        alert('Please enter your full name.');
        return false;
    }

    if (!email) {
        alert('Please enter a valid email address.');
        return false;
    }

    if (!phone) {
        alert('Please enter your delivery contact phone number.');
        return false;
    }

    if (!address) {
        alert('Please enter a detailed physical shipping address.');
        return false;
    }

    return true;
}
</script>

<?php include_once 'includes/footer.php'; ?>
