-- ============================================================================
-- TIPIcms migration: 0013_read_models
-- Version: 2.6.2
-- Purpose: Materializowane read-modele dla najczestszych odczytow frontu.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `cms_read_model_state` (
    `model` VARCHAR(64) NOT NULL,
    `dirty` TINYINT(1) NOT NULL DEFAULT 1,
    `source_checksum` CHAR(40) NULL DEFAULT NULL,
    `rebuilt_at` DATETIME NULL DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`model`),
    KEY `idx_read_model_dirty` (`dirty`),
    KEY `idx_read_model_rebuilt` (`rebuilt_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_read_menu` (
    `id` INT UNSIGNED NOT NULL,
    `parent_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `url` VARCHAR(255) NOT NULL DEFAULT '',
    `typ` INT UNSIGNED NOT NULL DEFAULT 0,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `surl` VARCHAR(512) NOT NULL DEFAULT '',
    `in_menu` VARCHAR(8) NOT NULL DEFAULT '',
    `sort_order` INT NOT NULL DEFAULT 0,
    `payload` MEDIUMTEXT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_read_menu_parent_sort` (`parent_id`, `sort_order`, `id`),
    KEY `idx_read_menu_in_menu` (`in_menu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_read_posts_listing` (
    `post_id` INT UNSIGNED NOT NULL,
    `url` VARCHAR(255) NOT NULL DEFAULT '',
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `foto` VARCHAR(255) NOT NULL DEFAULT '',
    `gdzial` INT UNSIGNED NOT NULL DEFAULT 0,
    `dzial_ids` VARCHAR(1024) NOT NULL DEFAULT '',
    `published_at` DATETIME NULL DEFAULT NULL,
    `payload` MEDIUMTEXT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`post_id`),
    KEY `idx_read_posts_published` (`published_at`, `post_id`),
    KEY `idx_read_posts_gdzial` (`gdzial`, `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_read_gallery_listing` (
    `gallery_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `status` VARCHAR(8) NOT NULL DEFAULT '',
    `in_menu` VARCHAR(8) NOT NULL DEFAULT '',
    `sort_order` INT NOT NULL DEFAULT 0,
    `payload` MEDIUMTEXT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`gallery_id`),
    KEY `idx_read_gallery_menu` (`status`, `in_menu`, `sort_order`, `gallery_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cms_read_sitemap` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `source` VARCHAR(32) NOT NULL,
    `source_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `loc_path` VARCHAR(512) NOT NULL DEFAULT '',
    `priority` DECIMAL(3,2) NOT NULL DEFAULT 0.80,
    `image_path` VARCHAR(512) NULL DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_read_sitemap_source` (`source`, `source_id`),
    KEY `idx_read_sitemap_source_sort` (`source`, `sort_order`, `id`),
    KEY `idx_read_sitemap_loc` (`loc_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cms_read_model_state` (`model`, `dirty`, `updated_at`)
VALUES
    ('menu', 1, NOW()),
    ('posts', 1, NOW()),
    ('gallery', 1, NOW()),
    ('sitemap', 1, NOW())
ON DUPLICATE KEY UPDATE
    `dirty` = 1,
    `updated_at` = NOW();
