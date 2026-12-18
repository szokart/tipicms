<?php

declare(strict_types=1);

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR);
}

require_once dirname(__DIR__) . '/src/Tipi/Core/ComposerBootstrap.php';
\Tipi\Core\ComposerBootstrap::register(dirname(__DIR__), true);

$profilerPath = dirname(__DIR__) . '/src/Tipi/Core/Profiler.php';
if (file_exists($profilerPath)) {
    require_once $profilerPath;
    \Tipi\Core\Profiler::bootstrap(dirname(__DIR__));
    \Tipi\Core\Profiler::mark('air_start');
}

// Global TIPIcms version (single source of truth: /VERSION file)
require_once __DIR__ . '/core/version.php';

$adminUrlHelperPath = __DIR__ . '/core/admin_url.php';
if (file_exists($adminUrlHelperPath)) {
    require_once $adminUrlHelperPath;
}

$handlerPath = __DIR__ . '/core/error_handler.php';
if (file_exists($handlerPath)) {
    require_once $handlerPath;
    tipi_init_error_handler(dirname(__DIR__), defined('TIPI_DEBUG') ? TIPI_DEBUG : null);
}

$securityHeadersPath = __DIR__ . '/core/security_headers.php';
if (file_exists($securityHeadersPath)) {
    require_once $securityHeadersPath;
    tipi_send_security_headers(false);
}

$bootstrap250Path = __DIR__ . '/core/bootstrap_250.php';
if (file_exists($bootstrap250Path)) {
    require_once $bootstrap250Path;
}

if (class_exists(\Tipi\Core\Profiler::class, false)) {
    \Tipi\Core\Profiler::mark('core_bootstrap_loaded');
}

\Tipi\Core\CoreServices::register();

if (class_exists(\Tipi\Core\Profiler::class, false)) {
    \Tipi\Core\Profiler::mark('autoload_ready');
}
