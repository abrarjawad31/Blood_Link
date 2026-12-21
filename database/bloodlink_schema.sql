-- ============================================================================
-- BloodLink Peer-to-Peer Blood Seeker & Donor Platform
-- Complete MySQL Schema & Realistic Sample Seed Data
-- Character Set: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `bloodlink`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `bloodlink`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `broadcasts`;
DROP TABLE IF EXISTS `drive_rsvps`;
DROP TABLE IF EXISTS `blood_drives`;
DROP TABLE IF EXISTS `abuse_reports`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `donations`;
DROP TABLE IF EXISTS `request_responses`;
DROP TABLE IF EXISTS `blood_requests`;
DROP TABLE IF EXISTS `donor_profiles`;
DROP TABLE IF EXISTS `otp_codes`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Core Users Table (supports unified Seeker/Donor accounts + Admin)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `is_donor` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('active', 'warned', 'suspended', 'banned') NOT NULL DEFAULT 'active',
  `city` VARCHAR(100) DEFAULT NULL,
  `area` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_phone` (`phone`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. OTP Codes Table (6-digit login/signup verification, 5-min expiry, max 3 attempts)
CREATE TABLE `otp_codes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `contact_target` VARCHAR(120) NOT NULL,
  `otp_code` VARCHAR(6) NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `is_used` TINYINT(1) NOT NULL DEFAULT 0,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_otp_user` (`user_id`),
  CONSTRAINT `fk_otp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Donor Profiles Table (medical eligibility, blood group, location, availability, cooldown)
CREATE TABLE `donor_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `blood_group` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
  `age` TINYINT UNSIGNED NOT NULL,
  `weight_kg` DECIMAL(5, 2) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `area` VARCHAR(100) NOT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `last_donation_date` DATE DEFAULT NULL,
  `total_donations` INT UNSIGNED NOT NULL DEFAULT 0,
  `eligibility_confirmed` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_donor_user` (`user_id`),
  KEY `idx_donor_group_avail` (`blood_group`, `is_available`),
  KEY `idx_donor_city` (`city`),
  CONSTRAINT `fk_donor_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Blood Requests Table (peer-to-peer SOS & Scheduled requests)
CREATE TABLE `blood_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seeker_id` INT UNSIGNED NOT NULL,
  `patient_name` VARCHAR(100) NOT NULL,
  `patient_illness` VARCHAR(150) NOT NULL,
  `blood_group` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
  `units_needed` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `urgency` ENUM('sos', 'scheduled') NOT NULL DEFAULT 'sos',
  `needed_date` DATE DEFAULT NULL,
  `city` VARCHAR(100) NOT NULL,
  `area` VARCHAR(100) NOT NULL,
  `location_details` VARCHAR(255) NOT NULL,
  `slip_path` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('open', 'matched', 'fulfilled', 'cancelled', 'closed') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_req_seeker` (`seeker_id`),
  KEY `idx_req_status_group` (`status`, `blood_group`),
  CONSTRAINT `fk_req_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Request Responses Table (tracks donor accept/decline and live arrival status)
CREATE TABLE `request_responses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_id` INT UNSIGNED NOT NULL,
  `donor_id` INT UNSIGNED NOT NULL,
  `response_status` ENUM('accepted', 'declined', 'on_the_way', 'arrived', 'completed', 'cancelled') NOT NULL,
  `responded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `arrived_at` DATETIME DEFAULT NULL,
  `completed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_request_donor` (`request_id`, `donor_id`),
  KEY `idx_resp_donor` (`donor_id`),
  CONSTRAINT `fk_resp_request` FOREIGN KEY (`request_id`) REFERENCES `blood_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_resp_donor` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Donations Table (verified completed donations for history & certificates)
CREATE TABLE `donations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_id` INT UNSIGNED DEFAULT NULL,
  `response_id` INT UNSIGNED DEFAULT NULL,
  `donor_id` INT UNSIGNED NOT NULL,
  `seeker_id` INT UNSIGNED DEFAULT NULL,
  `blood_group` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
  `units_donated` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `donation_date` DATE NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `certificate_code` VARCHAR(32) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cert_code` (`certificate_code`),
  KEY `idx_don_donor` (`donor_id`),
  CONSTRAINT `fk_don_request` FOREIGN KEY (`request_id`) REFERENCES `blood_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_don_response` FOREIGN KEY (`response_id`) REFERENCES `request_responses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_don_donor` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_don_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Chat Messages Table (peer-to-peer chat unlocked after donor accepts a request)
CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `response_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `message_text` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_response` (`response_id`),
  CONSTRAINT `fk_msg_response` FOREIGN KEY (`response_id`) REFERENCES `request_responses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Notifications Table (tagged with target_mode so clicks auto-switch Seeker <-> Donor)
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `target_mode` ENUM('seeker', 'donor') NOT NULL DEFAULT 'seeker',
  `title` VARCHAR(120) NOT NULL,
  `body` VARCHAR(255) NOT NULL,
  `link_url` VARCHAR(255) NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Abuse / Broker Reports Table (moderated by Admin)
