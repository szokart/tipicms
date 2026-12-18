<?php

class BlockCache
{
    private TaggedCache $cache;

    public function __construct(TaggedCache $cache)
    {
        $this->cache = $cache;
    }

    /** @param list<string> $tags */
    public function remember(string $key, int $ttl, callable $producer, array $tags = []): mixed
    {
        $tags[] = 'block';
        $tags[] = 'block:' . $key;

        return $this->cache->remember('block:' . $key, $ttl, $producer, $tags);
    }

    /** @param list<string> $tags */
    public function flush(array $tags = []): int
    {
        $tags[] = 'block';
        return $this->cache->flushTags($tags);
    }
}