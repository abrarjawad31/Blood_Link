<?php
/**
 * JSON API: Toggle Donor Availability (Available <-> Unavailable).
 * Enforces the 90-day medical cooldown before allowing a donor to become available.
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

$pdo = getDBConnection();
$stmt = $pdo->prepare('SELECT is_available, last_donation_date FROM donor_profiles WHERE user_id = ? LIMIT 1');
$stmt->execute([$user['id']]);
$profile = $stmt->fetch();

if (!$profile) {
    echo json_encode(['ok' => false, 'error' => 'Donor profile not found.']);
    exit;
}

$newState = ((int) $profile['is_available'] === 1) ? 0 : 1;

// Enforce 90-day cooldown if trying to turn availability ON
if ($newState === 1) {
    $cooldown = getCooldownStatus($profile['last_donation_date']);
    if ($cooldown['in_cooldown']) {
        echo json_encode([
            'ok'    => false,
            'error' => '90-day cooldown active (' . $cooldown['days_remaining'] . ' days remaining).',
        ]);
        exit;
    }
}

$pdo->prepare('UPDATE donor_profiles SET is_available = ? WHERE user_id = ?')->execute([$newState, $user['id']]);

echo json_encode([
    'ok'           => true,
    'is_available' => $newState,
]);
