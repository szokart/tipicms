<?php

declare(strict_types=1);

class SpeculationRules
{
    private const SETTING_ENABLED = 'tipi_speculation_rules';
    private const SETTING_PREFETCH = 'tipi_speculation_prefetch';
    private const SETTING_EAGERNESS = 'tipi_speculation_eagerness';
    private const SETTING_PRERENDER = 'tipi_speculation_prerender';
    private const SETTING_PRERENDER_ALLOWLIST = 'tipi_speculation_prerender_allowlist';

    public static function renderScript(array $context = []): string
    {
        $rules = self::buildRules($context);
        if ($rules === []) {
            return '';
        }

        $json = json_encode($rules, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false || $json === '[]') {
            return '';
        }

        return '<script type="speculationrules">' . $json . '</script>';
    }

    public static function buildRules(array $context = []): array
    {
        if (!self::isEnabled() || self::isUnsafeCurrentRequest()) {
            return [];
        }

        $robots = strtolower((string) ($context['meta']['robots'] ?? ''));
        if (str_contains($robots, 'noindex')) {
            return [];
        }

        $rules = [];
        if (self::flagValue('TIPI_SPECULATION_PREFETCH', self::SETTING_PREFETCH, true)) {
            $rules['prefetch'] = [
                [
                    'source' => 'document',
                    'where' => self::documentWhereClause(),
                    'eagerness' => self::eagerness(),
                ],
            ];
        }

        $prerenderUrls = self::prerenderUrls();
        if ($prerenderUrls !== []) {
            $rules['prerender'] = [
                [
                    'urls' => $prerenderUrls,
                    'eagerness' => 'moderate',
                ],
            ];
        }

        return $rules;
    }

    public static function status(): array
    {
        return [
            'enabled' => self::isEnabled(),
            'prefetch' => self::flagValue('TIPI_SPECULATION_PREFETCH', self::SETTING_PREFETCH, true),
            'eagerness' => self::eagerness(),
            'prerender_enabled' => self::flagValue('TIPI_SPECULATION_PRERENDER', self::SETTING_PRERENDER, false),
            'prerender_urls' => self::prerenderUrls(),
            'unsafe_current_request' => self::isUnsafeCurrentRequest(),
            'admin_slug' => self::adminSlug(),
        ];
    }

    private static function isEnabled(): bool
    {
        return self::flagValue('TIPI_SPECULATION_RULES', self::SETTING_ENABLED, false);
    }

    private static function documentWhereClause(): array
    {
        $adminSlug = self::adminSlug();
        $and = [
            ['href_matches' => '/*'],
            ['not' => ['href_matches' => '/logout*']],
            ['not' => ['href_matches' => '/wyloguj*']],
            ['not' => ['href_matches' => '/*/logout*']],
            ['not' => ['href_matches' => '/*/wyloguj*']],
            ['not' => ['href_matches' => '/*/delete/*']],
            ['not' => ['href_matches' => '/*/del/*']],
            ['not' => ['href_matches' => '/*/save/*']],
            ['not' => ['href_matches' => '/*/generate-*']],
            ['selector_matches' => self::safeLinkSelector()],
        ];

        foreach (array_unique([$adminSlug, 'tipiadmin']) as $slug) {
            $and[] = ['not' => ['href_matches' => '/' . $slug]];
            $and[] = ['not' => ['href_matches' => '/' . $slug . '/*']];
        }

        return ['and' => $and];
    }

    private static function safeLinkSelector(): string
    {
        return 'a[href]'
            . ':not([target])'
            . ':not([download])'
            . ':not([rel~="nofollow"])'
            . ':not([rel~="external"])'
            . ':not([href*="?"])'
            . ':not([href^="#"])'
            . ':not([href^="mailto:"])'
            . ':not([href^="tel:"])'
            . ':not([href$=".pdf"])'
            . ':not([href$=".zip"])'
            . ':not([href$=".rar"])'
            . ':not([href$=".7z"])'
            . ':not([href$=".jpg"])'
            . ':not([href$=".jpeg"])'
            . ':not([href$=".png"])'
            . ':not([href$=".gif"])'
            . ':not([href$=".webp"])'
            . ':not([href$=".svg"])'
            . ':not([href$=".mp4"])'
            . ':not([href$=".mp3"])';
    }

