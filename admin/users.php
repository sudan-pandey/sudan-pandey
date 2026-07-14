<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// admin/users.php - Manage Platform Users (CRUD)
// ==========================================

$page_title = "Manage Platform Users";
require_once '../includes/db.php';

// Route protection: requires admin
require_admin();

$errors = [];
$success_msg = '';

$action = $_GET['action'] ?? 'list';
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit_user = null;

// Prevent Admin from deleting themselves
$logged_in_admin_id = (int)$_SESSION['user_id'];

// If action is edit, fetch specific user
if (($action === 'edit' || $action === 'view') && $user_id > 0) {
    $sql_fetch = "SELECT id, username, email, role FROM users WHERE id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql_fetch);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $edit_user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$edit_user) {
        $_SESSION['error_message'] = "User record not found.";
        header("Location: users.php");
        exit();
    }
}

// Handle Add/Edit Form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'owner';
    $password = $_POST['password'] ?? '';

    // Validate inputs
    if (empty($username)) {
        $errors[] = "Username is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "A valid Email address is required.";
    }

    // Check for unique username & email (excluding current user)
    $sql_check = "SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?";
    $stmt_check = mysqli_prepare($conn, $sql_check);
    mysqli_stmt_bind_param($stmt_check, "ssi", $username, $email, $user_id);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);
    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        $errors[] = "Username or Email already registered on another account.";
    }
    mysqli_stmt_close($stmt_check);

    if (empty($errors)) {
        if ($action === 'edit' && $user_id > 0) {
            // Update details
            if (!empty($password)) {
                // Update password too
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql_update = "UPDATE users SET username = ?, email = ?, role = ?, password = ? WHERE id = ?";
                $stmt_up = mysqli_prepare($conn, $sql_update);
                mysqli_stmt_bind_param($stmt_up, "ssssi", $username, $email, $role, $hashed_password, $user_id);
            } else {
                // Update without changing password
                $sql_update = "UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?";
                $stmt_up = mysqli_prepare($conn, $sql_update);
                mysqli_stmt_bind_param($stmt_up, "sssi", $username, $email, $role, $user_id);
            }

            if (mysqli_stmt_execute($stmt_up)) {
                $_SESSION['success_message'] = "User credentials updated successfully.";
                header("Location: users.php");
                exit();
            } else {
                $errors[] = "Failed to update user record.";
            }
            mysqli_stmt_close($stmt_up);
        } else {
            // Create user
            if (empty($password)) {
                $errors[] = "Password is required for new accounts.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql_insert = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)";
                $stmt_in = mysqli_prepare($conn, $sql_insert);
                mysqli_stmt_bind_param($stmt_in, "ssss", $username, $email, $hashed_password, $role);

                if (mysqli_stmt_execute($stmt_in)) {
                    $new_inserted_id = mysqli_insert_id($conn);

                    // If newly created user is an owner, initialize empty shop for them too!
                    if ($role === 'owner') {
                        $default_biz_name = $username . "'s Shop";
                        $sql_init_biz = "INSERT INTO businesses (user_id, name, theme, email) VALUES (?, ?, 'classic', ?)";
                        $stmt_init = mysqli_prepare($conn, $sql_init_biz);
                        mysqli_stmt_bind_param($stmt_init, "iss", $new_inserted_id, $default_biz_name, $email);
                        mysqli_stmt_execute($stmt_init);
                        mysqli_stmt_close($stmt_init);
                    }

                    $_SESSION['success_message'] = "New user account created successfully!";
                    header("Location: users.php");
                    exit();
                } else {
                    $errors[] = "Failed to insert user.";
                }
                mysqli_stmt_close($stmt_in);
            }
        }
    }
}

// Handle User Deletion
if ($action === 'delete' && $user_id > 0) {
    if ($user_id === $logged_in_admin_id) {
        $_SESSION['error_message'] = "Security Violation: You cannot delete your own logged-in administrator account!";
    } else {
        $sql_del = "DELETE FROM users WHERE id = ?";
        $stmt_del = mysqli_prepare($conn, $sql_del);
        mysqli_stmt_bind_param($stmt_del, "i", $user_id);
        if (mysqli_stmt_execute($stmt_del)) {
            $_SESSION['success_message'] = "User account and all associated stores, products, and orders have been deleted.";
        } else {
            $_SESSION['error_message'] = "Failed to delete user account.";
        }
        mysqli_stmt_close($stmt_del);
    }
    header("Location: users.php");
    exit();
}

