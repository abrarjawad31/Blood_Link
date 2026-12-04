<?php
/**
 * Shared procedural helper functions for BloodLink.
 * Includes XSS escaping, flash messages, Haversine distance, 90-day cooldown,
 * phone masking, OTP generation (with DEV_MODE logging), and notifications.
 */

require_once __DIR__ . '/../config/constants.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Safely escapes output for HTML to prevent XSS attacks.
 */
function escape(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Stores a one-time flash message in the session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the current flash message, if any.
 */
function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Redirects to a path relative to BASE_URL (or an absolute URL) and exits.
 */
function redirect(string $path): void
{
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . BASE_URL . $path);
    }
    exit;
}

/**
 * Calculates great-circle distance in kilometers using the Haversine formula.
 * Returns null if any coordinate is missing.
 */
function calculateHaversineKm(?float $lat1, ?float $lon1, ?float $lat2, ?float $lon2): ?float
{
    if ($lat1 === null || $lon1 === null || $lat2 === null || $lon2 === null) {
        return null;
    }

    $earthRadiusKm = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2)
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
       * sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earthRadiusKm * $c, 1);
}

/**
 * Returns a human-readable tier label based on TIER1_KM (5km) and TIER2_KM (15km).
 */
function getDistanceTierLabel(?float $km): string
{
    if ($km === null) {
        return 'City Match';
    }
    if ($km <= TIER1_KM) {
        return 'Tier 1 (<= ' . TIER1_KM . ' km)';
    }
    if ($km <= TIER2_KM) {
        return 'Tier 2 (<= ' . TIER2_KM . ' km)';
    }
    return 'Extended (' . $km . ' km)';
}

/**
 * Computes 90-day donation cooldown status from a donor's last_donation_date.
 * Returns ['in_cooldown' => bool, 'days_remaining' => int, 'next_eligible_date' => ?string].
 */
function getCooldownStatus(?string $lastDonationDate): array
{
    if (empty($lastDonationDate)) {
        return [
            'in_cooldown'        => false,
            'days_remaining'     => 0,
            'next_eligible_date' => null,
        ];
    }

    $lastDate = new DateTime($lastDonationDate);
    $eligibleDate = (clone $lastDate)->modify('+' . COOLDOWN_DAYS . ' days');
    $today = new DateTime('today');

    if ($eligibleDate > $today) {
        $diff = $today->diff($eligibleDate);
        return [
            'in_cooldown'        => true,
            'days_remaining'     => (int) $diff->days,
            'next_eligible_date' => $eligibleDate->format('Y-m-d'),
        ];
    }

    return [
        'in_cooldown'        => false,
        'days_remaining'     => 0,
        'next_eligible_date' => $eligibleDate->format('Y-m-d'),
    ];
}

/**
 * Masks a phone number for privacy before a request is accepted (e.g. 01711****02).
 */
function maskPhone(string $phone): string
{
    $len = strlen($phone);
    if ($len <= 5) {
        return str_repeat('*', $len);
    }
    return substr($phone, 0, 5) . str_repeat('*', max(2, $len - 7)) . substr($phone, -2);
}

/**
 * Generates a 6-digit OTP, stores it in otp_codes with a 5-minute expiry,
 * and in DEV_MODE saves a developer notice in session + appends to uploads/otp_dev.log.
 */
function generateAndStoreOtp(PDO $pdo, int $userId, string $contactTarget): string
{
    // Invalidate any previous unused OTPs for this user
    $invalidateStmt = $pdo->prepare('UPDATE otp_codes SET is_used = 1 WHERE user_id = ? AND is_used = 0');
    $invalidateStmt->execute([$userId]);

    $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = (new DateTime('+' . OTP_EXPIRY_MINUTES . ' minutes'))->format('Y-m-d H:i:s');

    $insertStmt = $pdo->prepare(
        'INSERT INTO otp_codes (user_id, contact_target, otp_code, attempts, is_used, expires_at)
         VALUES (?, ?, ?, 0, 0, ?)'
    );
    $insertStmt->execute([$userId, $contactTarget, $otpCode, $expiresAt]);

    if (DEV_MODE) {
        $_SESSION['dev_otp_notice'] = [
            'code'   => $otpCode,
            'target' => $contactTarget,
            'expiry' => OTP_EXPIRY_MINUTES,
        ];

        $logDir = dirname(DEV_OTP_LOG_FILE);
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logLine = sprintf("[%s] User #%d (%s) => OTP: %s (expires %s)\n", date('Y-m-d H:i:s'), $userId, $contactTarget, $otpCode, $expiresAt);
        @file_put_contents(DEV_OTP_LOG_FILE, $logLine, FILE_APPEND | LOCK_EX);
    }

    return $otpCode;
}

/**
 * Inserts an in-app notification tagged with target_mode ('seeker' or 'donor').
 * Clicking the notification in the navbar automatically switches to that mode.
 */
function createNotification(PDO $pdo, int $userId, string $targetMode, string $title, string $body, string $linkUrl): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, target_mode, title, body, link_url)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $targetMode, $title, $body, $linkUrl]);
}
