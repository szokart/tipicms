-- ============================================================================
-- TIPIcms migration: 0017_finalize_canonical_data
-- Version: 3.1.0
-- Purpose: Finalny dosyp danych legacy do kanonicznych tabel 3.1.0.
-- @backup-required
-- ============================================================================

CREATE TABLE IF NOT EXISTS `cms_settings` (
  `scope` varchar(32) NOT NULL DEFAULT 'core',
  `key` varchar(128) NOT NULL,
  `value` longtext DEFAULT NULL,
  `value_type` enum('string','int','bool','json','text','password') NOT NULL DEFAULT 'string',
  `label` varchar(255) DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`scope`, `key`),
  KEY `idx_cms_settings_updated_at` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @add_tipi_modules_admin_view_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`columns`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'tipi_modules'
      AND `column_name` = 'admin_view'
  ) = 0,
  'ALTER TABLE `tipi_modules` ADD COLUMN `admin_view` tinyint(1) NOT NULL DEFAULT 0',
  'DO 1'
);

PREPARE add_tipi_modules_admin_view_stmt FROM @add_tipi_modules_admin_view_sql;
EXECUTE add_tipi_modules_admin_view_stmt;
DEALLOCATE PREPARE add_tipi_modules_admin_view_stmt;

SET @add_tipi_modules_site_type_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`columns`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'tipi_modules'
      AND `column_name` = 'site_type'
  ) = 0,
  'ALTER TABLE `tipi_modules` ADD COLUMN `site_type` tinyint(1) NOT NULL DEFAULT 0',
  'DO 1'
);

PREPARE add_tipi_modules_site_type_stmt FROM @add_tipi_modules_site_type_sql;
EXECUTE add_tipi_modules_site_type_stmt;
DEALLOCATE PREPARE add_tipi_modules_site_type_stmt;

