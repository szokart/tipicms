<?php

declare(strict_types=1);

$coreDir = __DIR__;

$bootstrapFiles = [
    '/cache/FullPageCache.php',
    '/cmssettings.php',
    '/seo.php',
    '/readmodels.php',
    '/api.php',
    '/speculationrules.php',
    '/contentbuilder.php',
    '/registry/MenuRegistry.php',
    '/registry/SettingsRegistry.php',
    '/registry/GalleryRegistry.php',
    '/registry/PageRegistry.php',
];

foreach ($bootstrapFiles as $relativePath) {
    $fullPath = $coreDir . $relativePath;
    if (is_file($fullPath)) {
        require_once $fullPath;
        continue;
    }

    // Do not break the whole frontend on partial deployments.
    error_log('[TIPI bootstrap_250] Missing optional file: ' . $fullPath);
}

$resolveCacheDriver = static function (): string {
    $driver = '';

    if (defined('TIPI_CACHE_DRIVER')) {
        $driver = (string) TIPI_CACHE_DRIVER;
    }

    if ($driver === '' && isset($_SERVER['TIPI_CACHE_DRIVER'])) {
        $driver = (string) $_SERVER['TIPI_CACHE_DRIVER'];
    }

    if ($driver === '') {
        $envDriver = getenv('TIPI_CACHE_DRIVER');
        if ($envDriver !== false) {
            $driver = (string) $envDriver;
        }
    }

    if ($driver === '') {
        $iniDriver = get_cfg_var('tipi.cache_driver');
        if ($iniDriver !== false) {
            $driver = (string) $iniDriver;
        }
    }

    $normalized = strtolower(trim($driver));

    return in_array($normalized, ['file', 'apcu', 'redis'], true) ? $normalized : 'file';
};

if ($resolveCacheDriver() === 'redis') {
    foreach (['/cache/CacheInterface.php', '/cache/RedisCache.php'] as $relativePath) {
        $fullPath = $coreDir . $relativePath;
        if (is_file($fullPath)) {
            require_once $fullPath;
            continue;
        }

        error_log('[TIPI bootstrap_250] Missing Redis dependency: ' . $fullPath);
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        if (class_exists(\Tipi\Core\Escape::class)) {
            return \Tipi\Core\Escape::html($value);
        }

        if ($value === null) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
