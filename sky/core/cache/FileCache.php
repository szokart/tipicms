<?php

class FileCache implements CacheInterface
{
    private string $baseDir;
    private string $prefix;

    public function __construct(string $baseDir, string $prefix = 'tipicms')
    {
        $this->baseDir = rtrim($baseDir, '\\/');
        $this->prefix = $prefix;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $payload = $this->readPayload($key);
        if ($payload === null) {
            return $default;
        }

        return $payload['value'] ?? $default;
    }

    public function set(string $key, mixed $value, int $ttl = 0): bool
    {
        $filePath = $this->getFilePath($key);
        $directory = dirname($filePath);
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return false;
        }

        $payload = [
            'expires_at' => $ttl > 0 ? (time() + $ttl) : 0,
            'value' => $value,
        ];

        $temporaryPath = $filePath . '.' . uniqid('tmp', true);
        $serialized = serialize($payload);
        if (@file_put_contents($temporaryPath, $serialized, LOCK_EX) === false) {
            @unlink($temporaryPath);
            return false;
        }

        if (!@rename($temporaryPath, $filePath)) {
            @unlink($temporaryPath);
            return false;
        }

        return true;
    }

    public function delete(string $key): bool
    {
        $filePath = $this->getFilePath($key);
        if (!is_file($filePath)) {
            return true;
        }

        return @unlink($filePath);
    }

    public function clear(): bool
    {
        if (!is_dir($this->baseDir)) {
            return true;
        }

        return $this->deleteDirectoryContents($this->baseDir);
    }

    public function has(string $key): bool
    {
        return $this->readPayload($key) !== null;
    }

    /** @return array{expires_at: int, value: mixed}|null */
    private function readPayload(string $key): ?array
    {
        $filePath = $this->getFilePath($key);
        if (!is_file($filePath)) {
            return null;
        }

        $serialized = @file_get_contents($filePath);
        if ($serialized === false || $serialized === '') {
            @unlink($filePath);
            return null;
        }

        $payload = @unserialize($serialized);
        if (!is_array($payload) || !array_key_exists('expires_at', $payload)) {
            @unlink($filePath);
            return null;
        }

        $expiresAt = (int) ($payload['expires_at'] ?? 0);
        if ($expiresAt > 0 && $expiresAt < time()) {
            @unlink($filePath);
            return null;
        }

        return [
            'expires_at' => (int) ($payload['expires_at'] ?? 0),
            'value' => $payload['value'] ?? null,
        ];
    }

    private function getFilePath(string $key): string
    {
        $hash = sha1($this->prefix . ':' . $key);
        return $this->baseDir
            . DIRECTORY_SEPARATOR . substr($hash, 0, 2)
            . DIRECTORY_SEPARATOR . substr($hash, 2, 2)
            . DIRECTORY_SEPARATOR . $hash . '.cache';
    }

    private function deleteDirectoryContents(string $directory): bool
    {
        $items = @scandir($directory);
        if ($items === false) {
            return false;
        }

        $success = true;
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $success = $this->deleteDirectoryContents($path) && $success;
                if (!@rmdir($path)) {
                    $success = false;
                }
                continue;
            }

            if (!@unlink($path)) {
                $success = false;
            }
        }

        return $success;
    }
}