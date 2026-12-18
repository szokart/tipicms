<?php

declare(strict_types=1);

class ReadModels
{
    private const MODEL_MENU = 'menu';
    private const MODEL_POSTS = 'posts';
    private const MODEL_GALLERY = 'gallery';
    private const MODEL_SITEMAP = 'sitemap';

    private const REQUIRED_TABLES = [
        'cms_read_model_state',
        'cms_read_menu',
        'cms_read_posts_listing',
        'cms_read_gallery_listing',
        'cms_read_sitemap',
    ];

    public static function rebuildAll(): array
    {
        return [
            self::MODEL_MENU => self::rebuildMenu(),
            self::MODEL_POSTS => self::rebuildPosts(),
            self::MODEL_GALLERY => self::rebuildGallery(),
            self::MODEL_SITEMAP => self::rebuildSitemap(),
        ];
    }

    public static function rebuild(string $model): int
    {
        return match ($model) {
            self::MODEL_MENU => self::rebuildMenu(),
            self::MODEL_POSTS => self::rebuildPosts(),
            self::MODEL_GALLERY => self::rebuildGallery(),
            self::MODEL_SITEMAP => self::rebuildSitemap(),
            default => throw new InvalidArgumentException('Nieznany read-model: ' . $model),
        };
    }

    public static function markDirtyForTags(array $tags): void
    {
        $tags = array_fill_keys(array_map('strval', $tags), true);
        $models = [];

        if (isset($tags['menu']) || isset($tags['pages']) || isset($tags['sites']) || isset($tags['routing'])) {
            $models[] = self::MODEL_MENU;
            $models[] = self::MODEL_SITEMAP;
        }

        if (isset($tags['posts'])) {
            $models[] = self::MODEL_POSTS;
            $models[] = self::MODEL_SITEMAP;
        }

        if (isset($tags['gallery']) || isset($tags['media'])) {
            $models[] = self::MODEL_GALLERY;
            $models[] = self::MODEL_SITEMAP;
        }

        if (isset($tags['sitemap']) || isset($tags['settings']) || isset($tags['config'])) {
            $models[] = self::MODEL_SITEMAP;
        }

        self::markDirty(array_values(array_unique($models)));
    }

    public static function markDirty(array $models): void
    {
        if ($models === [] || !self::hasSchema()) {
            return;
        }

        foreach ($models as $model) {
            $model = (string) $model;
            if ($model === '') {
                continue;
            }

            Db::query(
                'INSERT INTO cms_read_model_state (`model`, `dirty`, `updated_at`) VALUES (?, 1, NOW()) '
                . 'ON DUPLICATE KEY UPDATE `dirty` = 1, `updated_at` = NOW()',
                [$model]
            );
        }
    }

    public static function status(): array
    {
        if (!self::hasSchema()) {
            return [
                'available' => false,
                'models' => [],
            ];
        }

        $models = [];
        $result = Db::select('cms_read_model_state', null, '*', 'model ASC');
        while ($row = Db::fetch($result)) {
            $models[(string) $row['model']] = [
                'dirty' => (int) ($row['dirty'] ?? 1) === 1,
                'rebuilt_at' => $row['rebuilt_at'] ?? null,
                'updated_at' => $row['updated_at'] ?? null,
                'source_checksum' => $row['source_checksum'] ?? null,
            ];
        }

        return [
            'available' => true,
            'models' => $models,
        ];
    }

    public static function getMenuTree(): ?array
    {
        if (!self::isFresh(self::MODEL_MENU)) {
            return null;
        }

        $menu = [];
        $result = Db::select('cms_read_menu', null, '*', 'parent_id ASC, sort_order ASC, id ASC');
        while ($row = Db::fetch($result)) {
            $parent = (int) ($row['parent_id'] ?? 0);
            $menu[$parent][] = self::menuItemFromReadRow($row);
        }

        return $menu;
    }

    public static function getMenuTopLevel(): ?array
    {
        if (!self::isFresh(self::MODEL_MENU)) {
            return null;
        }

        $menu = [];
        $result = Db::select('cms_read_menu', ['parent_id' => 0], '*', 'sort_order ASC, id ASC');
        while ($row = Db::fetch($result)) {
            $menu[] = self::menuItemFromReadRow($row);
        }

        return $menu;
    }

