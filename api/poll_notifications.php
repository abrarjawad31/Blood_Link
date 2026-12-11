<?php
/**
 * JSON API: Poll Unread Notifications & Mark Read.
 * Polled every 8 seconds by assets/js/app.js. Each notification includes target_mode
 * ('seeker' or 'donor') so clicking it auto-switches the user's mode.
 */

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/csrf.php';

header('Content-Type: application/json; charset=utf-8');

$user = requireLogin();
$pdo  = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    if (!verifyCsrfToken($input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }

    if (!empty($input['mark_all'])) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);
    } elseif (!empty($input['notification_id'])) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')
            ->execute([(int) $input['notification_id'], $user['id']]);
    }

    echo json_encode(['ok' => true]);
    exit;
}

// GET: return unread count + latest 10 notifications
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$countStmt->execute([$user['id']]);
$unreadCount = (int) $countStmt->fetchColumn();

$listStmt = $pdo->prepare(
    'SELECT id, target_mode, title, body, link_url, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY is_read ASC, id DESC
     LIMIT 10'
);
$listStmt->execute([$user['id']]);
$items = $listStmt->fetchAll();

echo json_encode([
    'ok'            => true,
    'unread_count'  => $unreadCount,
    'notifications' => $items,
]);