// Fetch all users for listing
$sql_users = "SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC";
$users_result = mysqli_query($conn, $sql_users);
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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <div>
                <h2 style="margin: 0;">👥 User Accounts Management</h2>
                <p style="color: var(--light-text); font-size: 0.95rem;">Monitor platform admins and micro-merchant owners. Add, update, or remove credentials easily.</p>
            </div>
            <?php if ($action === 'list'): ?>
                <a href="users.php?action=add" class="btn btn-primary">👥 Create User Account</a>
            <?php else: ?>
                <a href="users.php" class="btn btn-secondary">📋 Back to Users List</a>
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

        <!-- Form Layout (Add/Edit User) -->
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="card">
                <h3 style="font-size: 1.25rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                    <?php echo $action === 'edit' ? '✏️ Edit User Credentials' : '➕ Create New Platform Account'; ?>
                </h3>

                <form action="users.php?action=<?php echo $action; ?>&id=<?php echo $user_id; ?>" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username">Username <span style="color: red;">*</span></label>
                            <input type="text" name="username" id="username" class="form-control" placeholder="Alphanumeric & underscores only" value="<?php echo $edit_user ? db_escape_html($edit_user['username']) : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address <span style="color: red;">*</span></label>
                            <input type="email" name="email" id="email" class="form-control" placeholder="user@gmail.com" value="<?php echo $edit_user ? db_escape_html($edit_user['email']) : ''; ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="role">System Role <span style="color: red;">*</span></label>
                            <select name="role" id="role" class="form-control" required>
                                <option value="owner" <?php echo $edit_user && $edit_user['role'] === 'owner' ? 'selected' : ''; ?>>Business Store Owner (Micro-Merchant)</option>
                                <option value="admin" <?php echo $edit_user && $edit_user['role'] === 'admin' ? 'selected' : ''; ?>>System Super Administrator</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="password">Password <?php echo $action === 'add' ? '<span style="color: red;">*</span>' : '(Leave empty to retain existing)'; ?></label>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Min 6 characters" <?php echo $action === 'add' ? 'required' : ''; ?>>
                        </div>
                    </div>

                    <div style="margin-top: 30px; border-top: 1px solid var(--border-color); padding-top: 20px; display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary" style="padding: 12px 30px;">💾 Save User Record</button>
                        <a href="users.php" class="btn btn-secondary" style="padding: 12px 30px;">Cancel</a>
                    </div>
                </form>
            </div>

        <!-- Users Listing Table (Default View) -->
        <?php else: ?>
            <div class="card">
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User Reference</th>
                                <th>Email Address</th>
                                <th>Role Status</th>
                                <th>Date Joined</th>
                                <th style="text-align: right;">Action Control</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($users_result) > 0): ?>
                                <?php while ($u = mysqli_fetch_assoc($users_result)): ?>
                                    <tr>
                                        <td style="font-weight: 700; color: var(--secondary-color);">@<?php echo db_escape_html($u['username']); ?></td>
                                        <td><?php echo db_escape_html($u['email']); ?></td>
                                        <td>
                                            <?php if ($u['role'] === 'admin'): ?>
                                                <span class="badge badge-confirmed" style="background-color: #fef3c7; color: #b45309;">Administrator</span>
                                            <?php else: ?>
                                                <span class="badge badge-delivered">Store Owner</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($u['created_at'])); ?></td>
                                        <td style="text-align: right;">
                                            <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                                <a href="users.php?action=edit&id=<?php echo $u['id']; ?>" class="btn btn-outline btn-sm">✏️ Edit</a>
                                                <?php if ((int)$u['id'] !== $logged_in_admin_id): ?>
                                                    <a href="users.php?action=delete&id=<?php echo $u['id']; ?>" onclick="return confirm('WARNING: Are you sure you want to delete this user? Deleting this user will instantly cascade-delete all their shop profile, listed products, categories, and customer orders permanently!')" class="btn btn-danger btn-sm">🗑️ Delete</a>
                                                <?php else: ?>
                                                    <span class="badge badge-cancelled" style="font-size: 0.7rem;">Active (You)</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: var(--light-text); padding: 30px;">No platform users found.</td>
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
