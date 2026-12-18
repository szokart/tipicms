<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

final class Sanitizer
{
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><s><ul><ol><li><h2><h3><h4><h5><h6><blockquote><a><table><thead><tbody><tr><th><td><figure><figcaption><img><span>';

    public static function html(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed|form)[^>]*>.*?</\\1>#is', '', $html) ?? '';
        $html = strip_tags($html, self::ALLOWED_TAGS);
        $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/\s+(style|srcdoc)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace_callback('/\s+(href|src)\s*=\s*(["\'])(.*?)\2/i', static function (array $match): string {
            $url = trim(html_entity_decode($match[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (!self::isSafeUrl($url, $match[1] === 'src')) {
                return '';
            }

            return ' ' . strtolower($match[1]) . '=' . $match[2]
                . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $match[2];
        }, $html) ?? '';

        return $html;
    }

    public static function isSafeUrl(string $url, bool $image = false): bool
    {
        if ($url === '' || str_starts_with($url, '/') || str_starts_with($url, './') || str_starts_with($url, '../')) {
            return true;
        }

        if (!$image && (str_starts_with($url, '#') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:'))) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }
}
