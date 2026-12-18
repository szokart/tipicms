<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Api\ApiAuth;
use Tipi\Api\ApiRequest;
use Tipi\Api\ApiResponse;
use Tipi\Api\ApiRouter;
use Tipi\Security\RateLimiter;

final class ApiAuthTest extends TestCase
{
    protected function tearDown(): void
    {
        ApiAuth::forTestingConfigure(null);
        unset($_SERVER['HTTP_AUTHORIZATION'], $_SERVER['HTTP_X_TIPI_API_KEY'], $_SERVER['REQUEST_METHOD']);
    }

    public function testAuthenticateFailsWithoutToken(): void
    {
        ApiAuth::forTestingConfigure('secret-token');
        $this->assertFalse(ApiAuth::authenticate());
    }

    public function testAuthenticateFailsWithWrongToken(): void
    {
        ApiAuth::forTestingConfigure('secret-token');
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer wrong-token';
        $this->assertFalse(ApiAuth::authenticate());
    }

    public function testAuthenticateSucceedsWithBearerToken(): void
    {
        ApiAuth::forTestingConfigure('secret-token');
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer secret-token';
        $this->assertTrue(ApiAuth::authenticate());
    }

    public function testAuthenticateSucceedsWithApiKeyHeader(): void
    {
        ApiAuth::forTestingConfigure('secret-token');
        $_SERVER['HTTP_X_TIPI_API_KEY'] = 'secret-token';
        $this->assertTrue(ApiAuth::authenticate());
    }
}
