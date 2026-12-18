<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Tipi\Module\ManifestValidator;
use Tipi\Module\ModuleRegistry;
use Tipi\Module\ModuleScaffold;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$root = TIPI_ROOT_DIR;
$modulesPath = tipi_admin_fs_path('tipi/local');
$arguments = array_slice($argv, 1);
$options = array_values(array_filter($arguments, static fn (string $a): bool => str_starts_with($a, '--')));
$positional = array_values(array_diff($arguments, $options));
$command = $positional[0] ?? 'help';
$name = $positional[1] ?? null;

$usage = <<<'TXT'
Uzycie:
  php sky/cli/modules.php list
  php sky/cli/modules.php validate [nazwa] [--strict]
  php sky/cli/modules.php new <nazwa> [--title="Tytul"] [--dry-run]
TXT;

if ($command === 'list') {
    foreach (glob($modulesPath . '/*', GLOB_ONLYDIR) ?: [] as $directory) {
        $manifest = ModuleRegistry::load($directory);
        echo str_pad(basename($directory), 20)
            . str_pad($manifest !== null ? (string) $manifest['version'] : '-', 10)
            . ($manifest !== null ? (string) $manifest['manifest_type'] : 'brak manifestu') . PHP_EOL;
    }
    exit(0);
}

if ($command === 'validate') {
    if ($name !== null) {
        if (preg_match(ManifestValidator::NAME_PATTERN, $name) !== 1 || !is_dir($modulesPath . '/' . $name)) {
            fwrite(STDERR, 'Nie ma takiego modulu: ' . $name . PHP_EOL);
            exit(1);
        }
        $directories = [$modulesPath . '/' . $name];
    } else {
        // Bez nazwy: tylko moduly z module.json. Starsze pozostaja obslugiwane bez zmian.
        $directories = array_map('dirname', glob($modulesPath . '/*/module.json') ?: []);
    }

    $errors = 0;
    $warnings = 0;
    foreach ($directories as $directory) {
        $result = ManifestValidator::validateDirectory($directory);
        $errors += count($result['errors']);
        $warnings += count($result['warnings']);
        echo basename($directory) . ': ' . ($result['errors'] === [] ? 'OK' : 'BLAD') . PHP_EOL;
        foreach ($result['errors'] as $message) {
            echo '  [blad] ' . $message . PHP_EOL;
        }
        foreach ($result['warnings'] as $message) {
            echo '  [uwaga] ' . $message . PHP_EOL;
        }
    }
    exit($errors > 0 || (in_array('--strict', $options, true) && $warnings > 0) ? 1 : 0);
}

if ($command === 'new' && $name !== null) {
    $title = ucfirst($name);
    foreach ($options as $option) {
        if (str_starts_with($option, '--title=')) {
            $title = substr($option, strlen('--title='));
        }
    }

    try {
        $version = trim((string) file_get_contents($root . '/VERSION'));
        if (is_dir($root . '/tipi/core/' . $name)) {
            throw new RuntimeException('Nazwa zajeta przez modul rdzenia: ' . $name);
        }
        $files = ModuleScaffold::files($name, $title, $version);
        if (!in_array('--dry-run', $options, true)) {
            ModuleScaffold::write($root, $files);
        }
        foreach (array_keys($files) as $path) {
            echo $path . PHP_EOL;
        }
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, 'Blad: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
}

echo $usage . PHP_EOL;
exit($command === 'help' ? 0 : 1);
