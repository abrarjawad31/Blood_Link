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
                        <li><a href="<?= escape(BASE_URL) ?>/public/contact.php">Contact Us</a></li>
                    <?php endif; ?>
                <?php else: ?>
                    <li><a href="<?= escape(BASE_URL) ?>/public/auth/register.php">Create Account</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/auth/login.php">Login</a></li>
                    <li><a href="<?= escape(BASE_URL) ?>/public/contact.php">Contact Us</a></li>
                <?php endif; ?>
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
