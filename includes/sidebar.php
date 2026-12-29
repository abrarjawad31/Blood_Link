<?php
/**
 * Dynamic Sidebar Navigation based on $_SESSION['active_mode'] ('seeker', 'donor', or 'admin').
 * Highlights the current active script.
 */

$activeMode  = $_SESSION['active_mode'] ?? 'seeker';
$isDonor     = (int) ($_SESSION['is_donor'] ?? 0);
$userRole    = $_SESSION['role'] ?? 'user';
$currentPath = $_SERVER['PHP_SELF'] ?? '';

$navItems = [];

if ($activeMode === 'admin' && $userRole === 'admin') {
    $navItems = [
        ['label' => 'Analytics Overview', 'url' => '/public/admin/dashboard.php',  'match' => '/admin/dashboard.php'],
        ['label' => 'Abuse Moderation',   'url' => '/public/admin/moderation.php', 'match' => '/admin/moderation.php'],
        ['label' => 'Blood Drives',       'url' => '/public/admin/drives.php',     'match' => '/admin/drives.php'],
        ['label' => 'Shortage Broadcasts','url' => '/public/admin/broadcasts.php', 'match' => '/admin/broadcasts.php'],
        ['label' => 'User Messages',      'url' => '/public/admin/messages.php',   'match' => '/admin/messages.php'],
    ];
} elseif ($activeMode === 'donor' && $isDonor === 1) {
    $navItems = [
        ['label' => 'Donor Dashboard',    'url' => '/public/donor/dashboard.php',       'match' => '/donor/dashboard.php'],
        ['label' => 'Compatible Alerts',  'url' => '/public/donor/alerts.php',          'match' => '/donor/alerts.php'],
        ['label' => 'Active Donation',    'url' => '/public/donor/active_donation.php', 'match' => '/donor/active_donation.php'],
        ['label' => 'History & Certificate','url' => '/public/donor/history.php',       'match' => '/donor/history.php'],
        ['label' => 'Blood Drives',       'url' => '/public/donor/blood_drives.php',    'match' => '/donor/blood_drives.php'],
    ];
} else {
    $navItems = [
        ['label' => 'Seeker Dashboard',   'url' => '/public/seeker/dashboard.php',     'match' => '/seeker/dashboard.php'],
        ['label' => 'Post Blood Request', 'url' => '/public/seeker/post_request.php',  'match' => '/seeker/post_request.php'],
        ['label' => 'Search Donors',      'url' => '/public/seeker/search_donors.php', 'match' => '/seeker/search_donors.php'],
        ['label' => 'My Requests',        'url' => '/public/seeker/my_requests.php',   'match' => '/seeker/my_requests.php'],
    ];
    if ($isDonor !== 1) {
        $navItems[] = ['label' => 'Become a Donor', 'url' => '/public/seeker/become_donor.php', 'match' => '/seeker/become_donor.php'];
    }
}
?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-title">
        <?= escape(ucfirst($activeMode)) ?> Navigation
    </div>
    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <?php $isActive = strpos($currentPath, $item['match']) !== false; ?>
            <a href="<?= escape(BASE_URL . $item['url']) ?>" class="sidebar-link <?= $isActive ? 'active' : '' ?>">
                <?= escape($item['label']) ?>
            </a>
        <?php endforeach; ?>
        <?php if ($userRole !== 'admin'): ?>
            <a href="<?= escape(BASE_URL) ?>/public/eligibility.php" class="sidebar-link <?= strpos($currentPath, '/eligibility.php') !== false ? 'active' : '' ?>">
                Eligibility Checker
            </a>
            <a href="<?= escape(BASE_URL) ?>/public/about.php" class="sidebar-link <?= strpos($currentPath, '/about.php') !== false ? 'active' : '' ?>">
                About Us
            </a>
            <a href="<?= escape(BASE_URL) ?>/public/contact.php" class="sidebar-link <?= strpos($currentPath, '/contact.php') !== false ? 'active' : '' ?>">
                Contact Us
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <p class="sidebar-note">
            100% Peer-to-Peer Voluntary Network. Never pay or demand money for blood.
        </p>
    </div>
</aside>
