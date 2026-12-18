<?php

declare(strict_types=1);

namespace Tipi\Security;

/**
 * Szyfrowanie wrażliwych wartości w cms_settings (AES-256-GCM, klucz z AppSecret).
 *
 * Wartości zapisane jawnie przed 3.6.0 są odczytywane bez zmian i szyfrowane
 * przy następnym zapisie ustawień.
 */
final class SettingSecret
{
    public const KEYS = ['smtp_pass'];

    private const PREFIX = 'enc:v1:';

    public static function protect(string $plain, ?string $secret = null): string
    {
        if ($plain === '') {
            return '';
        }

        $nonce = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key($secret), OPENSSL_RAW_DATA, $nonce, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Nie udało się zaszyfrować ustawienia.');
        }

        return self::PREFIX . base64_encode($nonce . $tag . $cipher);
    }

    /**
     * Zwraca pusty napis, gdy wartości nie da się odszyfrować (inny sekret instancji).
     */
    public static function reveal(string $stored, ?string $secret = null): string
    {
        if (!str_starts_with($stored, self::PREFIX)) {
            return $stored;
        }

        $payload = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($payload === false || strlen($payload) < 29) {
            return '';
        }

        $plain = openssl_decrypt(
            substr($payload, 28),
            'aes-256-gcm',
            self::key($secret),
            OPENSSL_RAW_DATA,
            substr($payload, 0, 12),
            substr($payload, 12, 16)
        );

        return $plain === false ? '' : $plain;
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    public static function revealAll(array $values): array
    {
        foreach (self::KEYS as $key) {
            if (isset($values[$key]) && is_string($values[$key])) {
                $values[$key] = self::reveal($values[$key]);
            }
        }

        return $values;
    }

    private static function key(?string $secret): string
    {
        if ($secret === null) {
            require_once __DIR__ . '/AppSecret.php';
            $secret = AppSecret::get();
        }

        return hash_hmac('sha256', 'tipicms-settings-v1', $secret, true);
    }
}
