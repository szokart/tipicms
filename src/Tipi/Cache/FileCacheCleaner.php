<?php

declare(strict_types=1);

namespace Tipi\Cache;

use FilesystemIterator;
use RuntimeException;

final class FileCacheCleaner
{
    /** @return array<string, int> */
    public function clear(string $root, bool $dryRun): array
    {
        foreach (['cache', 'tmp'] as $name) {
            $directory = rtrim($root, '/\\') . '/' . $name;
            if (is_link($directory)) {
                throw new RuntimeException('Katalog cache nie może być dowiązaniem: ' . $directory);
            }
        }
        $result = [];
        foreach (['cache', 'tmp'] as $name) {
            $directory = rtrim($root, '/\\') . '/' . $name;
            $result[$name] = is_dir($directory) ? $this->clearDirectory($directory, $dryRun) : 0;
        }

        return $result;
    }

    private function clearDirectory(string $directory, bool $dryRun): int
    {
        $count = 0;
        foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $item) {
            if (!$item instanceof \SplFileInfo) {
                continue;
            }
            if (in_array($item->getFilename(), ['.htaccess', '.gitignore', '.gitkeep', 'index.php'], true)) {
                continue;
            }
            if ($item->isDir() && !$item->isLink()) {
                $count += $this->clearDirectory($item->getPathname(), $dryRun);
                // Katalog z plikami ochronnymi pozostaje na miejscu.
                if (!$dryRun && iterator_count(new FilesystemIterator($item->getPathname())) === 0) {
                    if (!rmdir($item->getPathname())) {
                        throw new RuntimeException('Nie można usunąć katalogu: ' . $item->getPathname());
                    }
                }
            } else {
                if (!$dryRun && !unlink($item->getPathname())) {
                    throw new RuntimeException('Nie można usunąć pliku: ' . $item->getPathname());
                }
                $count++;
            }
        }

        return $count;
    }
}
