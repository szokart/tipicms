<?php

declare(strict_types=1);

namespace Tipi\Module;

use Db;
use RuntimeException;
use Throwable;

final class LocalModuleRegistration
{
    /**
     * Synchronizes a local module with legacy `typ` and the canonical 3.1 registry.
     *
     * @param array<string, int|string> $legacy
     */
    public static function sync(array $legacy, string $displayName, string $version): int
    {
        $name = trim((string) ($legacy['name'] ?? ''));
        if ($name === '' || preg_match('/^[a-z][a-z0-9_]*$/', $name) !== 1) {
            throw new RuntimeException('Niepoprawna nazwa lokalnego modulu.');
        }

        if (!Db::beginTransaction()) {
            throw new RuntimeException('Nie udalo sie rozpoczac synchronizacji modulu: ' . $name);
        }

        try {
            $typId = self::syncLegacyType($name, $legacy);
            self::syncCanonicalRegistry($name, $displayName, $version, $typId, $legacy);
            if (!Db::commit()) {
                throw new RuntimeException('Nie udalo sie zatwierdzic synchronizacji modulu: ' . $name);
            }
        } catch (Throwable $e) {
            Db::rollback();
            throw $e;
        }

        ModuleRegistry::flushCache();

        return $typId;
    }

    /** @param array<string, int|string> $legacy */
    private static function syncLegacyType(string $name, array $legacy): int
    {
        $rows = Db::fetchAll(Db::select('typ', ['name' => $name], '*', 'id ASC'));
        $first = self::pickPrimaryTypRow($rows);

        if (is_array($first) && isset($first['id'])) {
            $typId = (int) $first['id'];
            Db::update('typ', $legacy, ['id' => $typId]);

            foreach ($rows as $duplicate) {
                if (!is_array($duplicate)) {
                    continue;
                }

                $duplicateId = (int) ($duplicate['id'] ?? 0);
                if ($duplicateId <= 0 || $duplicateId === $typId) {
                    continue;
                }

                Db::update('root', ['typ' => $typId], ['typ' => $duplicateId]);
                Db::delete('typ', ['id' => $duplicateId]);
            }

            return $typId;
        }

        $payload = $legacy;
        unset($payload['id']);
        $payload['id'] = self::allocateLegacyTypId();

        if (Db::insert('typ', $payload) === false) {
            throw new RuntimeException('Nie udalo sie utworzyc wpisu typ: ' . $name);
        }

        $typId = (int) $payload['id'];
        $lastInsertId = Db::lastInsertId();
        if ($lastInsertId !== false && (int) $lastInsertId > 0) {
            $typId = (int) $lastInsertId;
        }

        if ($typId <= 0) {
            $created = Db::fetch(Db::select('typ', ['name' => $name], 'id', 'id DESC', '1'));
            $typId = is_array($created) ? (int) ($created['id'] ?? 0) : 0;
        }

        if ($typId <= 0) {
            throw new RuntimeException('Nie udalo sie zarejestrowac modulu w tabeli typ: ' . $name);
        }

        return $typId;
    }

    public static function allocateLegacyTypId(): int
    {
        $row = Db::fetch(Db::query('SELECT MAX(id) AS max_id FROM {prefix}typ'));
        $maxId = is_array($row) ? (int) ($row['max_id'] ?? 0) : 0;

        return max(1, $maxId + 1);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<string, mixed>|null
     */
    private static function pickPrimaryTypRow(array $rows): ?array
    {
        $fallback = null;

        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['id'])) {
                continue;
            }

            $rowId = (int) $row['id'];
            if ($rowId <= 0) {
                $fallback ??= $row;
                continue;
            }

