<?php

declare(strict_types=1);

namespace Tipi\Security;

/**
 * Losowy identyfikator przeglądarki, z którym wiązane są tokeny formularzy.
 *
 * Trzymany w osobnym ciasteczku, aby token nie przepadał po wygaśnięciu sesji PHP
 * (długa edycja treści w panelu).
 */
final class CsrfNonce
{
    public const COOKIE = 'tipi_csrf';

    private static ?string $current = null;

    public static function get(): string
    {
        $cookie = $_COOKIE[self::COOKIE] ?? null;
        if (self::isValid($cookie)) {
            return $cookie;
        }

        if (self::$current === null) {
            $stored = $_SESSION[self::COOKIE] ?? null;
            self::$current = self::isValid($stored) ? $stored : bin2hex(random_bytes(32));
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION[self::COOKIE] = self::$current;
        }

        if (!headers_sent() && PHP_SAPI !== 'cli') {
            setcookie(self::COOKIE, self::$current, SessionCookie::options(time() + 31536000));
        }

        return self::$current;
    }

    /**
     * @phpstan-assert-if-true string $value
     */
    private static function isValid(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[a-f0-9]{64}$/D', $value) === 1;
    }
}
