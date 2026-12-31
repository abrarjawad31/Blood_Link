<?php
/**
 * Seeker "My Requests" Page.
 * Track donor responses, live arrival status, inline chat, Confirm Donation (triggers 90-day cooldown
 * & certificate), Cancel/Close request, and Report abuse/broker behavior.
 */

require_once __DIR__ . '/../../includes/auth_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';

$user = requireLogin();
$_SESSION['active_mode'] = 'seeker';
$pdo = getDBConnection();

// Handle POST actions: confirm_donation, close_request, report_user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid security token.');
        redirect('/public/seeker/my_requests.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'close_request') {
        $requestId = (int) ($_POST['request_id'] ?? 0);
        $newStatus = ($_POST['new_status'] ?? 'cancelled') === 'closed' ? 'closed' : 'cancelled';
        $stmt = $pdo->prepare('UPDATE blood_requests SET status = ? WHERE id = ? AND seeker_id = ?');
        $stmt->execute([$newStatus, $requestId, $user['id']]);
        setFlash('info', 'Request #' . $requestId . ' marked as ' . $newStatus . '.');
        redirect('/public/seeker/my_requests.php');
    }

    if ($action === 'confirm_donation') {
        $responseId = (int) ($_POST['response_id'] ?? 0);

        // Verify the response belongs to a request owned by this seeker
        $checkStmt = $pdo->prepare(
            "SELECT rr.id AS response_id, rr.request_id, rr.donor_id, rr.response_status,
                    br.blood_group, br.city, br.patient_name
             FROM request_responses rr
             INNER JOIN blood_requests br ON br.id = rr.request_id
             WHERE rr.id = ? AND br.seeker_id = ? AND rr.response_status IN ('accepted', 'on_the_way', 'arrived')"
        );
        $checkStmt->execute([$responseId, $user['id']]);
        $row = $checkStmt->fetch();

        if ($row) {
            $pdo->beginTransaction();
            try {
                // 1. Mark response completed
                $pdo->prepare("UPDATE request_responses SET response_status = 'completed', completed_at = NOW() WHERE id = ?")
                    ->execute([$row['response_id']]);

                // 2. Mark request fulfilled
                $pdo->prepare("UPDATE blood_requests SET status = 'fulfilled' WHERE id = ?")
                    ->execute([$row['request_id']]);

                // 3. Create verified donation record with unique certificate code
                $certCode = 'BL-CERT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $pdo->prepare(
                    'INSERT INTO donations (request_id, response_id, donor_id, seeker_id, blood_group, units_donated, donation_date, city, certificate_code)
                     VALUES (?, ?, ?, ?, ?, 1, CURDATE(), ?, ?)'
                )->execute([
                    $row['request_id'],
                    $row['response_id'],
                    $row['donor_id'],
                    $user['id'],
                    $row['blood_group'],
                    $row['city'],
                    $certCode,
                ]);

                // 4. Update donor profile: set last_donation_date = CURDATE(), increment total_donations, set unavailable for 90-day cooldown
                $pdo->prepare(
                    'UPDATE donor_profiles
                     SET last_donation_date = CURDATE(), total_donations = total_donations + 1, is_available = 0
                     WHERE user_id = ?'
                )->execute([$row['donor_id']]);

                // 5. Notify donor in Donor Mode
                createNotification(
                    $pdo,
                    (int) $row['donor_id'],
                    'donor',
                    'Donation Confirmed!',
                    'Thank you! Your donation for ' . $row['patient_name'] . ' is confirmed. Your appreciation certificate is ready.',
                    BASE_URL . '/public/donor/history.php'
                );

                $pdo->commit();
                setFlash('success', 'Donation confirmed! Thank-you certificate generated for the donor.');
            } catch (Throwable $e) {
                $pdo->rollBack();
                setFlash('danger', 'Could not confirm donation: ' . $e->getMessage());
            }
        }
        redirect('/public/seeker/my_requests.php');
    }

    if ($action === 'report_user') {
        $reportedUserId = (int) ($_POST['reported_user_id'] ?? 0);
        $requestId      = (int) ($_POST['request_id'] ?? 0);
        $reason         = $_POST['reason'] ?? 'other';
        $details        = trim($_POST['details'] ?? '');

        if ($reportedUserId > 0 && $reportedUserId !== (int) $user['id'] && $details !== '') {
            $pdo->prepare(
                'INSERT INTO abuse_reports (reporter_id, reported_user_id, request_id, reason, details)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$user['id'], $reportedUserId, $requestId ?: null, $reason, $details]);
            setFlash('warning', 'Report submitted to BloodLink moderators.');
        }
        redirect('/public/seeker/my_requests.php');
    }
}

// Fetch all requests by this seeker
$reqStmt = $pdo->prepare('SELECT * FROM blood_requests WHERE seeker_id = ? ORDER BY created_at DESC');
$reqStmt->execute([$user['id']]);
$requests = $reqStmt->fetchAll();

