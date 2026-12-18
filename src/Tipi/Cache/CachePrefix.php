<?php

declare(strict_types=1);

namespace Tipi\Cache;

final class CachePrefix
{
    public static function forSite(string $baseUrl, string $installationPath): string
    {
        $identity = self::normalizeSiteUrl($baseUrl);
        if ($identity === '') {
            $identity = 'path:' . str_replace('\\', '/', rtrim($installationPath, '\\/'));
        }

        $slug = strtolower((string) parse_url($identity, PHP_URL_HOST));
        if ($slug === '') {
            $slug = 'site';
        }

        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? 'site';
        $slug = trim($slug, '-');
        $slug = $slug !== '' ? substr($slug, 0, 40) : 'site';

        return 'tipicms:site:' . $slug . ':' . substr(hash('sha256', $identity), 0, 16);
    }

    public static function normalizeOverride(string $prefix): string
    {
        $prefix = trim($prefix);

        if ($prefix === '' || preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,119}$/', $prefix) !== 1) {
            return '';
        }

        return $prefix;
    }

    private static function normalizeSiteUrl(string $baseUrl): string
    {
        $baseUrl = rtrim(trim($baseUrl), '/');
        $parts = parse_url($baseUrl);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return '';
        }

        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return '';
        }

        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        $path = isset($parts['path']) ? rtrim((string) $parts['path'], '/') : '';

        return $scheme . '://' . $host . $port . $path;
    }
}