    public static function getGalleryActiveInMenu(): ?array
    {
        if (!self::isFresh(self::MODEL_GALLERY)) {
            return null;
        }

        $items = [];
        $result = Db::select(
            'cms_read_gallery_listing',
            ['status' => '1', 'in_menu' => '1'],
            '*',
            'sort_order ASC, gallery_id ASC'
        );
        while ($row = Db::fetch($result)) {
            $items[] = self::decodePayloadRow($row['payload'] ?? null, $row);
        }

        return $items;
    }

    public static function getPostsListing(?int $dzial, int $offset, ?int $limit): ?array
    {
        if (!self::isFresh(self::MODEL_POSTS)) {
            return null;
        }

        $where = null;
        $params = [];
        if ($dzial !== null && $dzial > 0) {
            $where = '(gdzial = ? OR dzial_ids LIKE ?)';
            $params = [$dzial, '%|' . $dzial . '|%'];
        }

        $sqlLimit = null;
        if ($limit !== null) {
            $offset = max(0, $offset);
            $limit = max(0, $limit);
            $sqlLimit = $offset . ', ' . $limit;
        }

        $rows = [];
        $result = Db::select('cms_read_posts_listing', $where, '*', 'published_at DESC, post_id DESC', $sqlLimit, $params);
        while ($row = Db::fetch($result)) {
            $rows[] = self::decodePayloadRow($row['payload'] ?? null, $row);
        }

        return $rows;
    }

    public static function getPostsSitemap(string $baseUrl): ?string
    {
        if (!self::isFresh(self::MODEL_SITEMAP)) {
            return null;
        }

        return self::buildSitemapFragment('posts', $baseUrl);
    }

    public static function getPostSitemapRows(): ?array
    {
        if (!self::isFresh(self::MODEL_POSTS)) {
            return null;
        }

        $rows = [];
        $result = Db::select('cms_read_posts_listing', null, '*', 'published_at DESC, post_id DESC');
        while ($row = Db::fetch($result)) {
            $payload = self::decodePayloadRow($row['payload'] ?? null, $row);
            if ((int) ($payload['seo_noindex'] ?? 0) === 1) {
                continue;
            }
            $rows[] = [
                'url_path' => (string) ($payload['url'] ?? $row['url'] ?? ''),
                'section_id' => (int) ($payload['gdzial'] ?? $row['gdzial'] ?? 0),
                'image_path' => (string) ($payload['foto'] ?? $row['foto'] ?? ''),
            ];
        }

        return $rows;
    }

    public static function getPagesSitemap(string $baseUrl, int $homeSiteId = 0): ?string
    {
        if (!self::isFresh(self::MODEL_SITEMAP)) {
            return null;
        }

        return self::buildSitemapFragment('root', $baseUrl, $homeSiteId);
    }

    public static function getRootSitemapRows(): ?array
    {
        if (!self::isFresh(self::MODEL_SITEMAP)) {
            return null;
        }

        $rows = [];
        $result = Db::select('cms_read_sitemap', ['source' => 'root'], '*', 'sort_order ASC, id ASC');
        while ($row = Db::fetch($result)) {
            $rows[] = [
                'source_id' => (int) ($row['source_id'] ?? 0),
                'url_path' => (string) ($row['loc_path'] ?? ''),
                'priority' => (string) ($row['priority'] ?? '1.00'),
            ];
        }

        return $rows;
    }

    private static function rebuildMenu(): int
    {
        self::assertSchema();

        Db::query('DELETE FROM cms_read_menu');

        $count = 0;
        $result = Db::select('root', ['in_menu' => ['1', '3']], '*', 'rodzic ASC, sort ASC, id ASC');
        while ($row = Db::fetch($result)) {
            $typ = (int) ($row['typ'] ?? 0);
            Db::insert('cms_read_menu', [
                'id' => (int) ($row['id'] ?? 0),
                'parent_id' => (int) ($row['rodzic'] ?? 0),
                'url' => (string) ($row['url'] ?? ''),
                'typ' => $typ,
                'title' => (string) ($row['nazwa'] ?? ''),
                'surl' => $typ === 5 ? (string) ($row['tresc'] ?? '') : '',
                'in_menu' => (string) ($row['in_menu'] ?? ''),
                'sort_order' => (int) ($row['sort'] ?? 0),
                'payload' => self::encodePayload($row),
            ]);
            $count++;
        }

        self::markFresh(self::MODEL_MENU, (string) $count);
        return $count;
    }

