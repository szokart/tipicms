<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$profilerPath = TIPI_ROOT_DIR . '/src/Tipi/Core/Profiler.php';
if (is_file($profilerPath)) {
    require_once $profilerPath;
}

if (!class_exists(\Tipi\Core\Profiler::class, false)) {
    fwrite(STDERR, "Profiler class is not available.\n");
    exit(1);
}

$args = array_slice($_SERVER['argv'] ?? [], 1);
if (!in_array('--report', $args, true) && !in_array('--status', $args, true) && !in_array('--sample', $args, true)) {
    echo "TIPIcms profiler\n";
    echo "Usage: php sky/cli/profile.php --report [--limit=10]\n";
    echo "       php sky/cli/profile.php --status\n";
    echo "       php sky/cli/profile.php --sample\n";
    exit(0);
}

if (in_array('--status', $args, true)) {
    $status = \Tipi\Core\Profiler::status(TIPI_ROOT_DIR);
    foreach ($status as $key => $value) {
        if (is_bool($value)) {
            $value = $value ? 'YES' : 'NO';
        } elseif ($value === null) {
            $value = '(null)';
        }

        printf("%-26s %s\n", $key . ':', (string) $value);
    }
    exit(0);
}

if (in_array('--sample', $args, true)) {
    if (\Tipi\Core\Profiler::writeDiagnosticSample(TIPI_ROOT_DIR)) {
        echo "Diagnostic profiler sample written to var/log/profile.log.\n";
        exit(0);
    }

    echo "Profiler is not enabled. Set TIPI_PROFILE=1 or enable it in panel settings.\n";
    exit(1);
}

$limit = 10;
foreach ($args as $arg) {
    if (str_starts_with($arg, '--limit=')) {
        $limit = max(1, (int) substr($arg, 8));
    }
}

$rows = \Tipi\Core\Profiler::report(TIPI_ROOT_DIR, $limit);
if ($rows === []) {
    echo "No profiler data found in var/log/profile.log.\n";
    echo "Enable TIPI_PROFILE=1 or TIPI_DEBUG=1 and make a few requests first.\n";
    exit(0);
}

printf("%-6s %-10s %-10s %-10s %-10s %s\n", 'Count', 'Avg ms', 'Peak ms', 'SQL ms', 'Queries', 'URI');
echo str_repeat('-', 88) . "\n";

foreach ($rows as $row) {
    printf(
        "%-6d %-10.2f %-10.2f %-10.2f %-10.1f %s\n",
        (int) $row['count'],
        (float) $row['avg_ms'],
        (float) $row['peak_ms'],
        (float) $row['avg_sql_ms'],
        (float) $row['avg_queries'],
        (string) $row['uri']
    );
}
