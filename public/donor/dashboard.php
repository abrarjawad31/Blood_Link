<?php
/**
 * Donor Dashboard.
 * Displays prominent Available/Unavailable toggle, 90-Day Cooldown countdown,
 * and quick stats on compatible open alerts and completed donations.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/compatibility.php';

$user = requireDonor();
$pdo  = getDBConnection();

$profStmt = $pdo->prepare('SELECT * FROM donor_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$user['id']]);
$profile = $profStmt->fetch();

if (!$profile) {
    setFlash('info', 'Please complete your donor profile to access Donor Mode.');
    redirect('/public/seeker/become_donor.php');
}

$cooldown = getCooldownStatus($profile['last_donation_date'] ?? null);

// Count compatible open requests in the donor's city (excluding self-match & already-responded)
$compatRecipients = getCompatibleRecipientGroups($profile['blood_group']);
$placeholders     = implode(',', array_fill(0, count($compatRecipients), '?'));
$alertCountStmt   = $pdo->prepare(
    "SELECT COUNT(*) FROM blood_requests
     WHERE status = 'open'
       AND seeker_id != ?
       AND LOWER(city) = LOWER(?)
       AND blood_group IN ($placeholders)
       AND NOT EXISTS (
           SELECT 1 FROM request_responses rr
           WHERE rr.request_id = blood_requests.id AND rr.donor_id = ?
       )"
);
$alertCountStmt->execute(array_merge([$user['id'], $profile['city']], $compatRecipients, [$user['id']]));
$compatibleAlertCount = (int) $alertCountStmt->fetchColumn();

// Count active accepted/on_the_way/arrived donation
$activeStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM request_responses
     WHERE donor_id = ? AND response_status IN ('accepted', 'on_the_way', 'arrived')"
);
$activeStmt->execute([$user['id']]);
$activeCount = (int) $activeStmt->fetchColumn();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donor Dashboard — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-donor">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h1>Donor Dashboard</h1>
                    <p class="muted">
                        Blood Group: <span class="badge badge-blood"><?= escape($profile['blood_group']) ?></span>
                        &middot; <?= escape($profile['area']) ?>, <?= escape($profile['city']) ?>
                    </p>
                </div>
                <a href="<?= escape(BASE_URL) ?>/public/donor/alerts.php" class="btn btn-primary">View Compatible Alerts (<?= $compatibleAlertCount ?>)</a>
            </div>

            <!-- Prominent Availability Toggle + 90-Day Cooldown Card -->
            <section class="card availability-card">
                <div>
                    <h2>Donation Availability</h2>
                    <?php if ($cooldown['in_cooldown']): ?>
                        <p class="cooldown-text">
                            <strong>90-Day Medical Cooldown Active:</strong>
                            <?= (int) $cooldown['days_remaining'] ?> day(s) remaining until <?= escape($cooldown['next_eligible_date']) ?>.
                        </p>
                    <?php else: ?>
                        <p class="muted">Toggle your status so nearby seekers know when you can respond to SOS requests.</p>
                    <?php endif; ?>
                </div>
                <div class="availability-control">
                    <button type="button"
                            id="availabilityToggleBtn"
                            class="btn btn-lg <?= ((int) $profile['is_available'] === 1 && !$cooldown['in_cooldown']) ? 'btn-success' : 'btn-outline' ?>"
                            data-available="<?= (int) $profile['is_available'] ?>"
                            <?= $cooldown['in_cooldown'] ? 'disabled' : '' ?>>
                        <?= ((int) $profile['is_available'] === 1 && !$cooldown['in_cooldown']) ? 'Available to Donate' : 'Currently Unavailable' ?>
                    </button>
                </div>
            </section>

            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-label">Compatible Open Alerts</span>
                    <span class="stat-value"><?= $compatibleAlertCount ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Active Donation</span>
                    <span class="stat-value"><?= $activeCount ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Completed Donations</span>
                    <span class="stat-value"><?= (int) $profile['total_donations'] ?></span>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Quick Links</h2>
                </div>
                <div class="page-actions">
                    <a href="<?= escape(BASE_URL) ?>/public/donor/alerts.php" class="btn btn-primary">Browse Compatible Requests</a>
                    <a href="<?= escape(BASE_URL) ?>/public/donor/active_donation.php" class="btn btn-outline">Active Donation &amp; Chat</a>
                    <a href="<?= escape(BASE_URL) ?>/public/donor/history.php" class="btn btn-outline">Donation History &amp; Certificate</a>
                    <a href="<?= escape(BASE_URL) ?>/public/donor/blood_drives.php" class="btn btn-outline">Upcoming Blood Drives</a>
                </div>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
