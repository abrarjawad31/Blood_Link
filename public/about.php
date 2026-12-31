<?php
/**
 * Universal About Us Page for BloodLink.
 * Accessible to anyone (before login and after login).
 * Explains BloodLink's peer-to-peer mission, how matching works, and safety standards.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$pdo = getDBConnection();
$totalRegisteredUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$activeDonorsCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM donor_profiles dp
     INNER JOIN users u ON u.id = dp.user_id
     WHERE dp.is_available = 1 AND u.status IN ('active', 'warned')"
)->fetchColumn();
$successfulDonationsCount = (int) $pdo->query('SELECT COUNT(*) FROM donations')->fetchColumn();

$isLoggedIn = !empty($_SESSION['user_id']);
$activeMode = $_SESSION['active_mode'] ?? 'seeker';
$bodyClass  = $isLoggedIn
    ? 'theme-' . ($activeMode === 'donor' ? 'donor' : ($activeMode === 'admin' ? 'admin' : 'seeker'))
    : 'landing-body';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us — BloodLink</title>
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
                    <a href="<?= escape(BASE_URL) ?>/public/about.php" class="btn btn-outline nav-active" aria-current="page">About Us</a>
                    <a href="<?= escape(BASE_URL) ?>/public/contact.php" class="btn btn-outline">Contact Us</a>
                    <a href="<?= escape(BASE_URL) ?>/public/auth/login.php" class="btn btn-outline">Login</a>
                    <a href="<?= escape(BASE_URL) ?>/public/auth/register.php" class="btn btn-primary">Create Account</a>
                </div>
            </div>
        </header>
        <main class="container contact-public-main">
    <?php endif; ?>

            <div class="page-header">
                <div>
                    <h1>About <span class="text-red">BloodLink</span></h1>
                    <p class="muted">A 100% peer-to-peer voluntary blood seeker and donor network.</p>
                </div>
            </div>

            <!-- Our Story & Our Achievements -->
            <div class="story-grid" style="margin-bottom: 24px;">
                <div class="story-content">
                    <h2>Our Story</h2>
                    <p>
                        Every day across Bangladesh, families face critical delays searching for compatible blood in emergencies —
                        even though willing, eligible donors live just a few neighborhoods away. <strong>BloodLink</strong> was built to
                        bridge that gap directly, peer to peer.
                    </p>
                    <p>
                        <strong>BloodLink</strong> connects <strong><?= $activeDonorsCount ?>+ active verified donors</strong> across all
                        64 districts with seekers in urgent need. We provide a free 24/7 emergency blood request and donor search platform,
                        with no middlemen, no hospital portals, and no fees.
                    </p>
                    <p>
                        Our goal is to strengthen the voluntary blood donation movement by making it fast, safe, and effortless for
                        anyone to request blood or switch into Donor Mode to save a life.
                    </p>
                </div>

                <div class="achievements-card">
                    <h3>Our Achievements</h3>
                    <div class="achievement-list">
                        <div class="achievement-item">
                            <span class="achievement-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            </span>
                            <div>
                                <div class="achievement-value"><?= $activeDonorsCount ?>+</div>
                                <div class="achievement-label">Active Donors Nationwide</div>
                            </div>
                        </div>

                        <div class="achievement-item">
                            <span class="achievement-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                            </span>
                            <div>
                                <div class="achievement-value"><?= $successfulDonationsCount ?>+</div>
                                <div class="achievement-label">Successful Blood Donations</div>
                            </div>
                        </div>

                        <div class="achievement-item">
                            <span class="achievement-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                            </span>
                            <div>
                                <div class="achievement-value">64</div>
                                <div class="achievement-label">Districts Covered</div>
                            </div>
                        </div>

                        <div class="achievement-item">
                            <span class="achievement-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
                            </span>
                            <div>
                                <div class="achievement-value"><?= $totalRegisteredUsers ?>+</div>
                                <div class="achievement-label">Registered Community Members</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="contact-grid">
                <!-- Left Column: Mission & Safety Highlights -->
                <section class="card contact-info-card">
                    <h2>Our Mission</h2>
                    <p class="muted-sm">Connecting people in urgent need directly with eligible voluntary donors.</p>

                    <div class="contact-info-list">
                        <div class="contact-info-row">
                            <span class="contact-icon icon-red">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                            </span>
                            <div>
                                <strong>Strictly Peer-to-Peer</strong>
                                <div class="muted-sm">No middlemen, no hospital portals, and zero fees.</div>
                            </div>
                        </div>

                        <div class="contact-info-row">
                            <span class="contact-icon icon-blue">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                            </span>
                            <div>
                                <strong>ABO / Rh Smart Matching</strong>
                                <div class="muted-sm">Filters requests and donors by medically compatible blood groups.</div>
                            </div>
                        </div>

                        <div class="contact-info-row">
                            <span class="contact-icon icon-green">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </span>
                            <div>
                                <strong>90-Day Medical Cooldown</strong>
                                <div class="muted-sm">Protects donor health by enforcing a 90-day gap after every donation.</div>
                            </div>
                        </div>

                        <div class="contact-info-row">
                            <span class="contact-icon icon-purple">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <div>
                                <strong>Privacy First</strong>
                                <div class="muted-sm">Contact numbers stay masked until a donor accepts a request.</div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Right Column: How BloodLink Works -->
                <section class="card contact-form-card">
                    <h2>How BloodLink Works</h2>
                    <p class="muted-sm" style="margin-bottom: 20px;">One unified account lets you seek blood or donate when you are ready.</p>

                    <div class="about-steps">
                        <div class="about-step">
                            <span class="about-step-num">1</span>
                            <div>
                                <h3>Sign Up with OTP Verification</h3>
                                <p class="muted-sm">Register with your name, phone number, and email using fast 6-digit OTP verification.</p>
                            </div>
                        </div>

                        <div class="about-step">
                            <span class="about-step-num">2</span>
                            <div>
                                <h3>Post an SOS Request or Activate Donor Mode</h3>
                                <p class="muted-sm">Seekers post emergency or scheduled requests with exact meetup details. Eligible users (age 18–65, weight &ge; 50 kg) can switch into Donor Mode anytime.</p>
                            </div>
                        </div>

                        <div class="about-step">
                            <span class="about-step-num">3</span>
                            <div>
                                <h3>Accept, Chat &amp; Track Arrival</h3>
                                <p class="muted-sm">Once a compatible donor accepts, contact numbers are revealed and direct peer-to-peer chat plus live arrival updates unlock.</p>
                            </div>
                        </div>

                        <div class="about-step">
                            <span class="about-step-num">4</span>
                            <div>
                                <h3>Confirm Donation &amp; Earn a Certificate</h3>
                                <p class="muted-sm">When the seeker confirms the donation, the donor's 90-day cooldown starts automatically and a printable appreciation certificate is generated.</p>
                            </div>
                        </div>
                    </div>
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