            return $row;
        }

        return $fallback;
    }

    public static function dedupeAllRegistryRows(): int
    {
        $deleted = 0;
        $groups = Db::fetchAll(Db::query(
            'SELECT `name`, COUNT(*) AS cnt
             FROM {prefix}tipi_modules
             GROUP BY `name`
             HAVING cnt > 1'
        ));

        foreach ($groups as $group) {
            $name = trim((string) ($group['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $deleted += self::dedupeRegistryForName($name);
        }

        return $deleted;
    }

    public static function dedupeRegistryForName(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            return 0;
        }

        $deleted = 0;
        while (self::countRegistryRowsByName($name) > 1) {
            $beforeCount = self::countRegistryRowsByName($name);
            $statement = Db::query(
                'DELETE FROM {prefix}tipi_modules
                 WHERE `name` = ?
                 ORDER BY `id` ASC
                 LIMIT 1',
                [$name]
            );
            if ($statement === false) {
                break;
            }

            $afterCount = self::countRegistryRowsByName($name);
            if ($afterCount >= $beforeCount) {
                break;
            }

            $deleted += ($beforeCount - $afterCount);
        }

        return $deleted;
    }

    public static function ensureUniqueRegistryIndex(): bool
    {
        self::dedupeAllRegistryRows();

        $indexes = Db::fetchAll(Db::query('SHOW INDEX FROM {prefix}tipi_modules'));
        foreach ($indexes as $index) {
            if ((int) ($index['Non_unique'] ?? 1) === 0 && (string) ($index['Column_name'] ?? '') === 'name') {
                return true;
            }
        }

        if (self::hasRegistryDuplicateNames()) {
            return false;
        }

        return Db::query('ALTER TABLE {prefix}tipi_modules ADD UNIQUE KEY uniq_module_name (`name`)') !== false;
    }

    public static function hasRegistryDuplicateNames(): bool
    {
        $row = Db::fetch(Db::query(
            'SELECT COUNT(*) AS cnt FROM (
                SELECT `name`
                FROM {prefix}tipi_modules
                GROUP BY `name`
                HAVING COUNT(*) > 1
             ) AS duplicate_names'
        ));

        return is_array($row) && (int) ($row['cnt'] ?? 0) > 0;
    }

    private static function countRegistryRowsByName(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            return 0;
        }

        $row = Db::fetch(Db::query(
            'SELECT COUNT(*) AS cnt FROM {prefix}tipi_modules WHERE `name` = ?',
            [$name]
        ));

        return is_array($row) ? (int) ($row['cnt'] ?? 0) : 0;
    }

    private static function findRegistryRowId(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            return 0;
        }

        $row = Db::fetch(Db::query(
            'SELECT `id` FROM {prefix}tipi_modules WHERE `name` = ? ORDER BY `id` DESC LIMIT 1',
            [$name]
        ));
        if (!is_array($row)) {
            return 0;
        }

        return (int) ($row['id'] ?? $row['ID'] ?? 0);
    }

    /** @param array<string, int|string> $legacy */
    private static function syncCanonicalRegistry(
        string $name,
        string $displayName,
        string $version,
        int $typId,
        array $legacy
    ): void {
        self::dedupeRegistryForName($name);

        $data = [
            'name' => $name,
            'display_name' => $displayName,
            'version' => $version,
            'status' => ((string) ($legacy['status'] ?? '1') === '1') ? 'active' : 'inactive',
            'typ_id' => $typId,
            'manifest_path' => 'tipiadmin/tipi/local/' . $name . '/module.json',
            'panel_menu' => (string) ($legacy['submenu'] ?? ''),
            'icon' => (string) ($legacy['icon'] ?? 'fa-circle'),
            'sort' => (int) ($legacy['in_amenu'] ?? 0),
            'admin_view' => (int) ($legacy['view'] ?? 0),
            'site_type' => (int) ($legacy['typsite'] ?? 0),
        ];

        $existingId = self::findRegistryRowId($name);
        if ($existingId > 0) {
            Db::update('tipi_modules', $data, ['id' => $existingId]);
        } elseif (self::countRegistryRowsByName($name) > 0) {
            Db::update('tipi_modules', $data, ['name' => $name]);
        } else {
            Db::insert('tipi_modules', $data);
        }

        self::dedupeRegistryForName($name);
    }
}
