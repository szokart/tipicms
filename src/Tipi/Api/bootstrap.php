<?php

declare(strict_types=1);

/**
 * Fallback PSR-4 dla Tipi\Api, gdy vendor/composer nie ma jeszcze zaktualizowanego autoloadu.
 */
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'Tipi\\Api\\')) {
        return;
    }

    $relative = substr($class, strlen('Tipi\\Api\\'));
    $path = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});
