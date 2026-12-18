<?php

declare(strict_types=1);

/**
 * TIPIcms REST API (2.7.5 read-only, 3.1.0 write + auth).
 *
 * Endpointy publiczne (odczyt):
 *   GET /api/menu
 *   GET /api/pages?limit=50&offset=0&include=content
 *   GET /api/posts?limit=20&offset=0&section=<id>&include=content
 *
 * Endpointy zapisu (wymagaja tokenu Bearer / X-TIPI-Api-Key):
 *   POST /api/pages
 *   PUT /api/pages/{id}
 *   POST /api/posts
 *   PUT /api/posts/{id}
 *   PATCH /api/settings/{scope}/{key}
 */
final class TipiApi
{
    private const MAX_LIMIT = 100;
    private const DEFAULT_LIMIT = 20;

    public static function handle(string $path): bool
    {
        if (!class_exists(\Tipi\Api\ApiRouter::class)) {
            $bootstrapPath = dirname(__DIR__, 2) . '/src/Tipi/Api/bootstrap.php';
            if (is_file($bootstrapPath)) {
                require_once $bootstrapPath;
            }
        }

        if (class_exists(\Tipi\Api\ApiRouter::class)) {
            return \Tipi\Api\ApiRouter::handle($path);
        }

        return self::legacyReadOnlyHandle($path);
    }

    /**
     * @return array{data: list<array<string, mixed>>, source: string}
     */
    public static function menu(): array
    {
        $items = [];
        if (class_exists('ReadModels', false)) {
            $read = ReadModels::getMenuTopLevel();
            if (is_array($read)) {
                foreach ($read as $row) {
                    $items[] = self::mapMenuItem($row);
                }
                return ['data' => $items, 'source' => 'read-model'];
            }
        }

        $result = Db::select('root', ['in_menu' => ['1', '3']], '*', 'rodzic ASC, sort ASC, id ASC');
        while ($row = Db::fetch($result)) {
            $items[] = self::mapMenuItem($row);
        }

        return ['data' => $items, 'source' => 'legacy'];
    }

    /**
     * @return array{data: list<array<string, mixed>>, source: string, meta?: array<string, mixed>}
     */
    public static function pages(): array
    {
        [$limit, $offset] = self::limitOffset();
        $includeContent = self::includeContent();

        $rows = [];
        $result = Db::select('root', ['in_menu' => ['1', '3']], '*', 'rodzic ASC, sort ASC, id ASC', $offset . ', ' . $limit);
        while ($row = Db::fetch($result)) {
            $rows[] = self::mapPage($row, $includeContent);
        }

        return [
            'data' => $rows,
            'meta' => ['limit' => $limit, 'offset' => $offset, 'count' => count($rows)],
            'source' => 'legacy',
        ];
    }

    /**
     * @return array{data: list<array<string, mixed>>, source: string, meta: array<string, mixed>}
     */
    public static function posts(): array
    {
        [$limit, $offset] = self::limitOffset();
        $includeContent = self::includeContent();
        $section = isset($_GET['section']) ? max(0, (int) $_GET['section']) : 0;

        $rows = [];
        if (class_exists('ReadModels', false)) {
            $read = ReadModels::getPostsListing($section > 0 ? $section : null, $offset, $limit);
            if (is_array($read)) {
                foreach ($read as $row) {
                    $rows[] = self::mapPost($row, $includeContent);
                }
                return [
                    'data' => $rows,
                    'meta' => ['limit' => $limit, 'offset' => $offset, 'count' => count($rows), 'section' => $section ?: null],
                    'source' => 'read-model',
                ];
            }
        }

        $where = ['status' => '1'];
        if ($section > 0) {
            $where['gdzial'] = $section;
        }
        $result = Db::select('posts', $where, '*', 'czasp DESC, id DESC', $offset . ', ' . $limit);
        while ($row = Db::fetch($result)) {
            $rows[] = self::mapPost($row, $includeContent);
        }

        return [
            'data' => $rows,
            'meta' => ['limit' => $limit, 'offset' => $offset, 'count' => count($rows), 'section' => $section ?: null],
            'source' => 'legacy',
        ];
    }

