<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// admin/businesses.php - Platform Businesses Moderation Control (CRUD)
// ==========================================

$page_title = "Moderate Platform Businesses";
require_once '../includes/db.php';

// Route protection: requires admin
require_admin();

$errors = [];
$success_msg = '';

$action = $_GET['action'] ?? 'list';
$business_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit_biz = null;

// If edit or delete, fetch specific business profile
if (($action === 'edit' || $action === 'delete') && $business_id > 0) {
    $sql_fetch = "SELECT b.*, u.username FROM businesses b
                  JOIN users u ON b.user_id = u.id
                  WHERE b.id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql_fetch);
    mysqli_stmt_bind_param($stmt, "i", $business_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_biz = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$edit_biz) {
        $_SESSION['error_message'] = "Business profile record not found.";
        header("Location: businesses.php");
        exit();
    }
}

// Handle Edit Form Submission (Moderation updates)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit' && $business_id > 0) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $facebook_link = trim($_POST['facebook_link'] ?? '');
    $instagram_link = trim($_POST['instagram_link'] ?? '');
    $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
    $theme = trim($_POST['theme'] ?? 'classic');

    if (empty($name)) {
        $errors[] = "Store/Business Name is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid business email is required.";
    }

    $logo_filename = $edit_biz['logo'];
    $banner_filename = $edit_biz['banner'];

    // Handle files uploads (Logo)
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logo_upload = upload_file($_FILES['logo'], '../uploads/');
        if ($logo_upload['success']) {
            $logo_filename = $logo_upload['filename'];
        } else {
            $errors[] = "Logo: " . $logo_upload['message'];
        }
    }

    // Handle files uploads (Banner)
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
        $banner_upload = upload_file($_FILES['banner'], '../uploads/');
        if ($banner_upload['success']) {
            $banner_filename = $banner_upload['filename'];
        } else {
            $errors[] = "Banner: " . $banner_upload['message'];
        }
    }

    if (empty($errors)) {
        $sql_update = "UPDATE businesses
                       SET name = ?, logo = ?, banner = ?, description = ?, phone = ?, email = ?,
                           address = ?, facebook_link = ?, instagram_link = ?, whatsapp_number = ?, theme = ?
                       WHERE id = ?";
        $stmt_up = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt_up, "sssssssssssi",
            $name, $logo_filename, $banner_filename, $description, $phone, $email,
            $address, $facebook_link, $instagram_link, $whatsapp_number, $theme, $business_id);

        if (mysqli_stmt_execute($stmt_up)) {
            $_SESSION['success_message'] = "Business profile for '" . $name . "' was moderated and updated successfully.";
            header("Location: businesses.php");
            exit();
        } else {
            $errors[] = "Failed to update business database record.";
        }
        mysqli_stmt_close($stmt_up);
    }
}

// Handle Delete Business Action (Inappropriate content moderation)
if ($action === 'delete' && $business_id > 0) {
    // Note: Due to cascade constraints on database, deleting the business row will cascade-delete categories, products, orders, items.
    $sql_del = "DELETE FROM businesses WHERE id = ?";
    $stmt_del = mysqli_prepare($conn, $sql_del);
    mysqli_stmt_bind_param($stmt_del, "i", $business_id);

    if (mysqli_stmt_execute($stmt_del)) {
        $_SESSION['success_message'] = "Inappropriate business '" . $edit_biz['name'] . "' and all its items have been successfully deleted from the platform.";
    } else {
        $_SESSION['error_message'] = "Failed to moderate and delete the business.";
    }
    mysqli_stmt_close($stmt_del);
    header("Location: businesses.php");
    exit();
}

// Fetch all businesses
$sql_all = "SELECT b.*, u.username FROM businesses b
            JOIN users u ON b.user_id = u.id
            ORDER BY b.created_at DESC";
