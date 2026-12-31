<?php
/**
 * JSON API: Donor Accept / Decline a Blood Request.
 * Validates ABO/Rh compatibility, prevents self-matching, and enforces 90-day cooldown.
 */

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/compatibility.php';

header('Content-Type: application/json; charset=utf-8');

$user = requireDonor();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
if (!verifyCsrfToken($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

$requestId = (int) ($input['request_id'] ?? 0);
$decision  = $input['decision'] ?? '';

if ($requestId <= 0 || !in_array($decision, ['accept', 'decline'], true)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid request parameters.']);
    exit;
}

$pdo = getDBConnection();

// Fetch request & donor profile
$reqStmt = $pdo->prepare("SELECT * FROM blood_requests WHERE id = ? AND status = 'open' LIMIT 1");
$reqStmt->execute([$requestId]);
$request = $reqStmt->fetch();

if (!$request) {
    echo json_encode(['ok' => false, 'error' => 'Blood request is no longer open.']);
    exit;
}

// Self-match prevention check
if ((int) $request['seeker_id'] === (int) $user['id']) {
    echo json_encode(['ok' => false, 'error' => 'You cannot respond to your own blood request.']);
    exit;
}

$profStmt = $pdo->prepare('SELECT * FROM donor_profiles WHERE user_id = ? LIMIT 1');
$profStmt->execute([$user['id']]);
$profile = $profStmt->fetch();

if ($decision === 'accept') {
    // Check 90-day cooldown
    $cooldown = getCooldownStatus($profile['last_donation_date'] ?? null);
    if ($cooldown['in_cooldown']) {
        echo json_encode(['ok' => false, 'error' => 'Cannot accept during 90-day medical cooldown.']);
        exit;
    }

    // Check ABO/Rh compatibility
    $compatibleDonors = getCompatibleDonorGroups($request['blood_group']);
    if (!in_array($profile['blood_group'], $compatibleDonors, true)) {
        echo json_encode(['ok' => false, 'error' => 'Your blood group is not compatible with this request.']);
        exit;
    }

    // Check city match
    if (strcasecmp(trim($request['city']), trim($profile['city'])) !== 0) {
        echo json_encode(['ok' => false, 'error' => 'This request is in a different city (' . $request['city'] . ').']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO request_responses (request_id, donor_id, response_status)
             VALUES (?, ?, 'accepted')
             ON DUPLICATE KEY UPDATE response_status = 'accepted', responded_at = NOW()"
        )->execute([$requestId, $user['id']]);

        $pdo->prepare("UPDATE blood_requests SET status = 'matched' WHERE id = ? AND status = 'open'")
            ->execute([$requestId]);

        createNotification(
            $pdo,
            (int) $request['seeker_id'],
            'seeker',
            'Donor Found!',
            $user['full_name'] . ' (' . $profile['blood_group'] . ') accepted your request for ' . $request['patient_name'] . '.',
            BASE_URL . '/public/seeker/my_requests.php'
        );

        $pdo->commit();
        echo json_encode([
            'ok'       => true,
            'status'   => 'accepted',
            'redirect' => BASE_URL . '/public/donor/active_donation.php',
        ]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    $pdo->prepare(
        "INSERT INTO request_responses (request_id, donor_id, response_status)
         VALUES (?, ?, 'declined')
         ON DUPLICATE KEY UPDATE response_status = 'declined', responded_at = NOW()"
    )->execute([$requestId, $user['id']]);

    echo json_encode(['ok' => true, 'status' => 'declined']);
}
