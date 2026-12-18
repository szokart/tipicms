<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "CLI only.\n";
    exit(1);
}

$root = dirname(__DIR__, 2);
if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', $root . DIRECTORY_SEPARATOR);
}

$appConfigPath = $root . '/sky/sky.php';
if (is_file($appConfigPath)) {
    require_once $appConfigPath;
}

function cacheDiagValue(mixed $value): string
{
    if ($value === false) {
        return '(false)';
    }

    if ($value === null) {
        return '(null)';
    }

    if (is_bool($value)) {
        return $value ? 'true' : 'false';
    }

    if (is_array($value)) {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '(json error)';
    }

    $value = (string) $value;

    return $value === '' ? '(empty)' : $value;
}

function cacheDiagOut(string $label, mixed $value): void
{
    echo str_pad($label, 32, ' ') . ': ' . cacheDiagValue($value) . PHP_EOL;
}

function cacheDiagBoolIni(string $name): bool
{
    return filter_var(ini_get($name), FILTER_VALIDATE_BOOL) !== false;
}

function cacheDiagLoadCacheRuntime(string $root): void
{
    $files = [
        '/sky/core/cache/CacheInterface.php',
        '/sky/core/cache/FileCache.php',
        '/sky/core/cache/ApcuCache.php',
        '/sky/core/cache/TaggedCache.php',
        '/sky/core/cache/BlockCache.php',
        '/sky/core/cache/ConfigCache.php',
        '/sky/core/cache/RedisCache.php',
        '/sky/core/cache/CacheManager.php',
    ];

    foreach ($files as $relativePath) {
        $path = $root . $relativePath;
        if (is_file($path)) {
            require_once $path;
        }
    }
}

function cacheDiagApcuProbe(): array
{
    $requiredFunctions = ['apcu_store', 'apcu_fetch', 'apcu_exists', 'apcu_delete'];
    foreach ($requiredFunctions as $function) {
        if (!function_exists($function)) {
            return [
                'ok' => false,
                'reason' => 'missing function ' . $function,
            ];
        }
    }

    $key = 'tipicms_cache_diag_' . getmypid() . '_' . bin2hex(random_bytes(4));
    $expected = 'probe-' . microtime(true);

    try {
        $stored = apcu_store($key, $expected, 30);
        $success = false;
        $fetched = apcu_fetch($key, $success);
        $exists = apcu_exists($key);
        apcu_delete($key);

        return [
            'ok' => $stored && $success && $exists && $fetched === $expected,
            'stored' => $stored,
            'fetch_success' => $success,
            'exists' => $exists,
            'value_match' => $fetched === $expected,
        ];
    } catch (Throwable $e) {
        return [
            'ok' => false,
            'reason' => $e->getMessage(),
        ];
    }
}

echo "TIPIcms cache diagnostic\n";
echo "========================\n";
cacheDiagOut('time', date('Y-m-d H:i:s'));
cacheDiagOut('root', $root);
cacheDiagOut('php_binary', PHP_BINARY);
cacheDiagOut('php_version', PHP_VERSION);
cacheDiagOut('php_sapi', PHP_SAPI);
cacheDiagOut('loaded_ini', php_ini_loaded_file() ?: false);
cacheDiagOut('scan_ini_dir', php_ini_scanned_files() ?: false);
cacheDiagOut('app_config_loaded', is_file($appConfigPath));

echo PHP_EOL . "Configuration\n";
echo "-------------\n";
cacheDiagOut('TIPI_CACHE_DRIVER const', defined('TIPI_CACHE_DRIVER') ? TIPI_CACHE_DRIVER : false);
cacheDiagOut('TIPI_CACHE_PREFIX const', defined('TIPI_CACHE_PREFIX') ? TIPI_CACHE_PREFIX : false);
cacheDiagOut('$_SERVER TIPI_CACHE_DRIVER', $_SERVER['TIPI_CACHE_DRIVER'] ?? false);
cacheDiagOut('$_SERVER TIPI_CACHE_PREFIX', $_SERVER['TIPI_CACHE_PREFIX'] ?? false);
cacheDiagOut('getenv TIPI_CACHE_DRIVER', getenv('TIPI_CACHE_DRIVER'));
cacheDiagOut('getenv TIPI_CACHE_PREFIX', getenv('TIPI_CACHE_PREFIX'));
cacheDiagOut('get_cfg_var tipi.cache_driver', get_cfg_var('tipi.cache_driver'));
cacheDiagOut('get_cfg_var tipi.cache_prefix', get_cfg_var('tipi.cache_prefix'));
cacheDiagOut('ini_get tipi.cache_driver', ini_get('tipi.cache_driver'));

echo PHP_EOL . "APCu\n";
echo "----\n";
cacheDiagOut('extension_loaded apcu', extension_loaded('apcu'));
cacheDiagOut('function apcu_store', function_exists('apcu_store'));
cacheDiagOut('ini apc.enabled', ini_get('apc.enabled'));
cacheDiagOut('ini apc.enable_cli', ini_get('apc.enable_cli'));
cacheDiagOut('apc.enabled bool', cacheDiagBoolIni('apc.enabled'));
cacheDiagOut('apc.enable_cli bool', cacheDiagBoolIni('apc.enable_cli'));
cacheDiagOut('direct apcu probe', cacheDiagApcuProbe());

echo PHP_EOL . "TIPI CacheManager\n";
echo "-----------------\n";
try {
    cacheDiagLoadCacheRuntime($root);
    if (!class_exists('CacheManager')) {
        throw new RuntimeException('CacheManager class not loaded');
    }

    cacheDiagOut('status', CacheManager::status());
} catch (Throwable $e) {
    cacheDiagOut('error', $e->getMessage());
}

echo PHP_EOL . "Hints\n";
echo "-----\n";
echo "1. CLI zwykle nie czyta ustawien domeny z Pleska/FPM.\n";
echo "2. Test kodu i APCu w CLI: php -d tipi.cache_driver=apcu -d apc.enable_cli=1 sky/cli/cache_diag.php\n";
echo "3. Jesli test z -d pokazuje apcu, a panel nadal file/file, FPM nie dostaje dyrektywy tipi.cache_driver.\n";