    private static function prerenderUrls(): array
    {
        if (!self::flagValue('TIPI_SPECULATION_PRERENDER', self::SETTING_PRERENDER, false)) {
            return [];
        }

        $raw = self::stringValue('TIPI_SPECULATION_PRERENDER_ALLOWLIST', self::SETTING_PRERENDER_ALLOWLIST, '');
        if ($raw === '') {
            return [];
        }

        $urls = [];
        foreach (preg_split('/[\r\n,]+/', $raw) ?: [] as $item) {
            $path = self::normalizePrerenderPath((string) $item);
            if ($path === null) {
                continue;
            }
            $urls[$path] = $path;
        }

        return array_values($urls);
    }

    private static function normalizePrerenderPath(string $path): ?string
    {
        $path = trim($path);
        if ($path === '' || str_contains($path, '?') || str_contains($path, '#')) {
            return null;
        }

        $parsedPath = (string) (parse_url($path, PHP_URL_PATH) ?: $path);
        $parsedPath = '/' . ltrim($parsedPath, '/');
        $lower = strtolower($parsedPath);
        $adminSlug = '/' . strtolower(self::adminSlug());

        if ($lower === $adminSlug || str_starts_with($lower, $adminSlug . '/') || str_starts_with($lower, '/tipiadmin')) {
            return null;
        }

        if (preg_match('#/(logout|wyloguj|delete|del|save)(/|$)#i', $parsedPath) === 1) {
            return null;
        }

        if (preg_match('/\.(pdf|zip|rar|7z|jpg|jpeg|png|gif|webp|svg|mp4|mp3)$/i', $parsedPath) === 1) {
            return null;
        }

        return $parsedPath;
    }

    private static function isUnsafeCurrentRequest(): bool
    {
        if (PHP_SAPI === 'cli') {
            return false;
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method !== 'GET' && $method !== 'HEAD') {
            return true;
        }

        if (function_exists('tipi_is_admin_request_uri') && tipi_is_admin_request_uri()) {
            return true;
        }

        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        return str_contains($uri, '?');
    }

    private static function eagerness(): string
    {
        $value = strtolower(self::stringValue('TIPI_SPECULATION_EAGERNESS', self::SETTING_EAGERNESS, 'moderate'));
        return in_array($value, ['immediate', 'eager', 'moderate', 'conservative'], true) ? $value : 'moderate';
    }

    private static function adminSlug(): string
    {
        if (function_exists('tipi_admin_slug')) {
            return tipi_admin_slug();
        }

        return 'tipiadmin';
    }

    private static function flagValue(string $envName, string $settingKey, bool $default): bool
    {
        $env = getenv($envName);
        if ($env !== false) {
            return self::toBool((string) $env, $default);
        }

        if (isset($_SERVER[$envName])) {
            return self::toBool((string) $_SERVER[$envName], $default);
        }

        $defined = defined($envName) ? (string) constant($envName) : null;
        if ($defined !== null) {
            return self::toBool($defined, $default);
        }

        $setting = self::settingValue($settingKey);
        if ($setting !== null) {
            return self::toBool($setting, $default);
        }

        return $default;
    }

    private static function stringValue(string $envName, string $settingKey, string $default): string
    {
        $env = getenv($envName);
        if ($env !== false) {
            return trim((string) $env);
        }

        if (isset($_SERVER[$envName])) {
            return trim((string) $_SERVER[$envName]);
        }

        if (defined($envName)) {
            return trim((string) constant($envName));
        }

        $setting = self::settingValue($settingKey);
        return $setting !== null ? trim($setting) : $default;
    }

    private static function settingValue(string $key): ?string
    {
        try {
            if (class_exists('CmsSettingsStore', false) && CmsSettingsStore::isAvailable()) {
                $values = CmsSettingsStore::getValues([$key], 'core', []);
                if (array_key_exists($key, $values)) {
                    return (string) $values[$key];
                }
            }

            if (class_exists('Wind', false)) {
                return Wind::getInfo($key);
            }
        } catch (Throwable $e) {
            return null;
        }

        return null;
    }

    private static function toBool(string $value, bool $default): bool
    {
        $value = strtolower(trim($value));
        if (in_array($value, ['1', 'true', 'yes', 'on', 'tak'], true)) {
            return true;
        }
        if (in_array($value, ['0', 'false', 'no', 'off', 'nie'], true)) {
            return false;
        }

        return $default;
    }
}
