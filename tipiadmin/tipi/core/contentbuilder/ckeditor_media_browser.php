<?php

declare(strict_types=1);

function tipiCkeditorMediaBrowserResponse(string $body, int $status = 200): never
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

if (!isset($_SESSION['tipi_admin_user_id']) || (int) $_SESSION['tipi_admin_user_id'] <= 0) {
    tipiCkeditorMediaBrowserResponse('<p>Wymagane logowanie do panelu.</p>', 403);
}

$mediaEndpoint = tipi_admin_url('settings/builder-media');
$keyform = keyform::getKf();
$isDemo = class_exists('Tipi', false) && Tipi::isAdminDemoAccess($_SESSION['tipi_admin_access'] ?? null);
$bootstrapCss = tipi_admin_path('panel/bootstrap/css/bootstrap.min.css');
$builderCss = tipi_admin_path('panel/dist/css/content-builder.css');
$pickerJs = tipi_admin_path('panel/js/tipi-ckeditor-media.js');
$pickerJsVersion = is_file(tipi_admin_fs_path('panel/js/tipi-ckeditor-media.js'))
    ? (string) filemtime(tipi_admin_fs_path('panel/js/tipi-ckeditor-media.js'))
    : '1';

ob_start();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Biblioteka mediów TIPIcms</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($bootstrapCss, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($builderCss, ENT_QUOTES, 'UTF-8'); ?>">
    <style>
        body {
            margin: 0;
            padding: 16px;
            background: #f4f6f9;
            font-family: "Source Sans Pro", "Segoe UI", sans-serif;
        }
        .tipi-ckeditor-media-shell {
            max-width: 1100px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #d2d6de;
            border-radius: 8px;
            padding: 16px;
        }
        .tipi-ckeditor-media-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
        }
        .tipi-ckeditor-media-header h1 {
            margin: 0;
            font-size: 1.25rem;
        }
        .tipi-media-dialog {
            position: static;
            display: block;
            background: transparent;
            padding: 0;
        }
        .tipi-media-dialog-panel {
            position: static;
            width: auto;
            max-width: none;
            max-height: none;
            box-shadow: none;
            border: 0;
            padding: 0;
        }
    </style>
</head>
<body>
<div class="tipi-ckeditor-media-shell" data-ckeditor-media-picker
     data-media-endpoint="<?php echo htmlspecialchars($mediaEndpoint, ENT_QUOTES, 'UTF-8'); ?>"
     data-keyform="<?php echo htmlspecialchars($keyform, ENT_QUOTES, 'UTF-8'); ?>"
     data-demo="<?php echo $isDemo ? '1' : '0'; ?>">
    <div class="tipi-ckeditor-media-header">
        <h1>Biblioteka mediów</h1>
        <div class="tipi-media-dialog-actions">
            <button type="button" class="btn btn-primary btn-sm" data-media-confirm disabled>Wybierz zdjęcie</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-media-close>Zamknij</button>
        </div>
    </div>

    <div class="tipi-media-dialog">
        <div class="tipi-media-dialog-panel" role="dialog" aria-modal="true" aria-label="Biblioteka mediów CKEditor">
            <div class="tipi-media-tools">
                <div data-media-search-controls>
                    <div class="input-group">
                        <input type="search" class="form-control" placeholder="Szukaj po nazwie" data-media-search>
                        <button type="button" class="btn btn-outline-secondary" data-media-search-button>Szukaj</button>
                    </div>
                    <div class="tipi-media-filters">
                        <select class="form-control" data-media-type aria-label="Typ pliku">
                            <option value="all">Wszystkie typy</option>
                            <option value="jpg">JPG</option>
                            <option value="png">PNG</option>
                            <option value="gif">GIF</option>
                            <option value="webp">WebP</option>
                            <option value="avif">AVIF</option>
                        </select>
                        <select class="form-control" data-media-date aria-label="Data modyfikacji">
                            <option value="all">Dowolna data</option>
                            <option value="day">Ostatnie 24 godziny</option>
                            <option value="week">Ostatni tydzień</option>
                            <option value="month">Ostatni miesiąc</option>
                        </select>
                    </div>
                </div>
                <?php if (!$isDemo): ?>
                <div data-media-upload-controls>
                    <div class="input-group">
                        <input type="file" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp,image/avif" data-media-file>
                        <button type="button" class="btn btn-primary" data-media-upload-button>Wyślij obraz</button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="alert alert-danger" data-media-error hidden></div>
            <div class="tipi-media-grid" data-media-grid></div>
            <div class="tipi-media-pagination">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-media-prev>Poprzednia</button>
                <span data-media-page></span>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-media-next>Następna</button>
            </div>
        </div>
    </div>
</div>
<script src="<?php echo htmlspecialchars($pickerJs . '?v=' . rawurlencode($pickerJsVersion), ENT_QUOTES, 'UTF-8'); ?>"></script>
</body>
</html>
<?php
tipiCkeditorMediaBrowserResponse((string) ob_get_clean());
