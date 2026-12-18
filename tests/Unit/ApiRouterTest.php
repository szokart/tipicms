<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Api\ApiAuth;
use Tipi\Api\ApiResponse;
use Tipi\Api\ApiRouter;
use Tipi\Api\Exception\ApiHttpResponseException;
use Tipi\Security\RateLimiter;

final class ApiRouterTest extends TestCase
{
    protected function setUp(): void
    {
        ApiResponse::enableTestMode();
        putenv('TIPI_API_RATE_LIMIT=2');
        putenv('TIPI_API_WRITE_RATE_LIMIT=2');
        putenv('TIPI_API_RATE_DECAY=60');
    }

    protected function tearDown(): void
    {
        ApiResponse::disableTestMode();
        ApiAuth::forTestingConfigure(null);
        unset(
            $_SERVER['HTTP_AUTHORIZATION'],
            $_SERVER['HTTP_X_TIPI_API_KEY'],
            $_SERVER['REQUEST_METHOD'],
            $_SERVER['REMOTE_ADDR']
        );
        putenv('TIPI_API_RATE_LIMIT');
        putenv('TIPI_API_WRITE_RATE_LIMIT');
        putenv('TIPI_API_RATE_DECAY');
    }

    public function testOpenApiDescribesEveryAdvertisedEndpoint(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.9';

        try {
            ApiRouter::handle('/api/openapi.json');
            $this->fail('Oczekiwano ApiHttpResponseException.');
        } catch (ApiHttpResponseException $e) {
            $this->assertSame(200, $e->getStatusCode());
            $this->assertSame(
                [
                    '/api/menu',
                    '/api/pages',
                    '/api/pages/{id}',
                    '/api/posts',
                    '/api/posts/{id}',
                    '/api/settings/{scope}/{key}',
                ],
                array_keys($e->getPayload()['paths'])
            );
        }
    }

    public function testPostWithoutTokenReturns401(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        try {
            ApiRouter::handle('/api/posts');
            $this->fail('Oczekiwano ApiHttpResponseException.');
        } catch (ApiHttpResponseException $e) {
            $this->assertSame(401, $e->getStatusCode());
            $this->assertSame('unauthorized', $e->getErrorCode());
        }
    }

    public function testPatchSettingsWithGetReturns405(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.2';

        try {
            ApiRouter::handle('/api/settings/core/meta_title');
            $this->fail('Oczekiwano ApiHttpResponseException.');
        } catch (ApiHttpResponseException $e) {
            $this->assertSame(405, $e->getStatusCode());
            $this->assertSame('method_not_allowed', $e->getErrorCode());
        }
    }

    public function testPostOnReadEndpointReturns405(): void
    {
        ApiAuth::forTestingConfigure('secret');
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer secret';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.3';

        try {
            ApiRouter::handle('/api/menu');
            $this->fail('Oczekiwano ApiHttpResponseException.');
        } catch (ApiHttpResponseException $e) {
            $this->assertSame(405, $e->getStatusCode());
            $this->assertSame('method_not_allowed', $e->getErrorCode());
        }
    }

    public function testRateLimitReturns429ForWriteEndpoint(): void
    {
        putenv('TIPI_API_WRITE_RATE_LIMIT=2');
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.99';

        $limiter = new RateLimiter();
        $bucket = 'api|write|/api/posts|127.0.0.99';
        $limiter->hit($bucket, 60);
        $limiter->hit($bucket, 60);

        try {
            ApiRouter::handle('/api/posts');
            $this->fail('Oczekiwano ApiHttpResponseException.');
        } catch (ApiHttpResponseException $e) {
            $this->assertSame(429, $e->getStatusCode());
            $this->assertSame('rate_limited', $e->getErrorCode());
        }
    }
}
