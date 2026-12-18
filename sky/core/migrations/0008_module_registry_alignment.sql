-- ============================================================================
-- TIPIcms migration: 0008_module_registry_alignment
-- Version: 2.4.3
-- Purpose: Dodaje mostek tipi_modules -> typ pod przyszly Module SDK.
-- ============================================================================

ALTER TABLE `tipi_modules`
  ADD COLUMN `typ_id` int(11) DEFAULT NULL,
  ADD COLUMN `manifest_path` varchar(255) DEFAULT NULL,
  ADD COLUMN `panel_menu` text DEFAULT NULL,
  ADD COLUMN `icon` varchar(64) DEFAULT NULL,
  ADD COLUMN `sort` int(11) NOT NULL DEFAULT 0,
  ADD INDEX `idx_tipi_modules_typ_id` (`typ_id`);

SET @tipi_modules_align_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`tables`
    WHERE `table_schema` = DATABASE()
      AND `table_name` IN ('tipi_modules', 'typ')
  ) = 2,
  'UPDATE `tipi_modules` tm INNER JOIN `typ` t ON t.`name` = tm.`name` SET tm.`typ_id` = COALESCE(tm.`typ_id`, t.`id`), tm.`panel_menu` = COALESCE(NULLIF(tm.`panel_menu`, ''''), t.`submenu`), tm.`icon` = COALESCE(NULLIF(tm.`icon`, ''''), t.`icon`), tm.`sort` = CASE WHEN tm.`sort` = 0 THEN COALESCE(t.`in_amenu`, 0) ELSE tm.`sort` END',
  'SELECT 1'
);

PREPARE tipi_modules_align_stmt FROM @tipi_modules_align_sql;
EXECUTE tipi_modules_align_stmt;
DEALLOCATE PREPARE tipi_modules_align_stmt;