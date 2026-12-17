<?php
/**
 * Authentication and role/mode access guards for BloodLink pages.
 * Provides requireLogin(), requireDonor(), and requireAdmin().
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Ensures the user is logged in and not suspended or banned.
 * Refreshes core session flags (role, is_donor, status) from the database.
 */
function requireLogin(): array
{
    if (empty($_SESSION['user_id'])) {
        setFlash('warning', 'Please log in to continue.');
        redirect('/public/auth/login.php');
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare('SELECT id, full_name, phone, email, role, is_donor, status, city, area FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || in_array($user['status'], ['suspended', 'banned'], true)) {
        session_destroy();
        session_start();
        setFlash('danger', 'Your account is ' . ($user ? $user['status'] : 'unavailable') . '. Contact an administrator.');
        redirect('/public/auth/login.php');
    }

    // Keep session flags synchronized with the database
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['is_donor']  = (int) $user['is_donor'];

    if (empty($_SESSION['active_mode'])) {
        $_SESSION['active_mode'] = ($user['role'] === 'admin') ? 'admin' : 'seeker';
    }

    return $user;
}

/**
 * Ensures the logged-in user has completed the Donor Eligibility Checklist (is_donor = 1).
 * Redirects to seeker/become_donor.php if not yet registered as a donor.
 */
function requireDonor(): array
{
    $user = requireLogin();

    if ($user['role'] === 'admin') {
        redirect('/public/admin/dashboard.php');
    }

    if ((int) $user['is_donor'] !== 1) {
        setFlash('info', 'Complete the Donor Eligibility Checklist first to unlock Donor Mode.');
        redirect('/public/seeker/become_donor.php');
    }

    $_SESSION['active_mode'] = 'donor';
    return $user;
}

/**
 * Ensures the logged-in user has administrator privileges (role = 'admin').
 */
function requireAdmin(): array
{
    $user = requireLogin();

    if ($user['role'] !== 'admin') {
        setFlash('danger', 'Access denied. Administrator privileges required.');
        redirect('/public/seeker/dashboard.php');
    }

    $_SESSION['active_mode'] = 'admin';
    return $user;
}
