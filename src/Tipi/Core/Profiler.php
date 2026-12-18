<?php

declare(strict_types=1);

namespace Tipi\Core;

final class Profiler
{
    private static bool $started = false;
    private static bool $shutdownRegistered = false;
    private static bool $finished = false;
    private static float $startTime = 0.0;
    private static int $startMemory = 0;
    private static string $rootDir = '';
    /** @var array<string, float> */
    private static array $marks = [];
    /** @var array<int, array{query: string, ms: float, success: bool, params: int}> */
    private static array $queries = [];
    private static int $queryCount = 0;
    private static float $sqlMs = 0.0;
    /** @var array<string, string>|null */
    private static ?array $settings = null;

    public static function bootstrap(string $rootDir): void
    {
        self::$rootDir = rtrim($rootDir, '/\\');
        self::start();

        if (!self::$shutdownRegistered) {
            self::$shutdownRegistered = true;
            register_shutdown_function([self::class, 'finish']);
        }
    }

    public static function start(): void
    {
        if (self::$started) {
            return;
        }

        self::$started = true;
        self::$startTime = microtime(true);
        self::$startMemory = memory_get_usage(true);
        self::mark('start');
    }

    public static function mark(string $name): void
    {
        if (!self::$started) {
            return;
        }

        self::$marks[$name] = microtime(true);
    }

    /** @param array<int|string, mixed> $params */
    public static function recordQuery(string $query, float $durationMs, bool $success = true, array $params = []): void
    {
        if (!self::$started) {
            self::start();
        }

        self::$queryCount++;
        self::$sqlMs += $durationMs;

        $entry = [
            'query' => self::normalizeQuery($query),
            'ms' => $durationMs,
            'success' => $success,
            'params' => count($params),
        ];

        self::$queries[] = $entry;
        self::writeSlowQuery($entry);
    }

    /**
     * @return array<string, mixed>
     */
    public static function snapshot(): array
    {
        if (!self::$started) {
            self::start();
        }

        $now = microtime(true);

        return [
            'ts' => date('c'),
            'method' => (string) ($_SERVER['REQUEST_METHOD'] ?? (PHP_SAPI === 'cli' ? 'CLI' : '')),
            'uri' => self::currentUri(),
            'total_ms' => self::roundMs(($now - self::$startTime) * 1000),
            'sql_ms' => self::roundMs(self::$sqlMs),
            'query_count' => self::$queryCount,
            'query_samples' => count(self::$queries),
            'memory_start_mb' => self::bytesToMb(self::$startMemory),
            'memory_peak_mb' => self::bytesToMb(memory_get_peak_usage(true)),
            'marks' => self::markDurations($now),
            'slow_threshold_ms' => self::slowThresholdMs(),
        ];
    }

    public static function finish(): void
    {
        if (!self::$started || self::$finished) {
            return;
        }

        self::$finished = true;
        self::writeProfileLog();
        self::renderBar();
    }

    /**
     * @return array<string, mixed>
     */
    public static function status(string $rootDir): array
    {
        self::$rootDir = rtrim($rootDir, '/\\');

        $logDir = self::$rootDir . '/var/log';
        $profileLog = $logDir . '/profile.log';
        $settings = self::settings();

        return [
            'root_dir' => self::$rootDir,
            'started' => self::$started,
            'enabled' => self::enabled(),
            'tipi_profile_setting' => $settings['tipi_profile'] ?? null,
            'tipi_profile_bar_setting' => $settings['tipi_profile_bar'] ?? null,
            'env_tipi_profile' => getenv('TIPI_PROFILE') !== false ? getenv('TIPI_PROFILE') : null,
            'env_tipi_debug' => getenv('TIPI_DEBUG') !== false ? getenv('TIPI_DEBUG') : null,
            'log_dir_exists' => is_dir($logDir),
            'log_dir_writable' => is_writable($logDir),
            'profile_log_exists' => is_file($profileLog),
            'profile_log_size' => is_file($profileLog) ? (int) filesize($profileLog) : 0,
        ];
    }

