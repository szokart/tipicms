<?php

if (!defined('TIPI_SECURITY') && !defined('TIPIADMIN')) {
    define('TIPIADMIN', true);
}

use Tipi\Module\Newsletter\NewsletterSchema;

class NewsletterInstaller
{
    private array $errors = [];
    private array $success = [];

    public function install(): bool
    {
        try {
            $this->snapshot();
            $this->createTables();
            NewsletterSchema::migrate();
            if (!Db::transaction(function (): void {
                $this->seedDefaultTemplate();
                $this->seedDefaultForm();
                $this->registerModule();
                $this->registerCronJob();
            })) {
                throw new RuntimeException('Nie zapisano konfiguracji modułu. Sprawdź log bazy danych.');
            }
            $this->success[] = 'Moduł Newsletter został zainstalowany';
            return true;
        } catch (Throwable $e) {
            $this->errors[] = 'Błąd instalacji newslettera: ' . $e->getMessage();
            return false;
        }
    }

    public function uninstall(bool $removeData = false): bool
    {
        try {
            if ($removeData) {
                $this->dropTables();
            }
            if (!Db::delete('cron', self::cronKey()) || !Db::delete('tipi_modules', ['name' => 'newsletter'])) {
                throw new RuntimeException('Nie usunięto konfiguracji modułu.');
            }
            $this->success[] = 'Moduł Newsletter został odinstalowany';
            return true;
        } catch (Throwable $e) {
            $this->errors[] = 'Błąd deinstalacji newslettera: ' . $e->getMessage();
            return false;
        }
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getSuccess(): array
    {
        return $this->success;
    }

    public function snapshot(): array
    {
        $cron = Db::select('cron', self::cronKey(), 'id');
        if (!$cron || Db::rowCount($cron) > 1 || !Db::select('tipi_modules', null, 'id, typ_id, panel_menu', null, '1')) {
            throw new RuntimeException('Sprawdź rejestr modułów i liczbę zadań newslettera.');
        }
        $tables = [
            'subscribers', 'groups', 'group_subscribers', 'forms', 'templates', 'campaigns', 'queue_items',
        ];
        $existing = 0;
        foreach ($tables as $table) {
            $result = Db::query(
                "SELECT COUNT(*) AS n FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name = '{prefix}newsletter_{$table}'"
            );
            if (!$result) {
                throw new RuntimeException('Nie można odczytać schematu newslettera.');
            }
            $existing += (int) Db::fetch($result)['n'];
        }
        if ($existing > 0 && $existing !== count($tables)) {
            throw new RuntimeException('Niekompletny zestaw tabel newslettera. Wymagane porównanie schematów.');
        }
        $checks = [
            'kontakty' => 'subscribers',
            'zgody' => 'subscribers WHERE consent_granted = 1',
            'wypisy' => "subscribers WHERE status = 'unsubscribed'",
            'grupy' => 'groups',
            'przypisania' => 'group_subscribers',
            'kampanie' => 'campaigns',
            'kolejka' => 'queue_items',
            'oczekujace' => "queue_items WHERE status = 'pending'",
            'wyslane' => "queue_items WHERE status = 'sent'",
            'w_toku' => "queue_items WHERE status = 'processing'",
        ];
        $columns = $existing ? array_column(Db::fetchAll(Db::query('SHOW COLUMNS FROM {prefix}newsletter_subscribers')), 'Field') : [];
        foreach (['unsubscribe_token', 'confirm_token'] as $name) {
            $checks[$name] = in_array($name, $columns, true) ? "subscribers WHERE $name <> ''" : null;
        }
        $counts = [];
        foreach ($checks as $name => $sql) {
            $counts[$name] = 0;
            if ($existing && $sql !== null) {
                $result = Db::query("SELECT COUNT(*) AS n FROM {prefix}newsletter_$sql");
                if (!$result) {
                    throw new RuntimeException('Nie można sprawdzić licznika ' . $name);
                }
                $counts[$name] = (int) Db::fetch($result)['n'];
            }
        }
        if ($counts['w_toku'] > 0) {
            throw new RuntimeException('W kolejce są wysyłki w toku. Sprawdź ich stan przed migracją.');
        }
        return $counts;
    }

    private function createTables(): void
    {
        $queries = [
            "CREATE TABLE IF NOT EXISTS `{prefix}newsletter_subscribers` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `email` varchar(190) NOT NULL,
                `first_name` varchar(120) DEFAULT NULL,
                `last_name` varchar(120) DEFAULT NULL,
                `status` enum('active','pending','unsubscribed','bounced') NOT NULL DEFAULT 'active',
                `source` enum('admin','frontend','import','api') NOT NULL DEFAULT 'admin',
                `notes` text DEFAULT NULL,
                `consent_granted` tinyint(1) NOT NULL DEFAULT 0,
                `consent_label` varchar(255) DEFAULT NULL,
                `consent_text` text DEFAULT NULL,
                `consent_ip` varchar(64) DEFAULT NULL,
                `consent_at` datetime DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_newsletter_subscriber_email` (`email`),
                KEY `idx_newsletter_subscribers_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{prefix}newsletter_groups` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(190) NOT NULL,
                `slug` varchar(190) NOT NULL,
                `description` text DEFAULT NULL,
                `status` tinyint(1) NOT NULL DEFAULT 1,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_newsletter_group_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{prefix}newsletter_group_subscribers` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `subscriber_id` int(11) NOT NULL,
                `group_id` int(11) NOT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_newsletter_group_subscriber` (`subscriber_id`, `group_id`),
                KEY `idx_newsletter_group_subscribers_group` (`group_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{prefix}newsletter_templates` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(190) NOT NULL,
                `subject` varchar(255) NOT NULL,
                `body_html` mediumtext NOT NULL,
                `body_text` mediumtext DEFAULT NULL,
                `is_default` tinyint(1) NOT NULL DEFAULT 0,
                `status` enum('draft','active','archived') NOT NULL DEFAULT 'active',
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{prefix}newsletter_forms` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(190) NOT NULL,
                `code` varchar(190) NOT NULL,
                `title` varchar(255) DEFAULT NULL,
                `description` text DEFAULT NULL,
                `consent_label` varchar(255) DEFAULT NULL,
                `submit_label` varchar(100) DEFAULT NULL,
                `success_message` text DEFAULT NULL,
                `error_message` text DEFAULT NULL,
                `double_opt_in` tinyint(1) NOT NULL DEFAULT 0,
                `block_key` varchar(120) DEFAULT NULL,
                `status` tinyint(1) NOT NULL DEFAULT 1,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_newsletter_form_code` (`code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{prefix}newsletter_campaigns` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `name` varchar(190) NOT NULL,
                `template_id` int(11) DEFAULT NULL,
                `target_type` enum('subscriber','group','all','manual') NOT NULL DEFAULT 'manual',
                `target_filter` mediumtext DEFAULT NULL,
                `subject_override` varchar(255) DEFAULT NULL,
                `body_html_override` mediumtext DEFAULT NULL,
                `body_text_override` mediumtext DEFAULT NULL,
                `status` enum('draft','queued','sending','sent','cancelled') NOT NULL DEFAULT 'draft',
                `scheduled_at` datetime DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_newsletter_campaigns_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `{prefix}newsletter_queue_items` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `campaign_id` int(11) DEFAULT NULL,
                `subscriber_id` int(11) DEFAULT NULL,
                `email` varchar(190) NOT NULL,
                `status` enum('pending','processing','sent','failed','cancelled') NOT NULL DEFAULT 'pending',
                `attempts` int(11) NOT NULL DEFAULT 0,
                `last_error` text DEFAULT NULL,
                `locked_at` datetime DEFAULT NULL,
                `sent_at` datetime DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_newsletter_queue_status` (`status`),
                KEY `idx_newsletter_queue_campaign` (`campaign_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ];

        foreach ($queries as $query) {
            if (Db::query($query) === false) {
                throw new RuntimeException('Nie udalo sie utworzyc tabel newslettera');
            }
        }
    }

    private function dropTables(): void
    {
        $tables = [
            'newsletter_logs',
            'newsletter_settings',
            'newsletter_queue_items',
            'newsletter_campaigns',
            'newsletter_forms',
            'newsletter_templates',
            'newsletter_group_subscribers',
            'newsletter_groups',
            'newsletter_subscribers',
        ];

        foreach ($tables as $table) {
            Db::query('DROP TABLE IF EXISTS `{prefix}' . $table . '`');
        }
    }

    private function seedDefaultTemplate(): void
    {
        $result = Db::select('newsletter_templates', ['is_default' => 1], 'id', 'id ASC', '1');
        if (Db::rowCount($result) > 0) {
            return;
        }

        if (!Db::insert('newsletter_templates', [
                'name' => 'Domyślny newsletter',
                'subject' => 'Newsletter {{site_name}}',
                'body_html' => '<p>Witaj {{first_name}},</p><p>To jest domyślny szablon newslettera TIPIcms.</p>',
                'body_text' => 'Witaj {{first_name}}, To jest domyślny szablon newslettera TIPIcms.',
                'is_default' => 1,
                'status' => 'active',
        ])) {
            throw new RuntimeException('Nie zapisano danych domyślnych.');
        }
    }

    private function seedDefaultForm(): void
    {
        $result = Db::select('newsletter_forms', ['code' => 'default'], 'id', 'id ASC', '1');
        if (Db::rowCount($result) > 0) {
            return;
        }

        if (!Db::insert('newsletter_forms', [
                'name' => 'Domyślny formularz newslettera',
                'code' => 'default',
                'title' => 'Zapisz się do newslettera',
                'description' => 'Otrzymuj aktualności i nowe publikacje prosto na swój e-mail.',
                'consent_label' => 'Wyrażam zgodę na przetwarzanie danych w celu otrzymywania newslettera.',
                'submit_label' => 'Zapisz mnie',
                'success_message' => 'Sprawdź skrzynkę e-mail i potwierdź zapis do newslettera.',
                'error_message' => 'Nie udało się zapisać do newslettera. Sprawdź formularz i spróbuj ponownie.',
                'double_opt_in' => 1,
                'block_key' => 'newsletter-default',
                'status' => 1,
        ])) {
            throw new RuntimeException('Nie zapisano danych domyślnych.');
        }
    }


    public static function cronKey(): array
    {
        $columns = array_column(Db::fetchAll(Db::query('SHOW COLUMNS FROM {prefix}cron')), 'Field');
        if (!array_diff(['module', 'param', 'dotime'], $columns)) {
            return ['module' => 'newsletter', 'param' => 'cron'];
        }
        if (!array_diff(['modul', 'interwal', 'ostatni'], $columns)) {
            return ['modul' => 'newsletter'];
        }
        throw new RuntimeException('Nieznany schemat tabeli cron.');
    }

    private function registerCronJob(): void
    {
        $key = self::cronKey();
        if (Db::fetch(Db::select('cron', $key, 'id'))) {
            return;
        }
        $schedule = isset($key['module'])
            ? ['name' => 'Newsletter', 'dotime' => '* * * * *']
            : ['nazwa' => 'Newsletter', 'interwal' => 60];
        if (!Db::insert('cron', $key + $schedule + ['status' => '1'])) {
            throw new RuntimeException('Nie zapisano zadania cron.');
        }
    }

    private function registerModule(): void
    {
        $key = ['name' => 'newsletter'];
        $row = Db::fetch(Db::select('tipi_modules', $key, 'id, typ_id'));
        $values = [
            'version' => '1.2.0',
            'panel_menu' => json_encode(NewsletterSchema::MODULE_SUBMENU, JSON_THROW_ON_ERROR),
        ];
        if (empty($row['typ_id'])) {
            $next = Db::fetch(Db::query('SELECT COALESCE(MAX(typ_id), 0) + 1 AS next_id FROM {prefix}tipi_modules'));
            $values['typ_id'] = (int) $next['next_id'];
        }
        $result = $row ? Db::update('tipi_modules', $values, $key) : Db::insert('tipi_modules', $key + $values + [
            'display_name' => 'Newsletter',
            'status' => 'active',
            'icon' => 'fa-envelope',
            'sort' => 95,
            'admin_view' => 1,
            'site_type' => 1,
        ]);
        if (!$result) {
            throw new RuntimeException('Nie zapisano modułu.');
        }
    }
}
