<?php

declare(strict_types=1);

use Tipi\Core\ContentBuilder\MediaLibrary;
use Tipi\Security\RateLimiter;

function tipiContentMediaJson(array $payload, int $status = 200): never
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function tipiContentMediaAudit(string $event, string $url, array $context = []): void
{
    $path = dirname(__DIR__, 4) . '/src/Tipi/Admin/AuditLog.php';
    if (!class_exists(\Tipi\Admin\AuditLog::class, false) && is_file($path)) {
        require_once $path;
    }
    if (class_exists(\Tipi\Admin\AuditLog::class, false)) {
        \Tipi\Admin\AuditLog::record($event, 'media', $url, $context);
    }

    $webhooksPath = dirname(__DIR__, 4) . '/sky/core/webhooks.php';
    if (!class_exists('TipiWebhooks', false) && is_file($webhooksPath)) {
        require_once $webhooksPath;
    }
    if (class_exists('TipiWebhooks', false)) {
        TipiWebhooks::dispatch($event, array_merge($context, [
            'entity_type' => 'media',
            'entity_id' => $url,
        ]));
    }
}

try {
    $rootDir = dirname(__DIR__, 4);
    $mediaLibraryPath = $rootDir . '/src/Tipi/Core/ContentBuilder/MediaLibrary.php';
    if (!class_exists(MediaLibrary::class, false) && is_file($mediaLibraryPath)) {
        require_once $mediaLibraryPath;
    }
    $webpPath = $rootDir . '/sky/core/webp.php';
    if (is_file($webpPath)) {
        require_once $webpPath;
    }
    $library = new MediaLibrary($rootDir);
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

    if ($method === 'GET') {
        if (isset($_GET['usage'])) {
            tipiContentMediaJson(['usage' => $library->usage((string) $_GET['usage'])]);
        }
        tipiContentMediaJson($library->list(
            (string) ($_GET['q'] ?? ''),
            (int) ($_GET['page'] ?? 1),
            (int) ($_GET['limit'] ?? 24),
            (string) ($_GET['type'] ?? 'all'),
            (string) ($_GET['date'] ?? 'all')
        ));
    }

    if ($method !== 'POST') {
        tipiContentMediaJson(['error' => 'Method not allowed'], 405);
    }
    if (!keyform::validateKey($_POST)) {
        tipiContentMediaJson(['error' => 'Nieprawidlowy token bezpieczenstwa.'], 403);
    }
    if (Tipi::isAdminDemoAccess($_SESSION['tipi_admin_access'] ?? null)) {
        tipiContentMediaJson(['error' => 'Konto DEMO nie moze zmieniac biblioteki mediow.'], 403);
    }

    if (($_POST['action'] ?? '') === 'delete') {
        $deleted = $library->delete((string) ($_POST['url'] ?? ''));
        if (class_exists('logger')) {
            logger::addEvent(1, __FILE__, __LINE__, 'Content Builder media delete: ' . $deleted['url']);
        }
        tipiContentMediaAudit('content_builder.media_delete', $deleted['url']);
        tipiContentMediaJson(['item' => $deleted]);
    }
    if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
        tipiContentMediaJson(['error' => 'Nie wybrano obrazu.'], 400);
    }

    $rateLimiterPath = $rootDir . '/src/Tipi/Security/RateLimiter.php';
    if (!class_exists(RateLimiter::class, false) && is_file($rateLimiterPath)) {
        require_once $rateLimiterPath;
    }
    if (class_exists(RateLimiter::class, false)) {
        $limiter = new RateLimiter();
        $bucket = 'content-builder-upload:' . (int) ($_SESSION['tipi_admin_user_id'] ?? 0)
            . ':' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if ($limiter->tooManyAttempts($bucket, 20, 600)) {
            header('Retry-After: ' . max(1, $limiter->availableIn($bucket)));
            tipiContentMediaJson(['error' => 'Limit uploadu zostal przekroczony. Sprobuj ponownie pozniej.'], 429);
        }
        $limiter->hit($bucket, 600);
    }

    $item = $library->upload($_FILES['image']);
    if (class_exists('logger')) {
        logger::addEvent(1, __FILE__, __LINE__, 'Content Builder media upload: ' . $item['url']);
    }
    tipiContentMediaAudit('content_builder.media_upload', $item['url'], [
        'size' => $item['size'] ?? 0,
        'width' => $item['width'] ?? 0,
        'height' => $item['height'] ?? 0,
    ]);
    tipiContentMediaJson(['item' => $item], 201);
} catch (Throwable $e) {
    if (class_exists('logger')) {
        logger::addEvent(2, __FILE__, __LINE__, 'Content Builder media error: ' . $e->getMessage());
    }
    $status = str_contains($e->getMessage(), 'jest uzywany') ? 409 : 400;
    tipiContentMediaJson(['error' => $e->getMessage()], $status);
}
