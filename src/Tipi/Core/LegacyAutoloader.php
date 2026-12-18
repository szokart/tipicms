<?php

declare(strict_types=1);

namespace Tipi\Core;

use Throwable;

/**
 * Autoloader legacy klas TIPIcms (moduły, sky/core, tipi/core).
 * Rejestrowany wyłącznie przez Composer (TIPIcms 3.0+).
 */
final class LegacyAutoloader
{
    private const ADMIN_DIR = 'tipiadmin';

    private static bool $registered = false;

    private static bool $adminPreferred = false;

    /** @var array<string, bool|string> */
    private static array $loadedClasses = [];

    /** @var list<string> */
    private static array $searchPaths = [];

    /** @var list<string> */
    private static array $fileExtensions = ['.php', '.class.php'];

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;
        self::setupSearchPaths();
        // Po Composer PSR-4; bez prepend — vendor (PHPUnit, PHPStan) ładuje się pierwszy.
        spl_autoload_register([self::class, 'autoload'], true, false);
    }

    /**
     * Panel admin ładuje klasy z tipiadmin/* przed sky/core (jak dawniej tipiautoload).
     */
    public static function preferAdminPaths(): void
    {
        self::$adminPreferred = true;
        self::setupSearchPaths();
    }

    public static function autoload(string $className): void
    {
        // Klasy z namespace obsługuje Composer (PSR-4 / classmap vendor).
        if (str_contains($className, '\\')) {
            return;
        }

        if (isset(self::$loadedClasses[$className])) {
            return;
        }

        if (class_exists($className, false) || interface_exists($className, false) || trait_exists($className, false)) {
            self::$loadedClasses[$className] = true;

            return;
        }

        $filePath = self::findClassFile($className);

        if ($filePath !== null && self::loadFile($filePath)) {
            self::$loadedClasses[$className] = $filePath;

            return;
        }

        self::legacyAutoload($className);
    }

    private static function setupSearchPaths(): void
    {
        $root = rtrim(
            defined('ROOT_DIR') ? (string) ROOT_DIR : dirname(__DIR__, 3) . '/',
            '/\\'
        );

        $sitePaths = [
            $root . '/sky/local/',
            $root . '/tipi/local/',
            $root . '/sky/core/',
            $root . '/tipi/core/',
            $root . '/src/',
        ];

        $adminPaths = [
            self::adminSubPath('tipi/local/'),
            self::adminSubPath('tipi/core/'),
            self::adminSubPath('sky/local/'),
            self::adminSubPath('sky/core/'),
        ];

        self::$searchPaths = self::$adminPreferred
            ? array_merge($adminPaths, $sitePaths)
            : array_merge($sitePaths, $adminPaths);
    }

    private static function adminSubPath(string $suffix): string
    {
        $root = defined('ROOT_DIR')
            ? rtrim((string) ROOT_DIR, '\\/')
            : dirname(__DIR__, 3);

        return $root . '/' . self::ADMIN_DIR . '/' . ltrim($suffix, '/');
    }

    private static function findClassFile(string $className): ?string
    {
        return self::findPsr4File($className)
            ?? self::findLegacyFile($className)
            ?? self::findDirectFile($className);
    }

    private static function findPsr4File(string $className): ?string
    {
        $relativePath = str_replace(['\\', '_'], '/', $className) . '.php';

        foreach (self::$searchPaths as $basePath) {
            $fullPath = $basePath . $relativePath;
            if (!is_file($fullPath)) {
                continue;
            }
            // Windows uznaje index.php za Index.php. Takie pliki legacy muszą
            // przejść przez findDirectFile z uwzględnieniem kolejności katalogów.
            if (DIRECTORY_SEPARATOR === '\\' && basename((string) realpath($fullPath)) !== basename($fullPath)) {
                continue;
            }
            return $fullPath;
        }

        return null;
    }

    private static function findLegacyFile(string $className): ?string
    {
        $class = strtolower($className);
        $parts = explode('_', $class);

        if (count($parts) !== 2) {
            return null;
        }

        $module = $parts[0];
        $classFile = $parts[1];

        $patterns = [
            "{$module}/{$classFile}",
            "{$module}/{$classFile}.php",
            "{$module}/{$classFile}.class.php",
            $classFile,
            $classFile . '.php',
            $classFile . '.class.php',
        ];

        foreach (self::$searchPaths as $basePath) {
            foreach ($patterns as $pattern) {
                $fullPath = $basePath . $pattern;
                if (is_file($fullPath)) {
                    return $fullPath;
                }
            }
        }

        return null;
    }

    private static function findDirectFile(string $className): ?string
    {
        $class = strtolower($className);

        foreach (self::$searchPaths as $basePath) {
            foreach (self::$fileExtensions as $extension) {
                $fullPath = $basePath . $class . $extension;
                if (self::isLoadableCandidate($fullPath, $extension)) {
                    return $fullPath;
                }

                $subdirPath = $basePath . $class . '/' . $class . $extension;
                if (self::isLoadableCandidate($subdirPath, $extension)) {
                    return $subdirPath;
                }
            }
        }

        return null;
    }

    private static function isLoadableCandidate(string $path, string $extension): bool
    {
        if (!is_file($path)) {
            return false;
        }

        if ($extension === '.class.php' && @filesize($path) === 0) {
            return false;
        }

        // Gdy istnieje kanoniczny *.php, nie ładuj duplikatu *.class.php (np. tipiimage).
        if ($extension === '.class.php') {
            $plainPhp = preg_replace('/\.class\.php$/', '.php', $path);
            if (is_string($plainPhp) && is_file($plainPhp) && @filesize($plainPhp) > 0) {
                return false;
            }
        }

        return true;
    }

    private static function legacyAutoload(string $className): void
    {
        $class = strtolower($className);
        $tabcheck = explode('_', $class);
        $rootDir = defined('ROOT_DIR') ? rtrim((string) ROOT_DIR, '/\\') : '';

        $file = '/' . $class . '.class.php';

        if (count($tabcheck) === 2) {
            $file = '/' . $tabcheck[0] . '/' . $tabcheck[1] . '.php';
        }

        $sitePaths = [
            $rootDir . '/sky/local' . $file,
            $rootDir . '/sky/core' . $file,
            $rootDir . '/tipi/local/' . $class . $file,
            $rootDir . '/tipi/core/' . $class . $file,
        ];

        $adminPaths = [
            self::adminSubPath('sky/local' . $file),
            self::adminSubPath('sky/core' . $file),
            self::adminSubPath('tipi/local/' . $class . $file),
            self::adminSubPath('tipi/core/' . $class . $file),
        ];

        $checkPaths = self::$adminPreferred
            ? array_merge($adminPaths, $sitePaths)
            : array_merge($sitePaths, $adminPaths);

        foreach ($checkPaths as $path) {
            if (is_file($path)) {
                self::loadFile($path);
                self::$loadedClasses[$className] = $path;

                return;
            }
        }
    }

    private static function loadFile(string $filePath): bool
    {
        if (!is_file($filePath)) {
            return false;
        }

        try {
            require_once $filePath;

            return true;
        } catch (Throwable $e) {
            self::handleError($filePath, 'Failed to load file: ' . $e->getMessage());

            return false;
        }
    }

    private static function handleError(string $context, string $message): void
    {
        $errorMsg = 'LegacyAutoloader [' . $context . ']: ' . $message;

        if (class_exists('logger', false)) {
            \logger::addEvent(1, __FILE__, __LINE__, $errorMsg);

            return;
        }

        error_log($errorMsg);

        if (defined('TIPI_DEBUG') && constant('TIPI_DEBUG')) {
            echo $errorMsg . "\n";
        }
    }
}
