<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Dostęp tylko z CLI.');
}

use Tipi\Cache\FileCacheCleaner;
use Tipi\Cache\FpmOpcacheReset;

try {
    $files = false;
    $opcache = false;
    $dryRun = false;
    $yes = false;
    $fpm = null;
    foreach (array_slice($argv, 1) as $argument) {
        switch ($argument) {
            case '--files':
                $files = true;
                break;
            case '--opcache':
                $opcache = true;
                break;
            case '--dry-run':
                $dryRun = true;
                break;
            case '--yes':
                $yes = true;
                break;
            case '--help':
            case '-h':
                echo "TIPIcms — cache CLI (3.3.0)\n"
                    . "php sky/cli/cache.php --files [--dry-run | --yes]\n"
                    . "php sky/cli/cache.php --opcache --fpm=/run/php/php8.4-fpm.sock [--dry-run | --yes]\n"
                    . "Można połączyć --files i --opcache. FPM: socket Unix albo 127.0.0.1:port.\n"
                    . "--files: zawartość cache/ i tmp/, z zachowaniem plików ochronnych.\n"
                    . "--opcache: reset pamięci OPcache PHP-FPM; może obejmować inne strony tej instancji.\n"
                    . "APCu, Redis i dyskowy opcache.file_cache nie są czyszczone.\n";
                exit(0);
            default:
                if (str_starts_with($argument, '--fpm=')) {
                    $fpm = substr($argument, 6);
                } else {
                    throw new InvalidArgumentException('Nieznana opcja: ' . $argument);
                }
        }
    }
    if (!$files && !$opcache) {
        throw new InvalidArgumentException('Wybierz --files lub --opcache. Pomoc: --help.');
    }
    if ($opcache && ($fpm === null || $fpm === '')) {
        throw new InvalidArgumentException('--opcache wymaga --fpm; CLI nie resetuje OPcache strony.');
    }
    if (!$opcache && $fpm !== null) {
        throw new InvalidArgumentException('--fpm wymaga --opcache.');
    }
    if ($fpm !== null) {
        FpmOpcacheReset::address($fpm);
    }
    if (!$dryRun && !$yes) {
        throw new InvalidArgumentException('Dodaj --yes albo sprawdź plan przez --dry-run.');
    }
    if ($files) {
        $counts = (new FileCacheCleaner())->clear(TIPI_ROOT_DIR, $dryRun);
        echo ($dryRun ? 'Plan plików: ' : 'Usunięte pliki: ') . json_encode($counts) . PHP_EOL;
    }
    if ($opcache && $fpm !== null) {
        echo 'OPcache PHP-FPM: ' . $fpm . ' (cała współdzielona pamięć OPcache)' . PHP_EOL;
        if (!$dryRun) {
            (new FpmOpcacheReset())->reset(TIPI_ROOT_DIR, $fpm);
            echo "PHP-FPM przyjął reset OPcache.\n";
        }
    }
    echo $dryRun ? "DRY-RUN OK — bez zmian.\n" : "CACHE OK\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Błąd: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
