#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * CI: wykrywa literalne ścieżki URL /tipiadmin/ w core (TIPIcms 3.0+).
 * Dozwolone: komentarze, admin_url.php, pliki .htaccess, tipiadmin/tipi/local.
 */

$root = dirname(__DIR__, 2);

$scanDirs = [
    $root . '/sky',
    $root . '/src',
    $root . '/tipi/core',
    $root . '/tipiadmin/tipi/core',
    $root . '/tipiadmin/panel',
    $root . '/tipiadmin/sky',
];

$allowFiles = [
    realpath($root . '/sky/core/admin_url.php') ?: '',
];

$violations = [];

foreach ($scanDirs as $dir) {
    if (!is_dir($dir)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }

        $path = $fileInfo->getPathname();
        if (!str_ends_with($path, '.php')) {
            continue;
        }

        if (str_contains($path, DIRECTORY_SEPARATOR . 'tipiadmin' . DIRECTORY_SEPARATOR . 'tipi' . DIRECTORY_SEPARATOR . 'local' . DIRECTORY_SEPARATOR)) {
            continue;
        }

        $real = realpath($path) ?: $path;
        if (in_array($real, $allowFiles, true)) {
            continue;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            continue;
        }

        foreach ($lines as $lineNo => $line) {
            $trimmed = ltrim($line);
            if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '*') || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (!preg_match('/[\'"`]\/tipiadmin\//', $line)) {
                continue;
            }

            if (str_contains($line, 'tipi_admin_fs_') || str_contains($line, 'tipi_admin_path(')) {
                continue;
            }

            $violations[] = str_replace($root . DIRECTORY_SEPARATOR, '', $path) . ':' . ($lineNo + 1) . ': ' . trim($line);
        }
    }
}

if ($violations !== []) {
    fwrite(STDERR, "Znaleziono literalne URL /tipiadmin/ w core:\n");
    foreach ($violations as $violation) {
        fwrite(STDERR, '  - ' . $violation . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "OK: brak literalnych URL /tipiadmin/ w core.\n");
exit(0);
