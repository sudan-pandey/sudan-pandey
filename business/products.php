<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// business/products.php - Manage Business Product Catalog (CRUD)
// ==========================================

$page_title = "Manage Store Products";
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
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit_product = null;

// Fetch all available categories of this business for the selection drop-downs
$sql_cats = "SELECT * FROM categories WHERE business_id = ? ORDER BY name ASC";
$stmt_cats = mysqli_prepare($conn, $sql_cats);
mysqli_stmt_bind_param($stmt_cats, "i", $business_id);
mysqli_stmt_execute($stmt_cats);
$categories_list = mysqli_stmt_get_result($stmt_cats);
$categories_array = [];
while ($cat_row = mysqli_fetch_assoc($categories_list)) {
    $categories_array[] = $cat_row;
}
mysqli_stmt_close($stmt_cats);

// If action is edit, fetch specific product owned by this business
if (($action === 'edit' || $action === 'view') && $edit_id > 0) {
    $sql_fetch = "SELECT * FROM products WHERE id = ? AND business_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql_fetch);
    mysqli_stmt_bind_param($stmt, "ii", $edit_id, $business_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$edit_product) {
        $_SESSION['error_message'] = "Product not found or unauthorized access.";
        header("Location: products.php");
        exit();
    }
}

// Handle Add/Edit Form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    // 1. Validation
    if (empty($name)) {
        $errors[] = "Product name is required.";
    }
    if ($price <= 0) {
        $errors[] = "Product price must be greater than zero.";
    }
    if ($category_id <= 0) {
        $errors[] = "Please select a product category.";
    }
    if ($stock < 0) {
        $errors[] = "Stock quantity cannot be negative.";
    }

    $image_filename = $edit_product ? $edit_product['image'] : '';

    // 2. Handle Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_upload = upload_file($_FILES['image'], '../uploads/');
        if ($image_upload['success']) {
            $image_filename = $image_upload['filename'];
        } else {
            $errors[] = "Product Image: " . $image_upload['message'];
        }
    }

    // 3. Database operations
    if (empty($errors)) {
        if ($action === 'edit' && $edit_id > 0) {
            // Update
            $sql_update = "UPDATE products
                           SET category_id = ?, name = ?, description = ?, price = ?, image = ?, stock = ?, is_available = ?
                           WHERE id = ? AND business_id = ?";
            $stmt_update = mysqli_prepare($conn, $sql_update);
            mysqli_stmt_bind_param($stmt_update, "issdsiiii",
                $category_id, $name, $description, $price, $image_filename, $stock, $is_available, $edit_id, $business_id);

            if (mysqli_stmt_execute($stmt_update)) {
                $_SESSION['success_message'] = "Product details updated successfully!";
                header("Location: products.php");
                exit();
            } else {
                $errors[] = "Failed to update product details.";
            }
            mysqli_stmt_close($stmt_update);
        } else {
            // Create
            $sql_insert = "INSERT INTO products (business_id, category_id, name, description, price, image, stock, is_available)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert = mysqli_prepare($conn, $sql_insert);
            mysqli_stmt_bind_param($stmt_insert, "iissdsii",
                $business_id, $category_id, $name, $description, $price, $image_filename, $stock, $is_available);

            if (mysqli_stmt_execute($stmt_insert)) {
                $_SESSION['success_message'] = "Product added successfully to your store!";
                header("Location: products.php");
                exit();
            } else {
                $errors[] = "Failed to add product to catalog.";
            }
            mysqli_stmt_close($stmt_insert);
        }
    }
}

