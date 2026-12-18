<?php

declare(strict_types=1);

namespace Tipi\Module\Newsletter;

/**
 * Migracja modułu przed włączeniem zapisu kontaktów. Db::insert i Db::update
 * pomijają kolumny nieobecne w schemacie starszej instalacji.
 */
final class NewsletterSchema
{
    public static function publicUrl(): ?string
    {
        global $sky;

        $base = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
        if ($base === '') {
            return null;
        }
        $page = \Db::fetch(\Db::query(
            "SELECT r.path FROM {prefix}root r
             JOIN {prefix}tipi_modules m ON m.typ_id = r.typ
             WHERE m.name = 'newsletter' AND r.status = '1'
             ORDER BY r.poziom, r.id LIMIT 1"
        ));
        $path = trim((string) ($page['path'] ?? ''), '/');
        return $path === '' || $path === 'index' ? $base : $base . '/' . $path;
    }

    /** Kolumny dosypywane do tabeli subskrybentow. */
    public const SUBSCRIBER_COLUMNS = [
        'company' => "ADD `company` varchar(190) DEFAULT NULL",
        'outlet' => "ADD `outlet` varchar(190) DEFAULT NULL",
        'role' => "ADD `role` varchar(190) DEFAULT NULL",
        'phone' => "ADD `phone` varchar(64) DEFAULT NULL",
        'custom_fields' => "ADD `custom_fields` text DEFAULT NULL",
        'legal_basis' => "ADD `legal_basis` enum('consent','legitimate_interest','contract') "
            . "NOT NULL DEFAULT 'consent'",
        'consent_source' => "ADD `consent_source` varchar(190) DEFAULT NULL",
        'confirm_token' => "ADD `confirm_token` varchar(128) DEFAULT NULL",
        'confirm_requested_at' => "ADD `confirm_requested_at` datetime DEFAULT NULL",
        'confirmed_at' => "ADD `confirmed_at` datetime DEFAULT NULL",
        'unsubscribe_token' => "ADD `unsubscribe_token` varchar(128) DEFAULT NULL",
        'unsubscribed_at' => "ADD `unsubscribed_at` datetime DEFAULT NULL",
        'bounce_count' => "ADD `bounce_count` int(11) NOT NULL DEFAULT 0",
        'last_sent_at' => "ADD `last_sent_at` datetime DEFAULT NULL",
    ];

    /** Kolumny dosypywane do tabeli kampanii. */
    public const CAMPAIGN_COLUMNS = [
        'from_name' => "ADD `from_name` varchar(190) DEFAULT NULL",
        'reply_to' => "ADD `reply_to` varchar(190) DEFAULT NULL",
        'attachments' => "ADD `attachments` text DEFAULT NULL",
        'footer_text' => "ADD `footer_text` text DEFAULT NULL",
        'cancelled_at' => "ADD `cancelled_at` datetime DEFAULT NULL",
        'queued_at' => "ADD `queued_at` datetime DEFAULT NULL",
        'test_sent_at' => "ADD `test_sent_at` datetime DEFAULT NULL",
    ];

    /** Kolumny dosypywane do tabeli formularzy zapisu. */
    public const FORM_COLUMNS = [
        'privacy_url' => "ADD `privacy_url` varchar(255) DEFAULT NULL",
        'group_ids' => "ADD `group_ids` varchar(190) DEFAULT NULL",
    ];

