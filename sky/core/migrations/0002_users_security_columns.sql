-- ============================================================================
-- TIPIcms migration: 0002_users_security_columns
-- Version: 2.2.0
-- Purpose: Hardening tabeli `users`. Wymusza HARD RESET hasel - po wgraniu
--          tej migracji nikt nie zaloguje sie haslem; admin musi przejsc
--          forgot-password flow (/tipiadmin/remind_password) i ustawic nowe.
--          Dodaje kolumny pod password reset, lockout i audit.
-- @backup-required
-- ============================================================================

-- 1. Zmiana typu `pass` z TEXT na VARCHAR(255) - dla password_hash bcrypt/argon2.
--    bcrypt = 60 znakow, argon2id = ~96 znakow, mamy zapas. NULL = "haslo niesutawione".
ALTER TABLE `users`
  MODIFY COLUMN `pass` VARCHAR(255) NULL DEFAULT NULL;

-- 2. Hard reset wszystkich hasel.
UPDATE `users` SET `pass` = NULL;

-- 3. Kolumny pod reset hasla (zgodne z login.class.php).
--    `reset_token`   - sha256 hex (64 znaki); zostawiamy 128 dla zapasu.
--    `reset_expires` - unix timestamp (zgodnie z istniejacym kodem).
ALTER TABLE `users`
  ADD COLUMN `reset_token` VARCHAR(128) NULL AFTER `pass`,
  ADD COLUMN `reset_expires` INT(11) NOT NULL DEFAULT 0 AFTER `reset_token`;

-- 4. Kolumny pod audit i lockout.
ALTER TABLE `users`
  ADD COLUMN `password_changed_at` DATETIME NULL AFTER `reset_expires`,
  ADD COLUMN `last_login_at` DATETIME NULL AFTER `password_changed_at`,
  ADD COLUMN `last_login_ip` VARCHAR(45) NULL AFTER `last_login_at`,
  ADD COLUMN `failed_attempts` INT(11) NOT NULL DEFAULT 0 AFTER `last_login_ip`,
  ADD COLUMN `locked_until` DATETIME NULL AFTER `failed_attempts`,
  ADD COLUMN `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `locked_until`,
  ADD COLUMN `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- 5. Indeksy.
ALTER TABLE `users`
  ADD UNIQUE INDEX `uq_users_emailo` (`emailo`),
  ADD INDEX `idx_users_reset_token` (`reset_token`),
  ADD INDEX `idx_users_locked_until` (`locked_until`);

-- 6. Wpis do rejestru migracji.
INSERT INTO `cms_migrations` (`migration`, `applied_at`, `tipicms_version`)
VALUES ('0002_users_security_columns', NOW(), '2.2.0')
ON DUPLICATE KEY UPDATE `applied_at` = `applied_at`;
