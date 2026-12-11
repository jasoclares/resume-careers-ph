-- Complete MySQL Schema for Kabaro Ready Backend
-- Import this file into phpMyAdmin

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Analytics Events Table
CREATE TABLE IF NOT EXISTS `analytics_events` (
  `event_id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `event_type` VARCHAR(50) NOT NULL,
  `rank_class` VARCHAR(100) DEFAULT NULL,
  `country_bucket` VARCHAR(100) DEFAULT NULL,
  `exp_bucket` VARCHAR(50) DEFAULT NULL,
  `vessel_type` VARCHAR(100) DEFAULT NULL,
  `cert_class` VARCHAR(50) DEFAULT NULL,
  `education_level` VARCHAR(50) DEFAULT NULL,
  `grad_year_bucket` VARCHAR(50) DEFAULT NULL,
  `event_at` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_ae_type` (`event_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Partner Keys Table
CREATE TABLE IF NOT EXISTS `partner_keys` (
  `partner_id` VARCHAR(36) NOT NULL PRIMARY KEY,
  `api_key_hash` CHAR(64) NOT NULL UNIQUE,
  `partner_name` VARCHAR(255) NOT NULL,
  `quota_per_quarter` INT NOT NULL DEFAULT 100,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Partner Quota Usage Table
CREATE TABLE IF NOT EXISTS `partner_quota_usage` (
  `partner_id` VARCHAR(36) NOT NULL,
  `quarter_key` VARCHAR(7) NOT NULL,
  `query_count` INT NOT NULL DEFAULT 0,
  `last_query_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`partner_id`, `quarter_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Verified Badges Table
CREATE TABLE IF NOT EXISTS `verified_badges` (
  `badge_id` VARCHAR(36) NOT NULL PRIMARY KEY,
  `recovery_code_hash` CHAR(64) DEFAULT NULL UNIQUE,
  `issued_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `meta` TEXT NOT NULL,
  INDEX `idx_vb_status` (`status`),
  INDEX `idx_vb_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Verification Requests Table
CREATE TABLE IF NOT EXISTS `verification_requests` (
  `request_id` VARCHAR(36) NOT NULL PRIMARY KEY,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `expires_at` TIMESTAMP NOT NULL,
  `audit_only` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `agency_id` VARCHAR(36) DEFAULT NULL,
  `claim_code_hash` CHAR(64) DEFAULT NULL,
  `decided_at` TIMESTAMP NULL DEFAULT NULL,
  `decided_by` VARCHAR(36) DEFAULT NULL,
  `decision` VARCHAR(20) DEFAULT NULL,
  `appeal_of_request_id` VARCHAR(36) DEFAULT NULL,
  `recovery_code_enc` TEXT DEFAULT NULL,
  UNIQUE KEY `uq_vr_claim` (`claim_code_hash`),
  INDEX `idx_vr_status` (`status`),
  INDEX `idx_vr_expires` (`expires_at`),
  INDEX `idx_vr_agency` (`agency_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Agencies Table
CREATE TABLE IF NOT EXISTS `agencies` (
  `agency_id` VARCHAR(36) NOT NULL PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Reviewer Accounts Table
CREATE TABLE IF NOT EXISTS `reviewer_accounts` (
  `reviewer_id` VARCHAR(36) NOT NULL PRIMARY KEY,
  `agency_id` VARCHAR(36) NOT NULL,
  `username` VARCHAR(64) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `totp_secret` TEXT DEFAULT NULL,
  `role` VARCHAR(20) NOT NULL DEFAULT 'reviewer',
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending_setup',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_login_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Verification Documents Index
CREATE TABLE IF NOT EXISTS `verification_documents` (
  `doc_id` VARCHAR(36) NOT NULL PRIMARY KEY,
  `request_id` VARCHAR(36) NOT NULL,
  `mime` VARCHAR(50) NOT NULL,
  `size_bytes` INT NOT NULL,
  `sha256` CHAR(64) NOT NULL,
  `scan_status` VARCHAR(20) NOT NULL DEFAULT 'skipped',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Document Access Log Table
CREATE TABLE IF NOT EXISTS `document_access_log` (
  `log_id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `reviewer_id` VARCHAR(36) NOT NULL,
  `request_id` VARCHAR(36) NOT NULL,
  `doc_id` VARCHAR(36) DEFAULT NULL,
  `action` VARCHAR(20) NOT NULL,
  `reviewer_ip` VARCHAR(45) NOT NULL DEFAULT '',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
