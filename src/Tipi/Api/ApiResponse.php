<?php

declare(strict_types=1);

namespace Tipi\Api;

use Tipi\Api\Exception\ApiHttpResponseException;
use Tipi\Security\RateLimiter;

final class ApiResponse
{
    private static bool $throwInTests = false;

    public static function enableTestMode(): void
    {
        self::$throwInTests = true;
    }

    public static function disableTestMode(): void
    {
        self::$throwInTests = false;
    }

    /** @param array<string, mixed> $payload */
    public static function send(array $payload, int $status = 200, int $maxAge = 120): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        if ($maxAge > 0) {
            header('Cache-Control: public, max-age=' . $maxAge . ', stale-while-revalidate=60');
            header('Vary: Accept-Encoding');
        } else {
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }

        if (!self::$throwInTests) {
            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            exit;
        }

        throw new ApiHttpResponseException($status, $payload);
    }

    public static function error(string $code, string $message, int $status, int $maxAge = 0): never
    {
        self::send(['error' => ['code' => $code, 'message' => $message]], $status, $maxAge);
    }

    public static function rateLimit(string $path, bool $isWrite = false): void
    {
        if (!class_exists(RateLimiter::class)) {
            return;
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $bucket = 'api|' . ($isWrite ? 'write' : 'read') . '|' . $path . '|' . $ip;
        $limiter = new RateLimiter();
        $max = self::intEnv($isWrite ? 'TIPI_API_WRITE_RATE_LIMIT' : 'TIPI_API_RATE_LIMIT', $isWrite ? 60 : 120);
        $decay = self::intEnv('TIPI_API_RATE_DECAY', 60);

        if ($limiter->tooManyAttempts($bucket, $max, $decay)) {
            header('Retry-After: ' . (string) $limiter->availableIn($bucket));
            self::error('rate_limited', 'Zbyt wiele zapytan.', 429, 0);
        }

        $limiter->hit($bucket, $decay);
    }

    private static function intEnv(string $name, int $default): int
    {
        $value = getenv($name);
        if ($value === false || trim((string) $value) === '') {
            return $default;
        }

        return max(1, (int) $value);
    }
}
