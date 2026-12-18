<?php

declare(strict_types=1);

namespace Tipi\Security;

/**
 * Wykrywa żądania do panelu wywołane z obcej strony (CSRF na akcjach GET).
 */
final class RequestOrigin
{
    private const READ_ONLY_ACTIONS = ['edit', 'new', 'info', 'str', 'ai', 'seo-files', 'image', 'settings', 'calendar'];

    /**
     * @param array<mixed> $server
     */
    public static function isForeign(array $server): bool
    {
        $site = strtolower((string) ($server['HTTP_SEC_FETCH_SITE'] ?? ''));
        if ($site !== '') {
            return $site === 'cross-site' || $site === 'same-site';
        }

        $referer = (string) ($server['HTTP_REFERER'] ?? '');
        if ($referer === '') {
            return false;
        }

        $refererHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($server['HTTP_HOST'] ?? '')));

        return $refererHost !== '' && $host !== '' && $refererHost !== $host;
    }

    /**
     * @param array<mixed> $server
     * @param array<mixed> $parameters segmenty adresu panelu
     */
    public static function shouldBlock(array $server, array $parameters): bool
    {
        if (!self::isForeign($server)) {
            return false;
        }

        if (strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            return true;
        }

        $action = strtolower(trim((string) ($parameters[1] ?? '')));

        return $action !== '' && !ctype_digit($action) && !in_array($action, self::READ_ONLY_ACTIONS, true);
    }
}
