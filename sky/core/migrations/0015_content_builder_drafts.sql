-- ============================================================================
-- TIPIcms migration: 0015_content_builder_drafts
-- Version: 2.7.2
-- Purpose: Szkice autosave edytora glownej tresci, oddzielone od publikacji.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `cms_content_drafts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `entity_type` VARCHAR(32) NOT NULL,
    `entity_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `base_version` INT UNSIGNED NOT NULL DEFAULT 0,
    `content_mode` VARCHAR(16) NOT NULL DEFAULT 'wysiwyg',
    `renderer_profile` VARCHAR(32) NOT NULL DEFAULT 'bootstrap_3',
    `schema_version` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `schema_json` MEDIUMTEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_content_draft_editor` (`entity_type`, `entity_id`, `user_id`),
    KEY `idx_content_draft_updated` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
