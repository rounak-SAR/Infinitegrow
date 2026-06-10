-- ============================================================
-- InfiniteGrow Club — Full Database Schema
-- Created: 2026-06-01
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+05:30";

CREATE DATABASE IF NOT EXISTS `infinitegrow` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `infinitegrow`;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE `users` (
  `id`                INT(11) NOT NULL AUTO_INCREMENT,
  `username`          VARCHAR(50)  NOT NULL,
  `full_name`         VARCHAR(100) DEFAULT NULL,
  `email`             VARCHAR(100) NOT NULL,
  `mobile`            VARCHAR(15)  NOT NULL,
  `address`           TEXT         DEFAULT NULL,
  `profession`        VARCHAR(100) DEFAULT NULL,
  `password_hash`     VARCHAR(255) NOT NULL,
  `plain_password`    VARCHAR(30)  DEFAULT NULL COMMENT 'Shown once, cleared after first login',
  `referral_code`     VARCHAR(15)  NOT NULL     COMMENT 'Auto-generated unique code eg IG-AB12CD',
  `referred_by`       INT(11)      DEFAULT NULL COMMENT 'FK to users.id — who gave their referral code',
  `parent_id`         INT(11)      DEFAULT NULL COMMENT 'Binary tree parent',
  `position`          ENUM('left','right') DEFAULT NULL COMMENT 'Position under binary parent',
  `left_carry`        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `right_carry`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `wallet_balance`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_invested`    DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_commission`  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status`            ENUM('active','inactive') NOT NULL DEFAULT 'inactive',
  `first_login_done`  TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `referral_code` (`referral_code`),
  KEY `referred_by` (`referred_by`),
  KEY `parent_id` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: deposits
-- ============================================================
CREATE TABLE `deposits` (
  `id`             INT(11) NOT NULL AUTO_INCREMENT,
  `user_id`        INT(11) NOT NULL,
  `amount`         DECIMAL(12,2) NOT NULL,
  `screenshot`     VARCHAR(255)  DEFAULT NULL COMMENT 'Uploaded payment screenshot filename',
  `payment_ref`    VARCHAR(100)  DEFAULT NULL,
  `upi_ref`        VARCHAR(100)  DEFAULT NULL,
  `status`         ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note`     TEXT DEFAULT NULL,
  `approved_by`    INT(11) DEFAULT NULL,
  `approved_at`    TIMESTAMP NULL DEFAULT NULL,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `deposits_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: commissions
-- ============================================================
CREATE TABLE `commissions` (
  `id`              INT(11) NOT NULL AUTO_INCREMENT,
  `user_id`         INT(11) NOT NULL COMMENT 'Who earned the commission',
  `from_user_id`    INT(11) NOT NULL COMMENT 'Triggered by whom',
  `deposit_id`      INT(11) DEFAULT NULL,
  `type`            ENUM('referral','binary') NOT NULL,
  `amount`          DECIMAL(12,2) NOT NULL,
  `matched_amount`  DECIMAL(12,2) DEFAULT NULL COMMENT 'For binary type — the matched sum',
  `description`     TEXT DEFAULT NULL,
  `created_at`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `from_user_id` (`from_user_id`),
  KEY `deposit_id` (`deposit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: withdrawals
-- ============================================================
CREATE TABLE `withdrawals` (
  `id`            INT(11) NOT NULL AUTO_INCREMENT,
  `user_id`       INT(11) NOT NULL,
  `amount`        DECIMAL(12,2) NOT NULL,
  `bank_name`     VARCHAR(100) DEFAULT NULL,
  `account_no`    VARCHAR(30)  DEFAULT NULL,
  `ifsc_code`     VARCHAR(20)  DEFAULT NULL,
  `account_name`  VARCHAR(100) DEFAULT NULL,
  `upi_id`        VARCHAR(100) DEFAULT NULL,
  `status`        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note`    TEXT DEFAULT NULL,
  `processed_at`  TIMESTAMP NULL DEFAULT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `withdrawals_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: admins
-- ============================================================
CREATE TABLE `admins` (
  `id`            INT(11) NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name`     VARCHAR(100) DEFAULT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: settings
-- ============================================================
CREATE TABLE `settings` (
  `id`           INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key`  VARCHAR(50)  NOT NULL,
  `setting_value` TEXT        DEFAULT NULL,
  `updated_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default admin: admin / Admin@123
INSERT INTO `admins` (`username`, `password_hash`, `full_name`) VALUES
('admin', '$2y$12$KHGumbqloFtWgJzpW9v3j.xDgnro5XgKqZFpzGMArY1tFdKKpsMe2', 'Super Admin');

-- Default settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'InfiniteGrow Club'),
('site_tagline', 'Grow Your Wealth Together'),
('min_deposit', '500'),
('max_deposit', '5000'),
('min_withdrawal', '200'),
('referral_commission_pct', '8'),
('binary_commission_pct', '8'),
('upi_id', 'infinitegrow@paytm'),
('upi_qr_image', ''),
('smtp_host', ''),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_from', ''),
('smtp_from_name', 'InfiniteGrow Club'),
('smtp_enabled', '0');

COMMIT;