// Handle Delete Action
if ($action === 'delete' && $edit_id > 0) {
    // Fetch product to delete file first (clean system practice)
    $sql_img = "SELECT image FROM products WHERE id = ? AND business_id = ? LIMIT 1";
    $stmt_img = mysqli_prepare($conn, $sql_img);
    mysqli_stmt_bind_param($stmt_img, "ii", $edit_id, $business_id);
    mysqli_stmt_execute($stmt_img);
    $res_img = mysqli_stmt_get_result($stmt_img);
    if ($prod_img = mysqli_fetch_assoc($res_img)) {
        if ($prod_img['image'] && file_exists('../uploads/' . $prod_img['image'])) {
            unlink('../uploads/' . $prod_img['image']);
        }
    }
    mysqli_stmt_close($stmt_img);

    // Delete record from database
    $sql_delete = "DELETE FROM products WHERE id = ? AND business_id = ?";
    $stmt_delete = mysqli_prepare($conn, $sql_delete);
    mysqli_stmt_bind_param($stmt_delete, "ii", $edit_id, $business_id);
    if (mysqli_stmt_execute($stmt_delete)) {
        $_SESSION['success_message'] = "Product deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to delete product.";
    }
    mysqli_stmt_close($stmt_delete);
    header("Location: products.php");
    exit();
}

// Fetch all products for list view
$sql_all = "SELECT p.*, c.name AS category_name
            FROM products p
            JOIN categories c ON p.category_id = c.id
            WHERE p.business_id = ?
            ORDER BY p.created_at DESC";
