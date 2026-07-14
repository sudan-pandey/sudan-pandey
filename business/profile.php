<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// business/profile.php - Manage Business Settings & Themes
// ==========================================

$page_title = "Manage Business Profile";
require_once '../includes/db.php';

// Route protection
require_owner();

$user_id = (int)$_SESSION['user_id'];
$errors = [];
$success_msg = '';

// Fetch existing business profile
$sql_fetch = "SELECT * FROM businesses WHERE user_id = ? LIMIT 1";
$stmt_fetch = mysqli_prepare($conn, $sql_fetch);
mysqli_stmt_bind_param($stmt_fetch, "i", $user_id);
mysqli_stmt_execute($stmt_fetch);
$result = mysqli_stmt_get_result($stmt_fetch);
$business = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt_fetch);

// If no business exists (edge case), initialize empty parameters
if (!$business) {
    $business = [
        'name' => '', 'logo' => '', 'banner' => '', 'description' => '',
        'phone' => '', 'email' => '', 'address' => '', 'facebook_link' => '',
        'instagram_link' => '', 'whatsapp_number' => '', 'theme' => 'classic'
    ];
}

// Handle Update POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $facebook_link = trim($_POST['facebook_link'] ?? '');
    $instagram_link = trim($_POST['instagram_link'] ?? '');
    $whatsapp_number = trim($_POST['whatsapp_number'] ?? '');
    $theme = trim($_POST['theme'] ?? 'classic');

    // 1. Validations
    if (empty($name)) {
        $errors[] = "Business / Store Name is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid business email.";
    }

    $logo_filename = $business['logo'];
    $banner_filename = $business['banner'];

    // 2. Handle File Uploads (Logo)
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logo_upload = upload_file($_FILES['logo'], '../uploads/');
        if ($logo_upload['success']) {
            $logo_filename = $logo_upload['filename'];
        } else {
            $errors[] = "Logo Upload: " . $logo_upload['message'];
        }
    }

    // 3. Handle File Uploads (Banner)
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
        $banner_upload = upload_file($_FILES['banner'], '../uploads/');
        if ($banner_upload['success']) {
            $banner_filename = $banner_upload['filename'];
        } else {
            $errors[] = "Banner Upload: " . $banner_upload['message'];
        }
    }

    // 4. Update Business Record
    if (empty($errors)) {
        if (isset($business['id'])) {
            // Update
            $sql_update = "UPDATE businesses
                           SET name = ?, logo = ?, banner = ?, description = ?, phone = ?, email = ?,
                               address = ?, facebook_link = ?, instagram_link = ?, whatsapp_number = ?, theme = ?
                           WHERE user_id = ?";
            $stmt_update = mysqli_prepare($conn, $sql_update);
            mysqli_stmt_bind_param($stmt_update, "sssssssssssi",
                $name, $logo_filename, $banner_filename, $description, $phone, $email,
                $address, $facebook_link, $instagram_link, $whatsapp_number, $theme, $user_id);

            if (mysqli_stmt_execute($stmt_update)) {
                $success_msg = "Business Profile updated successfully!";
                // Refresh data
                $business['name'] = $name;
                $business['logo'] = $logo_filename;
                $business['banner'] = $banner_filename;
                $business['description'] = $description;
                $business['phone'] = $phone;
                $business['email'] = $email;
                $business['address'] = $address;
                $business['facebook_link'] = $facebook_link;
                $business['instagram_link'] = $instagram_link;
                $business['whatsapp_number'] = $whatsapp_number;
                $business['theme'] = $theme;
            } else {
                $errors[] = "Failed to update profile database record.";
            }
            mysqli_stmt_close($stmt_update);
        } else {
            // Insert (fallback)
            $sql_insert = "INSERT INTO businesses
                           (user_id, name, logo, banner, description, phone, email, address, facebook_link, instagram_link, whatsapp_number, theme)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert = mysqli_prepare($conn, $sql_insert);
            mysqli_stmt_bind_param($stmt_insert, "isssssssssss",
                $user_id, $name, $logo_filename, $banner_filename, $description, $phone, $email,
                $address, $facebook_link, $instagram_link, $whatsapp_number, $theme);

            if (mysqli_stmt_execute($stmt_insert)) {
                $success_msg = "Business Profile initialized successfully!";
                // Refresh page
                header("Location: profile.php");
                exit();
            } else {
                $errors[] = "Failed to initialize business record.";
            }
            mysqli_stmt_close($stmt_insert);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo db_escape_html($page_title); ?> | LocalBiz Builder</title>
    <!-- Relative reference to style sheets -->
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
    <!-- Include business owner sidebar -->
    <?php include_once '../includes/business_sidebar.php'; ?>

    <main class="dashboard-content">
        <div style="margin-bottom: 25px;">
            <h2 style="margin: 0;">⚙️ Manage Business Profile & Theme</h2>
            <p style="color: var(--light-text); font-size: 0.95rem;">Upload branding visuals, customize storefront layout templates, and configure contact channels.</p>
        </div>

        <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success"><?php echo db_escape_html($success_msg); ?></div>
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

        <div class="card">
            <form action="profile.php" method="POST" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Business / Shop Name <span style="color: red;">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" value="<?php echo db_escape_html($business['name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="theme">Selected Theme Template <span style="color: red;">*</span></label>
                        <select name="theme" id="theme" class="form-control" required>
                            <option value="classic" <?php echo $business['theme'] === 'classic' ? 'selected' : ''; ?>>Classic Theme (warm colors, elegant serif headings)</option>
                            <option value="modern" <?php echo $business['theme'] === 'modern' ? 'selected' : ''; ?>>Modern Theme (bright blue, clean curves, high-contrast)</option>
                            <option value="minimal" <?php echo $business['theme'] === 'minimal' ? 'selected' : ''; ?>>Minimal Theme (chic, monochrome gray, ample spacing)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Shop Description <span style="color: red;">*</span></label>
                    <textarea name="description" id="description" class="form-control" placeholder="Describe what you sell, your history, and values..." required><?php echo db_escape_html($business['description']); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Contact Phone Number</label>
                        <input type="text" name="phone" id="phone" class="form-control" placeholder="e.g. +977-1-4433221" value="<?php echo db_escape_html($business['phone']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Business Email <span style="color: red;">*</span></label>
                        <input type="email" name="email" id="email" class="form-control" value="<?php echo db_escape_html($business['email']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Shop Physical Address</label>
                    <input type="text" name="address" id="address" class="form-control" placeholder="e.g. Lakeside, Pokhara, Nepal" value="<?php echo db_escape_html($business['address']); ?>">
                </div>

                <!-- Branding assets uploads -->
                <div class="form-row" style="background-color: #f8fafc; padding: 20px; border-radius: 8px; border: 1px solid var(--border-color); margin-bottom: 20px;">
                    <div class="form-group">
                        <label for="logo">Shop Logo Image (Allowed: JPG, JPEG, PNG, WEBP)</label>
                        <input type="file" name="logo" id="logo" class="form-control">
                        <?php if ($business['logo']): ?>
                            <div style="margin-top: 10px; display: flex; align-items: center; gap: 10px;">
                                <img src="../uploads/<?php echo db_escape_html($business['logo']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" alt="Logo">
                                <span style="font-size: 0.8rem; color: var(--light-text);">Current Logo: <?php echo db_escape_html($business['logo']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="banner">Shop Banner Cover Image</label>
                        <input type="file" name="banner" id="banner" class="form-control">
                        <?php if ($business['banner']): ?>
                            <div style="margin-top: 10px; display: flex; align-items: center; gap: 10px;">
                                <img src="../uploads/<?php echo db_escape_html($business['banner']); ?>" style="width: 100px; height: 50px; object-fit: cover; border-radius: 4px;" alt="Banner">
                                <span style="font-size: 0.8rem; color: var(--light-text);">Current Banner: <?php echo db_escape_html($business['banner']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Social Links -->
                <h3 style="font-size: 1.15rem; margin-top: 30px; margin-bottom: 15px; color: var(--secondary-color); border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">🔗 Connect Social Channels</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="facebook_link">Facebook Page URL</label>
                        <input type="url" name="facebook_link" id="facebook_link" class="form-control" placeholder="https://facebook.com/yourshop" value="<?php echo db_escape_html($business['facebook_link']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="instagram_link">Instagram Handle URL</label>
                        <input type="url" name="instagram_link" id="instagram_link" class="form-control" placeholder="https://instagram.com/yourshop" value="<?php echo db_escape_html($business['instagram_link']); ?>">
                    </div>
                </div>

                <div class="form-group" style="max-width: 50%;">
                    <label for="whatsapp_number">WhatsApp Chat Number</label>
                    <input type="text" name="whatsapp_number" id="whatsapp_number" class="form-control" placeholder="e.g. +9779856011111" value="<?php echo db_escape_html($business['whatsapp_number']); ?>">
                    <small style="color: var(--light-text);">Include country code for direct chat capabilities.</small>
                </div>

                <div style="margin-top: 30px; border-top: 1px solid var(--border-color); padding-top: 20px;">
                    <button type="submit" class="btn btn-primary" style="padding: 12px 30px;">💾 Save Profile and Theme Settings</button>
                </div>
            </form>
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
