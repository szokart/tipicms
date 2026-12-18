<?php

declare(strict_types=1);

namespace Tipi\Api;

use Tipi\Core\Request;

final class ApiRequest
{
    public static function method(): string
    {
        return Request::method();
    }

    /** @return array<string, mixed> */
    public static function jsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string, mixed> $payload */
    public static function string(array $payload, string ...$keys): string
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }
            $value = $payload[$key];
            if (is_scalar($value) || $value === null) {
                return trim((string) $value);
            }
        }

        return '';
    }

    /** @param array<string, mixed> $payload */
    public static function int(array $payload, string ...$keys): int
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }
            if (is_numeric($payload[$key])) {
                return (int) $payload[$key];
            }
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public static function arrayValue(array $payload, string $key): array
    {
        $value = $payload[$key] ?? null;

        return is_array($value) ? $value : [];
    }
}
