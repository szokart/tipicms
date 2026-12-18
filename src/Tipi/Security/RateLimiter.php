<?php

declare(strict_types=1);

namespace Tipi\Security;

final class RateLimiter
{
    private string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $rootDir = defined('ROOT_DIR') ? rtrim((string) ROOT_DIR, '\\/') : dirname(__DIR__, 3);
        $this->storageDir = $storageDir ?? $rootDir . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'rate-limit';
    }

    public function tooManyAttempts(string $bucket, int $maxAttempts, int $decaySeconds): bool
    {
        $state = $this->readState($bucket);

        if ($state['reset_at'] <= time()) {
            return false;
        }

        return $state['attempts'] >= $maxAttempts;
    }

    public function hit(string $bucket, int $decaySeconds): int
    {
        $state = $this->readState($bucket);
        $now = time();

        if ($state['reset_at'] <= $now) {
            $state = ['attempts' => 0, 'reset_at' => $now + $decaySeconds];
        }

        $state['attempts']++;
        $this->writeState($bucket, $state);

        return $state['attempts'];
    }

    public function clear(string $bucket): void
    {
        $path = $this->getBucketPath($bucket);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function availableIn(string $bucket): int
    {
        $state = $this->readState($bucket);
        $remaining = $state['reset_at'] - time();

        return $remaining > 0 ? $remaining : 0;
    }

    /** @return array{attempts: int, reset_at: int} */
    private function readState(string $bucket): array
    {
        $path = $this->getBucketPath($bucket);
        if (!is_file($path)) {
            return ['attempts' => 0, 'reset_at' => 0];
        }

        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return ['attempts' => 0, 'reset_at' => 0];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['attempts' => 0, 'reset_at' => 0];
        }

        return [
            'attempts' => (int) ($decoded['attempts'] ?? 0),
            'reset_at' => (int) ($decoded['reset_at'] ?? 0),
        ];
    }

    /** @param array{attempts: int, reset_at: int} $state */
    private function writeState(string $bucket, array $state): void
    {
        if (!is_dir($this->storageDir) && !@mkdir($this->storageDir, 0775, true) && !is_dir($this->storageDir)) {
            return;
        }

        $path = $this->getBucketPath($bucket);
        @file_put_contents($path, json_encode($state, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private function getBucketPath(string $bucket): string
    {
        return $this->storageDir . DIRECTORY_SEPARATOR . hash('sha256', $bucket) . '.json';
    }
}
