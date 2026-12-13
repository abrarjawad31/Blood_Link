<?php
/**
 * Persistent Top Navigation Bar for authenticated BloodLink pages.
 * Displays Mode Switcher (Seeker <-> Donor), + SOS quick button, Notification Bell, and Logout.
 */

require_once __DIR__ . '/csrf.php';

$activeMode = $_SESSION['active_mode'] ?? 'seeker';
$isDonor    = (int) ($_SESSION['is_donor'] ?? 0);
$userRole   = $_SESSION['role'] ?? 'user';
$userName   = $_SESSION['full_name'] ?? 'User';
?>
<header class="topbar" data-base-url="<?= escape(BASE_URL) ?>" data-csrf="<?= escape(generateCsrfToken()) ?>">
    <div class="topbar-left">
        <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle menu">&#9776;</button>
        <a href="<?= escape(BASE_URL) ?>/public/index.php" class="brand">
            <span class="brand-drop">&#10084;</span>
            <span class="brand-text">BloodLink</span>
        </a>
        <span class="mode-pill mode-<?= escape($activeMode) ?>">
            <?= escape(ucfirst($activeMode)) ?> Mode
        </span>
    </div>

    <div class="topbar-right">
        <?php if ($userRole !== 'admin'): ?>
            <div class="mode-switcher" role="group" aria-label="Switch active mode">
                <button type="button"
                        class="mode-btn <?= $activeMode === 'seeker' ? 'active' : '' ?>"
                        data-switch-mode="seeker">
                    Seeker
                </button>
                <?php if ($isDonor === 1): ?>
                    <button type="button"
                            class="mode-btn <?= $activeMode === 'donor' ? 'active' : '' ?>"
                            data-switch-mode="donor">
                        Donor
                    </button>
                <?php else: ?>
                    <a href="<?= escape(BASE_URL) ?>/public/seeker/become_donor.php" class="mode-btn mode-cta">
                        Become Donor
                    </a>
                <?php endif; ?>
            </div>

            <a href="<?= escape(BASE_URL) ?>/public/seeker/post_request.php?urgency=sos" class="btn btn-sos btn-sm">
                + SOS
            </a>
        <?php else: ?>
            <div class="mode-switcher">
                <a href="<?= escape(BASE_URL) ?>/public/admin/dashboard.php"
                   class="mode-btn <?= $activeMode === 'admin' ? 'active' : '' ?>">Admin</a>
                <button type="button"
                        class="mode-btn <?= $activeMode === 'seeker' ? 'active' : '' ?>"
                        data-switch-mode="seeker">Seeker</button>
            </div>
        <?php endif; ?>

        <!-- Notification Bell (polled every 8s by assets/js/app.js) -->
        <div class="notif-wrapper" id="notifWrapper">
            <button type="button" class="notif-bell" id="notifBellBtn" aria-label="Notifications">
                &#128276;
                <span class="notif-badge hidden" id="notifBadge">0</span>
            </button>
            <div class="notif-dropdown hidden" id="notifDropdown">
                <div class="notif-header">
                    <span>Notifications</span>
                    <button type="button" class="notif-mark-all" id="notifMarkAllBtn">Mark all read</button>
                </div>
                <div class="notif-list" id="notifList">
                    <div class="notif-empty">Loading notifications...</div>
                </div>
            </div>
        </div>

        <div class="user-chip">
            <a href="<?= escape(BASE_URL) ?>/public/profile.php" class="user-name" title="My Profile"><?= escape($userName) ?></a>
            <a href="<?= escape(BASE_URL) ?>/public/auth/logout.php" class="logout-link">Logout</a>
        </div>
    </div>
</header>
