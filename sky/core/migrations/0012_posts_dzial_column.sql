-- ============================================================================
-- TIPIcms migration: 0012_posts_dzial_column
-- Version: 2.5.0
-- Purpose: Dodaje brakujaca kolumne posts.dzial dla dodatkowych dzialow posta.
-- ============================================================================

ALTER TABLE `posts`
  ADD COLUMN `dzial` VARCHAR(512) NOT NULL DEFAULT '' AFTER `gdzial`;
