<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use TipiWebhooks;

final class WebhooksTest extends TestCase
{
    public function testHmacSignatureUsesStableSha256Contract(): void
    {
        self::assertSame('sha256=' . hash_hmac('sha256', '{"id":1}', 'secret'), TipiWebhooks::signature('{"id":1}', 'secret'));
    }

    public function testEventMatchingSupportsExactPrefixAndWildcard(): void
    {
        self::assertTrue(TipiWebhooks::matchesEvent('*', 'posts.saved'));
        self::assertTrue(TipiWebhooks::matchesEvent('posts.*', 'posts.saved'));
        self::assertTrue(TipiWebhooks::matchesEvent('posts.saved', 'posts.saved'));
        self::assertFalse(TipiWebhooks::matchesEvent('pages.*', 'posts.saved'));
    }

    public function testRetryBackoffIsBounded(): void
    {
        self::assertSame(60, TipiWebhooks::retryDelay(1));
        self::assertSame(120, TipiWebhooks::retryDelay(2));
        self::assertSame(1920, TipiWebhooks::retryDelay(99));
    }

    public function testDispatchWithoutDatabaseIsSafe(): void
    {
        self::assertSame(0, TipiWebhooks::dispatch('posts.saved', ['id' => 1]));
        self::assertSame(['processed' => 0, 'sent' => 0, 'failed' => 0, 'deferred' => 0], TipiWebhooks::processQueue());
    }
}
