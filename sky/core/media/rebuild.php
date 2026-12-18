<?php

if (!class_exists('webp', false)) {
    $webpPath = dirname(__DIR__) . '/webp.php';
    if (is_file($webpPath)) {
        require_once $webpPath;
    }
}

if (!class_exists('webp', false)) {
    return;
}

$root = defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 3) . DIRECTORY_SEPARATOR;
$limit = getenv('TIPI_MEDIA_REBUILD_LIMIT');
$formats = getenv('TIPI_MEDIA_FORMATS');
$paths = getenv('TIPI_MEDIA_PATHS');

$pipeline = new webp();
$stats = $pipeline->rebuild($root, array(
    'roots' => $paths ? array_filter(array_map('trim', explode(',', (string) $paths))) : array('media', 'files', 'design'),
    'formats' => $formats ? array_filter(array_map('trim', explode(',', (string) $formats))) : webp::supportedFormats(),
    'limit' => $limit !== false ? (int) $limit : 50,
));

if (class_exists('logger', false)) {
    logger::addEvent(1, __FILE__, __LINE__, 'Media pipeline rebuild: ' . json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}
