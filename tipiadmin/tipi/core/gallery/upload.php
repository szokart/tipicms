<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('html_errors', '0');

if (!class_exists('CmsSettingsStore', false)) {
    $cmsSettingsPath = dirname(__DIR__, 4) . '/sky/core/cmssettings.php';
    if (is_file($cmsSettingsPath)) {
        require_once $cmsSettingsPath;
    }
}

if (!function_exists('galleryUploadJson')) {
    function galleryUploadJson(array $response, int $statusCode = 200): void
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('Pragma: no-cache');
        }
        $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false && defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        }
        echo $json !== false ? $json : '{"files":[{"error":"Upload response encoding failed"}]}';
        exit($statusCode >= 400 ? 1 : 0);
    }
}

if (!function_exists('galleryUploadLog')) {
    function galleryUploadLog(string $message, array $context = array()): void
    {
        $root = dirname(__DIR__, 4);
        $logDir = $root . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $line = array(
            'time' => date('Y-m-d H:i:s'),
            'message' => $message,
            'context' => $context,
        );
        @file_put_contents($logDir . '/gallery-upload-diag.log', json_encode($line, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
    }
}

galleryUploadLog('request_start', array(
    'request_method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
    'content_length' => $_SERVER['CONTENT_LENGTH'] ?? '',
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? '',
    'files_keys' => array_keys($_FILES),
));

set_exception_handler(static function (Throwable $e): void {
    galleryUploadLog('uncaught_exception', array(
        'class' => get_class($e),
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ));
    galleryUploadJson(array(
        'files' => array(
            array('error' => 'Upload error: ' . $e->getMessage())
        )
    ), 500);
});

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if (!$error) {
        return;
    }
    if (in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), true)) {
        galleryUploadLog('shutdown_fatal', $error);
        galleryUploadJson(array(
            'files' => array(
                array('error' => 'Upload fatal: ' . $error['message'])
            )
        ), 500);
    }
});

// Walidacja id folderu - tylko cyfry, zapobiega path traversal w upload_dir
$folder = isset($parameters[3]) ? (int) $parameters[3] : 0;
if ($folder <= 0) {
    galleryUploadJson(array(
        'files' => array(
            array('error' => 'Invalid folder id')
        )
    ), 400);
}

if (!class_exists('TipiImage', false)) {
    $tipiImagePath = dirname(__DIR__, 4) . '/sky/core/tipiimage.php';
    if (is_file($tipiImagePath)) {
        require_once $tipiImagePath;
    }
}

function galleryUploadRootDir(): string
{
    return dirname(__DIR__, 4);
}

function galleryUploadDir(int $folder): string
{
    return galleryUploadRootDir() . '/media/galerie/' . $folder . '/';
}

function galleryUploadBaseUrl(int $folder): string
{
    global $sky;

    if (isset($sky['sky']['base_url']) && $sky['sky']['base_url'] !== '') {
        return rtrim($sky['sky']['base_url'], '/') . '/media/galerie/' . $folder . '/';
    }

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . $host . '/media/galerie/' . $folder . '/';
}

function galleryUploadEndpointUrl(): string
{
    return strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?: '';
}

function galleryUploadAllowedExtensions(): array
{
    return array('jpg', 'jpeg', 'png', 'gif', 'webp');
}

function galleryUploadAllowedMimes(): array
{
    return array('image/jpeg', 'image/pjpeg', 'image/png', 'image/gif', 'image/webp');
}

function galleryUploadErrorMessage(int $code): string
{
    $map = array(
        1 => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
        2 => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
        3 => 'The uploaded file was only partially uploaded',
        4 => 'No file was uploaded',
        6 => 'Missing a temporary folder',
        7 => 'Failed to write file to disk',
        8 => 'A PHP extension stopped the file upload',
    );
    return $map[$code] ?? 'Upload failed';
}

function galleryUploadEnsureDirectory(string $uploadDir): void
{
    if (!is_dir($uploadDir)) {
        if (!@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Cannot create upload directory');
        }
    }
    if (!is_writable($uploadDir)) {
        throw new RuntimeException('Upload directory is not writable');
    }
    $htaccess = $uploadDir . '.htaccess';
    $expectedHtaccess = "<IfModule mod_mime.c>\n"
        . "  AddType image/webp .webp\n"
        . "</IfModule>\n"
        . "<FilesMatch \"\\.(php|phtml|phar|pl|py|jsp|asp|sh|cgi)$\">\n"
        . "  <IfModule mod_authz_core.c>\n"
        . "    Require all denied\n"
        . "  </IfModule>\n"
        . "  <IfModule !mod_authz_core.c>\n"
        . "    Order Allow,Deny\n"
        . "    Deny from all\n"
        . "  </IfModule>\n"
        . "</FilesMatch>\n";
    $currentHtaccess = is_file($htaccess) ? (string) @file_get_contents($htaccess) : '';
    if ($currentHtaccess === '' || strpos($currentHtaccess, 'php_flag engine off') !== false) {
        @file_put_contents(
            $htaccess,
            $expectedHtaccess
        );
    }
}

