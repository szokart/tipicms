<?php

declare(strict_types=1);

class SettingsRegistry
{
    /** @return array<string, mixed> */
    public static function all(int $ext = 1): array
    {
        if (class_exists('Wind')) {
            return Wind::getSky($ext);
        }

        return [];
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        if (class_exists('Wind')) {
            $value = Wind::getInfo($key);

            return $value !== null && $value !== '' ? $value : $default;
        }

        return $default;
    }
}
