<?php
/**
 * CSRF (Cross-Site Request Forgery) token generation and verification helpers.
 * Protects all HTML POST forms and JSON API mutations.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generates (or returns the existing) per-session CSRF token.
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Outputs a hidden <input> field containing the CSRF token for HTML forms.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verifies a submitted CSRF token against the session token using hash_equals().
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
