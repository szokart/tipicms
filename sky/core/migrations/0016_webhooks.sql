-- ============================================================================
-- TIPIcms migration: 0016_webhooks
-- Version: 2.7.4
-- Purpose: Webhooks / observers queue, retry i panelowy podglad dostaw.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `cms_webhooks` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `event` VARCHAR(120) NOT NULL DEFAULT '*',
    `url` VARCHAR(500) NOT NULL,
    `secret` VARCHAR(191) NULL DEFAULT NULL,
    `headers_json` TEXT NULL,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `timeout_seconds` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_webhooks_event_status` (`event`, `status`),
    KEY `idx_webhooks_updated` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_webhook_deliveries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `webhook_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `event` VARCHAR(120) NOT NULL,
    `payload_json` MEDIUMTEXT NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'queued',
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `next_attempt_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_http_code` SMALLINT UNSIGNED NULL DEFAULT NULL,
    `last_error` TEXT NULL,
    `response_body` MEDIUMTEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `sent_at` DATETIME NULL DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_webhook_deliveries_queue` (`status`, `next_attempt_at`),
    KEY `idx_webhook_deliveries_event` (`event`, `created_at`),
    KEY `idx_webhook_deliveries_webhook` (`webhook_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `typ` (`id`, `name`, `menu`, `ver`, `status`, `view`, `icon`, `submenu`, `in_amenu`, `typsite`)
SELECT next_id, 'webhooks', 'Webhooks', '2.7.4', '1', 1, 'fa-link', '', 980, 0
FROM (SELECT COALESCE(MAX(`id`), 0) + 1 AS next_id FROM `typ`) AS next_typ_id
WHERE NOT EXISTS (SELECT 1 FROM `typ` WHERE `name` = 'webhooks');
