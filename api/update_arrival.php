<?php
/**
 * JSON API: Update Donor Live Arrival Status ('on_the_way' or 'arrived').
 * Notifies the seeker in Seeker Mode when the donor updates their status.
 */

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/csrf.php';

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

$responseId = (int) ($input['response_id'] ?? 0);
$newStatus  = $input['status'] ?? '';

if ($responseId <= 0 || !in_array($newStatus, ['on_the_way', 'arrived'], true)) {
    echo json_encode(['ok' => false, 'error' => 'Invalid arrival status.']);
    exit;
}

$pdo = getDBConnection();

// Verify ownership by this donor
$stmt = $pdo->prepare(
    "SELECT rr.id, br.seeker_id, br.patient_name
     FROM request_responses rr
     INNER JOIN blood_requests br ON br.id = rr.request_id
     WHERE rr.id = ? AND rr.donor_id = ? AND rr.response_status IN ('accepted', 'on_the_way', 'arrived')"
);
$stmt->execute([$responseId, $user['id']]);
$row = $stmt->fetch();

if (!$row) {
    echo json_encode(['ok' => false, 'error' => 'Active response not found.']);
    exit;
}

if ($newStatus === 'arrived') {
    $pdo->prepare("UPDATE request_responses SET response_status = 'arrived', arrived_at = NOW() WHERE id = ?")
        ->execute([$responseId]);
    $label = 'Donor Arrived!';
    $body  = $user['full_name'] . ' has arrived at the meetup location for ' . $row['patient_name'] . '.';
} else {
    $pdo->prepare("UPDATE request_responses SET response_status = 'on_the_way' WHERE id = ?")
        ->execute([$responseId]);
    $label = 'Donor On The Way!';
    $body  = $user['full_name'] . ' is on the way for ' . $row['patient_name'] . '.';
}

createNotification($pdo, (int) $row['seeker_id'], 'seeker', $label, $body, BASE_URL . '/public/seeker/my_requests.php');

echo json_encode([
    'ok'     => true,
    'status' => $newStatus,
]);
