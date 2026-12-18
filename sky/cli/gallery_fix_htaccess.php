<?php
/**
 * Naprawa .htaccess w katalogach galerii TIPIcms.
 *
 * Uzycie:
 *   php sky/cli/gallery_fix_htaccess.php
 *   php sky/cli/gallery_fix_htaccess.php 8
 *
 * Skrypt:
 *  - dziala tylko z CLI,
 *  - ustawia bezpieczny .htaccess bez php_flag engine off,
 *  - dodaje AddType dla image/webp,
 *  - naprawia jeden katalog galerii albo wszystkie katalogi media/galerie/*.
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

foreach (array_slice($argv, 1) as $arg) {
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
        $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    fwrite(STDOUT, str_pad($label, 24, ' ') . ': ' . $value . "\n");
}

function expectedGalleryHtaccess(): string
{
    return "<IfModule mod_mime.c>\n"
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
}

function fixGalleryDirectory(string $dir): array
{
    $htaccess = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.htaccess';
    $expected = expectedGalleryHtaccess();
    $before = is_file($htaccess) ? (string) @file_get_contents($htaccess) : '';

    $status = 'unchanged';
    if ($before !== $expected) {
        if (@file_put_contents($htaccess, $expected) === false) {
            throw new RuntimeException('Nie udalo sie zapisac ' . $htaccess);
        }
        $status = $before === '' ? 'created' : 'updated';
    }

    return array(
        'dir' => $dir,
        'htaccess' => $htaccess,
        'status' => $status,
    );
}

try {
    $baseDir = $root . '/media/galerie';
    if (!is_dir($baseDir)) {
        throw new RuntimeException('Brak katalogu media/galerie');
    }

    $targets = array();
    if ($galleryId !== null) {
        $dir = $baseDir . '/' . $galleryId;
        if (!is_dir($dir)) {
            throw new RuntimeException('Brak katalogu galerii: ' . $dir);
        }
        $targets[] = $dir;
    } else {
        $entries = @scandir($baseDir);
        if (!$entries) {
            throw new RuntimeException('Nie udalo sie odczytac media/galerie');
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || !ctype_digit($entry)) {
                continue;
            }
            $dir = $baseDir . '/' . $entry;
            if (is_dir($dir)) {
                $targets[] = $dir;
            }
        }
    }

    out('gallery htaccess fix');
    out('time', date('Y-m-d H:i:s'));
    out('base dir', $baseDir);
    out('target count', count($targets));

    foreach ($targets as $dir) {
        out('result', fixGalleryDirectory($dir));
    }

    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Blad: ' . $e->getMessage() . "\n");
    exit(1);
}