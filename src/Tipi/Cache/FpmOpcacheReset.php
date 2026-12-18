<?php

declare(strict_types=1);

namespace Tipi\Cache;

use RuntimeException;

final class FpmOpcacheReset
{
    public static function address(string $target): string
    {
        if (str_starts_with($target, '/') && !str_contains($target, "\0")) {
            return 'unix://' . $target;
        }
        if (preg_match('/^127\.0\.0\.1:([0-9]{1,5})$/D', $target, $match) === 1) {
            if ((int) $match[1] > 0 && (int) $match[1] <= 65535) {
                return 'tcp://' . $target;
            }
        }

        throw new RuntimeException('Podaj lokalny socket /ścieżka/php-fpm.sock albo 127.0.0.1:port.');
    }

    public function reset(string $root, string $target): void
    {
        $address = self::address($target);
        $token = bin2hex(random_bytes(32));
        $script = rtrim($root, '/\\') . '/sky/cli/.opcache-' . bin2hex(random_bytes(16)) . '.php';
        $handle = @fopen($script, 'x');
        if ($handle === false) {
            throw new RuntimeException('Nie można utworzyć pliku tymczasowego w sky/cli/.');
        }
        $failure = null;
        try {
            $source = str_replace('__TOKEN__', $token, <<<'PHP'
<?php
if (PHP_SAPI !== 'fpm-fcgi' || !hash_equals('__TOKEN__', (string) ($_SERVER['TIPI_RESET_TOKEN'] ?? ''))) {
    http_response_code(403);
    exit;
}
header('Content-Type: application/json');
echo json_encode(['ok' => function_exists('opcache_reset') && opcache_reset(), 'sapi' => PHP_SAPI]);
PHP);
            if (fwrite($handle, $source) !== strlen($source)) {
                throw new RuntimeException('Nie można zapisać skryptu resetowania OPcache.');
            }
            fclose($handle);
            // FPM może działać jako inny użytkownik tej samej instalacji.
            if (!chmod($script, 0644)) {
                throw new RuntimeException('Nie można ustawić praw pliku dla PHP-FPM.');
            }
            $response = (new FastCgiClient())->request($address, [
                'SCRIPT_FILENAME' => $script,
                'SCRIPT_NAME' => '/' . basename($script),
                'REQUEST_METHOD' => 'POST',
                'REQUEST_URI' => '/' . basename($script),
                'SERVER_PROTOCOL' => 'HTTP/1.1',
                'GATEWAY_INTERFACE' => 'CGI/1.1',
                'CONTENT_LENGTH' => '0',
                'TIPI_RESET_TOKEN' => $token,
            ]);
            $parts = preg_split('/\r?\n\r?\n/', $response, 2) ?: [];
            $result = json_decode($parts[1] ?? '', true);
            if (!is_array($result) || ($result['ok'] ?? false) !== true || ($result['sapi'] ?? '') !== 'fpm-fcgi') {
                throw new RuntimeException(
                    'PHP-FPM nie potwierdził resetu. Sprawdź OPcache, opcache.restrict_api, open_basedir i chroot.'
                );
            }
        } catch (\Throwable $exception) {
            $failure = $exception;
        }

        // Sprzątanie poza try/finally, aby błąd usuwania nie zgubił pierwotnego wyjątku.
        if (is_resource($handle)) {
            fclose($handle);
        }
        if (!unlink($script)) {
            throw new RuntimeException('Usuń plik tymczasowy po resecie: ' . $script, 0, $failure);
        }
        if ($failure !== null) {
            throw $failure;
        }
    }
}
