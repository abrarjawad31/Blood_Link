<?php
/**
 * My Profile Page.
 * Allows any logged-in user (Seeker, Donor, or Admin) to view and update
 * their Full Name, Phone Number, Email Address, City, and Area.
 */

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/csrf.php';

$user = requireLogin();
$pdo  = getDBConnection();

$activeMode = $_SESSION['active_mode'] ?? 'seeker';
$themeClass = 'theme-' . ($activeMode === 'donor' ? 'donor' : ($activeMode === 'admin' ? 'admin' : 'seeker'));

$error = '';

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
            $error = 'Full Name, Phone Number, and Email Address are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Ensure the new phone or email is not already used by another user
            $dupStmt = $pdo->prepare('SELECT id FROM users WHERE (phone = ? OR email = ?) AND id != ? LIMIT 1');
            $dupStmt->execute([$phone, $email, $user['id']]);

            if ($dupStmt->fetch()) {
                $error = 'That phone number or email address is already registered to another account.';
            } else {
                $pdo->prepare(
                    'UPDATE users SET full_name = ?, phone = ?, email = ?, city = ?, area = ? WHERE id = ?'
                )->execute([$fullName, $phone, $email, $city ?: null, $area ?: null, $user['id']]);

                // Keep donor_profiles city/area in sync if the user is a donor and provided them
                if ((int) $user['is_donor'] === 1 && $city !== '' && $area !== '') {
                    $pdo->prepare('UPDATE donor_profiles SET city = ?, area = ? WHERE user_id = ?')
                        ->execute([$city, $area, $user['id']]);
                }

                $_SESSION['full_name'] = $fullName;
                setFlash('success', 'Your profile has been updated.');
                redirect('/public/profile.php');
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
    <title>My Profile — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="<?= escape($themeClass) ?>">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../includes/sidebar.php'; ?>

        <main class="main-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h1>My Profile</h1>
                    <p class="muted">Update your contact information and location details.</p>
                </div>
                <?php if ((int) $user['is_donor'] === 1): ?>
                    <a href="<?= escape(BASE_URL) ?>/public/seeker/become_donor.php" class="btn btn-outline">
                        Edit Donor Medical Info
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= escape($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" class="card form-card">
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name"
                           value="<?= escape($_POST['full_name'] ?? $user['full_name']) ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="text" id="phone" name="phone"
                               value="<?= escape($_POST['phone'] ?? $user['phone']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email"
                               value="<?= escape($_POST['email'] ?? $user['email']) ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City</label>
                        <input type="text" id="city" name="city"
                               value="<?= escape($_POST['city'] ?? ($user['city'] ?? '')) ?>" placeholder="e.g. Dhaka">
                    </div>
                    <div class="form-group">
                        <label for="area">Area</label>
                        <input type="text" id="area" name="area"
                               value="<?= escape($_POST['area'] ?? ($user['area'] ?? '')) ?>" placeholder="e.g. Dhanmondi">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Save Changes</button>
            </form>
        </main>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
