<?php

declare(strict_types=1);

use Tipi\Core\ContentBuilder\Document;
use Tipi\Core\ContentBuilder\PreviewPage;

function tipiContentPreviewResponse(string $body, int $status = 200): never
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    echo $body;
    exit;
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($method !== 'POST') {
    tipiContentPreviewResponse('<p>Method not allowed</p>', 405);
}
if (!keyform::validateKey($_POST)) {
    tipiContentPreviewResponse('<p>Nieprawidlowy token bezpieczenstwa.</p>', 403);
}

$json = is_string($_POST['builder_document'] ?? null) ? $_POST['builder_document'] : '';
if ($json === '' || strlen($json) > 2097152) {
    tipiContentPreviewResponse('<p>Dokument podgladu jest pusty albo zbyt duzy.</p>', 400);
}

$document = Document::fromJson($json);
$rendererProfile = (string) ($_POST['renderer_profile'] ?? 'bootstrap_3');
$rendererProfile = $rendererProfile === 'bootstrap_5' ? 'bootstrap_5' : 'bootstrap_3';
$design = (string) ($sky['design'] ?? $sky['sky']['design'] ?? 'tipi');
$design = preg_replace('/[^a-zA-Z0-9_-]/', '', $design) ?: 'tipi';
$rootDir = dirname(__DIR__, 4);
if (!is_dir($rootDir . '/design/' . $design)) {
    $design = 'tipi';
}
$baseUrl = rtrim((string) ($sky['sky']['base_url'] ?? ''), '/');
$styles = [];

$bootstrapStyle = $rendererProfile === 'bootstrap_5'
    ? tipi_admin_path('panel/bootstrap/css/bootstrap.min.css')
    : '/assets/css/bootstrap.min.css';
if ($rendererProfile === 'bootstrap_5' && is_file(tipi_admin_fs_path('panel/bootstrap/css/bootstrap.min.css'))) {
    $styles[] = $baseUrl . $bootstrapStyle;
} elseif ($rendererProfile !== 'bootstrap_5' && is_file($rootDir . $bootstrapStyle)) {
    $styles[] = $baseUrl . $bootstrapStyle;
}

foreach (['style.css', 'main.css', 'responsive.css', 'theme.css'] as $style) {
    if (is_file($rootDir . '/design/' . $design . '/css/' . $style)) {
        $styles[] = $baseUrl . '/design/' . rawurlencode($design) . '/css/' . rawurlencode($style);
    }
}

$previewPagePath = $rootDir . '/src/Tipi/Core/ContentBuilder/PreviewPage.php';
if (!class_exists(PreviewPage::class, false) && is_file($previewPagePath)) {
    require_once $previewPagePath;
}
tipiContentPreviewResponse(PreviewPage::render($document, $styles, $rendererProfile));
