<?php
/**
 * Diagnostyka katalogow galerii TIPIcms.
 *
 * Uzycie:
 *   php sky/cli/gallery_diag.php
 *   php sky/cli/gallery_diag.php 8
 *   php sky/cli/gallery_diag.php 8 --create-target
 *
 * Skrypt:
 *  - dziala tylko z CLI,
 *  - nie zalezy od klasy Db ani bootstrapa admina,
 *  - pokazuje stan katalogow media/galerie,
 *  - sprawdza rekord galerii w DB,
 *  - potrafi opcjonalnie utworzyc brakujacy katalog docelowy.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

$root = dirname(__DIR__, 2);
$galleryId = null;
$createTarget = false;

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--create-target') {
        $createTarget = true;
        continue;
    }
    if ($galleryId === null && ctype_digit($arg)) {
        $galleryId = (int) $arg;
    }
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
        $value = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    fwrite(STDOUT, str_pad($label, 30, ' ') . ': ' . $value . "\n");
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

function getGallerySchema(PDO $pdo, string $table): array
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
    ];
}

function formatPerms(string $path): string
{
    $perms = @fileperms($path);
    if ($perms === false) {
        return 'n/a';
    }
    return substr(sprintf('%o', $perms), -4);
}

function statPath(string $label, string $path): void
{
    out($label . ' path', $path);
    out($label . ' exists', file_exists($path));
    out($label . ' is_dir', is_dir($path));
    out($label . ' writable', is_writable($path));
    if (file_exists($path)) {
        out($label . ' perms', formatPerms($path));
        out($label . ' owner', function_exists('posix_getpwuid') ? ((@posix_getpwuid((int) @fileowner($path))['name']) ?: @fileowner($path)) : @fileowner($path));
        out($label . ' group', function_exists('posix_getgrgid') ? ((@posix_getgrgid((int) @filegroup($path))['name']) ?: @filegroup($path)) : @filegroup($path));
    }
}

try {
    out('TIPIcms gallery diag');
    out('time', date('Y-m-d H:i:s'));
    out('php', PHP_VERSION);
    out('cwd', getcwd());
    out('script', __FILE__);
    out('root', $root);
    out('cli user', get_current_user());
    out('posix uid', function_exists('posix_geteuid') ? posix_geteuid() : 'n/a');

    $mediaDir = $root . '/media';
    $galleryBaseDir = $root . '/media/galerie';
    statPath('media', $mediaDir);
    statPath('gallery base', $galleryBaseDir);

    $probeDir = $galleryBaseDir . '/__diag_probe_' . date('Ymd_His') . '_' . getmypid();
    $probeCreated = false;
    if (is_dir($galleryBaseDir) && is_writable($galleryBaseDir)) {
        $probeCreated = @mkdir($probeDir, 0775, true) || is_dir($probeDir);
        out('probe mkdir', $probeCreated);
        if ($probeCreated && is_dir($probeDir)) {
            @rmdir($probeDir);
            out('probe cleanup', !file_exists($probeDir));
        }
    } else {
        out('probe mkdir', 'SKIPPED');
    }

    $db = loadDbConfig($root);
    $pdo = connectPdo($db);
    $galleryTable = $db['prefix'] . 'gallery';
    $schema = getGallerySchema($pdo, $galleryTable);
    out('gallery table', $galleryTable);
    out('gallery id column', $schema['id']);
    out('gallery name column', $schema['name']);

    $latestSql = 'SELECT `' . $schema['id'] . '` AS gallery_id, `' . $schema['name'] . '` AS gallery_name FROM `' . $galleryTable . '` ORDER BY `' . $schema['id'] . '` DESC LIMIT 5';
    $latest = $pdo->query($latestSql)->fetchAll();
    out('latest galleries', $latest);

    $effectiveGalleryId = $galleryId;
    if ($effectiveGalleryId === null && !empty($latest[0]['gallery_id'])) {
        $effectiveGalleryId = (int) $latest[0]['gallery_id'];
    }

    $galleryClassPath = tipi_admin_fs_path('tipi/core/gallery/gallery.class.php');
    out('gallery.class path', $galleryClassPath);
    out('gallery.class exists', is_file($galleryClassPath));
    if (is_file($galleryClassPath)) {
        $galleryClassBody = (string) @file_get_contents($galleryClassPath);
        out('gallery.class mtime', date('Y-m-d H:i:s', (int) @filemtime($galleryClassPath)));
        out('has ensureGalleryFolder', strpos($galleryClassBody, 'ensureGalleryFolder') !== false);
        out('has dirname media path', strpos($galleryClassBody, "dirname(__DIR__, 4) . '/media/galerie/'") !== false);
    }

    out('requested gallery id', $galleryId === null ? 'not provided' : $galleryId);
    out('effective gallery id', $effectiveGalleryId === null ? 'not resolved' : $effectiveGalleryId);

    if ($effectiveGalleryId !== null) {
        $stmt = $pdo->prepare(
            'SELECT * FROM `' . $galleryTable . '` WHERE `' . $schema['id'] . '` = :gallery_id LIMIT 1'
        );
        $stmt->execute([':gallery_id' => $effectiveGalleryId]);
        $row = $stmt->fetch();

        out('target gallery id', $effectiveGalleryId);
        out('target gallery found', (bool) $row);
        if ($row) {
            out('target gallery row', $row);
        }

        $targetDir = $galleryBaseDir . '/' . $effectiveGalleryId;
        statPath('target gallery dir', $targetDir);

        if ($createTarget) {
            $created = @mkdir($targetDir, 0775, true) || is_dir($targetDir);
            out('create target dir', $created);
            clearstatcache(true, $targetDir);
            statPath('target gallery dir', $targetDir);
        }
    } else {
        out('target gallery id', 'not resolved');
    }

    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Blad: ' . $e->getMessage() . "\n");
    exit(1);
}