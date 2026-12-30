<?php
/**
 * Seeker Dashboard.
 * Displays active blood requests summary, recent donor responses, and quick action shortcuts.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';

$user = requireLogin();
$_SESSION['active_mode'] = 'seeker';
$pdo = getDBConnection();

// Fetch summary counts for this seeker's blood requests
$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_requests,
        SUM(CASE WHEN status IN ('open', 'matched') THEN 1 ELSE 0 END) AS active_requests,
        SUM(CASE WHEN status = 'fulfilled' THEN 1 ELSE 0 END) AS fulfilled_requests
     FROM blood_requests
     WHERE seeker_id = ?"
);
$statsStmt->execute([$user['id']]);
$stats = $statsStmt->fetch();

// Fetch recent active requests with accepted/on-the-way/arrived donor count
$reqStmt = $pdo->prepare(
    "SELECT br.*,
        (SELECT COUNT(*) FROM request_responses rr
         WHERE rr.request_id = br.id AND rr.response_status IN ('accepted', 'on_the_way', 'arrived')) AS active_donors
     FROM blood_requests br
     WHERE br.seeker_id = ?
     ORDER BY br.created_at DESC
     LIMIT 5"
);
$reqStmt->execute([$user['id']]);
$recentRequests = $reqStmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seeker Dashboard — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-seeker">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= escape($flash['type']) ?>"><?= escape($flash['message']) ?></div>
            <?php endif; ?>

            <div class="page-header">
                <div>
                    <h1>Seeker Dashboard</h1>
                    <p class="muted">Post urgent blood requests, search compatible peer donors, and track responses.</p>
                </div>
                <div class="page-actions">
                    <a href="<?= escape(BASE_URL) ?>/public/seeker/post_request.php?urgency=sos" class="btn btn-sos">+ Post SOS Request</a>
                    <a href="<?= escape(BASE_URL) ?>/public/seeker/search_donors.php" class="btn btn-outline">Search Donors</a>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-label">Active Requests</span>
                    <span class="stat-value"><?= (int) ($stats['active_requests'] ?? 0) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Fulfilled Requests</span>
                    <span class="stat-value"><?= (int) ($stats['fulfilled_requests'] ?? 0) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Total Posted</span>
                    <span class="stat-value"><?= (int) ($stats['total_requests'] ?? 0) ?></span>
                </div>
            </div>

            <section class="card">
                <div class="card-header">
                    <h2>Recent Requests</h2>
                    <a href="<?= escape(BASE_URL) ?>/public/seeker/my_requests.php" class="link-sm">View all</a>
                </div>
                <?php if (empty($recentRequests)): ?>
                    <p class="muted">You haven't posted any blood requests yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Patient &amp; Reason</th>
                                    <th>Group</th>
                                    <th>Urgency</th>
                                    <th>Location &amp; Units</th>
                                    <th>Donors</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentRequests as $req): ?>
                                    <tr>
                                        <td>
                                            <strong><?= escape($req['patient_name']) ?></strong>
                                            <div class="muted-sm"><?= escape($req['patient_illness'] ?? 'Not specified') ?></div>
                                        </td>
                                        <td><span class="badge badge-blood"><?= escape($req['blood_group']) ?></span></td>
                                        <td><span class="badge badge-<?= escape($req['urgency']) ?>"><?= escape(strtoupper($req['urgency'])) ?></span></td>
                                        <td>
                                            <?= escape($req['area']) ?>, <?= escape($req['city']) ?>
                                            <div class="muted-sm"><?= (int) $req['units_needed'] ?> unit(s)</div>
                                        </td>
                                        <td class="muted-sm"><?= (int) $req['active_donors'] ?> active</td>
                                        <td><span class="badge badge-status-<?= escape($req['status']) ?>"><?= escape(ucfirst($req['status'])) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
