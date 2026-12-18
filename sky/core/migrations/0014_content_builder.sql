-- ============================================================================
-- TIPIcms migration: 0014_content_builder
-- Version: 2.7.2
-- Purpose: Wersjonowane layouty glownej tresci stron i postow.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `cms_content_layouts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `entity_type` VARCHAR(32) NOT NULL,
    `entity_id` INT UNSIGNED NOT NULL,
    `content_mode` VARCHAR(16) NOT NULL DEFAULT 'wysiwyg',
    `renderer_profile` VARCHAR(32) NOT NULL DEFAULT 'bootstrap_3',
    `schema_version` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `schema_json` MEDIUMTEXT NULL,
    `version` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_by` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_content_layout_entity` (`entity_type`, `entity_id`),
    KEY `idx_content_layout_mode` (`content_mode`),
    KEY `idx_content_layout_updated` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_content_revisions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `layout_id` BIGINT UNSIGNED NOT NULL,
    `version` INT UNSIGNED NOT NULL,
    `content_mode` VARCHAR(16) NOT NULL,
    `renderer_profile` VARCHAR(32) NOT NULL,
    `schema_version` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `schema_json` MEDIUMTEXT NULL,
    `legacy_html` MEDIUMTEXT NULL,
    `created_by` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_content_revision_version` (`layout_id`, `version`),
    KEY `idx_content_revision_created` (`layout_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
