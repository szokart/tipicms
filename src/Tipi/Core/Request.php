<?php

declare(strict_types=1);

namespace Tipi\Core;

final class Request
{
    public static function input(string $key, string $filter = 'string', mixed $default = null): mixed
    {
        $source = $_POST[$key] ?? $_GET[$key] ?? $default;

        if ($source === null) {
            return $default;
        }

        return self::filterValue($source, $filter, $default);
    }

    public static function post(string $key, string $filter = 'string', mixed $default = null): mixed
    {
        if (!array_key_exists($key, $_POST)) {
            return $default;
        }

        return self::filterValue($_POST[$key], $filter, $default);
    }

    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    private static function filterValue(mixed $value, string $filter, mixed $default): mixed
    {
        return match ($filter) {
            'int', 'integer' => filter_var($value, FILTER_VALIDATE_INT) !== false
                ? (int) filter_var($value, FILTER_VALIDATE_INT)
                : (int) ($default ?? 0),
            'float', 'double' => filter_var($value, FILTER_VALIDATE_FLOAT) !== false
                ? (float) filter_var($value, FILTER_VALIDATE_FLOAT)
                : (float) ($default ?? 0.0),
            'bool', 'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $default,
            'email' => filter_var((string) $value, FILTER_VALIDATE_EMAIL) ?: (string) ($default ?? ''),
            'url' => filter_var((string) $value, FILTER_VALIDATE_URL) ?: (string) ($default ?? ''),
            'raw' => is_scalar($value) ? $value : (string) ($default ?? ''),
            'string', 'text' => trim((string) $value),
            default => trim((string) $value),
        };
    }
}
