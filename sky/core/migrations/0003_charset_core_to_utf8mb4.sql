-- ============================================================================
-- TIPIcms migration: 0003_charset_core_to_utf8mb4
-- Version: 2.2.0
-- Purpose: Ujednolicenie charsetu tabel CORE do utf8mb4 (z latin2/utf8mb3).
--          UWAGA: dotyczy WYLACZNIE tabel core. Tabele lokalne (moduly klienta)
--          klient migruje wlasnym installerem - lista w `UPGRADE-2.2.0.md`.
-- @backup-required
--
-- Zakres:
--   - latin2 -> utf8mb4: `cron`, `redirect`
--   - utf8mb3 -> utf8mb4: `users`, `sky`, `root`, `root_box`, `posts`,
--                          `posts_comments`, `gallery`, `router`, `typ`, `typ_box`
--   - tabele juz utf8mb4 (`tipi_modules`, `cms_migrations`) - pomijamy.
--
-- Procedura latin2 -> utf8mb4: dane sa ASCII (cron expressions, nazwy modulow,
-- URL-e w redirect) wiec proste CONVERT TO CHARACTER SET jest bezpieczne.
-- W razie wykrycia mojibake na pilocie - nalezy uzyc dwustopniowej konwersji
-- przez BLOB; opisana w `var/md/UPGRADE-2.2.0.md`.
-- ============================================================================

-- latin2 -> utf8mb4 (tabele core w latin2)
ALTER TABLE `cron`     CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `redirect` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- utf8mb3 -> utf8mb4 (tabele core)
ALTER TABLE `users`           CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `sky`             CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `root`            CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `root_box`        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `posts`           CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `posts_comments`  CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `gallery`         CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `router`          CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `typ`             CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `typ_box`         CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Wpis do rejestru migracji
INSERT INTO `cms_migrations` (`migration`, `applied_at`, `tipicms_version`)
VALUES ('0003_charset_core_to_utf8mb4', NOW(), '2.2.0')
ON DUPLICATE KEY UPDATE `applied_at` = `applied_at`;
