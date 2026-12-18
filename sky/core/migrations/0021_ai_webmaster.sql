-- TIPIcms 3.4.0: moduł AI webmastera w panelu administracyjnym.
INSERT INTO `tipi_modules`
    (`name`, `display_name`, `version`, `status`, `typ_id`, `panel_menu`, `icon`, `sort`, `admin_view`, `site_type`)
SELECT 'aiwebmaster', 'AI webmaster', '3.4.0', 'active', NULL, '', 'fa-magic', 0, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM `tipi_modules` WHERE `name` = 'aiwebmaster');
