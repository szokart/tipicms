<?php

declare(strict_types=1);

class {{Class}}Installer
{
    /** @var list<string> */
    private array $errors = [];
    /** @var list<string> */
    private array $success = [];

    /** Tworzy bieżący schemat. Musi dać się bezpiecznie uruchomić ponownie ("Napraw"). */
    public function install(): bool
    {
        try {
            $created = Db::query(
                'CREATE TABLE IF NOT EXISTS `{prefix}{{name}}` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `name` varchar(255) NOT NULL,
                    `status` tinyint(1) NOT NULL DEFAULT 1,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            if ($created === false) {
                throw new RuntimeException('Nie utworzono tabeli.');
            }

            $this->register();
            $this->success[] = 'Moduł {{title}} został zainstalowany';
            return true;
        } catch (Throwable $e) {
            $this->errors[] = 'Błąd instalacji: ' . $e->getMessage();
            return false;
        }
    }

    public function uninstall(bool $removeData = false): bool
    {
        if ($removeData && Db::query('DROP TABLE IF EXISTS `{prefix}{{name}}`') === false) {
            $this->errors[] = 'Nie usunięto tabeli modułu';
            return false;
        }

        Db::delete('tipi_modules', ['name' => '{{name}}']);
        $this->success[] = 'Moduł {{title}} został odinstalowany';
        return true;
    }

    /** @return list<string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /** @return list<string> */
    public function getSuccess(): array
    {
        return $this->success;
    }

    /** Wpis w rejestrze: typ_id pozwala tworzyć w panelu strony obsługiwane przez moduł. */
    private function register(): void
    {
        $manifest = json_decode((string) file_get_contents(__DIR__ . '/module.json'), true, 512, JSON_THROW_ON_ERROR);
        $key = ['name' => '{{name}}'];
        $row = Db::fetch(Db::select('tipi_modules', $key, 'id, typ_id'));

        $values = [
            'display_name' => $manifest['display_name'],
            'version' => $manifest['version'],
            'status' => 'active',
            'icon' => $manifest['panel_menu']['icon'] ?? 'fa-puzzle-piece',
            'sort' => (int) ($manifest['panel_menu']['sort'] ?? 80),
            'admin_view' => 1,
            'site_type' => 1,
        ];
        if (empty($row['typ_id'])) {
            $next = Db::fetch(Db::query('SELECT COALESCE(MAX(typ_id), 0) + 1 AS next_id FROM {prefix}tipi_modules'));
            $values['typ_id'] = (int) $next['next_id'];
        }

        $saved = $row
            ? Db::update('tipi_modules', $values, $key)
            : Db::insert('tipi_modules', $key + $values);
        if ($saved === false) {
            throw new RuntimeException('Nie zapisano modułu w rejestrze.');
        }
    }
}