function galleryUploadSafeName(string $name): string
{
    $name = basename(str_replace("\0", '', $name));
    $name = trim($name);
    $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', $name);
    if ($name === null || $name === '') {
        $name = 'image';
    }
    return $name;
}

function galleryUploadUniqueName(string $uploadDir, string $name): string
{
    $info = pathinfo($name);
    $filename = $info['filename'] ?? 'image';
    $extension = isset($info['extension']) ? '.' . $info['extension'] : '';
    $candidate = $filename . $extension;
    $index = 1;
    while (is_file($uploadDir . $candidate)) {
        $candidate = $filename . ' (' . $index . ')' . $extension;
        $index++;
    }
    return $candidate;
}

function galleryUploadValidateFile(array $file): ?string
{
    if (!empty($file['error'])) {
        return galleryUploadErrorMessage((int) $file['error']);
    }
    $originalName = galleryUploadSafeName((string) ($file['name'] ?? ''));
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, galleryUploadAllowedExtensions(), true)) {
        return 'Filetype not allowed';
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return 'Uploaded file is missing';
    }
    if (!function_exists('getimagesize') || @getimagesize($file['tmp_name']) === false) {
        return 'Filetype not allowed';
    }
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = @finfo_file($finfo, $file['tmp_name']);
            if ($mime && !in_array($mime, galleryUploadAllowedMimes(), true)) {
                return 'Filetype not allowed';
            }
        }
    }
    return null;
}

function galleryUploadLoadSettings(int $galleryId): array
{
    $defaults = array(
        'ratio' => '4:3',
        'thumb_width' => 600,
        'full_width' => 1920,
        'quality' => 90,
    );

    try {
        $map = array(
            'gallery_thumb_ratio' => 'ratio',
            'gallery_thumb_width' => 'thumb_width',
            'gallery_full_width' => 'full_width',
            'gallery_webp_quality' => 'quality',
        );
        if (class_exists('CmsSettingsStore', false) && CmsSettingsStore::isAvailable()) {
            $values = CmsSettingsStore::getValues(array_keys($map), 'core', []);
            foreach ($values as $name => $value) {
                if (isset($map[$name])) {
                    $defaults[$map[$name]] = $value;
                }
            }
        }
    } catch (Throwable $e) {
    }

    if ($galleryId > 0) {
        try {
            $cols = Db::query("SHOW COLUMNS FROM {prefix}gallery LIKE 'thumb_ratio'");
            $hasCol = $cols && Db::fetch($cols);
            if ($hasCol) {
                $idCol = 'gallery_id';
                $check = Db::query("SHOW COLUMNS FROM {prefix}gallery LIKE 'gallery_id'");
                if (!$check || !Db::fetch($check)) {
                    $idCol = 'id';
                }
                $result = Db::select('gallery', array($idCol => (int) $galleryId), 'thumb_ratio');
                while ($row = Db::fetch($result)) {
                    if (!empty($row['thumb_ratio'])) {
                        $defaults['ratio'] = $row['thumb_ratio'];
                    }
                }
            }
        } catch (Throwable $e) {
        }
    }

    $defaults['thumb_width'] = max(64, (int) $defaults['thumb_width']);
    $defaults['full_width'] = max(320, (int) $defaults['full_width']);
    $defaults['quality'] = max(40, min(100, (int) $defaults['quality']));

    return $defaults;
}

function galleryUploadPreviewName(string $name): string
{
    $base = pathinfo($name, PATHINFO_FILENAME);
    return $base . '-thumb.webp';
}

function galleryUploadShouldSkipListEntry(string $name, array $existingNames): bool
{
    if ($name === '.htaccess') {
        return true;
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, galleryUploadAllowedExtensions(), true)) {
        return true;
    }
    $base = pathinfo($name, PATHINFO_FILENAME);
    if (substr($base, -6) === '-thumb') {
        return true;
    }
    if ($ext === 'webp') {
        foreach (array('jpg', 'jpeg', 'png', 'gif') as $otherExt) {
            if (isset($existingNames[$base . '.' . $otherExt])) {
                return true;
            }
        }
    }
    return false;
}

function galleryUploadFileObject(int $folder, string $name): array
{
    $uploadDir = galleryUploadDir($folder);
    $baseUrl = galleryUploadBaseUrl($folder);
    $filePath = $uploadDir . $name;
    $thumbName = galleryUploadPreviewName($name);
    $thumbPath = $uploadDir . $thumbName;
    $url = $baseUrl . rawurlencode($name);
    $thumbUrl = is_file($thumbPath) ? $baseUrl . rawurlencode($thumbName) : $url;

    return array(
        'name' => $name,
        'size' => is_file($filePath) ? (int) filesize($filePath) : 0,
        'url' => $url,
        'thumbnail_url' => $thumbUrl,
        'delete_url' => galleryUploadEndpointUrl() . '?file=' . rawurlencode($name),
        'delete_type' => 'DELETE',
    );
}

