<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit;
}
if ($argc !== 2 || !in_array($argv[1], ['--check', '--apply'], true)) {
    fwrite(STDERR, "Użycie: php sky/cli/newsletter.php --check | --apply\n");
    exit(2);
}

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', TIPI_ROOT_DIR . '/');
}
require_once ROOT_DIR . 'sky/core/db.php';
require_once ROOT_DIR . 'tipiadmin/tipi/core/newsletter/installer.php';

try {
    $installer = new NewsletterInstaller();
    $before = $installer->snapshot();
    echo 'Przed: ', json_encode($before, JSON_THROW_ON_ERROR), PHP_EOL;
    if ($argv[1] === '--check') {
        exit(0);
    }
    if (!$installer->install()) {
        throw new RuntimeException(implode("\n", $installer->getErrors()));
    }
    $after = $installer->snapshot();
    echo 'Po: ', json_encode($after, JSON_THROW_ON_ERROR), PHP_EOL;
    if ($before !== $after) {
        throw new RuntimeException('Zmiana liczników. Wstrzymaj wysyłkę i sprawdź kopię bazy.');
    }
    echo "Newsletter 1.2.0 gotowy. Liczniki zgodne.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
