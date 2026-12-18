<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
}

require_once ROOT_DIR . 'sky/core/db.php';
require_once ROOT_DIR . 'sky/core/readmodels.php';

function readmodels_usage(): void
{
    echo "TIPIcms read-models\n";
    echo "Uzycie: php sky/cli/readmodels.php [--status|--rebuild|--model=<menu|posts|gallery|sitemap>] [--dirty]\n";
}

$options = [
    'status' => false,
    'rebuild' => false,
    'model' => null,
    'dirty' => false,
    'help' => false,
];

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--status') {
        $options['status'] = true;
        continue;
    }
    if ($arg === '--rebuild') {
        $options['rebuild'] = true;
        continue;
    }
    if ($arg === '--dirty') {
        $options['dirty'] = true;
        continue;
    }
    if ($arg === '--help' || $arg === '-h') {
        $options['help'] = true;
        continue;
    }
    if (str_starts_with($arg, '--model=')) {
        $options['model'] = substr($arg, 8);
        continue;
    }

    fwrite(STDERR, 'Nieznana opcja: ' . $arg . PHP_EOL);
    readmodels_usage();
    exit(1);
}

try {
    if ($options['help']) {
        readmodels_usage();
        exit(0);
    }

    if ($options['dirty']) {
        ReadModels::markDirty(['menu', 'posts', 'gallery', 'sitemap']);
        echo "Oznaczono read-modele jako dirty.\n";
    }

    if ($options['rebuild']) {
        if ($options['model'] !== null) {
            $count = ReadModels::rebuild((string) $options['model']);
            echo 'Odbudowano model ' . $options['model'] . ': ' . $count . " rekordow.\n";
        } else {
            foreach (ReadModels::rebuildAll() as $model => $count) {
                echo 'Odbudowano model ' . $model . ': ' . $count . " rekordow.\n";
            }
        }
    }

    if ($options['status'] || (!$options['dirty'] && !$options['rebuild'])) {
        $status = ReadModels::status();
        echo json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Blad read-modeli: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
