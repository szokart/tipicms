<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Core\Profiler;

final class ProfilerTest extends TestCase
{
    public function testReportAggregatesProfileLogByUri(): void
    {
        $root = sys_get_temp_dir() . '/tipi-profiler-test-' . bin2hex(random_bytes(4));
        $logDir = $root . '/var/log';
        mkdir($logDir, 0777, true);

        file_put_contents($logDir . '/profile.log', implode(PHP_EOL, [
            json_encode(['uri' => '/', 'total_ms' => 100, 'sql_ms' => 20, 'query_count' => 5]),
            json_encode(['uri' => '/', 'total_ms' => 200, 'sql_ms' => 40, 'query_count' => 7]),
            json_encode(['uri' => '/kontakt', 'total_ms' => 50, 'sql_ms' => 10, 'query_count' => 2]),
        ]) . PHP_EOL);

        $report = Profiler::report($root, 10);

        $this->assertSame('/', $report[0]['uri']);
        $this->assertSame(2, $report[0]['count']);
        $this->assertSame(150.0, $report[0]['avg_ms']);
        $this->assertSame(30.0, $report[0]['avg_sql_ms']);
        $this->assertSame(6.0, $report[0]['avg_queries']);
        $this->assertSame(200.0, $report[0]['peak_ms']);

        unlink($logDir . '/profile.log');
        rmdir($logDir);
        rmdir($root . '/var');
        rmdir($root);
    }
}
