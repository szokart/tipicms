<?php

declare(strict_types=1);

namespace Tipi\Cache;

final class Facade
{
    public static function driver(): \CacheInterface
    {
        return \Tipi\Cache::driver();
    }

    /** @param list<string> $tags */
    public static function remember(string $key, int $ttl, callable $producer, array $tags = []): mixed
    {
        return \Tipi\Cache::remember($key, $ttl, $producer, $tags);
    }

    /** @param list<string> $tags */
    public static function flushTags(array $tags): int
    {
        return \Tipi\Cache::flushTags($tags);
    }

    /** @return array<string, mixed> */
    public static function clearAll(): array
    {
        return \Tipi\Cache::clearAll();
    }
}