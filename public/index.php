<?php
/**
 * BloodLink Landing Page & Entry Point.
 * Redirects already-authenticated users to their active mode dashboard;
 * otherwise displays a clean Peer-to-Peer BloodLink introduction and login/signup links.
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!empty($_SESSION['user_id'])) {
    $mode = $_SESSION['active_mode'] ?? 'seeker';
    $role = $_SESSION['role'] ?? 'user';

    if ($role === 'admin' && $mode === 'admin') {
        redirect('/public/admin/dashboard.php');
    } elseif ($mode === 'donor' && (int) ($_SESSION['is_donor'] ?? 0) === 1) {
        redirect('/public/donor/dashboard.php');
    } else {
        redirect('/public/seeker/dashboard.php');
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BloodLink — Peer-to-Peer Blood Seeker & Donor Platform</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="landing-body">
    <header class="landing-header">
        <div class="container landing-nav">
            <a href="<?= escape(BASE_URL) ?>/public/index.php" class="brand">
                <span class="brand-drop">&#10084;</span>
                <span class="brand-text">BloodLink</span>
            </a>
            <div class="landing-actions">
                <a href="<?= escape(BASE_URL) ?>/public/auth/login.php" class="btn btn-outline">Login with OTP</a>
                <a href="<?= escape(BASE_URL) ?>/public/auth/register.php" class="btn btn-primary">Create Account</a>
            </div>
        </div>
    </header>

    <main class="container landing-hero">
        <?php if ($flash): ?>
            <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
        <?php endif; ?>
        <div class="hero-content">
            <span class="badge badge-sos">100% Peer-to-Peer Voluntary Network</span>
            <h1>Connect directly with verified, eligible blood donors nearby.</h1>
            <p class="hero-subtitle">
                BloodLink empowers individuals to request blood in emergencies and switch seamlessly
                into Donor Mode when they are ready to save a life — no middlemen, no hospital portals, no fees.
            </p>
            <div class="hero-cta">
                <a href="<?= escape(BASE_URL) ?>/public/auth/register.php" class="btn btn-primary btn-lg">Get Started</a>
                <a href="<?= escape(BASE_URL) ?>/public/auth/login.php" class="btn btn-outline btn-lg">Sign In with Phone / Email</a>
            </div>
        </div>

        <div class="feature-grid">
            <div class="card">
                <h3>ABO / Rh Smart Matching</h3>
                <p>Automatic red-cell compatibility filtering ensures seekers only match with medically compatible donors.</p>
            </div>
            <div class="card">
                <h3>90-Day Safety Cooldown</h3>
                <p>Built-in medical cooldown tracking protects donor health and prevents over-donation.</p>
            </div>
            <div class="card">
                <h3>Dual Seeker & Donor Mode</h3>
                <p>One unified account. Switch between requesting blood and responding to nearby SOS alerts anytime.</p>
            </div>
            <div class="card">
                <h3>Masked Contact & Direct Chat</h3>
                <p>Donor phone numbers stay private until they accept your request, unlocking live arrival updates and chat.</p>
            </div>
        </div>
    </main>
</body>
</html>
