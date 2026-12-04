<?php
/**
 * Compatible Blood Request Alerts for Donors.
 * Filters open requests using ABO/Rh compatibility, prevents self-matching,
 * excludes requests already responded to, and calculates Haversine distance.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/compatibility.php';

$user = requireDonor();
$pdo  = getDBConnection();

$profStmt = $pdo->prepare('SELECT * FROM donor_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$user['id']]);
$profile = $profStmt->fetch();

if (!$profile) {
    setFlash('info', 'Please complete your donor profile to view compatible alerts.');
    redirect('/public/seeker/become_donor.php');
}

$cooldown         = getCooldownStatus($profile['last_donation_date'] ?? null);
$compatRecipients = getCompatibleRecipientGroups($profile['blood_group']);
$placeholders     = implode(',', array_fill(0, count($compatRecipients), '?'));

// Fetch open requests compatible with this donor's blood group (excluding self-match & already-responded)
$sql = "SELECT br.*, u.full_name AS seeker_name
        FROM blood_requests br
        INNER JOIN users u ON u.id = br.seeker_id
        WHERE br.status = 'open'
          AND br.seeker_id != ?
          AND br.blood_group IN ($placeholders)
          AND NOT EXISTS (
              SELECT 1 FROM request_responses rr
              WHERE rr.request_id = br.id AND rr.donor_id = ?
          )
        ORDER BY FIELD(br.urgency, 'sos', 'scheduled'), br.created_at DESC";

$params = array_merge([$user['id']], $compatRecipients, [$user['id']]);
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$donorLat = $profile['latitude'] !== null ? (float) $profile['latitude'] : null;
$donorLng = $profile['longitude'] !== null ? (float) $profile['longitude'] : null;

foreach ($requests as &$req) {
    $rLat = $req['latitude'] !== null ? (float) $req['latitude'] : null;
    $rLng = $req['longitude'] !== null ? (float) $req['longitude'] : null;
    $req['distance_km'] = calculateHaversineKm($donorLat, $donorLng, $rLat, $rLng);
    $req['tier_label']  = getDistanceTierLabel($req['distance_km']);
}
unset($req);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compatible Alerts — BloodLink</title>
    <link rel="stylesheet" href="<?= escape(BASE_URL) ?>/assets/css/style.css">
</head>
<body class="theme-donor">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>
    <div class="app-shell">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>Compatible Blood Requests</h1>
                    <p class="muted">
                        Your group (<strong><?= escape($profile['blood_group']) ?></strong>) can donate to:
                        <strong><?= escape(implode(', ', $compatRecipients)) ?></strong>
                    </p>
                </div>
            </div>

            <?php if ($cooldown['in_cooldown']): ?>
                <div class="alert alert-warning">
                    You are currently in your 90-day medical cooldown (<?= (int) $cooldown['days_remaining'] ?> days left).
                    Accepting new requests is disabled until <?= escape($cooldown['next_eligible_date']) ?>.
                </div>
            <?php endif; ?>

            <div class="card-grid">
                <?php if (empty($requests)): ?>
                    <div class="card"><p class="muted">No open compatible blood requests right now.</p></div>
                <?php else: ?>
                    <?php foreach ($requests as $req): ?>
                        <div class="card request-alert-card" id="alert-card-<?= (int) $req['id'] ?>">
                            <div class="card-header">
                                <div>
                                    <h3><?= escape($req['patient_name']) ?></h3>
                                    <span class="badge badge-blood"><?= escape($req['blood_group']) ?></span>
                                    <span class="badge badge-<?= escape($req['urgency']) ?>"><?= escape(strtoupper($req['urgency'])) ?></span>
                                </div>
                                <span class="badge badge-muted"><?= escape($req['tier_label']) ?></span>
                            </div>

                            <p class="muted-sm">
                                Location: <strong><?= escape($req['area']) ?>, <?= escape($req['city']) ?></strong>
                                (<?= escape($req['location_details']) ?>)
                            </p>
                            <p class="muted-sm">
                                Units Needed: <?= (int) $req['units_needed'] ?> &middot; Seeker: <?= escape($req['seeker_name']) ?>
                            </p>
                            <?php if ($req['notes']): ?>
                                <p class="muted-sm">Notes: <?= escape($req['notes']) ?></p>
                            <?php endif; ?>

                            <div class="card-footer">
                                <button type="button"
                                        class="btn btn-primary btn-sm respond-btn"
                                        data-request-id="<?= (int) $req['id'] ?>"
                                        data-decision="accept"
                                        <?= $cooldown['in_cooldown'] ? 'disabled' : '' ?>>
                                    Accept &amp; Donate
                                </button>
                                <button type="button"
                                        class="btn btn-outline btn-sm respond-btn"
                                        data-request-id="<?= (int) $req['id'] ?>"
                                        data-decision="decline">
                                    Decline
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
