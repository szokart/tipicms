<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Core\Escape;

final class EscapeTest extends TestCase
{
    public function testEscapesHtmlSpecialChars(): void
    {
        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', Escape::html('<script>alert(1)</script>'));
    }

    public function testNullReturnsEmptyString(): void
    {
        $this->assertSame('', Escape::html(null));
    }

    public function testGlobalHelperUsesEscapeClass(): void
    {
        $this->assertSame('Tom &amp; Jerry', e('Tom & Jerry'));
    }
}
