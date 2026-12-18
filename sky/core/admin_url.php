<?php

declare(strict_types=1);

if (!function_exists('tipi_normalize_admin_slug')) {
    function tipi_normalize_admin_slug(?string $slug): string
    {
        $slug = trim((string) $slug);
        $slug = trim($slug, '/');
        if ($slug === '' || preg_match('/^[A-Za-z0-9_-]+$/', $slug) !== 1) {
            return 'tipiadmin';
        }

        return $slug;
    }
}

if (!function_exists('tipi_admin_slug')) {
    function tipi_admin_slug(): string
    {
        global $sky;

        $configured = $sky['sky']['admin_slug'] ?? ($sky['sky']['admin'] ?? 'tipiadmin');
        return tipi_normalize_admin_slug(is_scalar($configured) ? (string) $configured : 'tipiadmin');
    }
}

if (!function_exists('tipi_admin_path')) {
    function tipi_admin_path(?string $path = null): string
    {
        $normalizedPath = trim((string) $path, '/');
        $basePath = '/' . tipi_admin_slug();

        return $normalizedPath === '' ? $basePath : $basePath . '/' . $normalizedPath;
    }
}

if (!function_exists('tipi_admin_url')) {
    function tipi_admin_url(?string $path = null): string
    {
        global $sky;

        $baseUrl = isset($sky['sky']['base_url']) ? rtrim((string) $sky['sky']['base_url'], '/') : '';
        $adminPath = tipi_admin_path($path);

        return $baseUrl !== '' ? $baseUrl . $adminPath : $adminPath;
    }
}

if (!function_exists('tipi_admin_fs_root')) {
    /**
     * Fizyczna ścieżka katalogu panelu (niezależna od admin_slug w URL).
     */
    function tipi_admin_fs_root(): string
    {
        $root = defined('ROOT_DIR')
            ? rtrim((string) ROOT_DIR, '\\/')
            : dirname(__DIR__, 2);

        return $root . '/tipiadmin';
    }
}

if (!function_exists('tipi_admin_fs_path')) {
    function tipi_admin_fs_path(string $relative = ''): string
    {
        $normalized = trim($relative, '/');

        return $normalized === ''
            ? tipi_admin_fs_root()
            : tipi_admin_fs_root() . '/' . $normalized;
    }
}

if (!function_exists('tipi_is_admin_request_uri')) {
    function tipi_is_admin_request_uri(?string $uri = null): bool
    {
        $uri = $uri ?? (string) ($_SERVER['REQUEST_URI'] ?? '');
        $path = (string) parse_url($uri, PHP_URL_PATH);
        $firstSegment = trim((string) strtok(trim($path, '/'), '/'));

        if ($firstSegment === '') {
            return false;
        }

        return in_array($firstSegment, [tipi_admin_slug(), 'tipiadmin'], true);
    }
}