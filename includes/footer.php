<?php
/**
 * Shared Footer Component for BloodLink.
 * Dynamically displays Logout (for logged-in users) or Create Account / Login (for guests).
 */

$isUserLoggedIn = !empty($_SESSION['user_id']);
?>
<footer class="landing-footer no-print">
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
                <?php if ($isUserLoggedIn): ?>
                    <li><a href="<?= escape(BASE_URL) ?>/public/profile.php">My Profile</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/auth/logout.php">Logout</a></li>
                    <?php if (($_SESSION['role'] ?? 'user') === 'admin'): ?>
                        <li><a href="<?= escape(BASE_URL) ?>/public/admin/messages.php">User Messages</a></li>
                    <?php else: ?>
                        <li><a href="<?= escape(BASE_URL) ?>/public/about.php">About Us</a></li>
                        <li><a href="<?= escape(BASE_URL) ?>/public/contact.php">Contact Us</a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a href="<?= escape(BASE_URL) ?>/public/find_donors.php">Find Donors</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/eligibility.php">Eligibility Checker</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/auth/register.php">Create Account</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/auth/login.php">Login</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/index.php#about">About Us</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/index.php#contact">Contact Us</a></li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Contact Info</h4>
            <ul>
                <li class="footer-contact-item">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    <a href="tel:+8801700000001">+880 1700-000001</a>
                </li>
                <li class="footer-contact-item">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    <a href="mailto:support@bloodlink.local">support@bloodlink.local</a>
                </li>
                <li class="footer-contact-item">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span>Dhaka, Bangladesh</span>
                </li>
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
