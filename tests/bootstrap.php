<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__);

require_once $rootDir . '/src/Tipi/Core/ComposerBootstrap.php';
\Tipi\Core\ComposerBootstrap::register($rootDir, false);

$composerAutoload = $rootDir . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

require_once $rootDir . '/src/Tipi/Api/bootstrap.php';

require_once $rootDir . '/sky/core/admin_url.php';

$legacyFiles = [
    $rootDir . '/sky/core/cache/CacheInterface.php',
    $rootDir . '/sky/core/cache/ApcuCache.php',
    $rootDir . '/sky/core/cache/FileCache.php',
    $rootDir . '/sky/core/cache/TaggedCache.php',
    $rootDir . '/sky/core/cache/FullPageCache.php',
    $rootDir . '/sky/core/webhooks.php',
    $rootDir . '/sky/core/backup.php',
];
foreach ($legacyFiles as $legacyFile) {
    if (is_file($legacyFile)) {
        require_once $legacyFile;
    }
}

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', $rootDir . DIRECTORY_SEPARATOR);
}
