<?php

declare(strict_types=1);

namespace Tipi\Api\Support;

final class ContentSupport
{
    public static function slug(string $text): string
    {
        if (class_exists('Wind', false)) {
            return \Wind::CreoLink($text);
        }

        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9\-_]+/u', '-', $slug) ?? '';
        $slug = trim((string) $slug, '-');

        return $slug !== '' ? $slug : 'item';
    }

    public static function uniqueRootUrl(string $slug, ?int $excludeId = null): string
    {
        $existing = [];
        if (!class_exists('Db', false)) {
            return $slug;
        }

        $result = \Db::select('root', [], 'id, url');
        while ($row = \Db::fetch($result)) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            if ($excludeId !== null && $id === $excludeId) {
                continue;
            }
            $existing[] = (string) ($row['url'] ?? '');
        }
        \Db::close();

        if (!in_array($slug, $existing, true)) {
            return $slug;
        }

        for ($i = 0; $i < 99; $i++) {
            $candidate = $slug . $i;
            if (!in_array($candidate, $existing, true)) {
                return $candidate;
            }
        }

        return $slug . '-' . bin2hex(random_bytes(2));
    }

    public static function uniquePostUrl(string $slug, ?int $excludeId = null): string
    {
        $existing = [];
        if (!class_exists('Db', false)) {
            return $slug;
        }

        $result = \Db::select('posts', [], 'id, url');
        while ($row = \Db::fetch($result)) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            if ($excludeId !== null && $id === $excludeId) {
                continue;
            }
            $existing[] = (string) ($row['url'] ?? '');
        }
        \Db::close();

        if (!in_array($slug, $existing, true)) {
            return $slug;
        }

        for ($i = 0; $i < 99; $i++) {
            $candidate = $slug . $i;
            if (!in_array($candidate, $existing, true)) {
                return $candidate;
            }
        }

        return $slug . '-' . bin2hex(random_bytes(2));
    }

    public static function parentLevel(int $parentId): int
    {
        if ($parentId <= 0 || !class_exists('Db', false)) {
            return 0;
        }

        $parent = \Db::fetch(\Db::select('root', ['id' => $parentId], 'poziom', null, '1'));
        \Db::close();
        if (!is_array($parent)) {
            return 0;
        }

        return (int) ($parent['poziom'] ?? 0) + 1;
    }

    public static function buildPagePath(string $url, int $parentId): string
    {
        $path = trim($url, '/');
        if ($parentId <= 0 || !class_exists('Db', false)) {
            return $path;
        }

        $segments = [];
        $currentParent = $parentId;
        $guard = 0;
        while ($currentParent > 0 && $guard < 10) {
            $row = \Db::fetch(\Db::select('root', ['id' => $currentParent], 'url, rodzic', null, '1'));
            \Db::close();
            if (!is_array($row)) {
                break;
            }
            $segments[] = trim((string) ($row['url'] ?? ''), '/');
            $currentParent = (int) ($row['rodzic'] ?? 0);
            $guard++;
        }

        if ($segments === []) {
            return $path;
        }

        $segments = array_reverse($segments);

        return trim(implode('/', $segments) . '/' . $path, '/');
    }

    /** @param list<string> $tags */
    public static function flushTags(array $tags): void
    {
        if ($tags === []) {
            return;
        }

        if (class_exists('ReadModels', false)) {
            \ReadModels::markDirtyForTags($tags);
        }

        try {
            \Tipi\Cache::flushTags($tags);
        } catch (\Throwable $e) {
            if (class_exists('logger', false)) {
                \logger::addEvent(2, __FILE__, __LINE__, 'API cache flush warning: ' . $e->getMessage());
            }
        }
    }

    /** @param array<string, mixed>|null $details */
    public static function audit(string $action, string $entity, string $entityId, ?array $details = null): void
    {
        if (!class_exists(\Tipi\Admin\AuditLog::class, false)) {
            return;
        }

        \Tipi\Admin\AuditLog::record($action, $entity, $entityId, $details, null);
    }
}
