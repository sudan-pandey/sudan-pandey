<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// register.php - Business Owner Registration
// ==========================================

$page_title = "Register as Business Owner";
require_once 'includes/db.php';

// Redirect logged-in users to their respective dashboard
if (is_logged_in()) {
    if (is_admin()) {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

$errors = [];
$username = '';
$email = '';

// Handle Registration Post Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $business_name = trim($_POST['business_name'] ?? '');

    // 1. Server-side Validation
    if (empty($username)) {
        $errors[] = "Username is required.";
    } elseif (strlen($username) < 4 || strlen($username) > 30) {
        $errors[] = "Username must be between 4 and 30 characters.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Username can only contain letters, numbers, and underscores.";
    }

    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (empty($business_name)) {
        $errors[] = "Business/Store Name is required.";
    }

    // 2. Check for existing username or email
    if (empty($errors)) {
        $sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $username, $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $errors[] = "Username or email is already registered.";
        }
        mysqli_stmt_close($stmt);
    }

    // 3. Insert User and automatically initialize Business Profile
    if (empty($errors)) {
        // Start transaction for database integrity
        mysqli_begin_transaction($conn);

        try {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'owner';

            $sql_user = "INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)";
            $stmt_user = mysqli_prepare($conn, $sql_user);
            mysqli_stmt_bind_param($stmt_user, "ssss", $username, $email, $hashed_password, $role);
            mysqli_stmt_execute($stmt_user);

            // Get newly inserted user id
            $user_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt_user);

            // Initialize business profile with default values
            $theme = 'classic';
            $sql_biz = "INSERT INTO businesses (user_id, name, theme, email, description) VALUES (?, ?, ?, ?, ?)";
            $stmt_biz = mysqli_prepare($conn, $sql_biz);
            $desc = "Welcome to " . $business_name . "! We are excited to serve you our premium products.";
            mysqli_stmt_bind_param($stmt_biz, "issss", $user_id, $business_name, $theme, $email, $desc);
            mysqli_stmt_execute($stmt_biz);
            mysqli_stmt_close($stmt_biz);

            // Commit transaction
            mysqli_commit($conn);

            $_SESSION['success_message'] = "Registration successful! You can now log in and customize your store.";
            header("Location: login.php");
            exit();

        } catch (Exception $e) {
            // Rollback on failure
            mysqli_rollback($conn);
            $errors[] = "Something went wrong during registration. Please try again. " . $e->getMessage();
        }
    }
}

include_once 'includes/header.php';
?>

<div style="max-width: 550px; margin: 40px auto;" class="card animate-fade-in">
    <div style="text-align: center; margin-bottom: 30px;">
        <h2 style="color: var(--secondary-color);">Create Your Online Store</h2>
        <p style="color: var(--light-text);">Register in 30 seconds and build your own e-commerce store instantly!</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" style="flex-direction: column; align-items: flex-start;">
            <strong style="margin-bottom: 5px;">Please correct the following errors:</strong>
            <ul style="padding-left: 20px;">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo db_escape_html($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Client-side validation in standard Javascript -->
    <form action="register.php" method="POST" id="registerForm" onsubmit="return validateRegisterForm()">
        <div class="form-group">
            <label for="business_name">Store / Business Name <span style="color: red;">*</span></label>
            <input type="text" name="business_name" id="business_name" class="form-control" placeholder="e.g. Kathmandu Handicrafts" value="<?php echo db_escape_html($_POST['business_name'] ?? ''); ?>" required>
        </div>

        <div class="form-group">
            <label for="username">Username <span style="color: red;">*</span></label>
            <input type="text" name="username" id="username" class="form-control" placeholder="Letters, numbers, underscores only (min 4 chars)" value="<?php echo db_escape_html($username); ?>" required>
        </div>

        <div class="form-group">
            <label for="email">Email Address <span style="color: red;">*</span></label>
            <input type="email" name="email" id="email" class="form-control" placeholder="owner@examplestore.com" value="<?php echo db_escape_html($email); ?>" required>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="password">Password <span style="color: red;">*</span></label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Min 6 characters" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password <span style="color: red;">*</span></label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Retype password" required>
            </div>
        </div>

        <div style="margin-top: 25px;">
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">🚀 Launch My Free Storefront</button>
        </div>

        <div style="text-align: center; margin-top: 20px; font-size: 0.95rem; color: var(--light-text);">
            Already have a store account? <a href="login.php" style="font-weight: 600;">Log In Here</a>
        </div>
    </form>
</div>

<script>
function validateRegisterForm() {
    const businessName = document.getElementById('business_name').value.trim();
    const username = document.getElementById('username').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;

    if (!businessName) {
        alert('Please enter your Business/Store Name.');
        return false;
    }

    if (username.length < 4) {
        alert('Username must be at least 4 characters long.');
        return false;
    }

    const usernameRegex = /^[a-zA-Z0-9_]+$/;
    if (!usernameRegex.test(username)) {
        alert('Username can only contain alphanumeric characters and underscores.');
        return false;
    }

    if (!email) {
        alert('Please enter a valid email address.');
        return false;
    }

    if (password.length < 6) {
        alert('Password must be at least 6 characters long.');
        return false;
    }

    if (password !== confirmPassword) {
        alert('Passwords do not match. Please retype carefully.');
        return false;
    }

    return true;
}
</script>

<?php include_once 'includes/footer.php'; ?>