CREATE TABLE `abuse_reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_id` INT UNSIGNED NOT NULL,
  `reported_user_id` INT UNSIGNED NOT NULL,
  `request_id` INT UNSIGNED DEFAULT NULL,
  `reason` ENUM('broker_suspected', 'demanding_money', 'no_show', 'harassment', 'fake_request', 'other') NOT NULL,
  `details` TEXT NOT NULL,
  `status` ENUM('pending', 'dismissed', 'warned', 'suspended', 'banned') NOT NULL DEFAULT 'pending',
  `admin_notes` TEXT DEFAULT NULL,
  `resolved_by` INT UNSIGNED DEFAULT NULL,
  `resolved_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_report_status` (`status`),
  CONSTRAINT `fk_rep_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rep_reported` FOREIGN KEY (`reported_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rep_request` FOREIGN KEY (`request_id`) REFERENCES `blood_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rep_admin` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Community Blood Drives Table
CREATE TABLE `blood_drives` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `organizer_name` VARCHAR(120) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `area` VARCHAR(100) NOT NULL,
  `venue_address` VARCHAR(255) NOT NULL,
  `drive_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('upcoming', 'closed') NOT NULL DEFAULT 'upcoming',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_drive_status_date` (`status`, `drive_date`),
  CONSTRAINT `fk_drive_admin` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Blood Drive RSVPs Table
CREATE TABLE `drive_rsvps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `drive_id` INT UNSIGNED NOT NULL,
  `donor_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_drive_donor` (`drive_id`, `donor_id`),
  CONSTRAINT `fk_rsvp_drive` FOREIGN KEY (`drive_id`) REFERENCES `blood_drives` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rsvp_donor` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Regional Shortage Broadcasts Table
CREATE TABLE `broadcasts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `target_city` VARCHAR(100) NOT NULL,
  `target_blood_group` VARCHAR(10) NOT NULL,
  `title` VARCHAR(120) NOT NULL,
  `message` TEXT NOT NULL,
  `recipients_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_bcast_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Universal Contact Messages Table
CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `subject` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('unread', 'replied', 'resolved') NOT NULL DEFAULT 'unread',
  `admin_reply` TEXT DEFAULT NULL,
  `replied_by` INT UNSIGNED DEFAULT NULL,
  `replied_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA (Realistic Demo Accounts & Sample Records)
-- ============================================================================

INSERT INTO `users` (`id`, `full_name`, `phone`, `email`, `role`, `is_donor`, `status`, `city`, `area`) VALUES
(1, 'Admin Moderator', '01700000001', 'admin@bloodlink.local', 'admin', 0, 'active', 'Dhaka', 'Dhanmondi'),
(2, 'Ayesha Rahman', '01711000002', 'ayesha@bloodlink.local', 'user', 1, 'active', 'Dhaka', 'Dhanmondi'),
(3, 'Tanvir Hasan', '01711000003', 'tanvir@bloodlink.local', 'user', 1, 'active', 'Dhaka', 'Mirpur'),
(4, 'Nusrat Jahan', '01711000004', 'nusrat@bloodlink.local', 'user', 1, 'active', 'Dhaka', 'Banani'),
(5, 'Rafiqul Islam', '01711000005', 'rafiq@bloodlink.local', 'user', 0, 'active', 'Dhaka', 'Uttara'),
(6, 'Farhana Akter', '01711000006', 'farhana@bloodlink.local', 'user', 1, 'active', 'Dhaka', 'Mohammadpur'),
(7, 'Kamrul Hasan', '01711000007', 'kamrul@bloodlink.local', 'user', 1, 'warned', 'Chattogram', 'GEC Circle');

INSERT INTO `donor_profiles` (`user_id`, `blood_group`, `age`, `weight_kg`, `city`, `area`, `is_available`, `last_donation_date`, `total_donations`, `eligibility_confirmed`) VALUES
(2, 'O-', 26, 58.50, 'Dhaka', 'Dhanmondi', 1, DATE_SUB(CURDATE(), INTERVAL 130 DAY), 3, 1),
(3, 'A+', 29, 71.00, 'Dhaka', 'Mirpur', 1, DATE_SUB(CURDATE(), INTERVAL 105 DAY), 2, 1),
(4, 'B+', 24, 55.00, 'Dhaka', 'Banani', 0, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 1, 1),
(6, 'O+', 31, 62.00, 'Dhaka', 'Mohammadpur', 1, NULL, 0, 1),
(7, 'AB+', 34, 75.00, 'Chattogram', 'GEC Circle', 1, DATE_SUB(CURDATE(), INTERVAL 180 DAY), 4, 1);

INSERT INTO `blood_requests` (`id`, `seeker_id`, `patient_name`, `patient_illness`, `blood_group`, `units_needed`, `urgency`, `needed_date`, `city`, `area`, `location_details`, `notes`, `status`) VALUES
(1, 5, 'Sadia Islam', 'Emergency Appendectomy Surgery', 'A+', 1, 'sos', CURDATE(), 'Dhaka', 'Dhanmondi', 'Near Green Road Gate 2, Dhanmondi', 'Urgent surgery requirement today afternoon.', 'matched'),
(2, 5, 'Tariqul Islam', 'Road Accident Trauma', 'O-', 2, 'sos', CURDATE(), 'Dhaka', 'Uttara', 'Sector 7 Main Road, Uttara', 'Emergency trauma case, need O- donor immediately.', 'open'),
(3, 4, 'Mahmudul Karim', 'Thalassemia Transfusion', 'B+', 1, 'scheduled', DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'Dhaka', 'Banani', 'Road 11, Block F, Banani', 'Scheduled thalassemia transfusion.', 'open');

INSERT INTO `request_responses` (`id`, `request_id`, `donor_id`, `response_status`, `responded_at`) VALUES
(1, 1, 3, 'on_the_way', NOW());

INSERT INTO `messages` (`response_id`, `sender_id`, `message_text`) VALUES
(1, 3, 'Hello Rafiqul, I am A+ and on my way to Dhanmondi. Should reach in 25 minutes.'),
(1, 5, 'Thank you so much Tanvir! Please call me when you reach Green Road Gate 2.');

INSERT INTO `donations` (`request_id`, `response_id`, `donor_id`, `seeker_id`, `blood_group`, `units_donated`, `donation_date`, `city`, `certificate_code`) VALUES
(NULL, NULL, 2, 5, 'O-', 1, DATE_SUB(CURDATE(), INTERVAL 130 DAY), 'Dhaka', 'BL-CERT-2026-0001'),
(NULL, NULL, 3, 4, 'A+', 1, DATE_SUB(CURDATE(), INTERVAL 105 DAY), 'Dhaka', 'BL-CERT-2026-0002'),
(NULL, NULL, 4, 5, 'B+', 1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 'Dhaka', 'BL-CERT-2026-0003');

INSERT INTO `notifications` (`user_id`, `target_mode`, `title`, `body`, `link_url`, `is_read`) VALUES
(5, 'seeker', 'Donor On The Way!', 'Tanvir Hasan accepted your A+ request for Sadia Islam and is on the way.', '/bloodlink/public/seeker/my_requests.php', 0),
(2, 'donor', 'Urgent O- SOS Nearby', 'A seeker in Uttara, Dhaka needs O- blood urgently.', '/bloodlink/public/donor/alerts.php', 0),
(3, 'donor', 'Active Donation Reminder', 'You have an active donation for Sadia Islam in Dhanmondi.', '/bloodlink/public/donor/active_donation.php', 0);

INSERT INTO `blood_drives` (`id`, `title`, `organizer_name`, `city`, `area`, `venue_address`, `drive_date`, `start_time`, `end_time`, `description`, `status`, `created_by`) VALUES
(1, 'Dhanmondi Community Winter Blood Drive', 'BloodLink Volunteers Dhaka', 'Dhaka', 'Dhanmondi', 'Rabindra Sarobar Open Plaza, Dhanmondi', DATE_ADD(CURDATE(), INTERVAL 7 DAY), '09:00:00', '15:00:00', 'Annual peer-organized voluntary blood donation camp. Refreshments and donor certificates provided.', 'upcoming', 1),
(2, 'Mirpur Youth Solidarity Camp', 'Mirpur Youth Network', 'Dhaka', 'Mirpur', 'Mirpur 10 Community Center Hall', DATE_ADD(CURDATE(), INTERVAL 14 DAY), '10:00:00', '16:00:00', 'Open to all eligible donors aged 18+ weighing 50kg or more.', 'upcoming', 1);

INSERT INTO `drive_rsvps` (`drive_id`, `donor_id`) VALUES
(1, 2),
(1, 3);

INSERT INTO `abuse_reports` (`reporter_id`, `reported_user_id`, `request_id`, `reason`, `details`, `status`) VALUES
(5, 7, 2, 'demanding_money', 'User asked for a transport fee before agreeing to share blood group confirmation.', 'pending');
