<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tipi\Cache\FastCgiClient;
use Tipi\Cache\FileCacheCleaner;
use Tipi\Cache\FpmOpcacheReset;

require_once dirname(__DIR__, 2) . '/src/Tipi/Cache/FileCacheCleaner.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Cache/FastCgiClient.php';
require_once dirname(__DIR__, 2) . '/src/Tipi/Cache/FpmOpcacheReset.php';

final class CacheMaintenanceTest extends TestCase
{
    public function testDryRunAndCleanupPreserveProtectionAndOtherDirectories(): void
    {
        $root = sys_get_temp_dir() . '/tipi-clean-' . bin2hex(random_bytes(8));
        mkdir($root . '/cache/nested', 0755, true);
        mkdir($root . '/tmp');
        mkdir($root . '/files');
        file_put_contents($root . '/cache/.htaccess', 'Deny from all');
        file_put_contents($root . '/cache/nested/data', 'cached');
        file_put_contents($root . '/tmp/data', 'temporary');
        file_put_contents($root . '/files/data', 'keep');
        try {
            $cleaner = new FileCacheCleaner();
            self::assertSame(['cache' => 1, 'tmp' => 1], $cleaner->clear($root, true));
            self::assertFileExists($root . '/cache/nested/data');
            self::assertSame(['cache' => 1, 'tmp' => 1], $cleaner->clear($root, false));
            self::assertFileExists($root . '/cache/.htaccess');
            self::assertFileExists($root . '/files/data');
            self::assertDirectoryDoesNotExist($root . '/cache/nested');
            self::assertSame(['cache' => 0, 'tmp' => 0], $cleaner->clear($root, false));
        } finally {
            foreach (['cache/nested/data', 'tmp/data', 'files/data', 'cache/.htaccess'] as $file) {
                if (is_file($root . '/' . $file)) {
                    unlink($root . '/' . $file);
                }
            }
            foreach (['cache/nested', 'cache', 'tmp', 'files', ''] as $directory) {
                if (is_dir($root . '/' . $directory)) {
                    rmdir($root . '/' . $directory);
                }
            }
        }
    }

    public function testOnlyLocalFpmTargetsAreAccepted(): void
    {
        self::assertSame('unix:///run/php/site.sock', FpmOpcacheReset::address('/run/php/site.sock'));
        self::assertSame('tcp://127.0.0.1:9000', FpmOpcacheReset::address('127.0.0.1:9000'));
        $this->expectException(RuntimeException::class);
        FpmOpcacheReset::address('example.com:9000');
    }

    public function testFpmConnectionFailureRemovesTemporaryScript(): void
    {
        $root = sys_get_temp_dir() . '/tipi-fpm-' . bin2hex(random_bytes(8));
        mkdir($root . '/sky/cli', 0755, true);
        $server = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($server);
        $address = stream_socket_get_name($server, false);
        self::assertIsString($address);
        fclose($server);
        try {
            try {
                (new FpmOpcacheReset())->reset($root, $address);
                self::fail('Nieczynny socket nie może zgłaszać sukcesu resetu.');
            } catch (RuntimeException $exception) {
                self::assertStringContainsString('Brak połączenia', $exception->getMessage());
                self::assertSame([], glob($root . '/sky/cli/.opcache-*.php'));
            }
        } finally {
            rmdir($root . '/sky/cli');
            rmdir($root . '/sky');
            rmdir($root);
        }
    }

    public function testSymlinksDoNotDeleteFilesOutsideCache(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Dowiązania Windows wymagają uprawnień systemowych.');
        }
        $root = sys_get_temp_dir() . '/tipi-link-' . bin2hex(random_bytes(8));
        mkdir($root . '/cache', 0755, true);
        mkdir($root . '/outside');
        file_put_contents($root . '/outside/data', 'keep');
        symlink($root . '/outside', $root . '/cache/link');
        try {
            self::assertSame(['cache' => 1, 'tmp' => 0], (new FileCacheCleaner())->clear($root, false));
            self::assertFileExists($root . '/outside/data');
            symlink($root . '/outside', $root . '/tmp');
            $this->expectException(RuntimeException::class);
            (new FileCacheCleaner())->clear($root, false);
        } finally {
            foreach (['cache/link', 'tmp'] as $link) {
                if (is_link($root . '/' . $link)) {
                    unlink($root . '/' . $link);
                }
            }
            unlink($root . '/outside/data');
            rmdir($root . '/cache');
            rmdir($root . '/outside');
            rmdir($root);
        }
    }

    public function testFastCgiResponseCombinesRecordsAndIgnoresPadding(): void
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, pack('CCnnCC', 1, 6, 1, 3, 2, 0) . 'abc' . "\0\0");
        fwrite($stream, pack('CCnnCC', 1, 6, 1, 3, 0, 0) . 'def');
        fwrite($stream, pack('CCnnCC', 1, 3, 1, 8, 0, 0) . pack('NCxxx', 0, 0));
        rewind($stream);
        try {
            self::assertSame('abcdef', (new FastCgiClient())->readResponse($stream));
        } finally {
            fclose($stream);
        }
    }

    public function testTruncatedFastCgiResponseFails(): void
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, pack('CCnnCC', 1, 6, 1, 10, 0, 0) . 'short');
        rewind($stream);
        try {
            $this->expectException(RuntimeException::class);
            (new FastCgiClient())->readResponse($stream);
        } finally {
            fclose($stream);
        }
    }

    public function testFastCgiFailureIsNotReportedAsSuccess(): void
    {
        $stream = fopen('php://memory', 'r+');
        self::assertIsResource($stream);
        fwrite($stream, pack('CCnnCC', 1, 3, 1, 8, 0, 0) . pack('NCxxx', 1, 0));
        rewind($stream);
        try {
            $this->expectException(RuntimeException::class);
            (new FastCgiClient())->readResponse($stream);
        } finally {
            fclose($stream);
        }
    }
}