// Fetch all responses for this seeker's requests
$respStmt = $pdo->prepare(
    "SELECT rr.*, u.full_name AS donor_name, u.phone AS donor_phone, dp.blood_group AS donor_blood_group
     FROM request_responses rr
     INNER JOIN blood_requests br ON br.id = rr.request_id
     INNER JOIN users u ON u.id = rr.donor_id
     LEFT JOIN donor_profiles dp ON dp.user_id = u.id
     WHERE br.seeker_id = ? AND rr.response_status != 'declined'
     ORDER BY rr.responded_at DESC"
);
$respStmt->execute([$user['id']]);
$responsesByRequest = [];
foreach ($respStmt->fetchAll() as $resp) {
    $responsesByRequest[$resp['request_id']][] = $resp;
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests — BloodLink</title>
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
                    <h1>My Blood Requests</h1>
                    <p class="muted">Track donor responses, live arrival updates, chat directly, and confirm completed donations.</p>
                </div>
                <a href="<?= escape(BASE_URL) ?>/public/seeker/post_request.php" class="btn btn-sos">+ New Request</a>
            </div>

            <?php if (empty($requests)): ?>
                <div class="card"><p class="muted">No blood requests posted yet.</p></div>
            <?php else: ?>
                <?php foreach ($requests as $req): ?>
                    <section class="card request-block">
                        <div class="card-header">
                            <div>
                                <h3>
                                    <?= escape($req['patient_name']) ?>
                                    <span class="badge badge-blood"><?= escape($req['blood_group']) ?></span>
                                    <span class="badge badge-<?= escape($req['urgency']) ?>"><?= escape(strtoupper($req['urgency'])) ?></span>
                                    <span class="badge badge-status-<?= escape($req['status']) ?>"><?= escape(ucfirst($req['status'])) ?></span>
                                </h3>
                                <p class="muted-sm">
                                    Reason: <strong><?= escape($req['patient_illness'] ?? 'Not specified') ?></strong>
                                </p>
                                <p class="muted-sm">
                                    <?= escape($req['location_details']) ?>
                                    &middot; <?= (int) $req['units_needed'] ?> unit(s)
                                    <?php if ($req['slip_path']): ?>
                                        &middot; <a href="<?= escape(BASE_URL . '/' . $req['slip_path']) ?>" target="_blank">View Slip</a>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <?php if (in_array($req['status'], ['open', 'matched'], true)): ?>
                                <div class="response-actions">
                                    <?php if ($req['status'] === 'open' && empty($responsesByRequest[$req['id']])): ?>
                                        <a href="<?= escape(BASE_URL) ?>/public/seeker/edit_request.php?id=<?= (int) $req['id'] ?>" class="btn btn-outline btn-sm">Edit Request</a>
                                    <?php endif; ?>
                                    <form method="POST" action="" class="inline-form">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="close_request">
                                        <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                                        <button type="submit" name="new_status" value="cancelled" class="btn btn-outline btn-sm">Cancel Request</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php $resps = $responsesByRequest[$req['id']] ?? []; ?>
                        <?php if (empty($resps)): ?>
                            <p class="muted-sm">Waiting for a compatible donor to accept...</p>
                        <?php else: ?>
                            <?php foreach ($resps as $resp): ?>
                                <div class="response-box">
                                    <div class="response-header">
                                        <div>
                                            <strong>Donor: <?= escape($resp['donor_name']) ?></strong>
                                            <span class="badge badge-blood"><?= escape($resp['donor_blood_group'] ?? $req['blood_group']) ?></span>
                                            <span class="badge badge-status-<?= escape($resp['response_status']) ?>">
                                                <?= escape(str_replace('_', ' ', ucfirst($resp['response_status']))) ?>
                                            </span>
                                            <div class="muted-sm">Revealed Phone: <strong><?= escape($resp['donor_phone']) ?></strong></div>
                                        </div>

                                        <div class="response-actions">
                                            <?php if (in_array($resp['response_status'], ['accepted', 'on_the_way', 'arrived'], true)): ?>
                                                <form method="POST" action="" class="inline-form">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="confirm_donation">
                                                    <input type="hidden" name="response_id" value="<?= (int) $resp['id'] ?>">
                                                    <button type="submit" class="btn btn-success btn-sm">Confirm Donation</button>
                                                </form>
                                            <?php endif; ?>

                                            <details class="report-details">
                                                <summary class="btn btn-outline btn-sm">Report</summary>
                                                <form method="POST" action="" class="report-form">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="report_user">
                                                    <input type="hidden" name="reported_user_id" value="<?= (int) $resp['donor_id'] ?>">
                                                    <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                                                    <select name="reason" required>
                                                        <option value="demanding_money">Demanding Money</option>
                                                        <option value="broker_suspected">Suspected Broker</option>
                                                        <option value="no_show">No Show</option>
                                                        <option value="harassment">Harassment</option>
                                                        <option value="other">Other</option>
                                                    </select>
                                                    <input type="text" name="details" placeholder="Describe the issue..." required>
                                                    <button type="submit" class="btn btn-danger btn-sm">Submit Report</button>
                                                </form>
                                            </details>
                                        </div>
                                    </div>

                                    <?php if (in_array($resp['response_status'], ['accepted', 'on_the_way', 'arrived'], true)): ?>
                                        <!-- Direct Peer-to-Peer Chat Widget (polled every 5s by assets/js/chat.js) -->
                                        <div class="chat-box" data-response-id="<?= (int) $resp['id'] ?>" data-current-user-id="<?= (int) $user['id'] ?>">
                                            <div class="chat-messages">Loading chat...</div>
                                            <form class="chat-form">
                                                <input type="text" class="chat-input" placeholder="Message donor..." required>
                                                <button type="submit" class="btn btn-primary btn-sm">Send</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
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
