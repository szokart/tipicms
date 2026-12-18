<?php

$projectRoot = dirname(__DIR__, 2);

require_once $projectRoot . '/src/Tipi/Core/ComposerBootstrap.php';
\Tipi\Core\ComposerBootstrap::register($projectRoot, true);
\Tipi\Core\LegacyAutoloader::preferAdminPaths();

$profilerPath = dirname(__DIR__, 2) . '/src/Tipi/Core/Profiler.php';
if (file_exists($profilerPath)) {
    require_once $profilerPath;
    \Tipi\Core\Profiler::bootstrap(dirname(__DIR__, 2));
    \Tipi\Core\Profiler::mark('admin_air_start');
}

// Global TIPIcms version (single source of truth: /VERSION file in project root)
require_once dirname(__DIR__, 2) . '/sky/core/version.php';

$adminUrlHelperPath = dirname(__DIR__, 2) . '/sky/core/admin_url.php';
if (file_exists($adminUrlHelperPath)) {
    require_once $adminUrlHelperPath;
}

// Centralny handler błędów (logi: /var/log)
$handlerPath = dirname(__DIR__, 2) . '/sky/core/error_handler.php';
if (file_exists($handlerPath)) {
    require_once $handlerPath;
    tipi_init_error_handler(dirname(__DIR__, 2), defined('TIPI_DEBUG') ? TIPI_DEBUG : null);
}

// Naglowki bezpieczenstwa (X-Frame-Options, nosniff, Referrer-Policy, ...)
$securityHeadersPath = dirname(__DIR__, 2) . '/sky/core/security_headers.php';
if (file_exists($securityHeadersPath)) {
    require_once $securityHeadersPath;
    tipi_send_security_headers(true);
}

// Preload krytycznych klas z głównego systemu
if (file_exists("../sky/core/wind.php")) {
    require_once("../sky/core/wind.php");
}
if (file_exists("../sky/core/db.php")) {
    require_once("../sky/core/db.php");
}
if (file_exists("../sky/core/readmodels.php")) {
    require_once("../sky/core/readmodels.php");
}
if (file_exists("../sky/core/contentbuilder.php")) {
    require_once("../sky/core/contentbuilder.php");
}
if (file_exists("../sky/core/keyform.php")) {
    require_once("../sky/core/keyform.php");
}
if (file_exists("../sky/core/tipi.php")) {
    require_once("../sky/core/tipi.php");
}

if (class_exists(\Tipi\Core\Profiler::class, false)) {
    \Tipi\Core\Profiler::mark('admin_core_bootstrap_loaded');
}

\Tipi\Core\CoreServices::register();

if (class_exists(\Tipi\Core\Profiler::class, false)) {
    \Tipi\Core\Profiler::mark('admin_autoload_ready');
}

// Aliasy kompatybilności wstecznej - KRYTYCZNE dla działania panelu admin
if (!class_exists('wind') && class_exists('Wind')) {
    class_alias('Wind', 'wind');
}
if (!class_exists('db') && class_exists('Db')) {
    class_alias('Db', 'db');
}
if (!class_exists('keyform') && class_exists('Keyform')) {
    class_alias('Keyform', 'keyform');
}
if (!class_exists('tipi') && class_exists('Tipi')) {
    class_alias('Tipi', 'tipi');
}
