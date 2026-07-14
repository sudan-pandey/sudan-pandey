<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// includes/db.php - Procedural Database Connection and Helper Functions
// ==========================================

// Start the session securely if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection Parameters
define('DB_HOST', 'localhost');
define('DB_USER', 'nocode_user');
define('DB_PASS', 'password123');
define('DB_NAME', 'nocode_builder');

// Establish Database Connection using procedural mysqli
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check Connection
if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

// Set charset to utf8mb4 for unicode/nepali language support
mysqli_set_charset($conn, "utf8mb4");

/**
 * Escapes HTML output to protect against Cross-Site Scripting (XSS).
 *
 * @param string $str The raw string
 * @return string The escaped safe string
 */
function db_escape_html($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Escapes database input strings using mysqli_real_escape_string.
 * Useful for building standard queries safely, though Prepared Statements are preferred.
 *
 * @param string $str Raw input string
 * @return string Escaped string
 */
function db_escape_string($str) {
    global $conn;
    return mysqli_real_escape_string($conn, $str ?? '');
}

/**
 * Checks if a user is logged in.
 *
 * @return bool True if logged in, false otherwise
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Checks if the logged-in user is an administrator.
 *
 * @return bool True if admin, false otherwise
 */
function is_admin() {
    return is_logged_in() && $_SESSION['role'] === 'admin';
}

/**
 * Checks if the logged-in user is a business owner.
 *
 * @return bool True if business owner, false otherwise
 */
function is_owner() {
    return is_logged_in() && $_SESSION['role'] === 'owner';
}

/**
 * Redirects user to login if they are not authenticated.
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Redirects user to homepage if they are not an administrator.
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        $_SESSION['error_message'] = "Unauthorized access. Administrator privileges required.";
        header("Location: index.php");
        exit();
    }
}

/**
 * Redirects user to homepage if they are not a business owner.
 */
function require_owner() {
    require_login();
    if (!is_owner()) {
        $_SESSION['error_message'] = "Unauthorized access. Business owner privileges required.";
        header("Location: index.php");
        exit();
    }
}

/**
 * Fetch business profile associated with the currently logged-in business owner.
 *
 * @return array|null The business details as an associative array, or null if none
 */
function get_owner_business() {
    global $conn;
    if (!is_owner()) {
        return null;
    }
    $user_id = (int)$_SESSION['user_id'];
    $sql = "SELECT * FROM businesses WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $business = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $business;
}

/**
 * Safely upload a file with proper validations.
 *
 * @param array $file_array The $_FILES['input_name'] array
 * @param string $target_dir Target uploads directory
 * @param array $allowed_types Array of allowed extensions (e.g. ['jpg', 'png', 'jpeg'])
 * @param int $max_size Max file size in bytes (default 5MB)
 * @return array Array with success status and filename or error message
 */
function upload_file($file_array, $target_dir = 'uploads/', $allowed_types = ['jpg', 'png', 'jpeg', 'webp'], $max_size = 5242880) {
    if (!isset($file_array) || $file_array['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'No file uploaded or upload error.'];
    }

    $filename = basename($file_array['name']);
    $file_size = $file_array['size'];
    $file_tmp = $file_array['tmp_name'];

    // Get file extension
    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    // Validate type
    if (!in_array($file_ext, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Allowed formats: ' . implode(', ', $allowed_types)];
    }

    // Validate size
    if ($file_size > $max_size) {
        return ['success' => false, 'message' => 'File is too large. Maximum size allowed is ' . ($max_size / 1024 / 1024) . 'MB.'];
    }

    // Ensure uploads folder exists
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    // Handle duplicate names with unique hashing/prefixing
    $new_filename = uniqid('file_', true) . '.' . $file_ext;
    $target_filepath = $target_dir . $new_filename;

    if (move_uploaded_file($file_tmp, $target_filepath)) {
        return ['success' => true, 'filename' => $new_filename];
    } else {
        return ['success' => false, 'message' => 'Failed to move uploaded file. Check directory permissions.'];
    }
}
?>
