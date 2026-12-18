<?php

declare(strict_types=1);

if (!defined('TIPI_ROOT_DIR')) {
    define('TIPI_ROOT_DIR', dirname(__DIR__, 2));
}

require_once TIPI_ROOT_DIR . '/src/Tipi/Core/ComposerBootstrap.php';
\Tipi\Core\ComposerBootstrap::register(TIPI_ROOT_DIR, true);

$adminUrlHelper = TIPI_ROOT_DIR . '/sky/core/admin_url.php';
if (is_file($adminUrlHelper)) {
    require_once $adminUrlHelper;
}
