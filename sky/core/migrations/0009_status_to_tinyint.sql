-- ============================================================================
-- TIPIcms migration: 0009_status_to_tinyint
-- Version: 2.4.3
-- Purpose: Opcjonalne kolumny status_int dla legacy set('0','1').
-- Uwaga: migracja wykonywana tylko z flaga --migrate-status.
-- ============================================================================

ALTER TABLE `bannery`
  ADD COLUMN `status_int` TINYINT(1) GENERATED ALWAYS AS (CASE WHEN `status` = '1' THEN 1 ELSE 0 END) STORED,
  ADD INDEX `idx_bannery_status_int` (`status_int`);

ALTER TABLE `blocks`
  ADD COLUMN `status_int` TINYINT(1) GENERATED ALWAYS AS (CASE WHEN `status` = '1' THEN 1 ELSE 0 END) STORED,
  ADD INDEX `idx_blocks_status_int` (`status_int`);

ALTER TABLE `gallery`
  ADD COLUMN `status_int` TINYINT(1) GENERATED ALWAYS AS (CASE WHEN `status` = '1' THEN 1 ELSE 0 END) STORED,
  ADD INDEX `idx_gallery_status_int` (`status_int`);

ALTER TABLE `menu`
  ADD COLUMN `status_int` TINYINT(1) GENERATED ALWAYS AS (CASE WHEN `status` = '1' THEN 1 ELSE 0 END) STORED,
  ADD INDEX `idx_menu_status_int` (`status_int`);

ALTER TABLE `posts`
  ADD COLUMN `status_int` TINYINT(1) GENERATED ALWAYS AS (CASE WHEN `status` = '1' THEN 1 ELSE 0 END) STORED,
  ADD INDEX `idx_posts_status_int` (`status_int`);

ALTER TABLE `posts_comments`
  ADD COLUMN `status_int` TINYINT(1) GENERATED ALWAYS AS (CASE WHEN `status` = '1' THEN 1 ELSE 0 END) STORED,
  ADD INDEX `idx_posts_comments_status_int` (`status_int`);

ALTER TABLE `posts_dzialy`
  ADD COLUMN `status_int` TINYINT(1) GENERATED ALWAYS AS (CASE WHEN `status` = '1' THEN 1 ELSE 0 END) STORED,
  ADD INDEX `idx_posts_dzialy_status_int` (`status_int`);