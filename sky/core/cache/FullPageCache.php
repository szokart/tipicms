<?php

declare(strict_types=1);

class FullPageCache
{
    private static bool $started = false;

    public static function bootstrap(): void
    {
        if (self::$started || !self::isEnabled() || self::shouldBypass()) {
            return;
        }

        self::$started = true;
        $cached = self::fetchCachedResponse();
        if ($cached !== null) {
            header('X-TIPI-Cache: HIT');
            echo self::restoreFormTokens($cached);
            exit;
        }

        ob_start(static function (string $buffer): string {
            self::storeResponse($buffer);

            return $buffer;
        });
    }

    public static function isEnabled(): bool
    {
        $flag = self::envFlag('TIPI_FULLPAGE_CACHE');
        if ($flag !== null) {
            return $flag;
        }

        return false;
    }

    public static function shouldBypass(): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return true;
        }

        if (isset($_GET['newsletter_confirm_token']) || isset($_GET['newsletter_unsubscribe_token'])) {
            return true;
        }

        if (!empty($_POST) || !empty($_FILES)) {
            return true;
        }

        if (isset($_COOKIE['tipi']) && $_COOKIE['tipi'] !== '') {
            return true;
        }

        if (isset($_SESSION['tipi_admin_user_id']) && (int) $_SESSION['tipi_admin_user_id'] > 0) {
            return true;
        }

        $uri = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
        $adminSlug = function_exists('tipi_admin_slug') ? trim((string) tipi_admin_slug(), '/') : 'tipiadmin';
        if ($adminSlug !== '' && str_contains($uri, '/' . $adminSlug)) {
            return true;
        }

        if (in_array($uri, ['/sitemap.xml', '/robots.txt', '/llms.txt', '/llms-full.txt', '/install.php'], true)) {
            return true;
        }

        return false;
    }

    private static function fetchCachedResponse(): ?string
    {
        try {
            $html = \Tipi\Cache::driver()->get(self::cacheKey());
            if (is_string($html) && $html !== '') {
                return $html;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    private static function storeResponse(string $buffer): void
    {
        // Formularz newslettera zawiera jednorazowy token przypisany do sesji.
        if ($buffer === '' || http_response_code() >= 400 || str_contains($buffer, 'name="keysec"')) {
            return;
        }

        try {
            \Tipi\Cache::driver()->set(self::cacheKey(), self::stripFormTokens($buffer), self::ttl());
        } catch (\Throwable $e) {
            // ignore cache write errors
        }
    }

    private const TOKEN_PLACEHOLDER = '__TIPI_KEYFORM__';

    /** Token formularza jest osobny dla kazdej przegladarki, wiec nie moze trafic do cache. */
    public static function stripFormTokens(string $html): string
    {
        return (string) preg_replace('/v3:[a-f0-9]{64}\|v3:[a-f0-9]{64}/', self::TOKEN_PLACEHOLDER, $html);
    }

    private static function restoreFormTokens(string $html): string
    {
        if (!str_contains($html, self::TOKEN_PLACEHOLDER) || !class_exists('Keyform')) {
            return $html;
        }

        return str_replace(self::TOKEN_PLACEHOLDER, \Keyform::getKf(), $html);
    }

    private static function cacheKey(): string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $uri = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
        $query = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY) ?? '');

        return 'fullpage:' . hash('sha256', $host . '|' . $uri . '|' . $query);
    }

    private static function ttl(): int
    {
        $ttl = (int) (getenv('TIPI_FULLPAGE_CACHE_TTL') ?: 300);

        return $ttl > 0 ? $ttl : 300;
    }

    private static function envFlag(string $name): ?bool
    {
        $value = getenv($name);
        if ($value === false && isset($_SERVER[$name])) {
            $value = $_SERVER[$name];
        }

        if ($value === false || $value === '') {
            return null;
        }

        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, ['1', 'true', 'yes', 'on'], true);
    }
}
