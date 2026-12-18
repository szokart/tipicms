-- ============================================================================
-- TIPIcms migration: 0019_seo_meta_fields
-- Version: 3.2.0
-- Purpose: Pola SEO per strona/wpis: noindex oraz wlasny obraz Open Graph.
-- ============================================================================

SET @add_root_seo_noindex_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`columns`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'root'
      AND `column_name` = 'seo_noindex'
  ) = 0,
  'ALTER TABLE `root` ADD COLUMN `seo_noindex` TINYINT(1) NOT NULL DEFAULT 0 AFTER `opis_meta`',
  'DO 1'
);
PREPARE add_root_seo_noindex_stmt FROM @add_root_seo_noindex_sql;
EXECUTE add_root_seo_noindex_stmt;
DEALLOCATE PREPARE add_root_seo_noindex_stmt;

SET @add_root_og_image_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`columns`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'root'
      AND `column_name` = 'og_image'
  ) = 0,
  'ALTER TABLE `root` ADD COLUMN `og_image` VARCHAR(512) NOT NULL DEFAULT \'\' AFTER `seo_noindex`',
  'DO 1'
);
PREPARE add_root_og_image_stmt FROM @add_root_og_image_sql;
EXECUTE add_root_og_image_stmt;
DEALLOCATE PREPARE add_root_og_image_stmt;

SET @add_posts_seo_noindex_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`columns`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'posts'
      AND `column_name` = 'seo_noindex'
  ) = 0,
  'ALTER TABLE `posts` ADD COLUMN `seo_noindex` TINYINT(1) NOT NULL DEFAULT 0 AFTER `opis_meta`',
  'DO 1'
);
PREPARE add_posts_seo_noindex_stmt FROM @add_posts_seo_noindex_sql;
EXECUTE add_posts_seo_noindex_stmt;
DEALLOCATE PREPARE add_posts_seo_noindex_stmt;

SET @add_posts_og_image_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`columns`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'posts'
      AND `column_name` = 'og_image'
  ) = 0,
  'ALTER TABLE `posts` ADD COLUMN `og_image` VARCHAR(512) NOT NULL DEFAULT \'\' AFTER `seo_noindex`',
  'DO 1'
);
PREPARE add_posts_og_image_stmt FROM @add_posts_og_image_sql;
EXECUTE add_posts_og_image_stmt;
DEALLOCATE PREPARE add_posts_og_image_stmt;
