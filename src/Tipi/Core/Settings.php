<?php

declare(strict_types=1);

namespace Tipi\Core;

final class Settings
{
    public static function get(string $key, ?string $default = null): ?string
    {
        self::loadLegacyRegistry();

        return class_exists('SettingsRegistry', false)
            ? \SettingsRegistry::get($key, $default)
            : $default;
    }

    /** @return array<string, mixed> */
    public static function all(int $extension = 1): array
    {
        self::loadLegacyRegistry();

        return class_exists('SettingsRegistry', false) ? \SettingsRegistry::all($extension) : [];
    }

    private static function loadLegacyRegistry(): void
    {
        if (class_exists('SettingsRegistry', false)) {
            return;
        }
        $path = dirname(__DIR__, 3) . '/sky/core/registry/SettingsRegistry.php';
        if (is_file($path)) {
            require_once $path;
        }
    }
}