    private static function legacyReadOnlyHandle(string $path): bool
    {
        $path = '/' . trim($path, '/');
        if ($path === '/api') {
            self::respond([
                'ok' => true,
                'version' => defined('TIPI_VERSION') ? TIPI_VERSION : null,
                'endpoints' => ['/api/menu', '/api/pages', '/api/posts'],
            ]);
            return true;
        }

        if (!str_starts_with($path, '/api/')) {
            return false;
        }

        self::enforceGet();
        self::rateLimit($path);

        try {
            match ($path) {
                '/api/menu' => self::respond(self::menu(), 200, 300),
                '/api/pages' => self::respond(self::pages(), 200, 120),
                '/api/posts' => self::respond(self::posts(), 200, 120),
                default => self::respondError('not_found', 'Endpoint nie istnieje.', 404, 60),
            };
        } catch (Throwable $e) {
            if (class_exists('logger', false)) {
                logger::addEvent(3, __FILE__, __LINE__, 'API error: ' . $e->getMessage());
            }
            self::respondError('server_error', 'Blad API.', 500, 0);
        }

        return true;
    }

    private static function enforceGet(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'GET' || $method === 'HEAD') {
            return;
        }

        header('Allow: GET, HEAD');
        self::respondError('method_not_allowed', 'API jest tylko do odczytu.', 405, 0);
    }

    private static function rateLimit(string $path): void
    {
        if (!class_exists('\Tipi\Security\RateLimiter')) {
            $limiterPath = dirname(__DIR__, 2) . '/src/Tipi/Security/RateLimiter.php';
            if (is_file($limiterPath)) {
                require_once $limiterPath;
            }
        }

        if (!class_exists('\Tipi\Security\RateLimiter')) {
            return;
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $bucket = 'api|' . $path . '|' . $ip;
        $limiter = new \Tipi\Security\RateLimiter();
        $max = self::intEnv('TIPI_API_RATE_LIMIT', 120);
        $decay = self::intEnv('TIPI_API_RATE_DECAY', 60);

        if ($limiter->tooManyAttempts($bucket, $max, $decay)) {
            header('Retry-After: ' . (string) $limiter->availableIn($bucket));
            self::respondError('rate_limited', 'Zbyt wiele zapytan.', 429, 0);
        }

        $limiter->hit($bucket, $decay);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function mapMenuItem(array $row): array
    {
        $typ = (int) ($row['typ'] ?? 0);
        $url = (string) ($row['url'] ?? '');
        if ($typ === 5 && (string) ($row['surl'] ?? '') !== '') {
            $url = (string) $row['surl'];
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'parent_id' => (int) ($row['rodzic'] ?? $row['parent_id'] ?? 0),
            'title' => (string) ($row['nazwa'] ?? $row['title'] ?? ''),
            'url' => self::absoluteUrl($url),
            'path' => trim($url, '/'),
            'type' => $typ,
            'sort' => (int) ($row['sort'] ?? $row['sort_order'] ?? 0),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function mapPage(array $row, bool $includeContent): array
    {
        $item = [
            'id' => (int) ($row['id'] ?? 0),
            'parent_id' => (int) ($row['rodzic'] ?? 0),
            'title' => (string) ($row['nazwa'] ?? ''),
            'url' => self::absoluteUrl((string) ($row['url'] ?? '')),
            'path' => trim((string) ($row['url'] ?? ''), '/'),
            'type' => (int) ($row['typ'] ?? 0),
            'layout' => (string) ($row['layout'] ?? ''),
            'meta' => [
                'title' => (string) ($row['tytul_meta'] ?? ''),
                'description' => (string) ($row['opis_meta'] ?? ''),
                'keywords' => (string) ($row['slowa_meta'] ?? ''),
            ],
        ];
        if ($includeContent) {
            $item['content_html'] = (string) ($row['tresc'] ?? '');
        }
        return $item;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function mapPost(array $row, bool $includeContent): array
    {
        $path = self::postPath($row);
        $item = [
            'id' => (int) ($row['id'] ?? $row['post_id'] ?? 0),
            'title' => (string) ($row['nazwa'] ?? $row['title'] ?? ''),
            'url' => self::absoluteUrl($path),
            'path' => $path,
            'section_id' => (int) ($row['gdzial'] ?? 0),
            'published_at' => (string) ($row['czasp'] ?? $row['published_at'] ?? ''),
            'image' => self::mediaUrl((string) ($row['foto'] ?? '')),
            'excerpt' => self::excerpt($row),
            'meta' => [
                'title' => (string) ($row['tytul_meta'] ?? ''),
                'description' => (string) ($row['opis_meta'] ?? ''),
            ],
        ];
        if ($includeContent) {
            $item['content_html'] = (string) ($row['tresc'] ?? '');
        }
        return $item;
    }

    /** @param array<string, mixed> $row */
    private static function postPath(array $row): string
    {
        $url = trim((string) ($row['url'] ?? ''), '/');
        if (str_contains($url, '/')) {
            return $url;
        }

        $section = (int) ($row['gdzial'] ?? 0);
        if ($section <= 0) {
            return $url;
        }

        $parent = Db::fetch(Db::select('root', ['id' => $section], '*', null, '1'));
        $parentUrl = is_array($parent) ? trim((string) ($parent['url'] ?? ''), '/') : '';

        return trim($parentUrl . '/' . $url, '/');
    }

    /** @param array<string, mixed> $row */
    private static function excerpt(array $row): string
    {
        foreach (['opis', 'opis_meta', 'lead', 'skrot'] as $key) {
            $value = trim(strip_tags((string) ($row[$key] ?? '')));
            if ($value !== '') {
                return mb_substr($value, 0, 240, 'UTF-8');
            }
        }

        return mb_substr(trim(strip_tags((string) ($row['tresc'] ?? ''))), 0, 240, 'UTF-8');
    }

    private static function includeContent(): bool
    {
        $include = strtolower((string) ($_GET['include'] ?? ''));
        return in_array('content', array_filter(array_map('trim', explode(',', $include))), true);
    }

    /** @return array{0:int,1:int} */
    private static function limitOffset(): array
    {
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : self::DEFAULT_LIMIT;
        $offset = isset($_GET['offset']) ? (int) $_GET['offset'] : 0;

        return [max(1, min(self::MAX_LIMIT, $limit)), max(0, $offset)];
    }

    private static function absoluteUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return self::baseUrl() . '/';
        }
        if (preg_match('~^https?://~i', $path) === 1) {
            return $path;
        }
        return self::baseUrl() . '/' . ltrim($path, '/');
    }

    private static function mediaUrl(string $path): ?string
    {
        $path = trim($path);
        if ($path === '') {
            return null;
        }
        if (preg_match('~^https?://~i', $path) === 1) {
            return $path;
        }
        return self::baseUrl() . '/media/' . ltrim($path, '/');
    }

    private static function baseUrl(): string
    {
        global $sky;
        $base = trim((string) ($sky['sky']['base_url'] ?? ''));
        if ($base !== '') {
            return rtrim($base, '/');
        }

        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $scheme . '://' . $host;
    }

    private static function intEnv(string $name, int $default): int
    {
        $value = getenv($name);
        if ($value === false || trim((string) $value) === '') {
            return $default;
        }
        return max(1, (int) $value);
    }

    /** @param array<string, mixed> $payload */
    private static function respond(array $payload, int $status = 200, int $maxAge = 120): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=' . $maxAge . ', stale-while-revalidate=60');
        header('Vary: Accept-Encoding');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit();
    }

    private static function respondError(string $code, string $message, int $status, int $maxAge): void
    {
        self::respond(['error' => ['code' => $code, 'message' => $message]], $status, $maxAge);
    }
}
