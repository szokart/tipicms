<?php

namespace Tipi;

require_once dirname(__DIR__) . '/cache/CacheInterface.php';
require_once dirname(__DIR__) . '/cache/FileCache.php';
require_once dirname(__DIR__) . '/cache/ApcuCache.php';
require_once dirname(__DIR__) . '/cache/TaggedCache.php';
require_once dirname(__DIR__) . '/cache/BlockCache.php';
require_once dirname(__DIR__) . '/cache/ConfigCache.php';
require_once dirname(__DIR__) . '/cache/CacheManager.php';

final class Cache
{
    public static function driver(): \CacheInterface
    {
        return \CacheManager::driver();
    }

    public static function remember(string $key, int $ttl, callable $producer, array $tags = []): mixed
    {
        return \CacheManager::remember($key, $ttl, $producer, $tags);
    }

    public static function block(string $key, int $ttl, array $tags, callable $producer): mixed
    {
        return \CacheManager::block()->remember($key, $ttl, $producer, $tags);
    }

    public static function config(string $key, int $ttl, callable $producer, array $tags = []): mixed
    {
        return \CacheManager::config()->remember($key, $ttl, $producer, $tags);
    }

    public static function flushTags(array $tags): int
    {
        return \CacheManager::flushTags($tags);
    }

    public static function clearAll(): array
    {
        return \CacheManager::clearAll();
    }
}