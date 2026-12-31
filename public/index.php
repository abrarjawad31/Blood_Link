<?php
/**
 * BloodLink Landing Page & Entry Point.
 * Redirects already-authenticated users to their active mode dashboard;
 * otherwise displays a clean Peer-to-Peer BloodLink introduction and login/signup links.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/csrf.php';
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

$contactError   = '';
$contactSuccess = '';
$contactName    = $_POST['full_name'] ?? '';
$contactEmail   = $_POST['email'] ?? '';
$contactSubject = $_POST['subject'] ?? '';
$contactMessage = $_POST['message'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'landing_contact') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $contactError = 'Invalid security token. Please refresh and try again.';
    } else {
        $contactName    = trim($contactName);
        $contactEmail   = trim($contactEmail);
        $contactSubject = trim($contactSubject);
        $contactMessage = trim($contactMessage);

        if ($contactName === '' || $contactEmail === '' || $contactSubject === '' || $contactMessage === '') {
            $contactError = 'Please fill in all required fields.';
        } elseif (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
            $contactError = 'Please enter a valid email address.';
        } else {
            $pdo = getDBConnection();
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS `contact_messages` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` INT UNSIGNED DEFAULT NULL,
                    `full_name` VARCHAR(100) NOT NULL,
                    `email` VARCHAR(120) NOT NULL,
                    `subject` VARCHAR(160) NOT NULL,
                    `message` TEXT NOT NULL,
                    `status` ENUM('unread', 'replied', 'resolved') NOT NULL DEFAULT 'unread',
                    `admin_reply` TEXT DEFAULT NULL,
                    `replied_by` INT UNSIGNED DEFAULT NULL,
                    `replied_at` DATETIME DEFAULT NULL,
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            $stmt = $pdo->prepare(
                'INSERT INTO contact_messages (user_id, full_name, email, subject, message)
                 VALUES (NULL, ?, ?, ?, ?)'
            );
            $stmt->execute([$contactName, $contactEmail, $contactSubject, $contactMessage]);

            setFlash('contact_success', 'Thank you! Your message has been sent. We usually respond within 24 hours.');
            redirect('/public/index.php#contact');
        }
    }
}

$flash = getFlash();
if ($flash && ($flash['type'] ?? '') === 'contact_success') {
    $contactSuccess = $flash['message'];
    $flash = null;
}

// Fetch live platform statistics and featured donor cards for the index page
$pdo = getDBConnection();
$totalRegisteredUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$activeDonorsCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM donor_profiles dp
     INNER JOIN users u ON u.id = dp.user_id
     WHERE dp.is_available = 1 AND u.status IN ('active', 'warned')"
)->fetchColumn();
$successfulDonationsCount = (int) $pdo->query('SELECT COUNT(*) FROM donations')->fetchColumn();

$featuredDonors = $pdo->query(
    "SELECT u.full_name, dp.blood_group, dp.area, dp.city, dp.is_available, dp.last_donation_date
     FROM donor_profiles dp
     INNER JOIN users u ON u.id = dp.user_id
     WHERE u.status IN ('active', 'warned')
     ORDER BY dp.is_available DESC, dp.id DESC
     LIMIT 6"
)->fetchAll();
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
            <nav class="landing-center-nav" aria-label="Main navigation">
                <a href="<?= escape(BASE_URL) ?>/public/index.php" class="btn btn-outline nav-active" aria-current="page">Home</a>
                <a href="<?= escape(BASE_URL) ?>/public/find_donors.php" class="btn btn-outline">Find Donors</a>
                <a href="<?= escape(BASE_URL) ?>/public/eligibility.php" class="btn btn-outline">Eligibility Checker</a>
                <a href="#about" class="btn btn-outline">About</a>
                <a href="#contact" class="btn btn-outline">Contact</a>
            </nav>
            <div class="landing-actions">
                <a href="<?= escape(BASE_URL) ?>/public/auth/login.php" class="btn btn-outline">Login</a>
                <a href="<?= escape(BASE_URL) ?>/public/auth/register.php" class="btn btn-primary">Create Account</a>
            </div>
        </div>
    </header>

    <section class="hero-banner hero-fullscreen">
        <div class="container hero-inner">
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

            <!-- Dynamic Platform Statistics inside Fullscreen Hero -->
            <div class="hero-stats-grid">
                <div class="hero-stat-card">
                    <div class="hero-stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <div class="hero-stat-value"><?= $totalRegisteredUsers ?></div>
                    <div class="hero-stat-label">Registered Users</div>
                </div>

                <div class="hero-stat-card">
                    <div class="hero-stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                    </div>
                    <div class="hero-stat-value"><?= $activeDonorsCount ?></div>
                    <div class="hero-stat-label">Active Donors</div>
                </div>

                <div class="hero-stat-card">
                    <div class="hero-stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    </div>
                    <div class="hero-stat-value"><?= $successfulDonationsCount ?></div>
                    <div class="hero-stat-label">Successful Donations</div>
                </div>

                <div class="hero-stat-card">
                    <div class="hero-stat-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    </div>
                    <div class="hero-stat-value">64 Districts</div>
                    <div class="hero-stat-label">Coverage Across Bangladesh</div>
                </div>
            </div>
        </div>
    </section>

    <main class="container landing-hero">

        <!-- Featured Donor Cards -->
        <section class="landing-section">
            <div class="section-header-row">
                <div>
                    <h2 class="section-title" style="text-align: left; margin-bottom: 6px;">Verified <span class="text-red">Blood Donors</span></h2>
                    <p class="muted">Connect directly with voluntary peer donors across Bangladesh.</p>
                </div>
                <a href="<?= escape(BASE_URL) ?>/public/find_donors.php" class="btn btn-primary">Find Donors</a>
            </div>

            <div class="card-grid" style="margin-top: 24px;">
                <?php if (empty($featuredDonors)): ?>
                    <div class="card"><p class="muted">No donors registered yet.</p></div>
                <?php else: ?>
                    <?php foreach ($featuredDonors as $donor): ?>
                        <?php $cooldown = getCooldownStatus($donor['last_donation_date']); ?>
                        <div class="card donor-card">
                            <div class="card-header">
                                <h3><?= escape($donor['full_name']) ?></h3>
                                <span class="badge badge-blood"><?= escape($donor['blood_group']) ?></span>
                            </div>
                            <p class="muted-sm">
                                <strong>Address:</strong> <?= escape($donor['area']) ?>, <?= escape($donor['city']) ?>
                            </p>
                            <div class="card-footer">
                                <?php if ($cooldown['in_cooldown']): ?>
                                    <span class="badge badge-warning">Cooldown: <?= (int) $cooldown['days_remaining'] ?>d left</span>
                                <?php elseif ((int) $donor['is_available'] === 1): ?>
                                    <span class="badge badge-success">Available Now</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Currently Unavailable</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>      
        
        <!-- Section 2: Why BloodLink is the Best Solution -->
        <section class="landing-section">
            <h2 class="section-title">Why BloodLink is the Best Solution <br>for Peer-to-Peer Blood Support?</h2>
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

        <!-- Section 3: Why Choose BloodLink? -->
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

        <!-- Section 5: About Us -->
        <section id="about" class="landing-section">
            <h2 class="section-title">About <span class="text-red">BloodLink</span></h2>
            <p class="section-subtitle">
                A 100% peer-to-peer voluntary blood seeker and donor network connecting people in urgent need directly with eligible donors.
            </p>

            <!-- Our Story & Our Achievements -->
            <div class="story-grid" style="margin-bottom: 28px;">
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
                <div class="card contact-info-card">
                    <h2>Our Mission</h2>
                    <p class="muted-sm">Built for transparency, speed, and community safety.</p>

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
                </div>

                <div class="card contact-form-card">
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
                </div>
            </div>
        </section>

         <!-- Section 1: Frequently Asked Questions -->
        <section class="landing-section faq-section">
            <div class="faq-header">
                <span class="faq-pill">? Frequently Asked Questions</span>
                <h2 class="section-title">Common Questions About <span class="text-red">Blood Donation</span></h2>
                <p class="section-subtitle">
                    Find answers to common questions about peer-to-peer blood requests, donor eligibility, and safety on BloodLink.
                </p>
            </div>

            <div class="faq-list">
                <details class="faq-item">
                    <summary class="faq-question">
                        <span class="faq-q-left">
                            <span class="faq-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                            </span>
                            <span class="faq-q-text">
                                <span class="faq-cat">Emergency</span>
                                <strong>How do I find an urgent blood donor at night?</strong>
                            </span>
                        </span>
                        <span class="faq-chevron">&#9662;</span>
                    </summary>
                    <div class="faq-answer">
                        <p>
                            Sign in with OTP and post an <strong>SOS Request</strong> in Seeker Mode with the patient's blood group,
                            illness/reason, and exact meetup address. BloodLink immediately notifies compatible, available donors
                            in your city, and you can also browse matching donors directly in Search Donors.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">
                        <span class="faq-q-left">
                            <span class="faq-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </span>
                            <span class="faq-q-text">
                                <span class="faq-cat">Legal &amp; Policy</span>
                                <strong>Is blood donation completely free on BloodLink?</strong>
                            </span>
                        </span>
                        <span class="faq-chevron">&#9662;</span>
                    </summary>
                    <div class="faq-answer">
                        <p>
                            Yes. BloodLink is a 100% voluntary peer-to-peer platform. Demanding or paying money for blood is strictly
                            prohibited, and any suspected broker or fee demand can be reported directly to moderators for action.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">
                        <span class="faq-q-left">
                            <span class="faq-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                            </span>
                            <span class="faq-q-text">
                                <span class="faq-cat">Eligibility</span>
                                <strong>Who can donate blood in Bangladesh?</strong>
                            </span>
                        </span>
                        <span class="faq-chevron">&#9662;</span>
                    </summary>
                    <div class="faq-answer">
                        <p>
                            Blood donation eligibility in Bangladesh: Age <strong>18-65 years</strong>, weight minimum
                            <strong>50kg</strong>, hemoglobin <strong>≥12.5 g/dL</strong>, no tattoos in last 6 months,
                            not pregnant or breastfeeding, no major surgeries in last 6 months.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">
                        <span class="faq-q-left">
                            <span class="faq-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                            </span>
                            <span class="faq-q-text">
                                <span class="faq-cat">Blood Groups</span>
                                <strong>How does ABO/Rh blood group matching work?</strong>
                            </span>
                        </span>
                        <span class="faq-chevron">&#9662;</span>
                    </summary>
                    <div class="faq-answer">
                        <p>
                            BloodLink uses a built-in ABO/Rh red-cell compatibility matrix so seekers only see medically compatible
                            donors (for example, O- can donate to all groups, while AB+ can receive from all 8 groups).
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">
                        <span class="faq-q-left">
                            <span class="faq-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <span class="faq-q-text">
                                <span class="faq-cat">Privacy</span>
                                <strong>When are phone numbers shared between seeker and donor?</strong>
                            </span>
                        </span>
                        <span class="faq-chevron">&#9662;</span>
                    </summary>
                    <div class="faq-answer">
                        <p>
                            Donor phone numbers remain masked in search results. Contact numbers and direct peer-to-peer chat are
                            unlocked only after a donor accepts a blood request.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">
                        <span class="faq-q-left">
                            <span class="faq-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </span>
                            <span class="faq-q-text">
                                <span class="faq-cat">Health</span>
                                <strong>How often can I donate blood?</strong>
                            </span>
                        </span>
                        <span class="faq-chevron">&#9662;</span>
                    </summary>
                    <div class="faq-answer">
                        <p>
                            BloodLink enforces a <strong>90-day medical cooldown</strong> after every confirmed donation to protect
                            donor health. You can view your remaining cooldown countdown anytime on the Donor Dashboard.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">
                        <span class="faq-q-left">
                            <span class="faq-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                            </span>
                            <span class="faq-q-text">
                                <span class="faq-cat">Recovery</span>
                                <strong>What should I eat after donating blood?</strong>
                            </span>
                        </span>
                        <span class="faq-chevron">&#9662;</span>
                    </summary>
                    <div class="faq-answer">
                        <p>
                            After blood donation: Drink water/juice immediately, eat light snacks, rest 10-15 minutes,
                            avoid heavy food and intense exercise.
                        </p>
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">
                        <span class="faq-q-left">
                            <span class="faq-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                            </span>
                            <span class="faq-q-text">
                                <span class="faq-cat">Eligibility</span>
                                <strong>Can I donate blood if i have a tattoo?</strong>
                            </span>
                        </span>
                        <span class="faq-chevron">&#9662;</span>
                    </summary>
                    <div class="faq-answer">
                        <p>
                            If you got a tattoo in the last <strong>6 months</strong>, you cannot donate blood.
                            After 6 months, if no infection and completely healed, you can donate.
                            This rule applies to piercings and acupuncture as well. BloodLink guidelines follow WHO standards.
                        </p>
                    </div>
                </details>
            </div>
        </section>

        <!-- Section 6: Contact Us -->
        <section id="contact" class="landing-section">
            <h2 class="section-title">Contact <span class="text-red">Us</span></h2>
            <p class="section-subtitle">
                Have a question or need assistance? Reach out to the BloodLink team anytime.
            </p>

            <?php if ($contactSuccess): ?>
                <div class="alert alert-success"><?= escape($contactSuccess) ?></div>
            <?php endif; ?>

            <?php if ($contactError): ?>
                <div class="alert alert-danger"><?= escape($contactError) ?></div>
            <?php endif; ?>

            <div class="contact-grid">
                <div class="card contact-info-card">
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
                                <div class="muted-sm"><a href="mailto:support@bloodlink.local">support@bloodlink.local</a></div>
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
                </div>

                <div class="card contact-form-card">
                    <h2>Send Us a Message</h2>
                    <p class="muted-sm" style="margin-bottom: 20px;">Fill out the form below and we will get back to you shortly</p>

                    <form method="POST" action="#contact">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="landing_contact">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="landing_full_name">Full Name *</label>
                                <input type="text" id="landing_full_name" name="full_name" value="<?= escape($contactName) ?>" placeholder="Enter your full name" required>
                            </div>
                            <div class="form-group">
                                <label for="landing_email">Email Address *</label>
                                <input type="email" id="landing_email" name="email" value="<?= escape($contactEmail) ?>" placeholder="Enter your email address" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="landing_subject">Subject *</label>
                            <input type="text" id="landing_subject" name="subject" value="<?= escape($contactSubject) ?>" placeholder="What would you like to know about?" required>
                        </div>

                        <div class="form-group">
                            <label for="landing_message">Message *</label>
                            <textarea id="landing_message" name="message" rows="5" placeholder="Write your inquiry or message in detail..." required><?= escape($contactMessage) ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-dark btn-block btn-lg">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
