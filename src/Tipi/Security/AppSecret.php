<?php

declare(strict_types=1);

namespace Tipi\Security;

use RuntimeException;

/**
 * Sekret instancji do podpisywania ciasteczek i tokenów formularzy.
 *
 * Kolejność źródeł: TIPI_APP_SECRET, plik sky/core/xml/app-secret.key.php
 * (tworzony przy pierwszym użyciu), a na instalacjach z katalogiem tylko
 * do odczytu skrót konfiguracji bazy (db.xml).
 */
final class AppSecret
{
    private const PREFIX = '<?php exit; ?>' . "\n";

    private static ?string $cached = null;

    public static function get(): string
    {
        if (self::$cached !== null) {
            return self::$cached;
        }

        $environment = getenv('TIPI_APP_SECRET');
        if (is_string($environment) && strlen($environment) >= 32) {
            return self::$cached = hash('sha256', $environment);
        }

        $directory = dirname(__DIR__, 3) . '/sky/core/xml';

        return self::$cached = self::fromDirectory($directory);
    }

    public static function fromDirectory(string $directory): string
    {
        $path = $directory . '/app-secret.key.php';

        if (!is_file($path) && is_dir($directory)) {
            $handle = @fopen($path, 'x');
            if ($handle !== false) {
                @chmod($path, 0600);
                fwrite($handle, self::PREFIX . bin2hex(random_bytes(32)) . "\n");
                fclose($handle);
            }
        }

        $content = @file_get_contents($path);
        if (is_string($content) && str_starts_with($content, self::PREFIX)) {
            $secret = trim(substr($content, strlen(self::PREFIX)));
            if (strlen($secret) === 64 && ctype_xdigit($secret)) {
                return $secret;
            }
        }

        $databaseConfig = @file_get_contents($directory . '/db.xml');
        if (is_string($databaseConfig) && $databaseConfig !== '') {
            return hash('sha256', 'tipicms-app-secret|' . $databaseConfig);
        }

        throw new RuntimeException('Brak sekretu instancji: ustaw TIPI_APP_SECRET lub zapewnij zapis do sky/core/xml.');
    }
}
