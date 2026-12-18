<?php

declare(strict_types=1);

namespace Tipi\Api;

use Tipi\Api\Handler\PageHandler;
use Tipi\Api\Handler\PostHandler;
use Tipi\Api\Handler\SettingsHandler;
use Tipi\Api\Exception\ApiHttpResponseException;
use Throwable;

final class ApiRouter
{
    public static function handle(string $path): bool
    {
        $path = '/' . trim($path, '/');
        if ($path === '/api') {
            ApiResponse::send(self::indexPayload());
        }

        if (!str_starts_with($path, '/api/')) {
            return false;
        }

        $method = ApiRequest::method();

        try {
            if ($method === 'GET' || $method === 'HEAD') {
                self::dispatchRead($path);

                return true;
            }

            self::dispatchWrite($path, $method);

            return true;
        } catch (ApiHttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            if (class_exists('logger', false)) {
                \logger::addEvent(3, __FILE__, __LINE__, 'API error: ' . $e->getMessage());
            }
            ApiResponse::error('server_error', 'Blad API.', 500, 0);
        }
    }

    private static function dispatchRead(string $path): void
    {
        ApiResponse::rateLimit($path, false);

        // Opis API nie dotyka bazy, więc działa też bez handlera odczytu.
        if ($path === '/api/openapi.json') {
            ApiResponse::send(OpenApiSpec::build(defined('TIPI_VERSION') ? (string) TIPI_VERSION : ''), 200, 300);
        }

        if (self::isWriteOnlyPath($path)) {
            self::rejectWriteOnlyReadAttempt($path);

            return;
        }

        if (!class_exists('TipiApi', false)) {
            ApiResponse::error('server_error', 'API read handler jest niedostepny.', 500, 0);
        }

        match ($path) {
            '/api/menu' => ApiResponse::send(\TipiApi::menu(), 200, 300),
            '/api/pages' => ApiResponse::send(\TipiApi::pages(), 200, 120),
            '/api/posts' => ApiResponse::send(\TipiApi::posts(), 200, 120),
            default => ApiResponse::error('not_found', 'Endpoint nie istnieje.', 404, 60),
        };
    }

    private static function dispatchWrite(string $path, string $method): void
    {
        if ($path === '/api/pages' && $method === 'POST') {
            ApiResponse::rateLimit($path, true);
            ApiAuth::requireAuth();
            PageHandler::create();
        }

        if (preg_match('#^/api/pages/(\d+)$#', $path, $matches) === 1 && $method === 'PUT') {
            ApiResponse::rateLimit($path, true);
            ApiAuth::requireAuth();
            PageHandler::update((int) $matches[1]);
        }

        if ($path === '/api/posts' && $method === 'POST') {
            ApiResponse::rateLimit($path, true);
            ApiAuth::requireAuth();
            PostHandler::create();
        }

        if (preg_match('#^/api/posts/(\d+)$#', $path, $matches) === 1 && $method === 'PUT') {
            ApiResponse::rateLimit($path, true);
            ApiAuth::requireAuth();
            PostHandler::update((int) $matches[1]);
        }

        if (preg_match('#^/api/settings/([^/]+)/([^/]+)$#', $path, $matches) === 1 && $method === 'PATCH') {
            ApiResponse::rateLimit($path, true);
            ApiAuth::requireAuth();
            SettingsHandler::patch(rawurldecode($matches[1]), rawurldecode($matches[2]));
        }

        self::methodNotAllowed($path, $method);
    }

    private static function rejectWriteOnlyReadAttempt(string $path): void
    {
        $allowed = self::allowedMethods($path);
        if ($allowed !== []) {
            header('Allow: ' . implode(', ', $allowed));
        }

        ApiResponse::error('method_not_allowed', 'Endpoint wymaga metody zapisu.', 405, 0);
    }

    private static function isWriteOnlyPath(string $path): bool
    {
        return preg_match('#^/api/pages/\d+$#', $path) === 1
            || preg_match('#^/api/posts/\d+$#', $path) === 1
            || preg_match('#^/api/settings/[^/]+/[^/]+$#', $path) === 1;
    }

    private static function methodNotAllowed(string $path, string $method): never
    {
        $allowed = self::allowedMethods($path);
        if ($allowed !== []) {
            header('Allow: ' . implode(', ', $allowed));
        }

        if (in_array($path, ['/api/menu', '/api/pages', '/api/posts'], true)) {
            header('Allow: GET, HEAD, POST');
            ApiResponse::error('method_not_allowed', 'Niedozwolona metoda HTTP.', 405, 0);
        }

        ApiResponse::error('method_not_allowed', 'Niedozwolona metoda HTTP.', 405, 0);
    }

    /** @return list<string> */
    private static function allowedMethods(string $path): array
    {
        if ($path === '/api/pages' || $path === '/api/posts') {
            return ['GET', 'HEAD', 'POST'];
        }
        if (preg_match('#^/api/pages/\d+$#', $path) === 1 || preg_match('#^/api/posts/\d+$#', $path) === 1) {
            return ['PUT'];
        }
        if (preg_match('#^/api/settings/[^/]+/[^/]+$#', $path) === 1) {
            return ['PATCH'];
        }

        return ['GET', 'HEAD'];
    }

    /** @return array<string, mixed> */
    private static function indexPayload(): array
    {
        return [
            'ok' => true,
            'version' => defined('TIPI_VERSION') ? TIPI_VERSION : null,
            'endpoints' => [
                'read' => ['/api/menu', '/api/pages', '/api/posts', '/api/openapi.json'],
                'write' => [
                    'POST /api/pages',
                    'PUT /api/pages/{id}',
                    'POST /api/posts',
                    'PUT /api/posts/{id}',
                    'PATCH /api/settings/{scope}/{key}',
                ],
            ],
            'auth' => [
                'write' => 'Authorization: Bearer <token> lub naglowek X-TIPI-Api-Key',
            ],
        ];
    }
}
