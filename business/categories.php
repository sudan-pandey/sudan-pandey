<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// business/categories.php - Manage Business Product Categories (CRUD)
// ==========================================

$page_title = "Manage Store Categories";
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
$edit_category = null;

// If we are editing, fetch the specific category owned by this business
if ($action === 'edit' && $edit_id > 0) {
    $sql_fetch = "SELECT * FROM categories WHERE id = ? AND business_id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql_fetch);
    mysqli_stmt_bind_param($stmt, "ii", $edit_id, $business_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_category = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$edit_category) {
        $_SESSION['error_message'] = "Category not found or unauthorized.";
        header("Location: categories.php");
        exit();
    }
}

// Handle Add/Edit Form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');

    if (empty($name)) {
        $errors[] = "Category name cannot be empty.";
    }

    if (empty($errors)) {
        if ($action === 'edit' && $edit_id > 0) {
            // Update
            $sql_update = "UPDATE categories SET name = ? WHERE id = ? AND business_id = ?";
            $stmt = mysqli_prepare($conn, $sql_update);
            mysqli_stmt_bind_param($stmt, "sii", $name, $edit_id, $business_id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success_message'] = "Category updated successfully!";
                header("Location: categories.php");
                exit();
            } else {
                $errors[] = "Failed to update category.";
            }
            mysqli_stmt_close($stmt);
        } else {
            // Create
            $sql_insert = "INSERT INTO categories (business_id, name) VALUES (?, ?)";
            $stmt = mysqli_prepare($conn, $sql_insert);
            mysqli_stmt_bind_param($stmt, "is", $business_id, $name);
            if (mysqli_stmt_execute($stmt)) {
                $success_msg = "Category added successfully!";
            } else {
                $errors[] = "Failed to add category.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Handle Delete Action
if ($action === 'delete' && $edit_id > 0) {
    $sql_delete = "DELETE FROM categories WHERE id = ? AND business_id = ?";
    $stmt = mysqli_prepare($conn, $sql_delete);
    mysqli_stmt_bind_param($stmt, "ii", $edit_id, $business_id);
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success_message'] = "Category deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to delete category.";
    }
    mysqli_stmt_close($stmt);
    header("Location: categories.php");
    exit();
}

// Fetch all categories for this business
$sql_all = "SELECT * FROM categories WHERE business_id = ? ORDER BY name ASC";
$stmt_all = mysqli_prepare($conn, $sql_all);
mysqli_stmt_bind_param($stmt_all, "i", $business_id);
mysqli_stmt_execute($stmt_all);
$categories_result = mysqli_stmt_get_result($stmt_all);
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
            <h2 style="margin: 0;">📁 Manage Product Categories</h2>
            <p style="color: var(--light-text); font-size: 0.95rem;">Group your products into descriptive categories (e.g. Organic Teas, Wooden Crafts) to help clients navigate easily.</p>
        </div>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo db_escape_html($success_msg); ?></div>
        <?php endif; ?>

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

        <div class="grid" style="grid-template-columns: 1fr 1.5fr; gap: 30px;">
            <!-- Category Form (Add / Edit) -->
            <div class="card" style="height: fit-content;">
                <h3 style="font-size: 1.2rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    <?php echo $action === 'edit' ? '✏️ Edit Category' : '➕ Add New Category'; ?>
                </h3>

                <form action="categories.php?action=<?php echo $action; ?>&id=<?php echo $edit_id; ?>" method="POST">
                    <div class="form-group">
                        <label for="name">Category Name <span style="color: red;">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Organic Honey" value="<?php echo $edit_category ? db_escape_html($edit_category['name']) : ''; ?>" required>
                    </div>

                    <div style="margin-top: 20px; display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary" style="flex-grow: 1;">
                            <?php echo $action === 'edit' ? 'Update Category' : 'Create Category'; ?>
                        </button>
                        <?php if ($action === 'edit'): ?>
                            <a href="categories.php" class="btn btn-outline">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Categories Listing -->
            <div class="card">
                <h3 style="font-size: 1.2rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    📋 My Categories List
                </h3>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Category Name</th>
                                <th style="text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($categories_result) > 0): ?>
                                <?php while ($cat = mysqli_fetch_assoc($categories_result)): ?>
                                    <tr>
                                        <td style="font-weight: 600;"><?php echo db_escape_html($cat['name']); ?></td>
                                        <td style="text-align: right; display: flex; gap: 10px; justify-content: flex-end;">
                                            <a href="categories.php?action=edit&id=<?php echo $cat['id']; ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
                                            <a href="categories.php?action=delete&id=<?php echo $cat['id']; ?>" onclick="return confirm('Are you sure you want to delete this category? All products in this category will also be deleted!')" class="btn btn-danger btn-sm">🗑️ Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2" style="text-align: center; color: var(--light-text); padding: 30px;">
                                        No categories found. Create a category to start listing your products.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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
<?php mysqli_stmt_close($stmt_all); ?>
