-- ============================================================================
-- TIPIcms migration: 0004_gallery_thumb_ratio_and_settings
-- Version: 2.2.1
-- Purpose: Modernizacja modulu Galeria.
--   1) Dodaje kolumne `thumb_ratio` do tabeli `gallery` (per-album wybor
--      proporcji miniatur). NULL = dziedzicz z ustawien globalnych.
--   2) Wprowadza globalne ustawienia modulu w tabeli `sky` (ext=0, niewidoczne
--      w widoku /tipiadmin/settings, zarzadzane przez /tipiadmin/gallery/settings):
--      - gallery_thumb_ratio   (default '4:3' - poziom, format iPhone main)
--      - gallery_thumb_width   (default '600' px)
--      - gallery_full_width    (default '1920' px)
--      - gallery_webp_quality  (default '90' %)
-- Uwaga: instalacje legacy moga miec tabele `gallery` z kolumnami
-- (id, nazwa) zamiast (gallery_id, name). ALTER ponizej jest tolerancyjny
-- na oba schematy (nie zaklada kolejnosci AFTER ...).
-- ============================================================================

ALTER TABLE `gallery`
  ADD COLUMN `thumb_ratio` VARCHAR(16) NULL DEFAULT NULL;

INSERT INTO `sky` (`name`, `value`, `ext`)
  SELECT 'gallery_thumb_ratio', '4:3', 0
  FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `sky` WHERE `name` = 'gallery_thumb_ratio');

INSERT INTO `sky` (`name`, `value`, `ext`)
  SELECT 'gallery_thumb_width', '600', 0
  FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `sky` WHERE `name` = 'gallery_thumb_width');

INSERT INTO `sky` (`name`, `value`, `ext`)
  SELECT 'gallery_full_width', '1920', 0
  FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `sky` WHERE `name` = 'gallery_full_width');

INSERT INTO `sky` (`name`, `value`, `ext`)
  SELECT 'gallery_webp_quality', '90', 0
  FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `sky` WHERE `name` = 'gallery_webp_quality');