$stmt_all = mysqli_prepare($conn, $sql_all);
mysqli_stmt_bind_param($stmt_all, "i", $business_id);
mysqli_stmt_execute($stmt_all);
$products_result = mysqli_stmt_get_result($stmt_all);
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
        <!-- Main header action -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h2 style="margin: 0;">🛍️ Manage Products</h2>
                <p style="color: var(--light-text); font-size: 0.95rem;">Build your digital shop shelf. List items with beautiful descriptions, custom pricing, and pictures.</p>
            </div>
            <?php if ($action === 'list'): ?>
                <a href="products.php?action=add" class="btn btn-primary">➕ Add New Product</a>
            <?php else: ?>
                <a href="products.php" class="btn btn-secondary">📋 Back to Products List</a>
            <?php endif; ?>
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

        <!-- Form Layout (Add/Edit Product) -->
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="card">
                <h3 style="font-size: 1.3rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                    <?php echo $action === 'edit' ? '✏️ Edit Product Details' : '➕ Add Product to Storefront'; ?>
                </h3>

                <form action="products.php?action=<?php echo $action; ?>&id=<?php echo $edit_id; ?>" method="POST" enctype="multipart/form-data" id="productForm" onsubmit="return validateProductForm()">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Product Name <span style="color: red;">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Handmade Hemp Laptop Bag" value="<?php echo $edit_product ? db_escape_html($edit_product['name']) : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="category_id">Product Category <span style="color: red;">*</span></label>
                            <select name="category_id" id="category_id" class="form-control" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories_array as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo $edit_product && (int)$edit_product['category_id'] === (int)$cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo db_escape_html($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($categories_array)): ?>
                                <small style="color: red;">Warning: You must <a href="categories.php">create a category</a> first before listing products!</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">Price (NPR) <span style="color: red;">*</span></label>
                            <input type="number" name="price" id="price" class="form-control" placeholder="e.g. 1500" step="0.01" value="<?php echo $edit_product ? db_escape_html($edit_product['price']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="stock">Stock Available <span style="color: red;">*</span></label>
                            <input type="number" name="stock" id="stock" class="form-control" placeholder="e.g. 25" value="<?php echo $edit_product ? db_escape_html($edit_product['stock']) : '10'; ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Product Description</label>
                        <textarea name="description" id="description" class="form-control" placeholder="Add clear features, sizing, composition, and details about this item..."><?php echo $edit_product ? db_escape_html($edit_product['description']) : ''; ?></textarea>
                    </div>

                    <div class="form-row" style="align-items: center;">
                        <div class="form-group">
                            <label for="image">Product Image File (JPG, JPEG, PNG, WEBP)</label>
                            <input type="file" name="image" id="image" class="form-control">
                            <?php if ($edit_product && $edit_product['image']): ?>
                                <div style="margin-top: 10px; display: flex; align-items: center; gap: 10px;">
                                    <img src="../uploads/<?php echo db_escape_html($edit_product['image']); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;" alt="">
                                    <span style="font-size: 0.8rem; color: var(--light-text);">Current Image: <?php echo db_escape_html($edit_product['image']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group" style="padding-top: 20px;">
                            <label class="form-group" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                <input type="checkbox" name="is_available" value="1" style="transform: scale(1.35);" <?php echo !$edit_product || $edit_product['is_available'] ? 'checked' : ''; ?>>
                                <span>Product is active and available for customer purchases</span>
                            </label>
                        </div>
                    </div>

                    <div style="margin-top: 30px; border-top: 1px solid var(--border-color); padding-top: 20px; display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary" style="padding: 12px 30px;">
                            <?php echo $action === 'edit' ? 'Update Product Details' : '🚀 Publish Product Live'; ?>
                        </button>
                        <a href="products.php" class="btn btn-secondary" style="padding: 12px 30px;">Cancel</a>
                    </div>
                </form>
            </div>

        <!-- Products List View (Default) -->
        <?php else: ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product Details</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($products_result) > 0): ?>
                                <?php while ($prod = mysqli_fetch_assoc($products_result)): ?>
                                    <tr>
                                        <td style="display: flex; align-items: center; gap: 12px; font-weight: 600;">
                                            <?php if ($prod['image']): ?>
                                                <img src="../uploads/<?php echo db_escape_html($prod['image']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" alt="">
                                            <?php else: ?>
                                                <div style="width: 50px; height: 50px; background-color: #e2e8f0; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; color: var(--light-text);">No Image</div>
                                            <?php endif; ?>
                                            <div>
                                                <div><?php echo db_escape_html($prod['name']); ?></div>
                                                <div style="font-size: 0.8rem; color: var(--light-text); font-weight: normal; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                    <?php echo db_escape_html($prod['description']); ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo db_escape_html($prod['category_name']); ?></td>
                                        <td style="font-weight: 700; color: var(--secondary-color);">NPR <?php echo number_format($prod['price'], 2); ?></td>
                                        <td><?php echo $prod['stock']; ?> pcs</td>
                                        <td>
                                            <?php if ($prod['is_available'] && $prod['stock'] > 0): ?>
                                                <span class="badge badge-delivered" style="font-size: 0.75rem;">Active & Instock</span>
                                            <?php else: ?>
                                                <span class="badge badge-cancelled" style="font-size: 0.75rem;">Unavailable / Sold Out</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: right;">
                                            <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                                <a href="products.php?action=edit&id=<?php echo $prod['id']; ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
                                                <a href="products.php?action=delete&id=<?php echo $prod['id']; ?>" onclick="return confirm('Are you sure you want to delete this product? All customers shopping charts containing this item will automatically update.')" class="btn btn-danger btn-sm">🗑️ Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--light-text); padding: 40px;">
                                        No products found. Click "Add New Product" to populate your digital storefront!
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

<script>
function validateProductForm() {
    const name = document.getElementById('name').value.trim();
    const category_id = document.getElementById('category_id').value;
    const price = parseFloat(document.getElementById('price').value);
    const stock = parseInt(document.getElementById('stock').value);

    if (!name) {
        alert('Please enter a product name.');
        return false;
    }

    if (!category_id) {
        alert('Please select a product category.');
        return false;
    }

    if (isNaN(price) || price <= 0) {
        alert('Please enter a valid price greater than zero.');
        return false;
    }

    if (isNaN(stock) || stock < 0) {
        alert('Please enter a valid stock count (0 or greater).');
        return false;
    }

    return true;
}
</script>

</body>
</html>
<?php
mysqli_stmt_close($stmt_all);
?>
