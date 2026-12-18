<?php

class TaggedCache
{
    private CacheInterface $driver;
    private string $namespace;

    public function __construct(CacheInterface $driver, string $namespace = 'tipicms')
    {
        $this->driver = $driver;
        $this->namespace = $namespace;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $payload = $this->driver->get($this->itemKey($key));
        if (!is_array($payload) || !array_key_exists('value', $payload)) {
            return $default;
        }

        return $payload['value'];
    }

    public function has(string $key): bool
    {
        return $this->driver->has($this->itemKey($key));
    }

    /** @param list<string> $tags */
    public function set(string $key, mixed $value, int $ttl = 0, array $tags = []): bool
    {
        $normalizedTags = $this->normalizeTags($tags);
        $existingPayload = $this->driver->get($this->itemKey($key));
        $existingTags = is_array($existingPayload) ? $this->normalizeTags($existingPayload['tags'] ?? []) : [];

        $payload = [
            'value' => $value,
            'tags' => $normalizedTags,
            'stored_at' => time(),
        ];

        $stored = $this->driver->set($this->itemKey($key), $payload, $ttl);
        if (!$stored) {
            return false;
        }

        foreach (array_diff($existingTags, $normalizedTags) as $tag) {
            $this->updateTagIndex($tag, $key, false);
        }

        foreach ($normalizedTags as $tag) {
            $this->updateTagIndex($tag, $key, true);
        }

        return true;
    }

    /** @param list<string> $tags */
    public function remember(string $key, int $ttl, callable $producer, array $tags = []): mixed
    {
        if ($this->has($key)) {
            return $this->get($key);
        }

        $value = $producer();
        $this->set($key, $value, $ttl, $tags);

        return $value;
    }

    public function delete(string $key): bool
    {
        $payload = $this->driver->get($this->itemKey($key));
        $tags = is_array($payload) ? $this->normalizeTags($payload['tags'] ?? []) : [];
        foreach ($tags as $tag) {
            $this->updateTagIndex($tag, $key, false);
        }

        return $this->driver->delete($this->itemKey($key));
    }

    /** @param list<string> $tags */
    public function flushTags(array $tags): int
    {
        $deleted = 0;
        foreach ($this->normalizeTags($tags) as $tag) {
            $keys = array_keys($this->getTagIndex($tag));
            foreach ($keys as $key) {
                if ($this->delete($key)) {
                    $deleted++;
                }
            }
            $this->driver->delete($this->tagKey($tag));
        }

        return $deleted;
    }

    public function clear(): bool
    {
        return $this->driver->clear();
    }

    private function itemKey(string $key): string
    {
        return $this->namespace . ':item:' . $key;
    }

    private function tagKey(string $tag): string
    {
        return $this->namespace . ':tag:' . $tag;
    }

    /** @return array<string, int> */
    private function getTagIndex(string $tag): array
    {
        $index = $this->driver->get($this->tagKey($tag), []);
        return is_array($index) ? $index : [];
    }

    private function updateTagIndex(string $tag, string $key, bool $add): void
    {
        $index = $this->getTagIndex($tag);
        if ($add) {
            $index[$key] = 1;
            $this->driver->set($this->tagKey($tag), $index);
            return;
        }

        unset($index[$key]);
        if ($index === []) {
            $this->driver->delete($this->tagKey($tag));
            return;
        }

        $this->driver->set($this->tagKey($tag), $index);
    }

    /**
     * @param list<string> $tags
     * @return list<string>
     */
    private function normalizeTags(array $tags): array
    {
        $normalized = [];
        foreach ($tags as $tag) {
            $candidate = strtolower(trim((string) $tag));
            if ($candidate === '') {
                continue;
            }

            $normalized[$candidate] = $candidate;
        }

        return array_values($normalized);
    }
}