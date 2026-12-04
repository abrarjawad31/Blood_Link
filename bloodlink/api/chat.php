<?php
/**
 * JSON API: Peer-to-Peer Chat for an Accepted Blood Request Response.
 * Supports GET (fetch messages) and POST (send message).
 * Strictly verifies that the current user is either the donor or the seeker for that response.
 */

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/csrf.php';

header('Content-Type: application/json; charset=utf-8');

$user = requireLogin();
$pdo  = getDBConnection();

$responseId = (int) ($_GET['response_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $responseId = (int) ($input['response_id'] ?? $responseId);
}

if ($responseId <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Missing response_id.']);
    exit;
}

// Verify current user is a participant (donor or seeker) of this accepted response
$permStmt = $pdo->prepare(
    "SELECT rr.id, rr.donor_id, br.seeker_id
     FROM request_responses rr
     INNER JOIN blood_requests br ON br.id = rr.request_id
     WHERE rr.id = ? AND rr.response_status IN ('accepted', 'on_the_way', 'arrived', 'completed')"
);
$permStmt->execute([$responseId]);
$resp = $permStmt->fetch();

if (!$resp || ((int) $resp['donor_id'] !== (int) $user['id'] && (int) $resp['seeker_id'] !== (int) $user['id'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized chat access.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }

    $text = trim($input['message_text'] ?? '');
    if ($text === '') {
        echo json_encode(['ok' => false, 'error' => 'Message cannot be empty.']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO messages (response_id, sender_id, message_text) VALUES (?, ?, ?)');
    $stmt->execute([$responseId, $user['id'], $text]);

    echo json_encode(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
    exit;
}

// GET: fetch messages ordered oldest-first
$msgStmt = $pdo->prepare(
    'SELECT m.id, m.sender_id, m.message_text, m.created_at, u.full_name AS sender_name
     FROM messages m
     INNER JOIN users u ON u.id = m.sender_id
     WHERE m.response_id = ?
     ORDER BY m.id ASC'
);
$msgStmt->execute([$responseId]);

echo json_encode([
    'ok'       => true,
    'messages' => $msgStmt->fetchAll(),
]);
