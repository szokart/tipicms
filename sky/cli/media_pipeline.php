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

require_once ROOT_DIR . 'sky/core/webp.php';

function media_pipeline_usage(): void
{
    echo "TIPIcms media pipeline\n";
    echo "Uzycie: php sky/cli/media_pipeline.php --rebuild [--path=media,files,design] [--formats=webp,avif] [--limit=100]\n";
}

$options = array(
    'rebuild' => false,
    'path' => 'media,files,design',
    'formats' => implode(',', webp::supportedFormats()),
    'limit' => '0',
    'help' => false,
);

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--rebuild') {
        $options['rebuild'] = true;
        continue;
    }
    if ($arg === '--help' || $arg === '-h') {
        $options['help'] = true;
        continue;
    }
    if (str_starts_with($arg, '--') && str_contains($arg, '=')) {
        [$key, $value] = explode('=', substr($arg, 2), 2);
        if (array_key_exists($key, $options)) {
            $options[$key] = $value;
            continue;
        }
    }

    fwrite(STDERR, 'Nieznana opcja: ' . $arg . PHP_EOL);
    media_pipeline_usage();
    exit(1);
}

if ($options['help'] || !$options['rebuild']) {
    media_pipeline_usage();
    exit($options['help'] ? 0 : 1);
}

$pipeline = new webp();
$stats = $pipeline->rebuild(ROOT_DIR, array(
    'roots' => array_filter(array_map('trim', explode(',', (string) $options['path']))),
    'formats' => array_filter(array_map('trim', explode(',', (string) $options['formats']))),
    'limit' => (int) $options['limit'],
));

echo json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
