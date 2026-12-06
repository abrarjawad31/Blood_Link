<?php
/**
 * Phone or Email OTP Login Page.
 * Looks up the user by phone or email, checks account status, generates a 6-digit OTP,
 * and redirects to verify_otp.php.
 */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!empty($_SESSION['user_id'])) {
    redirect('/public/index.php');
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $identifier = trim($_POST['identifier'] ?? '');

        if ($identifier === '') {
            $error = 'Please enter your registered phone number or email address.';
        } else {
            $pdo = getDBConnection();

            // Look up user by either phone or email
            $stmt = $pdo->prepare('SELECT id, full_name, phone, email, status FROM users WHERE phone = ? OR email = ? LIMIT 1');
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'No account found with that phone number or email.';
            } elseif (in_array($user['status'], ['suspended', 'banned'], true)) {
                $error = 'This account is currently ' . $user['status'] . '. Please contact support.';
            } else {
                // Generate 6-digit OTP (5-min expiry) and store pending user in session
                generateAndStoreOtp($pdo, (int) $user['id'], $identifier);
                $_SESSION['pending_otp_user_id'] = (int) $user['id'];
                $_SESSION['pending_otp_contact'] = $identifier;

                redirect('/public/auth/verify_otp.php');
            }
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card card">
        <div class="auth-brand">
            <a href="<?= escape(BASE_URL) ?>/public/index.php" class="brand">
                <span class="brand-drop">&#10084;</span>
                <span class="brand-text">BloodLink</span>
            </a>
            <h2>Sign In with OTP</h2>
            <p class="muted">Enter your phone number or email to receive a 6-digit verification code.</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= escape($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="identifier">Phone Number or Email</label>
                <input type="text" id="identifier" name="identifier" value="<?= escape($identifier) ?>"
                       placeholder="e.g. 01711000002 or ayesha@bloodlink.local" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Send 6-Digit OTP</button>
        </form>

        <div class="auth-footer">
            New to BloodLink? <a href="<?= escape(BASE_URL) ?>/public/auth/register.php">Create an account</a>
            <br>
            <a href="<?= escape(BASE_URL) ?>/public/index.php">Back to Home</a>
        </div>

        <?php if (DEV_MODE): ?>
            <div class="dev-hint">
                <strong>Demo Accounts (DEV_MODE):</strong><br>
                Seeker+Donor: <code>01711000002</code> (ayesha@bloodlink.local)<br>
                Seeker Only: <code>01711000005</code> (rafiq@bloodlink.local)<br>
                Admin: <code>01700000001</code> (admin@bloodlink.local)
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