$businesses_result = mysqli_query($conn, $sql_all);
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
            <h2 style="margin: 0;">🏢 Platform Storefront Moderation</h2>
            <p style="color: var(--light-text); font-size: 0.95rem;">Review registered online shops. You have privileges to modify content details or delete inappropriate/spam business entries completely.</p>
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

        <!-- Edit Form Layout (Moderator Controls) -->
        <?php if ($action === 'edit' && $edit_biz): ?>
            <div class="card">
                <h3 style="font-size: 1.25rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; color: var(--secondary-color);">
                    ✏️ Moderate Store details: <?php echo db_escape_html($edit_biz['name']); ?> <small>(Owned by @<?php echo db_escape_html($edit_biz['username']); ?>)</small>
                </h3>

                <form action="businesses.php?action=edit&id=<?php echo $business_id; ?>" method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Business / Store Name <span style="color: red;">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" value="<?php echo db_escape_html($edit_biz['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="theme">Layout Theme Style</label>
                            <select name="theme" id="theme" class="form-control" required>
                                <option value="classic" <?php echo $edit_biz['theme'] === 'classic' ? 'selected' : ''; ?>>Classic Theme</option>
                                <option value="modern" <?php echo $edit_biz['theme'] === 'modern' ? 'selected' : ''; ?>>Modern Theme</option>
                                <option value="minimal" <?php echo $edit_biz['theme'] === 'minimal' ? 'selected' : ''; ?>>Minimal Theme</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Store Bio/Description</label>
                        <textarea name="description" id="description" class="form-control" required><?php echo db_escape_html($edit_biz['description']); ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Contact</label>
                            <input type="text" name="phone" id="phone" class="form-control" value="<?php echo db_escape_html($edit_biz['phone']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">Owner Contact Email <span style="color: red;">*</span></label>
                            <input type="email" name="email" id="email" class="form-control" value="<?php echo db_escape_html($edit_biz['email']); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Store Location Address</label>
                        <input type="text" name="address" id="address" class="form-control" value="<?php echo db_escape_html($edit_biz['address']); ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="facebook_link">Facebook Page Link</label>
                            <input type="url" name="facebook_link" id="facebook_link" class="form-control" value="<?php echo db_escape_html($edit_biz['facebook_link']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="instagram_link">Instagram Link</label>
                            <input type="url" name="instagram_link" id="instagram_link" class="form-control" value="<?php echo db_escape_html($edit_biz['instagram_link']); ?>">
                        </div>
                    </div>

                    <div class="form-row" style="background-color: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 20px;">
                        <div class="form-group">
                            <label for="logo">Modify Store Logo File</label>
                            <input type="file" name="logo" id="logo" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="banner">Modify Cover Banner File</label>
                            <input type="file" name="banner" id="banner" class="form-control">
                        </div>
                    </div>

                    <div style="margin-top: 30px; border-top: 1px solid var(--border-color); padding-top: 20px; display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary" style="padding: 12px 30px;">💾 Save Moderated details</button>
                        <a href="businesses.php" class="btn btn-secondary" style="padding: 12px 30px;">Cancel</a>
                    </div>
                </form>
            </div>

        <!-- Listing View (Default) -->
        <?php else: ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Store Name / Handle</th>
                                <th>Owner Details</th>
                                <th>Contact Email</th>
                                <th>Selected Theme</th>
                                <th>Date Launched</th>
                                <th style="text-align: right;">Moderator Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($businesses_result) > 0): ?>
                                <?php while ($b = mysqli_fetch_assoc($businesses_result)): ?>
                                    <tr>
                                        <td style="font-weight: 700; color: var(--secondary-color);">
                                            <a href="../store.php?business=<?php echo $b['id']; ?>" target="_blank" style="display: flex; align-items: center; gap: 8px;">
                                                <span><?php echo db_escape_html($b['name']); ?></span>
                                                <span style="font-size: 0.85rem;">🌐</span>
                                            </a>
                                        </td>
                                        <td>@<?php echo db_escape_html($b['username']); ?></td>
                                        <td><?php echo db_escape_html($b['email']); ?></td>
                                        <td><span class="badge badge-pending" style="background-color: #e0f2fe; color: #0369a1;"><?php echo strtoupper($b['theme']); ?></span></td>
                                        <td><?php echo date('M d, Y', strtotime($b['created_at'])); ?></td>
                                        <td style="text-align: right;">
                                            <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                                <a href="businesses.php?action=edit&id=<?php echo $b['id']; ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
                                                <a href="businesses.php?action=delete&id=<?php echo $b['id']; ?>" onclick="return confirm('WARNING: Deleting this store will instantly purge all its product catalog, listed categories, and customer order history from the system permanently! Do you want to proceed with moderation?')" class="btn btn-danger btn-sm">🗑️ Delete / Purge</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--light-text); padding: 30px;">No shops registered on the platform.</td>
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
