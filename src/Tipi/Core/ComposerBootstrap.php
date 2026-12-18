<?php

declare(strict_types=1);

namespace Tipi\Core;

use RuntimeException;

final class ComposerBootstrap
{
    public static function projectRoot(?string $baseDir = null): string
    {
        $root = $baseDir ?: dirname(__DIR__, 3);

        return rtrim(str_replace('\\', '/', $root), '/');
    }

    public static function autoloadPath(?string $baseDir = null): string
    {
        return self::projectRoot($baseDir) . '/vendor/autoload.php';
    }

    public static function register(?string $baseDir = null, bool $required = true): bool
    {
        $autoloadPath = self::autoloadPath($baseDir);
        if (!is_file($autoloadPath)) {
            if ($required) {
                throw new RuntimeException(
                    'TIPIcms 3.0+ wymaga katalogu vendor/. Uruchom: composer install'
                );
            }

            return false;
        }

        require_once $autoloadPath;

        return true;
    }
}