function galleryUploadListFiles(int $folder): array
{
    $uploadDir = galleryUploadDir($folder);
    if (!is_dir($uploadDir)) {
        return array();
    }
    $entries = @scandir($uploadDir);
    if (!$entries) {
        return array();
    }
    $existing = array();
    foreach ($entries as $entry) {
        $existing[$entry] = true;
    }
    $files = array();
    foreach ($entries as $entry) {
        if (galleryUploadShouldSkipListEntry($entry, $existing)) {
            continue;
        }
        if (!is_file($uploadDir . $entry)) {
            continue;
        }
        $files[] = galleryUploadFileObject($folder, $entry);
    }
    return array_values($files);
}

function galleryUploadProcessVariants(int $folder, string $name, array $settings): void
{
    if (!class_exists('TipiImage', false) || !TipiImage::isWebpSupported()) {
        return;
    }
    $result = TipiImage::processFile(galleryUploadDir($folder), $name, $settings);
    if (!$result['full'] || !$result['thumb']) {
        galleryUploadLog('postprocess_failed', array(
            'folder' => $folder,
            'name' => $name,
            'result' => $result,
        ));
    }
}

function galleryUploadHandlePost(int $folder): array
{
    $uploadDir = galleryUploadDir($folder);
    galleryUploadEnsureDirectory($uploadDir);
    $settings = galleryUploadLoadSettings($folder);

    if (!isset($_FILES['files'])) {
        return array('files' => array(array('error' => 'No file was uploaded')));
    }

    $upload = $_FILES['files'];
    $files = array();
    $tmpNames = $upload['tmp_name'] ?? null;
    $isMulti = is_array($tmpNames);
    $count = $isMulti ? count($tmpNames) : 1;

    for ($index = 0; $index < $count; $index++) {
        $file = array(
            'name' => $isMulti ? ($upload['name'][$index] ?? '') : ($upload['name'] ?? ''),
            'type' => $isMulti ? ($upload['type'][$index] ?? '') : ($upload['type'] ?? ''),
            'tmp_name' => $isMulti ? ($upload['tmp_name'][$index] ?? '') : ($upload['tmp_name'] ?? ''),
            'error' => $isMulti ? ($upload['error'][$index] ?? 0) : ($upload['error'] ?? 0),
            'size' => $isMulti ? ($upload['size'][$index] ?? 0) : ($upload['size'] ?? 0),
        );

        $error = galleryUploadValidateFile($file);
        if ($error !== null) {
            $files[] = array(
                'name' => galleryUploadSafeName((string) $file['name']),
                'size' => (int) $file['size'],
                'error' => $error,
            );
            continue;
        }

        $safeName = galleryUploadSafeName((string) $file['name']);
        $storedName = galleryUploadUniqueName($uploadDir, $safeName);
        $targetPath = $uploadDir . $storedName;

        if (!@move_uploaded_file($file['tmp_name'], $targetPath)) {
            $files[] = array(
                'name' => $safeName,
                'size' => (int) $file['size'],
                'error' => 'Failed to write uploaded file',
            );
            continue;
        }

        try {
            galleryUploadProcessVariants($folder, $storedName, $settings);
        } catch (Throwable $e) {
            galleryUploadLog('postprocess_exception', array(
                'folder' => $folder,
                'name' => $storedName,
                'message' => $e->getMessage(),
            ));
        }

        $files[] = galleryUploadFileObject($folder, $storedName);
    }

    return array('files' => $files);
}

function galleryUploadHandleDelete(int $folder): array
{
    $name = isset($_REQUEST['file']) ? basename(stripslashes((string) $_REQUEST['file'])) : '';
    if ($name === '') {
        return array('success' => false);
    }

    $uploadDir = galleryUploadDir($folder);
    $filePath = $uploadDir . $name;
    $success = is_file($filePath) && @unlink($filePath);
    if ($success) {
        $base = pathinfo($name, PATHINFO_FILENAME);
        foreach (array($base . '.webp', $base . '-thumb.webp') as $variant) {
            $variantPath = $uploadDir . $variant;
            if (is_file($variantPath)) {
                @unlink($variantPath);
            }
        }
    }

    return array('success' => $success);
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'OPTIONS' || $method === 'HEAD') {
    galleryUploadJson(array('files' => array()), 200);
}
if ($method === 'GET') {
    galleryUploadJson(array('files' => galleryUploadListFiles($folder)), 200);
}
if ($method === 'DELETE' || (isset($_REQUEST['_method']) && $_REQUEST['_method'] === 'DELETE')) {
    galleryUploadJson(galleryUploadHandleDelete($folder), 200);
}
if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
    galleryUploadJson(galleryUploadHandlePost($folder), 200);
}

galleryUploadJson(array('files' => array(array('error' => 'Method not allowed'))), 405);
