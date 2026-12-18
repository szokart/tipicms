<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Core\Seo\IndexNow;

final class IndexNowTest extends TestCase
{
    public function testItValidatesAndGeneratesProtocolKeys(): void
    {
        self::assertTrue(IndexNow::isValidKey('Abcd-1234'));
        self::assertFalse(IndexNow::isValidKey('short'));
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', IndexNow::generateKey());
    }

    public function testItBuildsPayloadOnlyForTheVerifiedHost(): void
    {
        $payload = IndexNow::buildPayload('Abcd-1234', 'https://example.test/Abcd-1234.txt', [
            'https://example.test/',
            'https://example.test/post',
            'https://other.test/post',
            'https://example.test/post',
        ]);

        self::assertSame('example.test', $payload['host']);
        self::assertSame(['https://example.test/', 'https://example.test/post'], $payload['urlList']);
    }
}
