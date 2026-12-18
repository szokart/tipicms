<?php

declare(strict_types=1);

namespace Tipi\Security;

/**
 * Wspólne atrybuty ciasteczek oraz start sesji (HttpOnly, SameSite, Secure).
 */
final class SessionCookie
{
    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');
    }

    /**
     * @return array{expires:int, path:string, secure:bool, httponly:bool, samesite:'Lax'}
     */
    public static function options(int $expires): array
    {
        return [
            'expires' => $expires,
            'path' => '/',
            'secure' => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (!headers_sent()) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => self::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        @session_start();
    }
}
