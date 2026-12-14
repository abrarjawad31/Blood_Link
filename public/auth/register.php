<?php
/**
 * Unified User Registration Page (Full Name, Phone, Email).
 * Creates a new user account in Seeker Mode by default, generates an OTP,
 * and redirects to verify_otp.php.
 */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!empty($_SESSION['user_id'])) {
    redirect('/public/index.php');
}

$error = '';
$fullName = '';
$phone = '';
$email = '';
$city = '';
$area = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $city     = trim($_POST['city'] ?? '');
        $area     = trim($_POST['area'] ?? '');

        if ($fullName === '' || $phone === '' || $email === '') {
            $error = 'Full Name, Phone Number, and Email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $pdo = getDBConnection();

            // Check if phone or email already exists
            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE phone = ? OR email = ? LIMIT 1');
            $checkStmt->execute([$phone, $email]);
            if ($checkStmt->fetch()) {
                $error = 'An account with this phone number or email already exists. Please sign in.';
            } else {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO users (full_name, phone, email, role, is_donor, status, city, area)
                     VALUES (?, ?, ?, ?, 0, ?, ?, ?)'
                );
                $insertStmt->execute([$fullName, $phone, $email, 'user', 'active', $city ?: null, $area ?: null]);
                $newUserId = (int) $pdo->lastInsertId();

                // Generate 6-digit OTP and send user to verification step
                generateAndStoreOtp($pdo, $newUserId, $phone);
                $_SESSION['pending_otp_user_id'] = $newUserId;
                $_SESSION['pending_otp_contact'] = $phone;

                redirect('/public/auth/verify_otp.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card card">
        <div class="auth-brand">
            <a href="<?= escape(BASE_URL) ?>/public/index.php" class="brand">
                <span class="brand-drop">&#10084;</span>
                <span class="brand-text">BloodLink</span>
            </a>
            <h2>Create Your Account</h2>
            <p class="muted">One unified account to seek blood or become an eligible peer donor.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= escape($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" value="<?= escape($fullName) ?>" required>
            </div>
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="text" id="phone" name="phone" value="<?= escape($phone) ?>" placeholder="e.g. 01712345678" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" value="<?= escape($email) ?>" placeholder="you@example.com" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" value="<?= escape($city) ?>" placeholder="e.g. Dhaka">
                </div>
                <div class="form-group">
                    <label for="area">Area</label>
                    <input type="text" id="area" name="area" value="<?= escape($area) ?>" placeholder="e.g. Dhanmondi">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign Up &amp; Get OTP</button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="<?= escape(BASE_URL) ?>/public/auth/login.php">Sign in</a>
            <br>
            <a href="<?= escape(BASE_URL) ?>/public/index.php">Back to Home</a>
        </div>
    </div>
</body>
</html>
