<?php
/**
 * Admin Analytics Dashboard.
 * Displays platform-wide supply-demand metrics: users, donors, requests,
 * fulfillment rate, and per-blood-group supply vs demand breakdown.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/compatibility.php';

$admin = requireAdmin();
$pdo   = getDBConnection();

$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalDonors = (int) $pdo->query('SELECT COUNT(*) FROM donor_profiles')->fetchColumn();
$availableDonors = (int) $pdo->query('SELECT COUNT(*) FROM donor_profiles WHERE is_available = 1')->fetchColumn();
$totalRequests = (int) $pdo->query('SELECT COUNT(*) FROM blood_requests')->fetchColumn();
$fulfilledRequests = (int) $pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status = 'fulfilled'")->fetchColumn();
$pendingReports = (int) $pdo->query("SELECT COUNT(*) FROM abuse_reports WHERE status = 'pending'")->fetchColumn();

$fulfillmentRate = $totalRequests > 0 ? round(($fulfilledRequests / $totalRequests) * 100, 1) : 0.0;

// Supply vs Demand by blood group
$supplyRows = $pdo->query(
    'SELECT blood_group, COUNT(*) AS total_donors, SUM(is_available) AS avail_donors
     FROM donor_profiles GROUP BY blood_group'
)->fetchAll();
$supplyMap = [];
foreach ($supplyRows as $r) {
    $supplyMap[$r['blood_group']] = $r;
}

$demandRows = $pdo->query(
    "SELECT blood_group,
        COUNT(*) AS total_req,
        SUM(CASE WHEN status IN ('open', 'matched') THEN 1 ELSE 0 END) AS open_req
     FROM blood_requests GROUP BY blood_group"
)->fetchAll();
$demandMap = [];
foreach ($demandRows as $r) {
    $demandMap[$r['blood_group']] = $r;
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Analytics — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-admin">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h1>Admin Analytics Overview</h1>
                    <p class="muted">Peer-to-peer supply, demand, and community safety metrics.</p>
                </div>
                <a href="<?= escape(BASE_URL) ?>/public/admin/moderation.php" class="btn btn-outline">
                    Pending Reports (<?= $pendingReports ?>)
                </a>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-label">Registered Users</span>
                    <span class="stat-value"><?= $totalUsers ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Verified Donors (Available)</span>
                    <span class="stat-value"><?= $totalDonors ?> (<?= $availableDonors ?>)</span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Total Blood Requests</span>
                    <span class="stat-value"><?= $totalRequests ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Fulfillment Rate</span>
                    <span class="stat-value"><?= $fulfillmentRate ?>%</span>
                </div>
            </div>

            <section class="card">
                <div class="card-header">
                    <h2>Blood Group Supply vs. Demand</h2>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Blood Group</th>
                                <th>Registered Donors</th>
                                <th>Available Donors</th>
                                <th>Total Requests</th>
                                <th>Open / Active Requests</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (getAllBloodGroups() as $bg): ?>
                                <tr>
                                    <td><span class="badge badge-blood"><?= escape($bg) ?></span></td>
                                    <td><?= (int) ($supplyMap[$bg]['total_donors'] ?? 0) ?></td>
                                    <td><?= (int) ($supplyMap[$bg]['avail_donors'] ?? 0) ?></td>
                                    <td><?= (int) ($demandMap[$bg]['total_req'] ?? 0) ?></td>
                                    <td><?= (int) ($demandMap[$bg]['open_req'] ?? 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
