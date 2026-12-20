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

// Fetch recent donor responses to this seeker's requests
$respStmt = $pdo->prepare(
    "SELECT rr.*, br.patient_name, br.blood_group, u.full_name AS donor_name, u.phone AS donor_phone
     FROM request_responses rr
     INNER JOIN blood_requests br ON br.id = rr.request_id
     INNER JOIN users u ON u.id = rr.donor_id
     WHERE br.seeker_id = ? AND rr.response_status != 'declined'
     ORDER BY rr.responded_at DESC
     LIMIT 5"
);
$respStmt->execute([$user['id']]);
$recentResponses = $respStmt->fetchAll();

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

            <div class="two-col-grid">
                <section class="card">
                    <div class="card-header">
                        <h2>Recent Requests</h2>
                        <a href="<?= escape(BASE_URL) ?>/public/seeker/my_requests.php" class="link-sm">View all</a>
                    </div>
                    <?php if (empty($recentRequests)): ?>
                        <p class="muted">You haven't posted any blood requests yet.</p>
                    <?php else: ?>
                        <div class="list-stack">
                            <?php foreach ($recentRequests as $req): ?>
                                <div class="list-item">
                                    <div>
                                        <strong>Patient: </strong> <?= escape($req['patient_name']) ?>
                                        <span class="badge badge-blood"><?= escape($req['blood_group']) ?></span>
                                        <span class="badge badge-<?= escape($req['urgency']) ?>"><?= escape(strtoupper($req['urgency'])) ?></span>
                                        <div class="muted-sm">Reason: <?= escape($req['patient_illness'] ?? 'Not specified') ?></div>
                                        <div class="muted-sm"><?= escape($req['area']) ?>, <?= escape($req['city']) ?> &middot; <?= (int) $req['units_needed'] ?> unit(s)</div>
                                    </div>
                                    <div class="text-right">
                                        <span class="badge badge-status-<?= escape($req['status']) ?>"><?= escape(ucfirst($req['status'])) ?></span>
                                        <div class="muted-sm"><?= (int) $req['active_donors'] ?> active donor(s)</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="card">
                    <div class="card-header">
                        <h2>Incoming Donor Responses</h2>
                        <a href="<?= escape(BASE_URL) ?>/public/seeker/my_requests.php" class="link-sm">Manage</a>
                    </div>
                    <?php if (empty($recentResponses)): ?>
                        <p class="muted">No donor responses yet. Compatible donors nearby will see your open requests.</p>
                    <?php else: ?>
                        <div class="list-stack">
                            <?php foreach ($recentResponses as $resp): ?>
                                <div class="list-item">
                                    <div>
                                        <strong><?= escape($resp['donor_name']) ?></strong>
                                        <span class="badge badge-blood"><?= escape($resp['blood_group']) ?></span>
                                        <div class="muted-sm">For: <?= escape($resp['patient_name']) ?> &middot; Phone: <?= escape($resp['donor_phone']) ?></div>
                                    </div>
                                    <span class="badge badge-status-<?= escape($resp['response_status']) ?>">
                                        <?= escape(str_replace('_', ' ', ucfirst($resp['response_status']))) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
