-- ============================================================
-- Support Ticket System — Run this SQL in phpMyAdmin
-- on your InfiniteGrow database to create the tables
-- ============================================================

CREATE TABLE IF NOT EXISTS `support_tickets` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `ticket_no`   VARCHAR(20) NOT NULL UNIQUE,
    `subject`     VARCHAR(255) NOT NULL,
    `category`    VARCHAR(60) NOT NULL DEFAULT 'General',
    `priority`    ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    `status`      ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_id` (`user_id`),
    KEY `idx_status`  (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `support_replies` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ticket_id`   INT UNSIGNED NOT NULL,
    `sender_type` ENUM('user','admin') NOT NULL,
    `sender_id`   INT UNSIGNED NOT NULL,
    `message`     TEXT NOT NULL,
    `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ticket_id` (`ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
