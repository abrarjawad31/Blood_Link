<?php
/**
 * Application-wide constants and configuration settings for BloodLink.
 * Controls base URL, local developer OTP mode, donation cooldown, and distance tiers.
 */

// Base URL path when hosted under C:\xampp\htdocs\bloodlink
define('BASE_URL', '/bloodlink');

// Enable DEV_MODE for local XAMPP testing without a paid SMS gateway.
// When true, 6-digit OTPs are shown on-screen and logged to uploads/otp_dev.log.
define('DEV_MODE', true);

// Medical safety rule: minimum days required between whole-blood donations
define('COOLDOWN_DAYS', 90);

// Geographic matching radius tiers (in kilometers) for Haversine distance sorting
define('TIER1_KM', 5);
define('TIER2_KM', 15);

// OTP security rules: 5-minute expiry and maximum 3 wrong attempts
define('OTP_EXPIRY_MINUTES', 5);
define('OTP_MAX_ATTEMPTS', 3);

// File upload limits for optional hospital/requisition slip (2 MB)
define('MAX_SLIP_SIZE_BYTES', 2 * 1024 * 1024);

// Local log file path for DEV_MODE OTP output
define('DEV_OTP_LOG_FILE', dirname(__DIR__) . '/uploads/otp_dev.log');
