<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', TIPI_ROOT_DIR . DIRECTORY_SEPARATOR);
}

foreach ([
    ROOT_DIR . 'sky/core/db.php',
    ROOT_DIR . 'sky/core/cmssettings.php',
    ROOT_DIR . 'sky/core/admin_url.php',
    ROOT_DIR . 'sky/core/speculationrules.php',
] as $file) {
    if (is_file($file)) {
        require_once $file;
    }
}

function speculation_usage(): void
{
    echo "TIPIcms Speculation Rules\n";
    echo "Uzycie: php sky/cli/speculation.php [--status|--rules]\n";
}

$mode = 'status';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--status') {
        $mode = 'status';
        continue;
    }
    if ($arg === '--rules') {
        $mode = 'rules';
        continue;
    }
    if ($arg === '--help' || $arg === '-h') {
        speculation_usage();
        exit(0);
    }

    fwrite(STDERR, 'Nieznana opcja: ' . $arg . PHP_EOL);
    speculation_usage();
    exit(1);
}

if (!class_exists('SpeculationRules', false)) {
    fwrite(STDERR, "Brak klasy SpeculationRules.\n");
    exit(1);
}

try {
    $payload = $mode === 'rules' ? SpeculationRules::buildRules() : SpeculationRules::status();
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Blad Speculation Rules: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
