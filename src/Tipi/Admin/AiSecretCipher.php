<?php

declare(strict_types=1);

namespace Tipi\Admin;

use RuntimeException;

final class AiSecretCipher
{
    private const PREFIX = '<?php exit; ?>' . "\n";

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(true), OPENSSL_RAW_DATA, $nonce, $tag);
        if ($cipher === false) {
            throw new RuntimeException('Nie udało się zabezpieczyć klucza API.');
        }

        return 'v1:' . base64_encode($nonce . $tag . $cipher);
    }

    public static function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, 'v1:')) {
            throw new RuntimeException('Nieznany format zapisanego klucza API.');
        }
        $payload = base64_decode(substr($stored, 3), true);
        if ($payload === false || strlen($payload) < 29) {
            throw new RuntimeException('Zapisany klucz API jest uszkodzony.');
        }

        $plain = openssl_decrypt(substr($payload, 28), 'aes-256-gcm', self::key(false), OPENSSL_RAW_DATA, substr($payload, 0, 12), substr($payload, 12, 16));
        if ($plain === false) {
            throw new RuntimeException('Nie można odczytać klucza API. Sprawdź plik klucza szyfrowania.');
        }

        return $plain;
    }

    private static function key(bool $create): string
    {
        $environmentKey = getenv('TIPI_AI_ENCRYPTION_KEY');
        if (is_string($environmentKey) && $environmentKey !== '') {
            $decoded = base64_decode($environmentKey, true);
            if ($decoded === false || strlen($decoded) !== 32) {
                throw new RuntimeException('TIPI_AI_ENCRYPTION_KEY musi zawierać 32 bajty zakodowane base64.');
            }

            return $decoded;
        }

        $path = dirname(__DIR__, 3) . '/sky/core/xml/ai-webmaster.key.php';
        if ($create && !is_file($path)) {
            $handle = @fopen($path, 'x');
            if ($handle !== false) {
                try {
                    @chmod($path, 0600);
                    $content = self::PREFIX . base64_encode(random_bytes(32)) . "\n";
                    if (fwrite($handle, $content) !== strlen($content)) {
                        throw new RuntimeException('Nie udało się zapisać klucza szyfrowania AI.');
                    }
                } finally {
                    fclose($handle);
                }
            }
        }

        $content = @file_get_contents($path);
        if (!is_string($content) || !str_starts_with($content, self::PREFIX)) {
            throw new RuntimeException('Brak poprawnego pliku klucza szyfrowania AI w sky/core/xml.');
        }
        $key = base64_decode(trim(substr($content, strlen(self::PREFIX))), true);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('Plik klucza szyfrowania AI jest uszkodzony.');
        }

        return $key;
    }
}