    public static function writeDiagnosticSample(string $rootDir): bool
    {
        self::bootstrap($rootDir);
        self::mark('diagnostic_sample');

        if (!self::enabled()) {
            return false;
        }

        self::finish();
        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function report(string $rootDir, int $limit = 10): array
    {
        $logFile = rtrim($rootDir, '/\\') . '/var/log/profile.log';
        if (!is_file($logFile)) {
            return [];
        }

        $rows = [];
        $handle = @fopen($logFile, 'rb');
        if ($handle === false) {
            return [];
        }

        while (($line = fgets($handle)) !== false) {
            $decoded = json_decode(trim($line), true);
            if (!is_array($decoded)) {
                continue;
            }

            $uri = (string) ($decoded['uri'] ?? '');
            if ($uri === '') {
                continue;
            }

            if (!isset($rows[$uri])) {
                $rows[$uri] = [
                    'uri' => $uri,
                    'count' => 0,
                    'total_ms' => 0.0,
                    'sql_ms' => 0.0,
                    'query_count' => 0,
                    'peak_ms' => 0.0,
                    'avg_ms' => 0.0,
                ];
            }

            $totalMs = (float) ($decoded['total_ms'] ?? 0);
            $rows[$uri]['count']++;
            $rows[$uri]['total_ms'] += $totalMs;
            $rows[$uri]['sql_ms'] += (float) ($decoded['sql_ms'] ?? 0);
            $rows[$uri]['query_count'] += (int) ($decoded['query_count'] ?? 0);
            $rows[$uri]['peak_ms'] = max((float) $rows[$uri]['peak_ms'], $totalMs);
        }

        fclose($handle);

        foreach ($rows as &$row) {
            $count = max(1, (int) $row['count']);
            $row['avg_ms'] = self::roundMs((float) $row['total_ms'] / $count);
            $row['avg_sql_ms'] = self::roundMs((float) $row['sql_ms'] / $count);
            $row['avg_queries'] = round((float) $row['query_count'] / $count, 1);
            $row['peak_ms'] = self::roundMs((float) $row['peak_ms']);
        }
        unset($row);

        usort($rows, static fn(array $a, array $b): int => $b['avg_ms'] <=> $a['avg_ms']);

        return array_slice(array_values($rows), 0, $limit);
    }

    private static function renderBar(): void
    {
        if (!self::barEnabled()) {
            return;
        }

        $snapshot = self::snapshot();
        $label = sprintf(
            'TIPI %.1f ms | SQL %.1f ms / %d q | peak %.1f MB',
            (float) $snapshot['total_ms'],
            (float) $snapshot['sql_ms'],
            (int) $snapshot['query_count'],
            (float) $snapshot['memory_peak_mb']
        );

        $details = htmlspecialchars(json_encode($snapshot, JSON_UNESCAPED_SLASHES) ?: '', ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

        echo "\n" . '<div id="tipi-profiler-bar" title="' . $details . '" style="position:fixed;left:0;right:0;bottom:0;z-index:2147483647;background:#111827;color:#f9fafb;font:12px/1.4 Arial,sans-serif;padding:6px 10px;text-align:left;box-shadow:0 -2px 8px rgba(0,0,0,.25)">' . $label . '</div>' . "\n";
    }

    private static function barEnabled(): bool
    {
        if (PHP_SAPI === 'cli' || !self::enabled()) {
            return false;
        }

        if (self::envFlag('TIPI_PROFILE_BAR') === false) {
            return false;
        }

        $setting = self::settingFlag('tipi_profile_bar');
        if ($setting !== null) {
            return $setting;
        }

        $path = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
        if (in_array($path, ['/sitemap.xml', '/robots.txt'], true)) {
            return false;
        }

        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        return $accept === '' || str_contains($accept, 'text/html') || str_contains($accept, '*/*');
    }

    private static function enabled(): bool
    {
        $profileFlag = self::envFlag('TIPI_PROFILE');
        if ($profileFlag !== null) {
            return $profileFlag;
        }

        if (defined('TIPI_DEBUG')) {
            return (bool) TIPI_DEBUG;
        }

        foreach (['TIPI_DEBUG', 'APP_DEBUG'] as $name) {
            $flag = self::envFlag($name);
            if ($flag !== null) {
                return $flag;
            }
        }

        $profileSetting = self::settingFlag('tipi_profile');
        if ($profileSetting !== null) {
            return $profileSetting;
        }

        return false;
    }

    private static function settingFlag(string $name): ?bool
    {
        $settings = self::settings();
        if (!array_key_exists($name, $settings)) {
            return null;
        }

        $value = strtolower(trim((string) $settings[$name]));
        if (in_array($value, ['1', 'true', 'yes', 'on', 'tak'], true)) {
            return true;
        }

        if (in_array($value, ['0', 'false', 'no', 'off', 'nie'], true)) {
            return false;
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private static function settings(): array
    {
        if (self::$settings !== null) {
            return self::$settings;
        }

        self::$settings = [];
        $root = self::$rootDir !== '' ? self::$rootDir : dirname(__DIR__, 3);

        try {
            if (!class_exists('Db', false)) {
                $dbPath = rtrim($root, '/\\') . '/sky/core/db.php';
                if (is_file($dbPath)) {
                    require_once $dbPath;
                }
            }

            if (!class_exists('Db', false)) {
                return self::$settings;
            }

            $keys = ['tipi_profile', 'tipi_profile_bar'];

            if (self::tableAvailable('cms_settings')) {
                $result = \Db::select('cms_settings', ['scope' => 'core', 'key' => $keys], '*');
                if ($result !== false) {
                    while ($row = \Db::fetch($result)) {
                        $key = (string) ($row['key'] ?? '');
                        if ($key !== '' && !array_key_exists($key, self::$settings)) {
                            self::$settings[$key] = (string) ($row['value'] ?? '');
                        }
                    }
                }
            }

            \Db::close();
        } catch (\Throwable $e) {
            self::$settings = [];
        }

        return self::$settings;
    }

    private static function tableAvailable(string $table): bool
    {
        try {
            return count(\Db::getTableColumns($table)) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function writeProfileLog(): void
    {
        if (!self::enabled()) {
            return;
        }

        self::appendLog('profile.log', json_encode(self::snapshot(), JSON_UNESCAPED_SLASHES) . PHP_EOL);
    }

    /**
     * @param array{query: string, ms: float, success: bool, params: int} $entry
     */
    private static function writeSlowQuery(array $entry): void
    {
        if ($entry['ms'] < self::slowThresholdMs()) {
            return;
        }

        if (self::envFlag('TIPI_SLOW_QUERY_LOG') === false) {
            return;
        }

        $payload = [
            'ts' => date('c'),
            'uri' => self::currentUri(),
            'ms' => self::roundMs($entry['ms']),
            'success' => $entry['success'],
            'params' => $entry['params'],
            'query' => $entry['query'],
        ];

        self::appendLog('slow.log', json_encode($payload, JSON_UNESCAPED_SLASHES) . PHP_EOL);
    }

    private static function appendLog(string $fileName, string $payload): void
    {
        $root = self::$rootDir !== '' ? self::$rootDir : dirname(__DIR__, 3);
        $logDir = rtrim($root, '/\\') . '/var/log';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        if (@file_put_contents($logDir . '/' . $fileName, $payload, FILE_APPEND | LOCK_EX) === false) {
            error_log($payload);
        }
    }

    private static function currentUri(): string
    {
        if (PHP_SAPI === 'cli') {
            return 'cli:' . implode(' ', array_slice($_SERVER['argv'] ?? [], 1));
        }

        return (string) ($_SERVER['REQUEST_URI'] ?? '');
    }

    private static function normalizeQuery(string $query): string
    {
        $query = preg_replace('/\s+/', ' ', trim($query)) ?? trim($query);
        if (strlen($query) > 1000) {
            return substr($query, 0, 1000) . '...';
        }

        return $query;
    }

    private static function slowThresholdMs(): float
    {
        $value = getenv('TIPI_SLOW_QUERY_MS');
        if ($value === false || $value === '') {
            $value = $_SERVER['TIPI_SLOW_QUERY_MS'] ?? 50;
        }

        $threshold = (float) $value;
        return $threshold > 0 ? $threshold : 50.0;
    }

    private static function envFlag(string $name): ?bool
    {
        $value = getenv($name);
        if ($value === false && array_key_exists($name, $_SERVER)) {
            $value = $_SERVER[$name];
        }

        if ($value === false || $value === null || $value === '') {
            return null;
        }

        $normalized = strtolower(trim((string) $value));
        if (in_array($normalized, ['1', 'true', 'yes', 'on', 'dev', 'development'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'no', 'off', 'prod', 'production'], true)) {
            return false;
        }

        return null;
    }

    /**
     * @return array<string, float>
     */
    private static function markDurations(float $now): array
    {
        $durations = [];
        foreach (self::$marks as $name => $mark) {
            $durations[$name] = self::roundMs(($mark - self::$startTime) * 1000);
        }

        $durations['finish'] = self::roundMs(($now - self::$startTime) * 1000);
        return $durations;
    }

    private static function roundMs(float $ms): float
    {
        return round($ms, 2);
    }

    private static function bytesToMb(int $bytes): float
    {
        return round($bytes / 1048576, 2);
    }
}
