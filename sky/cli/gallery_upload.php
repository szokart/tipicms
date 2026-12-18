<?php
/**
 * Awaryjny uploader CLI dla galerii TIPIcms.
 *
 * Uzycie:
 *   php sky/cli/gallery_upload.php <gallery_id> <plik1> [plik2 ...]
 *   php sky/cli/gallery_upload.php 8 /tmp/oferta.png
 *
 * Skrypt:
 *  - dziala tylko z CLI,
 *  - kopiuje wskazane pliki do media/galerie/<id>/,
 *  - zachowuje bezpieczne nazwy i unikalnosc,
 *  - generuje .webp i -thumb.webp wedlug ustawien galerii,
 *  - wypisuje wynik dla kazdego pliku.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

if ($argc < 3) {
    fwrite(STDERR, "Uzycie: php sky/cli/gallery_upload.php <gallery_id> <plik1> [plik2 ...]\n");
    exit(1);
}

$galleryId = $argv[1] ?? '';
if (!ctype_digit((string) $galleryId) || (int) $galleryId <= 0) {
    fwrite(STDERR, "Nieprawidlowe gallery_id.\n");
    exit(1);
}
$galleryId = (int) $galleryId;

$inputFiles = array_slice($argv, 2);
if ($inputFiles === array()) {
    fwrite(STDERR, "Podaj przynajmniej jeden plik do wgrania.\n");
    exit(1);
}

$root = dirname(__DIR__, 2);

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', $root . DIRECTORY_SEPARATOR);
}

if (!class_exists('TipiImage', false)) {
    require_once $root . '/sky/core/tipiimage.php';
}

function out(string $label, $value = null): void
{
    if ($value === null) {
        fwrite(STDOUT, $label . "\n");
        return;
    }

    if (is_bool($value)) {
        $value = $value ? 'YES' : 'NO';
    } elseif (is_array($value)) {
        $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    fwrite(STDOUT, str_pad($label, 26, ' ') . ': ' . $value . "\n");
}

function loadDbConfig(string $root): array
{
    $dbConfigPath = $root . '/sky/core/xml/db.xml';
    if (!is_file($dbConfigPath)) {
        throw new RuntimeException('Brak pliku sky/core/xml/db.xml');
    }

    $xml = @simplexml_load_file($dbConfigPath);
    if ($xml === false || !isset($xml->db)) {
        throw new RuntimeException('Niepoprawny plik sky/core/xml/db.xml');
    }

    return [
        'host' => trim((string) ($xml->db->host ?? '')),
        'dbname' => trim((string) ($xml->db->dbname ?? '')),
        'username' => trim((string) ($xml->db->username ?? '')),
        'password' => (string) ($xml->db->password ?? ''),
        'prefix' => preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($xml->db->prefix ?? '')),
    ];
}

function connectPdo(array $db): PDO
{
    return new PDO(
        'mysql:host=' . $db['host'] . ';dbname=' . $db['dbname'] . ';charset=utf8mb4',
        $db['username'],
        $db['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}

function galleryTableMeta(PDO $pdo, string $table): array
{
    $stmt = $pdo->query('SHOW COLUMNS FROM `' . $table . '`');
    $columns = [];
    while ($row = $stmt->fetch()) {
        if (isset($row['Field'])) {
            $columns[] = $row['Field'];
        }
    }

    return [
        'columns' => $columns,
        'id' => in_array('gallery_id', $columns, true) ? 'gallery_id' : 'id',
        'name' => in_array('name', $columns, true) ? 'name' : 'nazwa',
        'ratio' => in_array('thumb_ratio', $columns, true) ? 'thumb_ratio' : null,
    ];
}

function ensureGalleryExists(PDO $pdo, string $table, array $meta, int $galleryId): array
{
    $selectCols = ['`' . $meta['id'] . '` AS gallery_id'];
    if ($meta['name']) {
        $selectCols[] = '`' . $meta['name'] . '` AS gallery_name';
    }
    if ($meta['ratio']) {
        $selectCols[] = '`' . $meta['ratio'] . '` AS thumb_ratio';
    }
    $sql = 'SELECT ' . implode(', ', $selectCols) . ' FROM `' . $table . '` WHERE `' . $meta['id'] . '` = :gallery_id LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':gallery_id' => $galleryId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Nie znaleziono galerii o id=' . $galleryId);
    }
    return $row;
}

function loadGallerySettings(PDO $pdo, string $prefix, string $galleryTable, string $idColumn, int $galleryId, ?string $ratioColumn): array
{
    $settings = [
        'ratio' => '4:3',
        'thumb_width' => 600,
        'full_width' => 1920,
        'quality' => 90,
    ];

    $skyTable = $prefix . 'sky';
    $query = "SELECT name, value FROM `{$skyTable}` WHERE name IN ('gallery_thumb_ratio','gallery_thumb_width','gallery_full_width','gallery_webp_quality')";
    foreach ($pdo->query($query) as $row) {
        if (($row['name'] ?? '') === 'gallery_thumb_ratio') {
            $settings['ratio'] = (string) $row['value'];
        }
        if (($row['name'] ?? '') === 'gallery_thumb_width') {
            $settings['thumb_width'] = (int) $row['value'];
        }
        if (($row['name'] ?? '') === 'gallery_full_width') {
            $settings['full_width'] = (int) $row['value'];
        }
        if (($row['name'] ?? '') === 'gallery_webp_quality') {
            $settings['quality'] = (int) $row['value'];
        }
    }

    if ($ratioColumn !== null) {
        $stmt = $pdo->prepare('SELECT `' . $ratioColumn . '` AS thumb_ratio FROM `' . $galleryTable . '` WHERE `' . $idColumn . '` = :gallery_id LIMIT 1');
        $stmt->execute([':gallery_id' => $galleryId]);
        $row = $stmt->fetch();
        if ($row && !empty($row['thumb_ratio'])) {
            $settings['ratio'] = (string) $row['thumb_ratio'];
        }
    }

    $settings['thumb_width'] = max(64, (int) $settings['thumb_width']);
    $settings['full_width'] = max(320, (int) $settings['full_width']);
    $settings['quality'] = max(40, min(100, (int) $settings['quality']));

    return $settings;
}

function safeFileName(string $path): string
{
    $name = basename($path);
    $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', $name);
    $name = trim((string) $name);
    return $name === '' ? 'image' : $name;
}

function uniqueFileName(string $dir, string $name): string
{
    $info = pathinfo($name);
    $filename = $info['filename'] ?? 'image';
    $extension = isset($info['extension']) ? '.' . $info['extension'] : '';
    $candidate = $filename . $extension;
    $index = 1;
    while (is_file($dir . DIRECTORY_SEPARATOR . $candidate)) {
        $candidate = $filename . ' (' . $index . ')' . $extension;
        $index++;
    }
    return $candidate;
}

function hostFromDbConfigPath(string $root): string
{
    $configPath = $root . '/sky/core/xml/konfiguracja.xml';
    if (!is_file($configPath)) {
        return '';
    }

    $xml = @simplexml_load_file($configPath);
    if ($xml === false || !isset($xml->sky->base_url)) {
        return '';
    }

    $host = parse_url(trim((string) $xml->sky->base_url), PHP_URL_HOST);
    return is_string($host) ? strtolower($host) : '';
}

function normalizeInputPath(string $path): string
{
    global $root;

    if ($path === '') {
        return $path;
    }

    if (preg_match('#^https?://#i', $path) === 1) {
        $urlHost = parse_url($path, PHP_URL_HOST);
        $urlPath = parse_url($path, PHP_URL_PATH);
        $projectHost = hostFromDbConfigPath($root);
        if (is_string($urlHost) && is_string($urlPath) && strtolower($urlHost) === $projectHost && strpos($urlPath, '/') === 0) {
            return rtrim($root, '/\\') . str_replace('/', DIRECTORY_SEPARATOR, $urlPath);
        }
        return $path;
    }

    $hasWindowsDrivePrefix = strlen($path) >= 3
        && ctype_alpha($path[0])
        && $path[1] === ':'
        && ($path[2] === '\\' || $path[2] === '/');

    if (strpos($path, '/tmp/') === 0 && is_file(rtrim($root, '/\\') . str_replace('/', DIRECTORY_SEPARATOR, $path))) {
        return rtrim($root, '/\\') . str_replace('/', DIRECTORY_SEPARATOR, $path);
    }

    if ($hasWindowsDrivePrefix || strpos($path, '/') === 0 || strpos($path, '\\\\') === 0) {
        return $path;
    }
    return rtrim((string) getcwd(), '/\\') . DIRECTORY_SEPARATOR . $path;
}

function openBaseDirList(): array
{
    $raw = trim((string) ini_get('open_basedir'));
    if ($raw === '') {
        return array();
    }
    $parts = preg_split('/' . preg_quote(PATH_SEPARATOR, '/') . '/', $raw);
    $paths = array();
    foreach ((array) $parts as $part) {
        $part = trim((string) $part);
        if ($part !== '') {
            $paths[] = rtrim(str_replace('\\', '/', $part), '/');
        }
    }
    return $paths;
}

function isWithinOpenBaseDir(string $path): bool
{
    $allowed = openBaseDirList();
    if ($allowed === array()) {
        return true;
    }

    $normalized = str_replace('\\', '/', $path);
    foreach ($allowed as $base) {
        if ($normalized === $base || strpos($normalized, $base . '/') === 0) {
            return true;
        }
    }

    return false;
}

function validateInputImage(string $path): string
{
    $path = normalizeInputPath($path);
    if (!isWithinOpenBaseDir($path)) {
        throw new RuntimeException('Plik jest poza open_basedir: ' . $path . ' | dozwolone: ' . implode(', ', openBaseDirList()));
    }

    if (!is_file($path)) {
        throw new RuntimeException('Brak pliku: ' . $path);
    }
    $realPath = realpath($path);
    if ($realPath !== false) {
        $path = $realPath;
    }
    if (!is_readable($path)) {
        throw new RuntimeException('Brak prawa odczytu: ' . $path);
    }
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
        throw new RuntimeException('Niedozwolone rozszerzenie: ' . $path);
    }
    if (@getimagesize($path) === false) {
        throw new RuntimeException('To nie jest poprawny obraz: ' . $path);
    }

    return $path;
}

function ensureTargetDir(string $dir): void
{
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Nie udalo sie utworzyc katalogu: ' . $dir);
    }
    if (!is_writable($dir)) {
        throw new RuntimeException('Katalog nie jest zapisywalny: ' . $dir);
    }

    $htaccess = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.htaccess';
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
        @file_put_contents($htaccess, $expectedHtaccess);
    }
}

try {
    out('TIPIcms gallery upload');
    out('time', date('Y-m-d H:i:s'));
    out('root', $root);
    out('cwd', getcwd());
    out('open_basedir', ini_get('open_basedir') ?: 'not set');
    out('gallery id', $galleryId);

    $db = loadDbConfig($root);
    $pdo = connectPdo($db);
    $galleryTable = $db['prefix'] . 'gallery';
    $meta = galleryTableMeta($pdo, $galleryTable);
    $galleryRow = ensureGalleryExists($pdo, $galleryTable, $meta, $galleryId);
    $settings = loadGallerySettings($pdo, $db['prefix'], $galleryTable, $meta['id'], $galleryId, $meta['ratio']);

    out('gallery row', $galleryRow);
    out('settings', $settings);

    $targetDir = $root . '/media/galerie/' . $galleryId;
    ensureTargetDir($targetDir);
    out('target dir', $targetDir);

    $hadError = false;

    foreach ($inputFiles as $inputPath) {
        try {
            $sourcePath = validateInputImage($inputPath);
            $safeName = safeFileName($sourcePath);
            $storedName = uniqueFileName($targetDir, $safeName);
            $targetPath = $targetDir . '/' . $storedName;

            if (!@copy($sourcePath, $targetPath)) {
                throw new RuntimeException('Nie udalo sie skopiowac pliku do galerii');
            }

            $variants = [
                'full' => false,
                'thumb' => false,
                'reason' => 'tipiimage_unavailable',
            ];
            if (class_exists('TipiImage', false) && TipiImage::isWebpSupported()) {
                $variants = TipiImage::processFile($targetDir, $storedName, $settings);
            }

            out('uploaded file', [
                'source' => $sourcePath,
                'stored' => $storedName,
                'size' => filesize($targetPath),
                'variants' => $variants,
            ]);
        } catch (Throwable $e) {
            $hadError = true;
            fwrite(STDERR, 'Blad dla pliku ' . $inputPath . ': ' . $e->getMessage() . "\n");
        }
    }

    exit($hadError ? 2 : 0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Blad: ' . $e->getMessage() . "\n");
    exit(1);
}
