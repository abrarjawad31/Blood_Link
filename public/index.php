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
                <a href="<?= escape(BASE_URL) ?>/public/contact.php" class="btn btn-outline">Contact</a>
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
                    <li><a href="<?= escape(BASE_URL) ?>/public/auth/login.php">Login</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/seeker/post_request.php?urgency=sos">About</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/contact.php">Contact</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Safety &amp; Standards</h4>
                <ul>
                    <li>ABO / Rh Compatibility Matching</li>
                    <li>90-Day Medical Cooldown Guard</li>
                    <li>Direct Peer to Peer Chat System</li>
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
