<?php
// ==========================================
// TU BCA 4th Semester Project:
// No-Code E-Commerce Website Builder for Small Local Businesses
// contact.php - Support Contact Form Page
// ==========================================

$active_nav = 'contact';
$page_title = "Contact Platform Support";
require_once 'includes/db.php';

$success = false;
$errors = [];
$name = '';
$email = '';
$subject = '';
$message = '';

// Process the form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Server-side validation
    if (empty($name)) {
        $errors[] = "Please enter your name.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (empty($subject)) {
        $errors[] = "Please select or enter a subject.";
    }
    if (empty($message) || strlen($message) < 10) {
        $errors[] = "Please enter a message of at least 10 characters.";
    }

    if (empty($errors)) {
        $success = true;
        // Reset fields after successful submission
        $name = $email = $subject = $message = '';
    }
}

include_once 'includes/header.php';
?>

<div style="max-width: 1000px; margin: 0 auto 50px;" class="animate-fade-in">
    <div style="text-align: center; margin-bottom: 40px;">
        <h1 style="font-size: 2.5rem; font-weight: 800; color: var(--secondary-color);">📞 Contact Platform Support</h1>
        <p style="color: var(--light-text); font-size: 1.1rem; margin-top: 10px;">Have questions about building your store? Reach out to our academic assistance team.</p>
    </div>

    <div class="grid" style="grid-template-columns: 1.2fr 1fr; gap: 40px;">
        <!-- Contact Form Card -->
        <div class="card">
            <h3 style="font-size: 1.4rem; margin-bottom: 20px; color: var(--secondary-color);">✉️ Send Us a Message</h3>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <div>
                        <strong>Thank you!</strong> Your message has been sent successfully. We will respond to your email shortly.
                    </div>
                </div>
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

            <form action="contact.php" method="POST" id="contactForm" onsubmit="return validateContactForm()">
                <div class="form-group">
                    <label for="name">Your Name <span style="color: red;">*</span></label>
                    <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Ramesh Thapa" value="<?php echo db_escape_html($name); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address <span style="color: red;">*</span></label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="e.g. ramesh@gmail.com" value="<?php echo db_escape_html($email); ?>" required>
                </div>

                <div class="form-group">
                    <label for="subject">Subject <span style="color: red;">*</span></label>
                    <select name="subject" id="subject" class="form-control" required>
                        <option value="">-- Select Subject --</option>
                        <option value="Store Setup Help" <?php echo $subject === 'Store Setup Help' ? 'selected' : ''; ?>>Store Setup Help</option>
                        <option value="Product Upload Issue" <?php echo $subject === 'Product Upload Issue' ? 'selected' : ''; ?>>Product Upload Issue</option>
                        <option value="Theme Styling Request" <?php echo $subject === 'Theme Styling Request' ? 'selected' : ''; ?>>Theme Styling Request</option>
                        <option value="Platform Feedback" <?php echo $subject === 'Platform Feedback' ? 'selected' : ''; ?>>Platform Feedback</option>
                        <option value="Academic Enquiry" <?php echo $subject === 'Academic Enquiry' ? 'selected' : ''; ?>>Academic Enquiry</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="message">Message Body <span style="color: red;">*</span></label>
                    <textarea name="message" id="message" class="form-control" placeholder="Type your message details here (min 10 characters)..." required><?php echo db_escape_html($message); ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; margin-top: 10px;">✉️ Submit Support Request</button>
            </form>
        </div>

        <!-- Contact details / Google Map placeholder -->
        <div>
            <!-- Google Map placeholder -->
            <div class="card" style="padding: 0; overflow: hidden; margin-bottom: 30px; height: 280px; border: 1px solid var(--border-color);">
                <div style="background-color: #e2e8f0; height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 20px;">
                    <span style="font-size: 2.5rem; margin-bottom: 10px;">🗺️</span>
                    <h4 style="margin-bottom: 5px;">Tribhuvan University</h4>
                    <p style="color: var(--light-text); font-size: 0.9rem;">Kirtipur, Kathmandu 44600, Nepal</p>
                    <p style="color: var(--primary-color); font-size: 0.8rem; margin-top: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Google Map Placeholder</p>
                </div>
            </div>

            <!-- Business Support Details -->
            <div class="card">
                <h3 style="font-size: 1.25rem; margin-bottom: 15px; color: var(--secondary-color);">🏢 Headquarters</h3>
                <p style="font-size: 0.95rem; margin-bottom: 10px; color: var(--light-text);">
                    <strong style="color: var(--dark-text);">Address:</strong> Kirtipur, Kathmandu, Nepal
                </p>
                <p style="font-size: 0.95rem; margin-bottom: 10px; color: var(--light-text);">
                    <strong style="color: var(--dark-text);">Phone:</strong> +977-1-4330123
                </p>
                <p style="font-size: 0.95rem; margin-bottom: 10px; color: var(--light-text);">
                    <strong style="color: var(--dark-text);">Email:</strong> support@localbuilder.com
                </p>
                <p style="font-size: 0.95rem; color: var(--light-text);">
                    <strong style="color: var(--dark-text);">Support Hours:</strong> Sunday - Friday (10:00 AM to 5:00 PM NPT)
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function validateContactForm() {
    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    const subject = document.getElementById('subject').value;
    const message = document.getElementById('message').value.trim();

    if (!name) {
        alert('Please enter your name.');
        return false;
    }

    if (!email) {
        alert('Please enter your email.');
        return false;
    }

    if (!subject) {
        alert('Please select a subject.');
        return false;
    }

    if (message.length < 10) {
        alert('Message must be at least 10 characters long.');
        return false;
    }

    return true;
}
</script>

<?php include_once 'includes/footer.php'; ?>
