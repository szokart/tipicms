<?php

declare(strict_types=1);

namespace Tipi\Api;

final class ApiAuth
{
    public const SCOPE = 'api';
    public const KEY_HASH = 'write_token';

    /** @var ?string Tylko testy jednostkowe. */
    private static ?string $testPlainToken = null;

    public static function extractTokenFromRequest(): ?string
    {
        $header = self::requestHeader('Authorization');
        if ($header !== null && preg_match('/^Bearer\s+(\S+)/i', $header, $matches) === 1) {
            return trim($matches[1]);
        }

        $apiKey = self::requestHeader('X-TIPI-Api-Key');
        if ($apiKey !== null && $apiKey !== '') {
            return $apiKey;
        }

        return null;
    }

    public static function authenticate(): bool
    {
        $token = self::extractTokenFromRequest();
        if ($token === null || $token === '') {
            return false;
        }

        if (self::$testPlainToken !== null) {
            return hash_equals(self::$testPlainToken, $token);
        }

        $hash = self::getStoredHash();
        if ($hash === null || $hash === '') {
            return false;
        }

        return password_verify($token, $hash);
    }

    public static function requireAuth(): void
    {
        if (!self::authenticate()) {
            ApiResponse::error('unauthorized', 'Wymagany poprawny token API.', 401, 0);
        }
    }

    public static function hasWriteToken(): bool
    {
        if (self::$testPlainToken !== null) {
            return true;
        }

        $hash = self::getStoredHash();

        return $hash !== null && $hash !== '';
    }

    public static function getStoredHash(): ?string
    {
        if (!class_exists('CmsSettingsStore', false) || !\CmsSettingsStore::isAvailable()) {
            return null;
        }

        $values = \CmsSettingsStore::getValues([self::KEY_HASH], self::SCOPE);

        $hash = trim((string) ($values[self::KEY_HASH] ?? ''));

        return $hash !== '' ? $hash : null;
    }

    /**
     * @return array{token: string, rotated_at: string}
     */
    public static function rotateWriteToken(): array
    {
        if (!class_exists('CmsSettingsStore', false) || !\CmsSettingsStore::isAvailable()) {
            throw new \RuntimeException('Magazyn ustawien CMS jest niedostepny.');
        }

        $plain = bin2hex(random_bytes(32));
        $hash = password_hash($plain, PASSWORD_DEFAULT) ?: throw new \RuntimeException('Nie udalo sie wygenerowac hasha tokenu API.');

        $saved = \CmsSettingsStore::save(
            self::KEY_HASH,
            $hash,
            [
                'value_type' => 'password',
                'label' => 'API write token hash',
                'is_public' => false,
            ],
            self::SCOPE
        );
        if ($saved === false) {
            throw new \RuntimeException('Nie udalo sie zapisac tokenu API.');
        }

        $rotatedAt = date('c');
        \CmsSettingsStore::save(
            'write_token_rotated_at',
            $rotatedAt,
            [
                'value_type' => 'string',
                'label' => 'API write token rotated at',
                'is_public' => false,
            ],
            self::SCOPE
        );

        return ['token' => $plain, 'rotated_at' => $rotatedAt];
    }

  /** @return array{configured: bool, rotated_at: ?string} */
    public static function status(): array
    {
        if (!class_exists('CmsSettingsStore', false) || !\CmsSettingsStore::isAvailable()) {
            return ['configured' => false, 'rotated_at' => null];
        }

        $values = \CmsSettingsStore::getValues(['write_token_rotated_at'], self::SCOPE, []);
        $rotatedAt = trim((string) ($values['write_token_rotated_at'] ?? ''));

        return [
            'configured' => self::hasWriteToken(),
            'rotated_at' => $rotatedAt !== '' ? $rotatedAt : null,
        ];
    }

    public static function forTestingConfigure(?string $plainToken): void
    {
        self::$testPlainToken = $plainToken;
    }

    private static function requestHeader(string $name): ?string
    {
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$serverKey]) && is_scalar($_SERVER[$serverKey])) {
            return trim((string) $_SERVER[$serverKey]);
        }

        if (!function_exists('getallheaders')) {
            return null;
        }

        $headers = getallheaders();
        if (!is_array($headers)) {
            return null;
        }

        foreach ($headers as $key => $value) {
            if (strcasecmp((string) $key, $name) === 0 && is_scalar($value)) {
                return trim((string) $value);
            }
        }

        return null;
    }
}
