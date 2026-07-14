<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// login.php - Platform Login for Admins and Business Owners
// ==========================================

$page_title = "Log In to Your Store";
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
$identity = '';

// Handle Login POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1. Validation
    if (empty($identity)) {
        $errors[] = "Username or Email is required.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    }

    // 2. Database Verification
    if (empty($errors)) {
        // Query to match either username or email
        $sql = "SELECT id, username, email, password, role FROM users WHERE username = ? OR email = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $identity, $identity);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($result)) {
            // Verify password using safe password_verify()
            if (password_verify($password, $user['password'])) {
                // Password is correct, start session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                $_SESSION['success_message'] = "Welcome back, " . $user['username'] . "! Logged in successfully.";

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            } else {
                $errors[] = "Incorrect password. Please try again.";
            }
        } else {
            $errors[] = "No account found with that username or email address.";
        }
        mysqli_stmt_close($stmt);
    }
}

include_once 'includes/header.php';
?>

<div style="max-width: 480px; margin: 40px auto;" class="card animate-fade-in">
    <div style="text-align: center; margin-bottom: 30px;">
        <h2 style="color: var(--secondary-color);">Store Owner Login</h2>
        <p style="color: var(--light-text);">Log in to manage your categories, products, and orders.</p>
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

    <form action="login.php" method="POST" id="loginForm" onsubmit="return validateLoginForm()">
        <div class="form-group">
            <label for="identity">Username or Email Address <span style="color: red;">*</span></label>
            <input type="text" name="identity" id="identity" class="form-control" placeholder="Enter username or email" value="<?php echo db_escape_html($identity); ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Password <span style="color: red;">*</span></label>
            <input type="password" name="password" id="password" class="form-control" placeholder="Enter password" required>
        </div>

        <div style="margin-top: 25px;">
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">🚪 Sign In to Dashboard</button>
        </div>

        <div style="text-align: center; margin-top: 20px; font-size: 0.95rem; color: var(--light-text);">
            Don't have a store account yet? <a href="register.php" style="font-weight: 600;">Register Shop Here</a>
        </div>
    </form>
</div>

<script>
function validateLoginForm() {
    const identity = document.getElementById('identity').value.trim();
    const password = document.getElementById('password').value;

    if (!identity) {
        alert('Please enter your Username or Email.');
        return false;
    }

    if (!password) {
        alert('Please enter your Password.');
        return false;
    }

    return true;
}
</script>

<?php include_once 'includes/footer.php'; ?>
