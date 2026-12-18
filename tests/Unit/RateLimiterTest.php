<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Security\RateLimiter;

final class RateLimiterTest extends TestCase
{
    private string $storageDir;

    protected function setUp(): void
    {
        $this->storageDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tipicms-rate-limit-' . uniqid('', true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->storageDir)) {
            array_map('unlink', glob($this->storageDir . '/*') ?: []);
            @rmdir($this->storageDir);
        }
    }

    public function testBlocksAfterMaxAttempts(): void
    {
        $limiter = new RateLimiter($this->storageDir);
        $bucket = 'test:127.0.0.1';

        $this->assertFalse($limiter->tooManyAttempts($bucket, 3, 60));
        $limiter->hit($bucket, 60);
        $limiter->hit($bucket, 60);
        $limiter->hit($bucket, 60);
        $this->assertTrue($limiter->tooManyAttempts($bucket, 3, 60));
    }

    public function testClearResetsBucket(): void
    {
        $limiter = new RateLimiter($this->storageDir);
        $bucket = 'clear:test';

        $limiter->hit($bucket, 60);
        $limiter->hit($bucket, 60);
        $limiter->clear($bucket);

        $this->assertFalse($limiter->tooManyAttempts($bucket, 1, 60));
    }
}
