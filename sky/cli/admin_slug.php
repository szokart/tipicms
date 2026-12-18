<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Dostep tylko z CLI.\n";
    exit(1);
}

$root = dirname(__DIR__, 2);
define('ROOT_DIR', $root . '/');

require_once $root . '/sky/core/admin_url.php';

$sky = [];
require $root . '/sky/sky.php';

function outSlug(string $message): void
{
    fwrite(STDOUT, $message . PHP_EOL);
}

function usageSlug(): void
{
    outSlug('TIPIcms admin_slug helper');
    outSlug('Uzycie: php sky/cli/admin_slug.php [--apply] [--slug=<slug>] [--dry-run]');
}

function parseSlugArgs(array $argv): array
{
    $options = [
        'apply' => false,
        'dry-run' => false,
        'help' => false,
        'slug' => null,
    ];

    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--apply') {
            $options['apply'] = true;
            continue;
        }
        if ($arg === '--dry-run') {
            $options['dry-run'] = true;
            continue;
        }
        if ($arg === '--help' || $arg === '-h') {
            $options['help'] = true;
            continue;
        }
        if (str_starts_with($arg, '--slug=')) {
            $options['slug'] = substr($arg, 7);
            continue;
        }

        throw new InvalidArgumentException('Nieznana opcja: ' . $arg);
    }

    return $options;
}

function buildAdminSlugBlock(string $slug): string
{
    $lines = [
        '# BEGIN TIPI_ADMIN_SLUG',
    ];

    if ($slug === 'tipiadmin') {
        $lines[] = '# RewriteRule ^my-admin(?:/(.*))?$ tipiadmin/$1 [L,QSA,NC]';
    } else {
        $lines[] = 'RewriteRule ^' . preg_quote($slug, '#') . '(?:/(.*))?$ tipiadmin/$1 [L,QSA,NC]';
    }

    $lines[] = '# END TIPI_ADMIN_SLUG';
    return implode(PHP_EOL, $lines);
}

function applyAdminSlugBlock(string $htaccessPath, string $block, bool $dryRun): void
{
    $content = (string) file_get_contents($htaccessPath);
    $pattern = '/# BEGIN TIPI_ADMIN_SLUG.*?# END TIPI_ADMIN_SLUG/s';

    if (preg_match($pattern, $content) === 1) {
        $updated = preg_replace($pattern, $block, $content, 1);
        if (!is_string($updated)) {
            throw new RuntimeException('Nie udalo sie podmienic bloku TIPI_ADMIN_SLUG');
        }
    } else {
        $needle = "RewriteBase /\n";
        if (strpos($content, $needle) === false) {
            throw new RuntimeException('Nie znaleziono RewriteBase / w .htaccess');
        }
        $updated = str_replace($needle, $needle . PHP_EOL . $block . PHP_EOL, $content);
    }

    if ($dryRun) {
        outSlug('DRY-RUN .htaccess preview:');
        outSlug($block);
        return;
    }

    if (file_put_contents($htaccessPath, $updated) === false) {
        throw new RuntimeException('Nie udalo sie zapisac .htaccess');
    }
}

try {
    $options = parseSlugArgs($argv);
    if ($options['help']) {
        usageSlug();
        exit(0);
    }

    $configuredSlug = $options['slug'] !== null ? (string) $options['slug'] : tipi_admin_slug();
    $slug = tipi_normalize_admin_slug($configuredSlug);
    if ($configuredSlug !== $slug) {
        throw new RuntimeException('Nieprawidlowy slug admina. Dozwolone: litery, cyfry, myslnik, podkreslenie.');
    }

    $htaccessPath = $root . '/.htaccess';
    if (!is_file($htaccessPath)) {
        throw new RuntimeException('Brak pliku .htaccess w roocie');
    }

    $block = buildAdminSlugBlock($slug);

    outSlug('admin_slug: ' . $slug);
    outSlug('admin_url: ' . tipi_admin_url());
    outSlug('htaccess: ' . $htaccessPath);

    if ($options['apply']) {
        applyAdminSlugBlock($htaccessPath, $block, (bool) $options['dry-run']);
        outSlug((bool) $options['dry-run'] ? 'DRY-RUN OK' : 'APPLY OK');
    } else {
        outSlug('Preview bloku .htaccess:');
        outSlug($block);
    }

    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Blad: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}