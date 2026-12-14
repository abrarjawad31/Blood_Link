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
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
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

    <section class="hero-banner">
        <div class="container">
            <?php if ($flash): ?>
                <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
            <?php endif; ?>
            <div class="hero-content">
                <span class="badge badge-sos">100% Peer-to-Peer Voluntary Network</span>
                <h1>Connect directly with verified, eligible blood donors nearby.</h1>
                <p class="hero-subtitle">
                    A sustainable blood donation ecosystem to serve humanity and save lives across all over the Bangladesh— no middlemen, no hospital portals, no fees.
                </p>
                <div class="hero-cta">
                    <a href="<?= escape(BASE_URL) ?>/public/auth/register.php" class="btn btn-primary btn-lg">Get Started</a>
                    <a href="<?= escape(BASE_URL) ?>/public/auth/login.php" class="btn btn-outline btn-lg">Sign In with Phone / Email</a>
                </div>
            </div>
        </div>
    </section>

    <main class="container landing-hero">
        <!-- Section 1: Why Choose BloodLink? -->
        <section class="landing-section">
            <h2 class="section-title">Why Choose BloodLink?</h2>
            <div class="why-grid">
                <div class="why-item">
                    <div class="why-icon">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    </div>
                    <h3>100% Free &amp; Peer-to-Peer</h3>
                    <p>Completely free voluntary network with no middlemen, no hospital portals, and no hidden charges.</p>
                </div>

                <div class="why-item">
                    <div class="why-icon">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <h3>Eligible Verified Donors</h3>
                    <p>Every donor completes an age, weight, and 90-day medical cooldown eligibility check before donating.</p>
                </div>

                <div class="why-item">
                    <div class="why-icon">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <h3>24/7 Emergency SOS</h3>
                    <p>Post urgent SOS or scheduled blood requests anytime and alert compatible donors in your city.</p>
                </div>

                <div class="why-item">
                    <div class="why-icon">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    </div>
                    <h3>Nationwide City Matching</h3>
                    <p>Search and connect directly with compatible ABO/Rh donors across cities and neighborhoods.</p>
                </div>
            </div>
        </section>

        <!-- Section 2: Key Platform Highlights -->
        <section class="landing-section">
            <div class="highlight-stats-grid">
                <div class="highlight-stat-card accent-red">
                    <div class="highlight-stat-value">8 Groups</div>
                    <div class="highlight-stat-label">ABO / Rh Smart Matching</div>
                </div>
                <div class="highlight-stat-card accent-blue">
                    <div class="highlight-stat-value">90 Days</div>
                    <div class="highlight-stat-label">Medical Cooldown Guard</div>
                </div>
                <div class="highlight-stat-card accent-green">
                    <div class="highlight-stat-value">100% Free</div>
                    <div class="highlight-stat-label">Voluntary Peer Network</div>
                </div>
                <div class="highlight-stat-card accent-purple">
                    <div class="highlight-stat-value">24/7</div>
                    <div class="highlight-stat-label">Emergency SOS Support</div>
                </div>
            </div>
        </section>

        <!-- Section 3: Why BloodLink is the Best Solution -->
        <section class="landing-section">
            <h2 class="section-title">Why BloodLink is the Best Solution for Peer-to-Peer Blood Support?</h2>
            <p class="section-subtitle">
                BloodLink brings together smart ABO/Rh matching, real-time notifications, direct peer chat,
                and community safety tools — all in one simple platform.
            </p>

            <div class="solution-grid">
                <div class="solution-card">
                    <div class="solution-icon icon-red">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                    </div>
                    <h3>Dual Seeker &amp; Donor Mode</h3>
                    <p>One unified account lets you post emergency blood requests in Seeker Mode or switch to Donor Mode anytime to help others.</p>
                </div>

                <div class="solution-card">
                    <div class="solution-icon icon-blue">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    </div>
                    <h3>Real-Time Notification System</h3>
                    <p>Instant alerts for compatible SOS requests, donor acceptances, live arrival updates, and regional shortage broadcasts.</p>
                </div>

                <div class="solution-card">
                    <div class="solution-icon icon-green">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </div>
                    <h3>Cooldown &amp; Donation History</h3>
                    <p>Automatic 90-day post-donation cooldown protection along with a verified log and printable appreciation certificates.</p>
                </div>

                <div class="solution-card">
                    <div class="solution-icon icon-rose">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </div>
                    <h3>Masked Contact &amp; Direct Chat</h3>
                    <p>Donor phone numbers stay private until a request is accepted, unlocking direct peer-to-peer chat and arrival status tracking.</p>
                </div>

                <div class="solution-card">
                    <div class="solution-icon icon-purple">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </div>
                    <h3>Community Blood Drives</h3>
                    <p>Discover upcoming peer-organized blood donation camps in your city and RSVP with a single click.</p>
                </div>

                <div class="solution-card">
                    <div class="solution-icon icon-amber">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <h3>Safety &amp; Abuse Moderation</h3>
                    <p>Built-in reporting and moderator review keep BloodLink strictly voluntary and free from brokers or fee demands.</p>
                </div>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="<?= escape(BASE_URL) ?>/public/index.php" class="brand footer-logo">
                    <span class="brand-drop">&#10084;</span>
                    <span class="brand-text">BloodLink</span>
                </a>
                <p>
                    A 100% peer-to-peer voluntary blood seeker &amp; donor network connecting verified,
                    eligible donors directly with people in urgent need.
                </p>
            </div>

            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="<?= escape(BASE_URL) ?>/public/auth/register.php">Create Account</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/auth/login.php">Login with OTP</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/seeker/post_request.php?urgency=sos">About</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/seeker/become_donor.php">Contact</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Safety &amp; Standards</h4>
                <ul>
                    <li>ABO / Rh Compatibility Matching</li>
                    <li>90-Day Medical Cooldown Guard</li>
                    <li>Masked Contact Until Acceptance</li>
                    <li>Zero Fees &amp; Anti-Broker Policy</li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <span>&copy; <?= date('Y') ?> BloodLink. All rights reserved.</span>
                <span>100% Voluntary Peer-to-Peer Blood Network</span>
            </div>
        </div>
    </footer>
</body>
</html>
