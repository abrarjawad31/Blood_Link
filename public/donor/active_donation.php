<?php
/**
 * Donor Active Donation Page.
 * Displays accepted requests, revealed seeker phone number, "On the way" / "Arrived" buttons,
 * and direct peer-to-peer chat (polled every 5s by assets/js/chat.js).
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';

$user = requireDonor();
$pdo  = getDBConnection();

$stmt = $pdo->prepare(
    "SELECT rr.*, br.patient_name, br.patient_illness, br.blood_group, br.units_needed, br.urgency,
            br.city, br.area, br.location_details, br.slip_path,
            u.id AS seeker_id, u.full_name AS seeker_name, u.phone AS seeker_phone
     FROM request_responses rr
     INNER JOIN blood_requests br ON br.id = rr.request_id
     INNER JOIN users u ON u.id = br.seeker_id
     WHERE rr.donor_id = ? AND rr.response_status IN ('accepted', 'on_the_way', 'arrived')
     ORDER BY rr.responded_at DESC"
);
$stmt->execute([$user['id']]);
$activeResponses = $stmt->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Donation — BloodLink</title>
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
                    <h1>Active Donations</h1>
                    <p class="muted">Coordinate directly with the seeker, update your arrival status, and chat in real time.</p>
                </div>
            </div>

            <?php if (empty($activeResponses)): ?>
                <div class="card">
                    <p class="muted">You have no active donations right now. Check <a href="<?= escape(BASE_URL) ?>/public/donor/alerts.php">Compatible Alerts</a> to help someone nearby.</p>
                </div>
            <?php else: ?>
                <?php foreach ($activeResponses as $resp): ?>
                    <section class="card request-block">
                        <div class="card-header">
                            <div>
                                <h3>
                                    Patient: <?= escape($resp['patient_name']) ?>
                                    <span class="badge badge-blood"><?= escape($resp['blood_group']) ?></span>
                                    <span class="badge badge-status-<?= escape($resp['response_status']) ?>" id="arrival-badge-<?= (int) $resp['id'] ?>">
                                        <?= escape(str_replace('_', ' ', ucfirst($resp['response_status']))) ?>
                                    </span>
                                </h3>
                                <p class="muted-sm">
                                    Reason / Illness: <strong><?= escape($resp['patient_illness'] ?? 'Not specified') ?></strong>
                                </p>
                                <p class="muted-sm">
                                    Meetup / Clinic Address: <strong><?= escape($resp['location_details']) ?></strong>, <?= escape($resp['city']) ?>
                                </p>
                                <p class="muted-sm">
                                    Seeker: <strong><?= escape($resp['seeker_name']) ?></strong> &middot;
                                    Revealed Phone: <strong><?= escape($resp['seeker_phone']) ?></strong>
                                    <?php if ($resp['slip_path']): ?>
                                        &middot; <a href="<?= escape(BASE_URL . '/' . $resp['slip_path']) ?>" target="_blank">View Requisition Slip</a>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <div class="response-actions">
                                <button type="button"
                                        class="btn btn-outline btn-sm arrival-btn"
                                        data-response-id="<?= (int) $resp['id'] ?>"
                                        data-status="on_the_way"
                                        <?= $resp['response_status'] === 'on_the_way' ? 'disabled' : '' ?>>
                                    On the way
                                </button>
                                <button type="button"
                                        class="btn btn-success btn-sm arrival-btn"
                                        data-response-id="<?= (int) $resp['id'] ?>"
                                        data-status="arrived"
                                        <?= $resp['response_status'] === 'arrived' ? 'disabled' : '' ?>>
                                    Arrived
                                </button>
                            </div>
                        </div>

                        <!-- Direct Peer-to-Peer Chat Widget (polled every 5s by assets/js/chat.js) -->
                        <div class="chat-box" data-response-id="<?= (int) $resp['id'] ?>" data-current-user-id="<?= (int) $user['id'] ?>">
                            <div class="chat-messages">Loading chat...</div>
                            <form class="chat-form">
                                <input type="text" class="chat-input" placeholder="Message seeker..." required>
                                <button type="submit" class="btn btn-primary btn-sm">Send</button>
                            </form>
                        </div>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
    <script src="<?= escape(BASE_URL) ?>/assets/js/app.js"></script>
    <script src="<?= escape(BASE_URL) ?>/assets/js/chat.js"></script>
</body>
</html>
