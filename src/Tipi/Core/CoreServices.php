<?php

declare(strict_types=1);

namespace Tipi\Core;

use Tipi\Cache\Facade as CacheFacade;
use Tipi\Module\ModuleRegistry;
use RuntimeException;

/**
 * Rejestracja usług core w kontenerze DI.
 */
final class CoreServices
{
    public const SERVICE_DB = 'db';
    public const SERVICE_CACHE = 'cache';
    public const SERVICE_SETTINGS = 'settings';
    public const SERVICE_MODULES = 'modules';

    public static function register(?Container $container = null): Container
    {
        $container ??= Container::instance();

        if ($container->has(self::SERVICE_DB)) {
            return $container;
        }

        $container->singleton(self::SERVICE_DB, static function (): string {
            self::ensureLegacyClass('Db', 'sky/core/db.php');

            return 'Db';
        });

        $container->singleton(self::SERVICE_CACHE, static function (): \CacheInterface {
            return CacheFacade::driver();
        });

        $container->singleton(self::SERVICE_SETTINGS, static function (): string {
            return Settings::class;
        });

        $container->singleton(self::SERVICE_MODULES, static function (): string {
            return ModuleRegistry::class;
        });

        return $container;
    }

    private static function ensureLegacyClass(string $class, string $relativePath): void
    {
        if (class_exists($class, false)) {
            return;
        }

        $root = defined('ROOT_DIR')
            ? rtrim((string) ROOT_DIR, '\\/')
            : dirname(__DIR__, 3);
        $path = $root . '/' . ltrim($relativePath, '/');

        if (!is_file($path)) {
            throw new RuntimeException('Brak pliku legacy core: ' . $relativePath);
        }

        require_once $path;
    }
}
