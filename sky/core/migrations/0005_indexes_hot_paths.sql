-- ============================================================================
-- TIPIcms migration: 0005_indexes_hot_paths
-- Version: 2.4.3
-- Purpose: Dodaje indeksy hot-path dla menu, blokow, galerii, postow i rejestrow.
-- ============================================================================

ALTER TABLE `root`
  ADD INDEX `idx_root_rodzic_sort` (`rodzic`, `sort`),
  ADD INDEX `idx_root_typ` (`typ`),
  ADD INDEX `idx_root_in_menu` (`in_menu`);

ALTER TABLE `menu`
  ADD INDEX `idx_menu_rodzic_sort` (`rodzic`, `sort`),
  ADD INDEX `idx_menu_status` (`status`);

ALTER TABLE `gallery`
  ADD INDEX `idx_gallery_status_sort` (`status`, `sort`),
  ADD INDEX `idx_gallery_in_menu` (`in_menu`);

ALTER TABLE `blocks`
  ADD INDEX `idx_blocks_strona_sort` (`strona`, `sort`),
  ADD INDEX `idx_blocks_dest_status` (`dest`, `status`);

ALTER TABLE `bannery`
  ADD INDEX `idx_bannery_status_sort` (`status`, `sort`);

ALTER TABLE `posts`
  ADD INDEX `idx_posts_czasp` (`czasp`),
  ADD INDEX `idx_posts_pin_czasp` (`pin`, `czasp`);

ALTER TABLE `posts_dzialy`
  ADD INDEX `idx_posts_dzialy_rodzic_sort` (`rodzic`, `sort`),
  ADD INDEX `idx_posts_dzialy_status` (`status`);

ALTER TABLE `tipi_modules`
  ADD INDEX `idx_tipi_modules_status` (`status`);

ALTER TABLE `router`
  ADD INDEX `idx_router_module` (`module`);