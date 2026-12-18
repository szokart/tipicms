<?php

class ConfigCache
{
    private TaggedCache $cache;

    public function __construct(TaggedCache $cache)
    {
        $this->cache = $cache;
    }

    /** @param list<string> $tags */
    public function remember(string $key, int $ttl, callable $producer, array $tags = []): mixed
    {
        $tags[] = 'config';
        $tags[] = 'config:' . $key;

        return $this->cache->remember('config:' . $key, $ttl, $producer, $tags);
    }

    /** @param list<string> $tags */
    public function flush(array $tags = []): int
    {
        $tags[] = 'config';
        return $this->cache->flushTags($tags);
    }
}