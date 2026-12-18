<?php

if (!class_exists('TipiWebhooks', false)) {
    $path = dirname(__DIR__) . '/webhooks.php';
    if (is_file($path)) {
        require_once $path;
    }
}

if (!class_exists('TipiWebhooks', false)) {
    if (class_exists('logger', false)) {
        logger::addEvent(3, __FILE__, __LINE__, 'Webhooks: brak klasy TipiWebhooks.');
    }
    return;
}

$limit = getenv('TIPI_WEBHOOK_LIMIT');
$limit = ($limit !== false && $limit !== '') ? (int) $limit : 20;

try {
    $stats = TipiWebhooks::processQueue($limit);
    if (class_exists('logger', false)) {
        logger::addEvent(1, __FILE__, __LINE__, 'Webhooks queue: ' . json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
} catch (Throwable $e) {
    if (class_exists('logger', false)) {
        logger::addEvent(3, __FILE__, __LINE__, 'Webhooks queue error: ' . $e->getMessage());
    }
}
