<?php

declare(strict_types=1);

class RedisCache implements CacheInterface
{
    private \Redis $redis;
    private string $prefix;

    public function __construct(\Redis $redis, string $prefix = 'tipicms')
    {
        $this->redis = $redis;
        $this->prefix = rtrim($prefix, ':') . ':';
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $raw = $this->redis->get($this->prefix . $key);
        if ($raw === false) {
            return $default;
        }

        $decoded = @unserialize((string) $raw);
        if ($decoded === false && $raw !== serialize(false)) {
            return $default;
        }

        if (!is_array($decoded) || !array_key_exists('value', $decoded)) {
            return $default;
        }

        if (!empty($decoded['expires_at']) && (int) $decoded['expires_at'] < time()) {
            $this->delete($key);

            return $default;
        }

        return $decoded['value'];
    }

    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        $payload = serialize([
            'expires_at' => $ttl > 0 ? time() + $ttl : 0,
            'value' => $value,
        ]);

        if ($ttl > 0) {
            return (bool) $this->redis->setex($this->prefix . $key, $ttl, $payload);
        }

        return (bool) $this->redis->set($this->prefix . $key, $payload);
    }

    public function delete(string $key): bool
    {
        $result = $this->redis->del($this->prefix . $key);

        return is_int($result) && $result >= 0;
    }

    public function clear(): bool
    {
        $iterator = null;
        do {
            $keys = $this->redis->scan($iterator, $this->prefix . '*', 100);
            if ($keys !== false && $keys !== []) {
                $this->redis->del(...$keys);
            }
        } while ($iterator > 0);

        return true;
    }

    public function has(string $key): bool
    {
        return $this->get($key, '__missing__') !== '__missing__';
    }
}