SET @copy_sky_to_cms_settings_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`tables`
    WHERE `table_schema` = DATABASE()
      AND `table_name` IN ('cms_settings', 'sky')
  ) = 2,
  'INSERT INTO `cms_settings` (`scope`, `key`, `value`, `value_type`, `label`, `is_public`)
   SELECT
     ''core'' AS `scope`,
     CASE
       WHEN `name` = ''smtp_user'' THEN ''smtp_login''
       WHEN `name` = ''smtp_from'' THEN ''smtp_mail''
       ELSE `name`
     END AS `key`,
     `value`,
     CASE
       WHEN `name` IN (''smtp_port'', ''gallery_thumb_width'', ''gallery_full_width'', ''gallery_webp_quality'') THEN ''int''
       WHEN `name` = ''smtp_pass'' THEN ''password''
       WHEN `name` IN (''meta_desc'', ''contact_address'') THEN ''text''
       ELSE ''string''
     END AS `value_type`,
     `name` AS `label`,
     CASE WHEN COALESCE(`ext`, 0) > 0 THEN 1 ELSE 0 END AS `is_public`
   FROM `sky`
   WHERE `name` <> ''''
   ON DUPLICATE KEY UPDATE
     `value` = IF(VALUES(`value`) <> '''', VALUES(`value`), `cms_settings`.`value`),
     `value_type` = VALUES(`value_type`),
     `label` = COALESCE(NULLIF(`cms_settings`.`label`, ''''), VALUES(`label`)),
     `is_public` = GREATEST(`cms_settings`.`is_public`, VALUES(`is_public`))',
  'DO 1'
);

PREPARE copy_sky_to_cms_settings_stmt FROM @copy_sky_to_cms_settings_sql;
EXECUTE copy_sky_to_cms_settings_stmt;
DEALLOCATE PREPARE copy_sky_to_cms_settings_stmt;

SET @copy_config_to_cms_settings_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`tables`
    WHERE `table_schema` = DATABASE()
      AND `table_name` IN ('cms_settings', 'config')
  ) = 2,
  'INSERT INTO `cms_settings` (`scope`, `key`, `value`, `value_type`, `label`, `is_public`)
   SELECT
     ''core'' AS `scope`,
     CASE
       WHEN `key` = ''smtp_user'' THEN ''smtp_login''
       WHEN `key` = ''smtp_from'' THEN ''smtp_mail''
       WHEN `key` = ''ga_code'' THEN ''analitics''
       ELSE `key`
     END AS `key`,
     `value`,
     CASE
       WHEN `type` = ''password'' THEN ''password''
       WHEN `type` = ''textarea'' THEN ''text''
       WHEN (`value` REGEXP ''^[0-9]+$'') AND `type` = ''text'' THEN ''int''
       ELSE ''string''
     END AS `value_type`,
     COALESCE(NULLIF(`label`, ''''), `key`) AS `label`,
     0 AS `is_public`
   FROM `config`
   WHERE `key` <> ''''
   ON DUPLICATE KEY UPDATE
     `value` = IF(VALUES(`value`) <> '''', VALUES(`value`), `cms_settings`.`value`),
     `value_type` = IF(`cms_settings`.`value_type` = ''password'', `cms_settings`.`value_type`, VALUES(`value_type`)),
     `label` = COALESCE(NULLIF(VALUES(`label`), ''''), `cms_settings`.`label`)',
  'DO 1'
);

PREPARE copy_config_to_cms_settings_stmt FROM @copy_config_to_cms_settings_sql;
EXECUTE copy_config_to_cms_settings_stmt;
DEALLOCATE PREPARE copy_config_to_cms_settings_stmt;

SET @copy_typ_to_tipi_modules_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`tables`
    WHERE `table_schema` = DATABASE()
      AND `table_name` IN ('tipi_modules', 'typ')
  ) = 2,
  'INSERT INTO `tipi_modules`
     (`name`, `display_name`, `version`, `status`, `config`, `dependencies`, `typ_id`, `panel_menu`, `icon`, `sort`, `admin_view`, `site_type`)
   SELECT
     LEFT(`name`, 100) AS `name`,
     COALESCE(NULLIF(`menu`, ''''), `name`) AS `display_name`,
     LEFT(COALESCE(NULLIF(`ver`, ''''), ''1.0.0''), 20) AS `version`,
     CASE WHEN `status` = ''1'' THEN ''active'' ELSE ''inactive'' END AS `status`,
     NULL AS `config`,
     NULL AS `dependencies`,
     `id` AS `typ_id`,
     `submenu` AS `panel_menu`,
     `icon`,
     COALESCE(`in_amenu`, 0) AS `sort`,
     COALESCE(`view`, 0) AS `admin_view`,
     COALESCE(`typsite`, 0) AS `site_type`
   FROM `typ`
   WHERE `name` <> ''''
   ON DUPLICATE KEY UPDATE
     `display_name` = COALESCE(NULLIF(VALUES(`display_name`), ''''), `tipi_modules`.`display_name`),
     `version` = COALESCE(NULLIF(VALUES(`version`), ''''), `tipi_modules`.`version`),
     `status` = VALUES(`status`),
     `typ_id` = COALESCE(`tipi_modules`.`typ_id`, VALUES(`typ_id`)),
     `panel_menu` = COALESCE(NULLIF(`tipi_modules`.`panel_menu`, ''''), VALUES(`panel_menu`)),
     `icon` = COALESCE(NULLIF(`tipi_modules`.`icon`, ''''), VALUES(`icon`)),
     `sort` = CASE WHEN `tipi_modules`.`sort` = 0 THEN VALUES(`sort`) ELSE `tipi_modules`.`sort` END,
     `admin_view` = VALUES(`admin_view`),
     `site_type` = VALUES(`site_type`)',
  'DO 1'
);

PREPARE copy_typ_to_tipi_modules_stmt FROM @copy_typ_to_tipi_modules_sql;
EXECUTE copy_typ_to_tipi_modules_stmt;
DEALLOCATE PREPARE copy_typ_to_tipi_modules_stmt;
