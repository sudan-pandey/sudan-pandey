<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// business/orders.php - Manage Business Orders (CRUD & Status Toggles)
// ==========================================

$page_title = "Manage Store Orders";
require_once '../includes/db.php';

// Route protection
require_owner();

$business = get_owner_business();
if (!$business) {
    $_SESSION['error_message'] = "Please set up your business profile first.";
    header("Location: profile.php");
    exit();
}

$business_id = (int)$business['id'];
$errors = [];
$success_msg = '';

$action = $_GET['action'] ?? 'list';
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$order_details = null;
$order_items_result = null;

// Fetch specific order details if viewing/updating
if (($action === 'view' || $action === 'update_status' || $action === 'delete') && $order_id > 0) {
    $sql_fetch = "SELECT * FROM orders WHERE id = ? AND business_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql_fetch);
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $business_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $order_details = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$order_details) {
        $_SESSION['error_message'] = "Order not found or unauthorized access.";
        header("Location: orders.php");
        exit();
    }
}

// Process status update request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update_status' && $order_id > 0) {
    $new_status = $_POST['status'] ?? '';
    $allowed_statuses = ['Pending', 'Confirmed', 'Delivered', 'Cancelled'];

    if (!in_array($new_status, $allowed_statuses)) {
        $errors[] = "Invalid order status selection.";
    }

    if (empty($errors)) {
        $sql_update = "UPDATE orders SET status = ? WHERE id = ? AND business_id = ?";
        $stmt_update = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "sii", $new_status, $order_id, $business_id);

        if (mysqli_stmt_execute($stmt_update)) {
            $_SESSION['success_message'] = "Order #" . $order_id . " status changed to " . $new_status . "!";
            header("Location: orders.php?action=view&id=" . $order_id);
            exit();
        } else {
            $errors[] = "Failed to update order status.";
        }
        mysqli_stmt_close($stmt_update);
    }
}

// Handle Order Deletion
if ($action === 'delete' && $order_id > 0) {
    $sql_del = "DELETE FROM orders WHERE id = ? AND business_id = ?";
    $stmt_del = mysqli_prepare($conn, $sql_del);
    mysqli_stmt_bind_param($stmt_del, "ii", $order_id, $business_id);
    if (mysqli_stmt_execute($stmt_del)) {
        $_SESSION['success_message'] = "Order #" . $order_id . " deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to delete order.";
    }
    mysqli_stmt_close($stmt_del);
    header("Location: orders.php");
    exit();
}

// If viewing, fetch the associated ordered products
if ($action === 'view' && $order_id > 0) {
    $sql_items = "SELECT oi.*, p.image FROM order_items oi
                  LEFT JOIN products p ON oi.product_id = p.id
                  WHERE oi.order_id = ?";
    $stmt_items = mysqli_prepare($conn, $sql_items);
    mysqli_stmt_bind_param($stmt_items, "i", $order_id);
    mysqli_stmt_execute($stmt_items);
    $order_items_result = mysqli_stmt_get_result($stmt_items);
}

// Default: Fetch all orders of this business
$sql_all = "SELECT * FROM orders WHERE business_id = ? ORDER BY created_at DESC";
$stmt_all = mysqli_prepare($conn, $sql_all);
mysqli_stmt_bind_param($stmt_all, "i", $business_id);
mysqli_stmt_execute($stmt_all);
$orders_list = mysqli_stmt_get_result($stmt_all);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo db_escape_html($page_title); ?> | LocalBiz Builder</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>

<header class="site-header">
    <div class="container navbar">
        <a href="../index.php" class="logo-brand">
            🚀 LocalBiz <span>Builder</span>
        </a>
        <ul class="nav-links">
            <li><a href="../index.php">Home</a></li>
            <li><a href="../about.php">About</a></li>
            <li><a href="../contact.php">Contact</a></li>
        </ul>
        <div class="nav-buttons">
            <a href="../dashboard.php" class="btn btn-primary btn-sm">My Dashboard</a>
            <a href="../logout.php" class="btn btn-outline btn-sm">Logout</a>
        </div>
    </div>
</header>

