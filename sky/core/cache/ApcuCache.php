<?php

class ApcuCache implements CacheInterface
{
    private string $prefix;

    public function __construct(string $prefix = 'tipicms')
    {
        $this->prefix = $prefix;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->isAvailable()) {
            return $default;
        }

        $success = false;
        $value = apcu_fetch($this->normalizeKey($key), $success);

        return $success ? $value : $default;
    }

    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        return apcu_store($this->normalizeKey($key), $value, max(0, $ttl));
    }

    public function delete(string $key): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        return apcu_delete($this->normalizeKey($key));
    }

    public function clear(): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        $cacheInfo = apcu_cache_info();
        if (!is_array($cacheInfo) || !isset($cacheInfo['cache_list']) || !is_array($cacheInfo['cache_list'])) {
            return false;
        }

        $success = true;
        $keyPrefix = $this->prefix . ':';
        foreach ($cacheInfo['cache_list'] as $item) {
            $key = $item['info'] ?? null;
            if (!is_string($key) || !str_starts_with($key, $keyPrefix)) {
                continue;
            }

            $success = apcu_delete($key) && $success;
        }

        return $success;
    }

    public function has(string $key): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        return apcu_exists($this->normalizeKey($key));
    }

    private function normalizeKey(string $key): string
    {
        return $this->prefix . ':' . $key;
    }

    private function isAvailable(): bool
    {
        return function_exists('apcu_fetch')
            && function_exists('apcu_store')
            && function_exists('apcu_exists')
            && filter_var(ini_get('apc.enabled'), FILTER_VALIDATE_BOOL) !== false;
    }
}
