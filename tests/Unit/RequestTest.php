<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Core\Request;

final class RequestTest extends TestCase
{
    protected function tearDown(): void
    {
        $_POST = [];
        $_GET = [];
    }

    public function testPostStringFilterTrimsValue(): void
    {
        $_POST['name'] = '  Jan  ';
        $this->assertSame('Jan', Request::post('name', 'string', ''));
    }

    public function testPostEmailFilterValidatesAddress(): void
    {
        $_POST['email'] = 'invalid';
        $this->assertSame('', Request::post('email', 'email', ''));
        $_POST['email'] = 'jan@example.com';
        $this->assertSame('jan@example.com', Request::post('email', 'email', ''));
    }

    public function testPostIntegerFilter(): void
    {
        $_POST['count'] = '12';
        $this->assertSame(12, Request::post('count', 'int', 0));
    }
}
