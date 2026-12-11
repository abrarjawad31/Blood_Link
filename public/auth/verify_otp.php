<?php
/**
 * 6-Digit OTP Verification Page.
 * Enforces 5-minute expiry and max 3 attempts.
 * When DEV_MODE is true, displays the generated 6-digit OTP in a developer notice.
 */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/helpers.php';

if (!empty($_SESSION['user_id'])) {
    redirect('/public/index.php');
}

if (empty($_SESSION['pending_otp_user_id'])) {
    setFlash('warning', 'Please enter your phone number or email to request an OTP.');
    redirect('/public/auth/login.php');
}

$userId  = (int) $_SESSION['pending_otp_user_id'];
$contact = $_SESSION['pending_otp_contact'] ?? '';
$error   = '';
$info    = '';

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif (isset($_POST['resend_otp'])) {
        // Generate a fresh 6-digit OTP
        generateAndStoreOtp($pdo, $userId, $contact);
        $info = 'A new 6-digit OTP has been generated.';
    } else {
        $enteredOtp = trim($_POST['otp_code'] ?? '');

        if (!preg_match('/^\d{6}$/', $enteredOtp)) {
            $error = 'Please enter a valid 6-digit numeric OTP.';
        } else {
            // Fetch the latest unused OTP record for this user
            $stmt = $pdo->prepare(
                'SELECT id, otp_code, attempts, expires_at
                 FROM otp_codes
                 WHERE user_id = ? AND is_used = 0
                 ORDER BY id DESC
                 LIMIT 1'
            );
            $stmt->execute([$userId]);
            $otpRow = $stmt->fetch();

            if (!$otpRow) {
                $error = 'No active OTP found. Please click Resend OTP.';
            } elseif (strtotime($otpRow['expires_at']) < time()) {
                $pdo->prepare('UPDATE otp_codes SET is_used = 1 WHERE id = ?')->execute([$otpRow['id']]);
                $error = 'This OTP has expired (5-minute limit). Please click Resend OTP.';
            } elseif ((int) $otpRow['attempts'] >= OTP_MAX_ATTEMPTS) {
                $pdo->prepare('UPDATE otp_codes SET is_used = 1 WHERE id = ?')->execute([$otpRow['id']]);
                $error = 'Maximum verification attempts (' . OTP_MAX_ATTEMPTS . ') exceeded. Please click Resend OTP.';
            } elseif (!hash_equals($otpRow['otp_code'], $enteredOtp)) {
                $newAttempts = (int) $otpRow['attempts'] + 1;
                $pdo->prepare('UPDATE otp_codes SET attempts = ? WHERE id = ?')->execute([$newAttempts, $otpRow['id']]);
                $remaining = OTP_MAX_ATTEMPTS - $newAttempts;
                $error = 'Incorrect OTP. ' . ($remaining > 0 ? $remaining . ' attempt(s) remaining.' : 'No attempts remaining; please click Resend OTP.');
            } else {
                // OTP verified! Mark as used and log the user in
                $pdo->prepare('UPDATE otp_codes SET is_used = 1 WHERE id = ?')->execute([$otpRow['id']]);

                $userStmt = $pdo->prepare('SELECT id, full_name, role, is_donor, status FROM users WHERE id = ? LIMIT 1');
                $userStmt->execute([$userId]);
                $user = $userStmt->fetch();

                if (!$user || in_array($user['status'], ['suspended', 'banned'], true)) {
                    $error = 'Account is unavailable or suspended.';
                } else {
                    session_regenerate_id(true);
                    unset($_SESSION['pending_otp_user_id'], $_SESSION['pending_otp_contact'], $_SESSION['dev_otp_notice']);

                    $_SESSION['user_id']     = (int) $user['id'];
                    $_SESSION['full_name']   = $user['full_name'];
                    $_SESSION['role']        = $user['role'];
                    $_SESSION['is_donor']    = (int) $user['is_donor'];
                    $_SESSION['active_mode'] = ($user['role'] === 'admin') ? 'admin' : 'seeker';

                    setFlash('success', 'Welcome, ' . $user['full_name'] . '!');
                    if ($user['role'] === 'admin') {
                        redirect('/public/admin/dashboard.php');
                    }
                    redirect('/public/seeker/dashboard.php');
                }
            }
        }
    }
}

$devNotice = (DEV_MODE && !empty($_SESSION['dev_otp_notice'])) ? $_SESSION['dev_otp_notice'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-card card">
        <div class="auth-brand">
            <a href="<?= escape(BASE_URL) ?>/public/index.php" class="brand">
                <span class="brand-drop">&#10084;</span>
                <span class="brand-text">BloodLink</span>
            </a>
            <h2>Enter Verification Code</h2>
            <p class="muted">We sent a 6-digit OTP for <strong><?= escape($contact) ?></strong>. Valid for <?= OTP_EXPIRY_MINUTES ?> minutes.</p>
        </div>

        <?php if ($devNotice): ?>
            <div class="dev-otp-banner">
                <strong>DEV_MODE Notice:</strong> Your 6-digit OTP is
                <span class="otp-code-badge"><?= escape($devNotice['code']) ?></span>
                <small>(Also logged to <code>uploads/otp_dev.log</code>)</small>
            </div>
        <?php endif; ?>

        <?php if ($info): ?>
            <div class="alert alert-info"><?= escape($info) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= escape($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="otp_code">6-Digit OTP</label>
                <input type="text" id="otp_code" name="otp_code" maxlength="6" pattern="\d{6}"
                       placeholder="000000" class="otp-input" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Verify &amp; Continue</button>
        </form>

        <form method="POST" action="" class="resend-form">
            <?= csrfField() ?>
            <button type="submit" name="resend_otp" value="1" class="btn btn-outline btn-block">
                Resend OTP
            </button>
        </form>

        <div class="auth-footer">
            <a href="<?= escape(BASE_URL) ?>/public/auth/login.php">Use a different phone or email</a>
        </div>
    </div>
</body>
</html>
