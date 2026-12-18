-- TIPIcms 3.4.0: prywatne połączenia dostawców AI.
CREATE TABLE IF NOT EXISTS `cms_ai_connections` (
  `provider` varchar(16) NOT NULL,
  `api_key_encrypted` text NOT NULL,
  `model` varchar(128) NOT NULL DEFAULT '',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`provider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
