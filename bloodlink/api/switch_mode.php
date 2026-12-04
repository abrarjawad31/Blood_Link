<?php
/**
 * JSON API: Switch Active Mode ('seeker' <-> 'donor').
 * Used by the top navbar mode switcher and notification auto-mode-switch on click.
 */

require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../includes/csrf.php';

header('Content-Type: application/json; charset=utf-8');

$user = requireLogin();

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

$targetMode = $input['mode'] ?? 'seeker';
if ($targetMode === 'donor') {
    if ((int) $user['is_donor'] !== 1) {
        echo json_encode([
            'ok'       => false,
            'redirect' => BASE_URL . '/public/seeker/become_donor.php',
            'error'    => 'Complete donor eligibility checklist first.',
        ]);
        exit;
    }
    $_SESSION['active_mode'] = 'donor';
    $redirectUrl = BASE_URL . '/public/donor/dashboard.php';
} elseif ($targetMode === 'admin' && $user['role'] === 'admin') {
    $_SESSION['active_mode'] = 'admin';
    $redirectUrl = BASE_URL . '/public/admin/dashboard.php';
} else {
    $_SESSION['active_mode'] = 'seeker';
    $redirectUrl = BASE_URL . '/public/seeker/dashboard.php';
}

echo json_encode([
    'ok'          => true,
    'active_mode' => $_SESSION['active_mode'],
    'redirect'    => $redirectUrl,
]);
