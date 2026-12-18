-- ============================================================================
-- TIPIcms migration: 0001_create_migrations_table
-- Version: 2.2.0
-- Purpose: Inicjalizacja rejestru migracji schematu bazy danych.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `cms_migrations` (
  `migration` VARCHAR(191) NOT NULL,
  `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tipicms_version` VARCHAR(20) NULL,
  PRIMARY KEY (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Self-register
INSERT INTO `cms_migrations` (`migration`, `applied_at`, `tipicms_version`)
VALUES ('0001_create_migrations_table', NOW(), '2.2.0')
ON DUPLICATE KEY UPDATE `applied_at` = `applied_at`;
