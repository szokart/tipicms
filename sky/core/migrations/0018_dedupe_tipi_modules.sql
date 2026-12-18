-- ============================================================================
-- TIPIcms migration: 0018_dedupe_tipi_modules
-- Version: 3.1.0
-- Purpose: Usuwa duplikaty tipi_modules i wymusza unikalnosc nazwy modulu.
-- ============================================================================

DELETE tm1
FROM `tipi_modules` tm1
INNER JOIN `tipi_modules` tm2
  ON tm1.`name` = tm2.`name`
 AND tm1.`id` < tm2.`id`;

SET @add_unique_tipi_modules_name_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`statistics`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'tipi_modules'
      AND `index_name` IN ('name', 'uniq_module_name')
      AND `non_unique` = 0
  ) = 0,
  'ALTER TABLE `tipi_modules` ADD UNIQUE KEY `uniq_module_name` (`name`)',
  'DO 1'
);

PREPARE add_unique_tipi_modules_name_stmt FROM @add_unique_tipi_modules_name_sql;
EXECUTE add_unique_tipi_modules_name_stmt;
DEALLOCATE PREPARE add_unique_tipi_modules_name_stmt;
