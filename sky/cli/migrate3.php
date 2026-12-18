<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

$root = dirname(__DIR__, 2);

function out(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function err(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
}

function usage(): void
{
    out('TIPIcms 3.0 migrator / preflight');
    out('Uzycie: php sky/cli/migrate3.php [opcje]');
    out('  --check          walidacja PHP 8.4, composera i autoloadu (domyslnie)');
    out('  --yes            potwierdz wykonanie (gdy dodane kroki zapisu)');
    out('  --help           pokaz pomoc');
}

/** @return array{check:bool,yes:bool,help:bool} */
function parseArgs(array $argv): array
{
    $options = [
        'check' => false,
        'yes' => false,
        'help' => false,
    ];

    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--check') {
            $options['check'] = true;
            continue;
        }
        if ($arg === '--yes') {
            $options['yes'] = true;
            continue;
        }
        if ($arg === '--help' || $arg === '-h') {
            $options['help'] = true;
            continue;
        }

        throw new InvalidArgumentException('Nieznana opcja: ' . $arg);
    }

    if (!$options['check'] && !$options['help']) {
        $options['check'] = true;
    }

    return $options;
}

function readVersion(string $root): string
{
    $versionFile = $root . '/VERSION';
    if (!is_file($versionFile)) {
        return 'unknown';
    }

    return trim((string) file_get_contents($versionFile));
}

/** @return list<string> */
function runChecks(string $root): array
{
    $errors = [];

    if (version_compare(PHP_VERSION, '8.4.0', '<')) {
        $errors[] = 'PHP >= 8.4 wymagane (aktualnie: ' . PHP_VERSION . ').';
    }

    $vendorAutoload = $root . '/vendor/autoload.php';
    if (!is_file($vendorAutoload)) {
        $errors[] = 'Brak vendor/autoload.php. Uruchom: composer install';
    }

    if (!class_exists(\Tipi\Core\LegacyAutoloader::class)) {
        $errors[] = 'LegacyAutoloader nie jest zarejestrowany przez Composer.';
    }

    if (!class_exists(\Tipi\Core\Container::class)) {
        $errors[] = 'Brak klasy Tipi\\Core\\Container.';
    }

    $container = \Tipi\Core\CoreServices::register();
    foreach (
        [
            \Tipi\Core\CoreServices::SERVICE_DB,
            \Tipi\Core\CoreServices::SERVICE_CACHE,
            \Tipi\Core\CoreServices::SERVICE_SETTINGS,
            \Tipi\Core\CoreServices::SERVICE_MODULES,
        ] as $serviceId
    ) {
        if (!$container->has($serviceId)) {
            $errors[] = 'Brak usługi kontenera: ' . $serviceId;
        }
    }

    if (!function_exists('tipi_admin_url') || !function_exists('tipi_admin_path')) {
        $errors[] = 'Brak helperów tipi_admin_url() / tipi_admin_path().';
    }

    $legacyDuplicates = [
        'sky/core/tipiimage.class.php' => 'sky/core/tipiimage.php',
    ];
    foreach ($legacyDuplicates as $legacyRelative => $canonicalRelative) {
        $legacyPath = $root . '/' . $legacyRelative;
        $canonicalPath = $root . '/' . $canonicalRelative;
        if (!is_file($legacyPath) || !is_file($canonicalPath)) {
            continue;
        }
        $legacyBody = (string) @file_get_contents($legacyPath);
        if (str_contains($legacyBody, 'class TipiImage')) {
            $errors[] = 'Duplikat klasy TipiImage: usun ' . $legacyRelative
                . ' (kanoniczny plik: ' . $canonicalRelative . ').';
        }
    }

    $imageClassPath = $root . '/sky/core/image.class.php';
    if (is_file($imageClassPath)) {
        $imageClassBody = (string) @file_get_contents($imageClassPath);
        if (str_contains($imageClassBody, 'class TipiImage')
            && !str_contains($imageClassBody, 'require_once __DIR__ . \'/tipiimage.php\'')) {
            $errors[] = 'Nadpisz sky/core/image.class.php stubem z paczki 3.0.0 (duplikat klasy TipiImage).';
        }
    }

    $literalCheck = $root . '/scripts/ci/check-admin-url-literals.php';
    if (is_file($literalCheck)) {
        $output = [];
        $exitCode = 0;
        exec(PHP_BINARY . ' ' . escapeshellarg($literalCheck), $output, $exitCode);
        if ($exitCode !== 0) {
            $errors[] = 'Literalne /tipiadmin/ w core: ' . implode(' | ', $output);
        }
    }

    return $errors;
}

try {
    $options = parseArgs($argv);
} catch (InvalidArgumentException $e) {
    err($e->getMessage());
    usage();
    exit(1);
}

if ($options['help']) {
    usage();
    exit(0);
}

$version = readVersion($root);
out('TIPIcms migrate3 preflight (wersja docelowa: ' . $version . ')');

$errors = runChecks($root);

if ($errors === []) {
    out('OK: srodowisko spelnia wymagania TIPIcms 3.0.');
    out('- PHP ' . PHP_VERSION);
    out('- Composer autoload: vendor/autoload.php');
    out('- Kontener core: db, cache, settings, modules');
    out('- Brak literalnych URL /tipiadmin/ w core');
    exit(0);
}

err('Preflight 3.0 nie przeszedl:');
foreach ($errors as $error) {
    err('  - ' . $error);
}
exit(1);
