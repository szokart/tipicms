-- ============================================================================
-- TIPIcms migration: 0007_unify_kv_settings
-- Version: 2.4.3
-- Purpose: Wprowadza kanoniczna tabele cms_settings i zasila ja z sky/config.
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

INSERT INTO `cms_settings` (`scope`, `key`, `value`, `value_type`, `label`, `is_public`)
SELECT
  'core' AS `scope`,
  CASE
    WHEN `name` = 'smtp_user' THEN 'smtp_login'
    WHEN `name` = 'smtp_from' THEN 'smtp_mail'
    ELSE `name`
  END AS `key`,
  `value`,
  CASE
    WHEN `name` IN ('home_site', 'smtp_port', 'gallery_thumb_width', 'gallery_full_width', 'gallery_webp_quality') THEN 'int'
    WHEN `name` = 'smtp_pass' THEN 'password'
    WHEN `name` IN ('meta_desc', 'contact_address') THEN 'text'
    ELSE 'string'
  END AS `value_type`,
  `name` AS `label`,
  CASE WHEN COALESCE(`ext`, 0) > 0 THEN 1 ELSE 0 END AS `is_public`
FROM `sky`
WHERE `name` IN (
  'layout', 'design', 'home_site', 'meta_title', 'meta_keywords', 'meta_desc',
  'smtp_host', 'smtp_port', 'smtp_login', 'smtp_user', 'smtp_pass', 'smtp_mail', 'smtp_from',
  'analitics', 'copyright', 'site_email', 'contact_address', 'contact_phone', 'contact_nip', 'contact_regon',
  'gallery_thumb_ratio', 'gallery_thumb_width', 'gallery_full_width', 'gallery_webp_quality'
)
ON DUPLICATE KEY UPDATE
  `value` = IF(VALUES(`value`) <> '', VALUES(`value`), `cms_settings`.`value`),
  `value_type` = VALUES(`value_type`),
  `label` = COALESCE(`cms_settings`.`label`, VALUES(`label`)),
  `is_public` = GREATEST(`cms_settings`.`is_public`, VALUES(`is_public`));

SET @cms_settings_from_config_sql = IF(
  (
    SELECT COUNT(*)
    FROM `information_schema`.`tables`
    WHERE `table_schema` = DATABASE()
      AND `table_name` = 'config'
  ) > 0,
  'INSERT INTO `cms_settings` (`scope`, `key`, `value`, `value_type`, `label`, `is_public`) SELECT ''core'' AS `scope`, CASE WHEN `key` = ''smtp_user'' THEN ''smtp_login'' WHEN `key` = ''smtp_from'' THEN ''smtp_mail'' WHEN `key` = ''ga_code'' THEN ''analitics'' ELSE `key` END AS `key`, `value`, CASE WHEN `type` = ''password'' THEN ''password'' WHEN `type` = ''textarea'' THEN ''text'' WHEN (`value` REGEXP ''^[0-9]+$'') AND `type` = ''text'' THEN ''int'' ELSE ''string'' END AS `value_type`, COALESCE(`label`, `key`) AS `label`, 0 AS `is_public` FROM `config` ON DUPLICATE KEY UPDATE `value` = IF(VALUES(`value`) <> '''', VALUES(`value`), `cms_settings`.`value`), `value_type` = IF(`cms_settings`.`value_type` = ''password'', `cms_settings`.`value_type`, VALUES(`value_type`)), `label` = COALESCE(NULLIF(VALUES(`label`), ''''), `cms_settings`.`label`)',
  'SELECT 1'
);

PREPARE cms_settings_from_config_stmt FROM @cms_settings_from_config_sql;
EXECUTE cms_settings_from_config_stmt;
DEALLOCATE PREPARE cms_settings_from_config_stmt;