    private static function rebuildPosts(): int
    {
        self::assertSchema();

        Db::query('DELETE FROM cms_read_posts_listing');

        $count = 0;
        $result = Db::select('posts', ['status' => '1'], '*', 'czasp DESC, id DESC');
        while ($row = Db::fetch($result)) {
            $postId = (int) ($row['id'] ?? 0);
            if ($postId <= 0) {
                continue;
            }

            $dzialIds = self::extractDzialIds($row);
            Db::insert('cms_read_posts_listing', [
                'post_id' => $postId,
                'url' => (string) ($row['url'] ?? ''),
                'title' => (string) ($row['nazwa'] ?? ''),
                'foto' => (string) ($row['foto'] ?? ''),
                'gdzial' => (int) ($row['gdzial'] ?? 0),
                'dzial_ids' => $dzialIds === [] ? '' : '|' . implode('|', $dzialIds) . '|',
                'published_at' => self::normalizeDateTime($row['czasp'] ?? null),
                'payload' => self::encodePayload($row),
            ]);
            $count++;
        }

        self::markFresh(self::MODEL_POSTS, (string) $count);
        return $count;
    }

    private static function rebuildGallery(): int
    {
        self::assertSchema();

        Db::query('DELETE FROM cms_read_gallery_listing');

        $schema = self::gallerySchema();
        $count = 0;
        $result = Db::select('gallery', null, '*', $schema['sort'] . ' ASC, ' . $schema['id'] . ' ASC');
        while ($row = Db::fetch($result)) {
            $galleryId = (int) ($row[$schema['id']] ?? 0);
            if ($galleryId <= 0) {
                continue;
            }

            Db::insert('cms_read_gallery_listing', [
                'gallery_id' => $galleryId,
                'title' => (string) ($row[$schema['name']] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'in_menu' => (string) ($row['in_menu'] ?? ''),
                'sort_order' => (int) ($row[$schema['sort']] ?? 0),
                'payload' => self::encodePayload(self::normalizeGalleryRow($row, $schema)),
            ]);
            $count++;
        }

        self::markFresh(self::MODEL_GALLERY, (string) $count);
        return $count;
    }

    private static function rebuildSitemap(): int
    {
        self::assertSchema();

        Db::query('DELETE FROM cms_read_sitemap');

        $count = 0;
        $result = Db::select('root', ['in_menu' => ['1', '3']], '*', 'rodzic ASC, sort ASC, id ASC');
        while ($row = Db::fetch($result)) {
            if ((int) ($row['typ'] ?? 0) === 5) {
                continue;
            }
            if ((int) ($row['seo_noindex'] ?? 0) === 1) {
                continue;
            }

            Db::insert('cms_read_sitemap', [
                'source' => 'root',
                'source_id' => (int) ($row['id'] ?? 0),
                'loc_path' => (string) ($row['url'] ?? ''),
                'priority' => '1.00',
                'image_path' => null,
                'sort_order' => (int) ($row['sort'] ?? 0),
            ]);
            $count++;
        }

        $result = Db::select('posts', ['status' => '1'], '*', 'czasp DESC, id DESC');
        while ($row = Db::fetch($result)) {
            $postId = (int) ($row['id'] ?? 0);
            if ($postId <= 0) {
                continue;
            }
            if ((int) ($row['seo_noindex'] ?? 0) === 1) {
                continue;
            }

            Db::insert('cms_read_sitemap', [
                'source' => 'posts',
                'source_id' => $postId,
                'loc_path' => self::postLocPath($row),
                'priority' => '0.80',
                'image_path' => (string) ($row['foto'] ?? '') !== '' ? (string) ($row['foto'] ?? '') : null,
                'sort_order' => $postId,
            ]);
            $count++;
        }

        self::markFresh(self::MODEL_SITEMAP, (string) $count);
        return $count;
    }

    private static function buildSitemapFragment(string $source, string $baseUrl, int $homeSiteId = 0): string
    {
        $baseUrl = rtrim($baseUrl, '/');
        $sitemap = '';
        $result = Db::select('cms_read_sitemap', ['source' => $source], '*', 'sort_order ASC, id ASC');
        while ($row = Db::fetch($result)) {
            $locPath = trim((string) ($row['loc_path'] ?? ''), '/');
            $loc = $baseUrl . ($locPath !== '' ? '/' . $locPath : '');

            if ($source === 'root' && $homeSiteId > 0 && (int) ($row['source_id'] ?? 0) === $homeSiteId) {
                $loc = $baseUrl;
            }

            $sitemap .= '<url><loc>' . htmlspecialchars($loc, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</loc><priority>' . $row['priority'] . '</priority>';
            if ($source === 'posts' && (string) ($row['image_path'] ?? '') !== '') {
                $image = $baseUrl . '/media/' . ltrim((string) $row['image_path'], '/');
                $sitemap .= '<image:image><image:loc>' . htmlspecialchars($image, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</image:loc></image:image>';
            }
            $sitemap .= '</url>' . "\n";
        }

        return $sitemap;
    }

    private static function postLocPath(array $row): string
    {
        $postUrl = trim((string) ($row['url'] ?? ''), '/');
        $section = (int) ($row['gdzial'] ?? 0);
        if ($section <= 0) {
            return $postUrl;
        }

        $parent = Db::fetch(Db::select('root', ['id' => $section], 'url', null, '1'));
        $parentUrl = is_array($parent) ? trim((string) ($parent['url'] ?? ''), '/') : '';

        return trim($parentUrl . '/' . $postUrl, '/');
    }

    private static function menuItemFromReadRow(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'url' => (string) ($row['url'] ?? ''),
            'typ' => (int) ($row['typ'] ?? 0),
            'nazwa' => (string) ($row['title'] ?? ''),
            'surl' => (string) ($row['surl'] ?? ''),
        ];
    }

    private static function decodePayloadRow(mixed $payload, array $fallback): array
    {
        if (is_string($payload) && $payload !== '') {
            $decoded = json_decode($payload, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $fallback;
    }

    private static function encodePayload(array $row): string
    {
        return (string) json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function extractDzialIds(array $row): array
    {
        $ids = [];
        foreach (['gdzial', 'dzial'] as $field) {
            $value = (string) ($row[$field] ?? '');
            if ($value === '') {
                continue;
            }

            if (preg_match_all('/\d+/', $value, $matches)) {
                foreach ($matches[0] as $id) {
                    $id = (int) $id;
                    if ($id > 0) {
                        $ids[$id] = $id;
                    }
                }
            }
        }

        ksort($ids);
        return array_values($ids);
    }

    private static function gallerySchema(): array
    {
        $columns = [];
        $result = Db::query('SHOW COLUMNS FROM {prefix}gallery');
        while ($row = Db::fetch($result)) {
            $columns[] = (string) ($row['Field'] ?? '');
        }

        return [
            'id' => in_array('gallery_id', $columns, true) ? 'gallery_id' : 'id',
            'name' => in_array('name', $columns, true) ? 'name' : 'nazwa',
            'sort' => in_array('sort', $columns, true) ? 'sort' : (in_array('id', $columns, true) ? 'id' : 'gallery_id'),
        ];
    }

    private static function normalizeGalleryRow(array $row, array $schema): array
    {
        $row['gallery_id'] = $row['gallery_id'] ?? ($row[$schema['id']] ?? null);
        $row['name'] = $row['name'] ?? ($row[$schema['name']] ?? '');
        return $row;
    }

    private static function normalizeDateTime(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00 00:00:00') {
            return null;
        }

        return $value;
    }

    private static function markFresh(string $model, string $checksum): void
    {
        Db::query(
            'INSERT INTO cms_read_model_state (`model`, `dirty`, `source_checksum`, `rebuilt_at`, `updated_at`) '
            . 'VALUES (?, 0, SHA1(?), NOW(), NOW()) '
            . 'ON DUPLICATE KEY UPDATE `dirty` = 0, `source_checksum` = SHA1(?), `rebuilt_at` = NOW(), `updated_at` = NOW()',
            [$model, $checksum, $checksum]
        );
    }

    private static function isFresh(string $model): bool
    {
        if (!self::hasSchema()) {
            return false;
        }

        $row = Db::fetch(Db::select('cms_read_model_state', ['model' => $model], '*', null, '1'));
        if (!is_array($row)) {
            return false;
        }

        return (int) ($row['dirty'] ?? 1) === 0 && !empty($row['rebuilt_at']);
    }

    private static function assertSchema(): void
    {
        if (!self::hasSchema()) {
            throw new RuntimeException('Brak tabel read-modeli. Uruchom migracje 0013_read_models.');
        }
    }

    private static function hasSchema(): bool
    {
        foreach (self::REQUIRED_TABLES as $table) {
            if (!self::tableExists($table)) {
                return false;
            }
        }

        return true;
    }

    private static function tableExists(string $table): bool
    {
        try {
            $result = Db::query(
                'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1',
                [$table]
            );
            return (bool) Db::fetch($result);
        } catch (Throwable $e) {
            return false;
        }
    }
}
