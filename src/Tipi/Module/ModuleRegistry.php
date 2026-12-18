<?php

declare(strict_types=1);

namespace Tipi\Module;

final class ModuleRegistry
{
    private const MANIFEST_FILE = 'module.json';
    private const LEGACY_INFO_FILE = 'module.info.php';

    /** @return array<string, array<string, mixed>> */
    public static function discover(?string $modulesPath = null): array
    {
        $modulesPath = $modulesPath ?? self::defaultModulesPath();
        if (!is_dir($modulesPath)) {
            return [];
        }

        $producer = static function () use ($modulesPath): array {
            $modules = [];
            $dirs = glob(rtrim($modulesPath, '\\/') . '/*', GLOB_ONLYDIR) ?: [];

            foreach ($dirs as $dir) {
                $moduleName = basename($dir);
                $manifest = self::loadManifest($dir, $moduleName);
                if ($manifest === null) {
                    continue;
                }

                $modules[$moduleName] = $manifest;
            }

            ksort($modules);

            return $modules;
        };

        try {
            return \Tipi\Cache::remember('module.registry.' . md5($modulesPath), 600, $producer, ['modules', 'config']);
        } catch (\Throwable $e) {
            return $producer();
        }
    }

    /** @return array<string, mixed>|null */
    public static function get(string $moduleName, ?string $modulesPath = null): ?array
    {
        $modules = self::discover($modulesPath);

        return $modules[$moduleName] ?? null;
    }

    /**
     * Manifest prosto z dysku, bez cache - dla instalacji i aktualizacji.
     *
     * @return array<string, mixed>|null
     */
    public static function load(string $moduleDirectory): ?array
    {
        $moduleDirectory = rtrim($moduleDirectory, '\\/');
        if (!is_dir($moduleDirectory)) {
            return null;
        }

        return self::loadManifest($moduleDirectory, basename($moduleDirectory));
    }

    public static function flushCache(): void
    {
        try {
            \Tipi\Cache::flushTags(['modules']);
        } catch (\Throwable $e) {
            // ignore
        }
    }

    private static function defaultModulesPath(): string
    {
        return tipi_admin_fs_path('tipi/local');
    }

    /** @return array<string, mixed>|null */
    private static function loadManifest(string $dir, string $moduleName): ?array
    {
        $jsonPath = $dir . '/' . self::MANIFEST_FILE;
        if (is_file($jsonPath)) {
            $raw = @file_get_contents($jsonPath);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return self::normalizeManifest($decoded, $dir, $moduleName, self::MANIFEST_FILE);
                }
            }
        }

        $legacyPath = $dir . '/' . self::LEGACY_INFO_FILE;
        if (is_file($legacyPath)) {
            $legacy = include $legacyPath;
            if (is_array($legacy)) {
                return self::normalizeLegacyManifest($legacy, $dir, $moduleName);
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $manifest
     * @return array<string, mixed>
     */
    private static function normalizeManifest(array $manifest, string $dir, string $moduleName, string $source): array
    {
        $name = (string) ($manifest['name'] ?? $moduleName);

        return [
            'name' => $name,
            'display_name' => (string) ($manifest['display_name'] ?? $name),
            'description' => (string) ($manifest['description'] ?? ''),
            'version' => (string) ($manifest['version'] ?? '1.0.0'),
            'requires' => is_array($manifest['requires'] ?? null) ? $manifest['requires'] : [],
            'panel_menu' => is_array($manifest['panel_menu'] ?? null) ? $manifest['panel_menu'] : [],
            'routes' => is_array($manifest['routes'] ?? null) ? $manifest['routes'] : [],
            'depends' => is_array($manifest['depends'] ?? null) ? $manifest['depends'] : [],
            'schema' => (int) ($manifest['schema'] ?? 0),
            'author' => (string) ($manifest['author'] ?? ''),
            'license' => (string) ($manifest['license'] ?? ''),
            'origin' => is_array($manifest['origin'] ?? null) ? $manifest['origin'] : [],
            'path' => $dir,
            'manifest_path' => $dir . '/' . $source,
            'manifest_type' => $source === self::MANIFEST_FILE ? 'json' : 'legacy',
        ];
    }

    /**
     * @param array<string, mixed> $legacy
     * @return array<string, mixed>
     */
    private static function normalizeLegacyManifest(array $legacy, string $dir, string $moduleName): array
    {
        $info = is_array($legacy['module_info'] ?? null) ? $legacy['module_info'] : [];

        $requirements = is_array($legacy['requirements'] ?? null) ? $legacy['requirements'] : [];

        return self::normalizeManifest([
            'name' => (string) ($info['name'] ?? $moduleName),
            'display_name' => (string) ($info['display_name'] ?? $moduleName),
            'description' => (string) ($info['description'] ?? ''),
            'version' => (string) ($info['version'] ?? '1.0.0'),
            'author' => (string) ($info['author'] ?? ''),
            'depends' => is_array($requirements['modules'] ?? null) ? $requirements['modules'] : [],
            'requires' => [
                'tipicms' => (string) ($info['min_tipicms_version'] ?? '2.0.0'),
            ],
        ], $dir, $moduleName, self::LEGACY_INFO_FILE);
    }
}