    /**
     * Log wysyłki — zrodlo raportu kampanii i podgladu bledow w panelu.
     * Trzymany osobno od kolejki, bo kolejka jest czyszczona przy ponownym
     * kolejkowaniu, a historia musi zostac.
     */
    public const LOG_TABLE_SQL = "CREATE TABLE IF NOT EXISTS `{prefix}newsletter_logs` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `campaign_id` int(11) DEFAULT NULL,
        `subscriber_id` int(11) DEFAULT NULL,
        `email` varchar(190) DEFAULT NULL,
        `event` enum('sent','failed','bounced','test','queued','cancelled','opened','unsubscribed') NOT NULL,
        `message` text DEFAULT NULL,
        `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_newsletter_logs_campaign` (`campaign_id`),
        KEY `idx_newsletter_logs_event` (`event`),
        KEY `idx_newsletter_logs_created` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    /**
     * Ustawienia mailingu (limity, stopka, nadawca). Osobna tabela, bo to
     * konfiguracja modulu, a nie globalne ustawienia CMS.
     */
    public const SETTINGS_TABLE_SQL = "CREATE TABLE IF NOT EXISTS `{prefix}newsletter_settings` (
        `name` varchar(64) NOT NULL,
        `value` text DEFAULT NULL,
        `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    /**
     * Pozycje menu modulu w panelu.
     *
     * Menu prowadzi do SEKCJI, nie do formularzy dodawania. Wczesniej byly tu
     * "Nowy subskrybent" i "Nowa grupa", wiec z menu nie dalo sie wejsc na
     * liste grup ani szablonow — tylko od razu zaczac dodawanie nowego.
     */
    public const MODULE_SUBMENU = [
        ['name' => 'Kontakty', 'url' => '', 'icon' => 'fa-address-book-o'],
        ['name' => 'Kampanie', 'url' => 'campaigns', 'icon' => 'fa-paper-plane'],
        ['name' => 'Grupy', 'url' => 'groups', 'icon' => 'fa-users'],
        ['name' => 'Szablony', 'url' => 'templates', 'icon' => 'fa-file-text-o'],
        ['name' => 'Import CSV', 'url' => 'import', 'icon' => 'fa-upload'],
        ['name' => 'Log wysyłki', 'url' => 'logs', 'icon' => 'fa-list'],
        ['name' => 'Ustawienia mailingu', 'url' => 'settings', 'icon' => 'fa-sliders'],
    ];

    /** Uruchamia wyłącznie instalator lub aktualizator, po utworzeniu tabel bazowych. */
    public static function migrate(): void
    {
        self::addColumns('newsletter_subscribers', self::SUBSCRIBER_COLUMNS);
        self::addColumns('newsletter_campaigns', self::CAMPAIGN_COLUMNS);
        self::addColumns('newsletter_forms', self::FORM_COLUMNS);
        if (!\Db::query(self::LOG_TABLE_SQL) || !\Db::query(self::SETTINGS_TABLE_SQL)) {
            throw new \RuntimeException('Nie udało się dodać logu lub ustawień newslettera.');
        }
        \Db::clearCache();
    }

    /**
     * Osierocone wpisy grup — po usunieciu subskrybenta zostawaly wiersze w
     * tabeli pivot i licznik grupy pokazywal wiecej niz lista (3 vs 2).
     *
     * @return array{group_links: int, queue_items: int, logs: int}
     */
    public static function pruneOrphans(): array
    {
        $removed = ['group_links' => 0, 'queue_items' => 0, 'logs' => 0];

        try {
            $statement = \Db::query(
                'DELETE gs FROM {prefix}newsletter_group_subscribers gs
                 LEFT JOIN {prefix}newsletter_subscribers s ON s.id = gs.subscriber_id
                 WHERE s.id IS NULL'
            );
            $removed['group_links'] = \Db::rowCount($statement);

            $statement = \Db::query(
                'DELETE gs FROM {prefix}newsletter_group_subscribers gs
                 LEFT JOIN {prefix}newsletter_groups g ON g.id = gs.group_id
                 WHERE g.id IS NULL'
            );
            $removed['group_links'] += \Db::rowCount($statement);

            $statement = \Db::query(
                'DELETE q FROM {prefix}newsletter_queue_items q
                 LEFT JOIN {prefix}newsletter_campaigns c ON c.id = q.campaign_id
                 WHERE q.campaign_id IS NOT NULL AND c.id IS NULL'
            );
            $removed['queue_items'] = \Db::rowCount($statement);
        } catch (\Throwable $e) {
            if (class_exists('logger')) {
                \logger::addEvent(2, __FILE__, __LINE__, 'Newsletter prune orphans: ' . $e->getMessage());
            }
        }

        return $removed;
    }

    /**
     * @param array<string, string> $definitions kolumna => fragment ALTER TABLE
     */
    private static function addColumns(string $table, array $definitions): void
    {
        $rows = \Db::fetchAll(\Db::query('SHOW COLUMNS FROM `{prefix}' . $table . '`'));
        if ($rows === []) {
            throw new \RuntimeException('Brak tabeli ' . $table);
        }

        $existing = array_map(static fn(array $row): string => (string) ($row['Field'] ?? ''), $rows);

        foreach ($definitions as $column => $fragment) {
            if (in_array($column, $existing, true)) {
                continue;
            }

            $sql = 'ALTER TABLE `{prefix}' . $table . '` ' . $fragment;
            if (\Db::query($sql) === false) {
                throw new \RuntimeException('Nie udało się dodać kolumny ' . $table . '.' . $column);
            }
        }
    }
}
