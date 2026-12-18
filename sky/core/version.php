<?php

declare(strict_types=1);

/**
 * TIPIcms - single source of truth for system version.
 *
 * Reads the VERSION file from project root and exposes:
 *   - TIPI_VERSION       (string, e.g. "2.2.1") - canonical, used in templates/UI
 *   - TIPICMS_VERSION    (alias, used in roadmap/docs)
 *   - tipi_version()     (helper accessor)
 *   - tipi_version_info()(parsed major/minor/patch)
 *
 * Fallback: '2.2.1' if VERSION file is missing/unreadable.
 *
 * Loaded early by sky/air.php and tipiadmin/sky/air.php.
 *
 * @since 2.2.0
 */

if (!defined('TIPI_VERSION')) {
    $tipiVersionFallback = '2.2.1';
    $tipiVersionFile     = dirname(__DIR__, 2) . '/VERSION';
    $tipiVersionValue    = $tipiVersionFallback;

    if (is_file($tipiVersionFile) && is_readable($tipiVersionFile)) {
        $raw = trim((string) @file_get_contents($tipiVersionFile));
        // Accept SemVer: MAJOR.MINOR.PATCH with optional -prerelease and +build
        if ($raw !== '' && preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?(?:\+[0-9A-Za-z.-]+)?$/', $raw) === 1) {
            $tipiVersionValue = $raw;
        }
    }

    define('TIPI_VERSION', $tipiVersionValue);

    unset($tipiVersionFallback, $tipiVersionFile, $tipiVersionValue);
}

if (!defined('TIPICMS_VERSION')) {
    define('TIPICMS_VERSION', TIPI_VERSION);
}

if (!function_exists('tipi_version')) {
    /**
     * Get current TIPIcms version string.
     */
    function tipi_version(): string
    {
        return TIPI_VERSION;
    }
}

if (!function_exists('tipi_version_info')) {
    /**
     * Get parsed version components.
     *
     * @return array{major:int, minor:int, patch:int, prerelease:?string, build:?string, raw:string}
     */
    function tipi_version_info(): array
    {
        $raw = TIPI_VERSION;
        $info = [
            'major'      => 0,
            'minor'      => 0,
            'patch'      => 0,
            'prerelease' => null,
            'build'      => null,
            'raw'        => $raw,
        ];

        if (preg_match(
            '/^(\d+)\.(\d+)\.(\d+)(?:-([0-9A-Za-z.-]+))?(?:\+([0-9A-Za-z.-]+))?$/',
            $raw,
            $m
        ) === 1) {
            $info['major']      = (int) $m[1];
            $info['minor']      = (int) $m[2];
            $info['patch']      = (int) $m[3];
            $info['prerelease'] = $m[4] ?? null ?: null;
            $info['build']      = $m[5] ?? null ?: null;
        }

        return $info;
    }
}
