<?php
/**
 * Universal Contact Us Page for BloodLink.
 * Accessible to anyone (before login and after login).
 * Displays BloodLink contact information and a message form saved to contact_messages.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = getDBConnection();

// Ensure contact_messages table exists even on existing XAMPP databases
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS `contact_messages` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id` INT UNSIGNED DEFAULT NULL,
        `full_name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(120) NOT NULL,
        `subject` VARCHAR(160) NOT NULL,
        `message` TEXT NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$isLoggedIn = !empty($_SESSION['user_id']);
if ($isLoggedIn && ($_SESSION['role'] ?? 'user') === 'admin') {
    redirect('/public/admin/messages.php');
}
$prefillName = '';
$prefillEmail = '';

if ($isLoggedIn) {
    $uStmt = $pdo->prepare('SELECT full_name, email FROM users WHERE id = ? LIMIT 1');
    $uStmt->execute([$_SESSION['user_id']]);
    if ($uRow = $uStmt->fetch()) {
        $prefillName  = $uRow['full_name'];
        $prefillEmail = $uRow['email'];
    }
}

$error = '';
$fullName = $_POST['full_name'] ?? $prefillName;
$email    = $_POST['email'] ?? $prefillEmail;
$subject  = $_POST['subject'] ?? '';
$message  = $_POST['message'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $fullName = trim($fullName);
        $email    = trim($email);
        $subject  = trim($subject);
        $message  = trim($message);

        if ($fullName === '' || $email === '' || $subject === '' || $message === '') {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO contact_messages (user_id, full_name, email, subject, message)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $isLoggedIn ? (int) $_SESSION['user_id'] : null,
                $fullName,
                $email,
                $subject,
                $message,
            ]);

            setFlash('success', 'Thank you! Your message has been sent. We usually respond within 24 hours.');
            redirect('/public/contact.php');
        }
    }
}

$activeMode = $_SESSION['active_mode'] ?? 'seeker';
$bodyClass  = $isLoggedIn
    ? 'theme-' . ($activeMode === 'donor' ? 'donor' : ($activeMode === 'admin' ? 'admin' : 'seeker'))
    : 'landing-body';

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body class="<?= escape($bodyClass) ?>">
    <?php if ($isLoggedIn): ?>
        <?php include __DIR__ . '/../includes/navbar.php'; ?>
        <div class="app-shell">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
            <main class="main-content">
    <?php else: ?>
        <header class="landing-header">
            <div class="container landing-nav">
                <a href="<?= escape(BASE_URL) ?>/public/index.php" class="brand">
                    <span class="brand-drop">&#10084;</span>
                    <span class="brand-text">BloodLink</span>
                </a>
                <div class="landing-actions">
                    <a href="<?= escape(BASE_URL) ?>/public/index.php" class="btn btn-outline">Home</a>
                    <a href="<?= escape(BASE_URL) ?>/public/find_donors.php" class="btn btn-outline">Find Donors</a>
                    <a href="<?= escape(BASE_URL) ?>/public/eligibility.php" class="btn btn-outline">Eligibility Checker</a>
                    <a href="<?= escape(BASE_URL) ?>/public/about.php" class="btn btn-outline">About Us</a>
                    <a href="<?= escape(BASE_URL) ?>/public/contact.php" class="btn btn-outline nav-active" aria-current="page">Contact Us</a>
                    <a href="<?= escape(BASE_URL) ?>/public/auth/login.php" class="btn btn-outline">Login</a>
                    <a href="<?= escape(BASE_URL) ?>/public/auth/register.php" class="btn btn-primary">Create Account</a>
                </div>
            </div>
        </header>
        <main class="container contact-public-main">
    <?php endif; ?>

            <?php if ($flash): ?>
                <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= escape($error) ?></div>
            <?php endif; ?>

            <div class="contact-grid">
                <!-- Left Column: Contact Information -->
                <section class="card contact-info-card">
                    <h2>Contact Information</h2>
                    <p class="muted-sm">Reach out to us through any of the channels below</p>

                    <div class="contact-info-list">
                        <div class="contact-info-row">
                            <span class="contact-icon icon-blue">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            </span>
                            <div>
                                <strong>Address</strong>
                                <div class="muted-sm">Dhaka, Bangladesh</div>
                            </div>
                        </div>

                        <div class="contact-info-row">
                            <span class="contact-icon icon-green">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            </span>
                            <div>
                                <strong>Phone Number</strong>
                                <div class="muted-sm">+880 1700-000001</div>
                            </div>
                        </div>

                        <div class="contact-info-row">
                            <span class="contact-icon icon-purple">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            </span>
                            <div>
                                <strong>Email</strong>
                                <div class="muted-sm">support@bloodlink.local</div>
                            </div>
                        </div>

                        <div class="contact-info-row">
                            <span class="contact-icon icon-amber">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </span>
                            <div>
                                <strong>Response Time</strong>
                                <div class="muted-sm">We usually respond within 24 hours</div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Right Column: Send Us a Message -->
                <section class="card contact-form-card">
                    <h2>Send Us a Message</h2>
                    <p class="muted-sm" style="margin-bottom: 20px;">Fill out the form below and we will get back to you shortly</p>

                    <form method="POST" action="">
                        <?= csrfField() ?>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="full_name">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" value="<?= escape($fullName) ?>" placeholder="Enter your full name" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" value="<?= escape($email) ?>" placeholder="Enter your email address" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="subject">Subject *</label>
                            <input type="text" id="subject" name="subject" value="<?= escape($subject) ?>" placeholder="What would you like to know about?" required>
                        </div>

                        <div class="form-group">
                            <label for="message">Message *</label>
                            <textarea id="message" name="message" rows="5" placeholder="Write your inquiry or message in detail..." required><?= escape($message) ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-dark btn-block btn-lg">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            Send Message
                        </button>
                    </form>
                </section>
            </div>

        </main>
    <?php if ($isLoggedIn): ?>
        </div>
    <?php endif; ?>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <?php if ($isLoggedIn): ?>
        <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
    <?php endif; ?>
</body>
</html>