<div class="dashboard-wrapper animate-fade-in" style="margin-top: 0;">
    <?php include_once '../includes/business_sidebar.php'; ?>

    <main class="dashboard-content">
        <div style="margin-bottom: 25px;">
            <h2 style="margin: 0;">📦 Customer Order Requests</h2>
            <p style="color: var(--light-text); font-size: 0.95rem;">Track and fulfill pending checkout items. Update status to keep clients notified of their delivery progress.</p>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?php echo db_escape_html($_SESSION['success_message']); ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?php echo db_escape_html($_SESSION['error_message']); ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" style="flex-direction: column; align-items: flex-start;">
                <ul style="padding-left: 20px; margin: 0;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo db_escape_html($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Order Detail View -->
        <?php if ($action === 'view' && $order_details): ?>
            <div style="margin-bottom: 20px;">
                <a href="orders.php" class="btn btn-secondary btn-sm">⬅️ Back to Orders List</a>
            </div>

            <div class="grid" style="grid-template-columns: 1.5fr 1fr; gap: 30px;">
                <!-- Left side: Items lists -->
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 12px; margin-bottom: 20px;">
                        <h3 style="margin: 0; font-size: 1.3rem;">🛍️ Order #<?php echo $order_details['id']; ?> Items</h3>
                        <span class="badge badge-<?php echo strtolower($order_details['status']); ?>"><?php echo $order_details['status']; ?></span>
                    </div>

                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Item Image</th>
                                    <th>Product Name</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($order_items_result && mysqli_num_rows($order_items_result) > 0): ?>
                                    <?php while ($item = mysqli_fetch_assoc($order_items_result)): ?>
                                        <tr>
                                            <td>
                                                <?php if ($item['image']): ?>
                                                    <img src="../uploads/<?php echo db_escape_html($item['image']); ?>" style="width: 45px; height: 45px; object-fit: cover; border-radius: 4px;" alt="">
                                                <?php else: ?>
                                                    <div style="width: 45px; height: 45px; background-color: #cbd5e1; border-radius: 4px;"></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-weight: 600;"><?php echo db_escape_html($item['product_name']); ?></td>
                                            <td>NPR <?php echo number_format($item['price'], 2); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td style="font-weight: 700; color: var(--secondary-color);">NPR <?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                    <tr style="background-color: #f8fafc; font-weight: 800;">
                                        <td colspan="4" style="text-align: right; font-size: 1.1rem;">Total Bill Amount:</td>
                                        <td style="color: var(--primary-color); font-size: 1.15rem;">NPR <?php echo number_format($order_details['total_amount'], 2); ?></td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: var(--light-text); padding: 20px;">No item details saved for this order.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right side: Customer and Actions -->
                <div>
                    <!-- Manage Status -->
                    <div class="card" style="margin-bottom: 25px;">
                        <h3 style="font-size: 1.15rem; margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">⚙️ Update Order Status</h3>
                        <form action="orders.php?action=update_status&id=<?php echo $order_details['id']; ?>" method="POST">
                            <div class="form-group">
                                <label for="status">Fulfillment Status</label>
                                <select name="status" id="status" class="form-control" style="font-weight: 600;">
                                    <option value="Pending" <?php echo $order_details['status'] === 'Pending' ? 'selected' : ''; ?>>Pending (Awaiting Confirmation)</option>
                                    <option value="Confirmed" <?php echo $order_details['status'] === 'Confirmed' ? 'selected' : ''; ?>>Confirmed (In Packaging)</option>
                                    <option value="Delivered" <?php echo $order_details['status'] === 'Delivered' ? 'selected' : ''; ?>>Delivered (Handed to Customer)</option>
                                    <option value="Cancelled" <?php echo $order_details['status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled (Declined/Returned)</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">💾 Save Status Update</button>
                        </form>
                    </div>

                    <!-- Client Profile -->
                    <div class="card">
                        <h3 style="font-size: 1.15rem; margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">👤 Delivery Customer Profile</h3>
                        <p style="font-size: 0.95rem; margin-bottom: 10px;">
                            <strong style="color: var(--secondary-color);">Name:</strong> <?php echo db_escape_html($order_details['customer_name']); ?>
                        </p>
                        <p style="font-size: 0.95rem; margin-bottom: 10px;">
                            <strong style="color: var(--secondary-color);">Email:</strong> <?php echo db_escape_html($order_details['customer_email']); ?>
                        </p>
                        <p style="font-size: 0.95rem; margin-bottom: 10px;">
                            <strong style="color: var(--secondary-color);">Phone:</strong> <?php echo db_escape_html($order_details['customer_phone']); ?>
                        </p>
                        <p style="font-size: 0.95rem; margin-bottom: 10px;">
                            <strong style="color: var(--secondary-color);">Address:</strong> <br>
                            <span style="color: var(--light-text);"><?php echo nl2br(db_escape_html($order_details['customer_address'])); ?></span>
                        </p>
                        <p style="font-size: 0.95rem;">
                            <strong style="color: var(--secondary-color);">Order Notes:</strong> <br>
                            <span style="color: var(--light-text);"><?php echo $order_details['order_notes'] ? nl2br(db_escape_html($order_details['order_notes'])) : 'None'; ?></span>
                        </p>
                    </div>
                </div>
            </div>

        <!-- Orders Listing View (Default) -->
        <?php else: ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Total Bill</th>
                                <th>Date Placed</th>
                                <th>Fulfillment Status</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($orders_list) > 0): ?>
                                <?php while ($ord = mysqli_fetch_assoc($orders_list)): ?>
                                    <tr>
                                        <td style="font-weight: 700;">#<?php echo $ord['id']; ?></td>
                                        <td>
                                            <div style="font-weight: 600;"><?php echo db_escape_html($ord['customer_name']); ?></div>
                                            <div style="font-size: 0.8rem; color: var(--light-text);"><?php echo db_escape_html($ord['customer_phone']); ?></div>
                                        </td>
                                        <td style="font-weight: 700; color: var(--secondary-color);">NPR <?php echo number_format($ord['total_amount'], 2); ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($ord['created_at'])); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo strtolower($ord['status']); ?>"><?php echo $ord['status']; ?></span>
                                        </td>
                                        <td style="text-align: right;">
                                            <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                                <a href="orders.php?action=view&id=<?php echo $ord['id']; ?>" class="btn btn-outline btn-sm">👁️ View Details</a>
                                                <a href="orders.php?action=delete&id=<?php echo $ord['id']; ?>" onclick="return confirm('Are you sure you want to delete this order? This action is permanent!')" class="btn btn-danger btn-sm">🗑️ Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--light-text); padding: 40px;">
                                        No order requests received yet. Share your storefront link with customers to get orders!
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<footer class="main-footer" style="margin-top: 50px;">
    <div class="container footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> LocalBiz Builder. Developed for Tribhuvan University BCA 4th Semester Project. Procedural PHP & Custom CSS.</p>
    </div>
</footer>

</body>
</html>
<?php
mysqli_stmt_close($stmt_all);
?>
