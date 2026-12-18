<?php

declare(strict_types=1);

namespace Tipi\Security;

/**
 * Podpisane ciasteczko logowania do panelu: v1.<id>.<wygasa>.<hmac>.
 *
 * Podpis obejmuje hash hasła i keyx użytkownika, więc zmiana hasła albo
 * wylogowanie (nowy keyx) unieważnia wydane wcześniej ciasteczka.
 */
final class AdminAuthToken
{
    public const TTL_SECONDS = 2592000;

    public static function issue(int $userId, string $passwordHash, int $keyx, string $secret, int $now): string
    {
        $expires = $now + self::TTL_SECONDS;

        return 'v1.' . $userId . '.' . $expires . '.' . self::sign($userId, $expires, $passwordHash, $keyx, $secret);
    }

    /**
     * @return array{id:int, expires:int, signature:string}|null
     */
    public static function parse(string $token): ?array
    {
        if (preg_match('/^v1\.([1-9]\d{0,9})\.(\d{1,11})\.([a-f0-9]{64})$/D', $token, $matches) !== 1) {
            return null;
        }

        return ['id' => (int) $matches[1], 'expires' => (int) $matches[2], 'signature' => $matches[3]];
    }

    public static function verify(string $token, string $passwordHash, int $keyx, string $secret, int $now): bool
    {
        $parts = self::parse($token);
        if ($parts === null || $passwordHash === '' || $parts['expires'] <= $now) {
            return false;
        }

        $expected = self::sign($parts['id'], $parts['expires'], $passwordHash, $keyx, $secret);

        return hash_equals($expected, $parts['signature']);
    }

    private static function sign(int $userId, int $expires, string $passwordHash, int $keyx, string $secret): string
    {
        return hash_hmac('sha256', 'admin|' . $userId . '|' . $expires . '|' . $keyx . '|' . $passwordHash, $secret);
    }
}
