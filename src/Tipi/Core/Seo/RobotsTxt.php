<?php

declare(strict_types=1);

namespace Tipi\Core\Seo;

final class RobotsTxt
{
    /**
     * @var list<string>
     */
    public const AI_USER_AGENTS = [
        'GPTBot',
        'ChatGPT-User',
        'Google-Extended',
        'PerplexityBot',
        'ClaudeBot',
    ];

    public static function defaultContent(string $sitemapUrl, string $canonicalBase = ProductIdentity::CANONICAL_URL): string
    {
        return self::merge('', $sitemapUrl, $canonicalBase);
    }

    public static function merge(string $existing, string $sitemapUrl, string $canonicalBase = ProductIdentity::CANONICAL_URL): string
    {
        $sitemapUrl = trim($sitemapUrl);
        $canonicalBase = rtrim($canonicalBase, '/') . '/';
        $content = str_replace(["\r\n", "\r"], "\n", $existing);
        $content = trim($content);

        if ($content === '') {
            $content = "User-agent: *\nAllow: /\n";
        }

        foreach (self::AI_USER_AGENTS as $agent) {
            if (!self::hasUserAgent($content, $agent)) {
                $content = rtrim($content) . "\n\nUser-agent: " . $agent . "\nAllow: /\n";
            }
        }

        $llmsLine = '# llms.txt: ' . $canonicalBase . 'llms.txt';
        $llmsFullLine = '# llms-full.txt: ' . $canonicalBase . 'llms-full.txt';
        if (!str_contains($content, 'llms.txt')) {
            $content = rtrim($content) . "\n\n" . $llmsLine . "\n" . $llmsFullLine . "\n";
        } elseif (!str_contains($content, 'llms-full.txt')) {
            $content = rtrim($content) . "\n" . $llmsFullLine . "\n";
        }

        $desiredSitemap = 'Sitemap: ' . $sitemapUrl;
        if ($sitemapUrl !== '') {
            if (preg_match('/^Sitemap:\s*.*$/mi', $content) === 1) {
                $replaced = preg_replace('/^Sitemap:\s*.*$/mi', $desiredSitemap, $content, 1);
                $content = is_string($replaced) ? $replaced : $content;
            } else {
                $content = rtrim($content) . "\n\n" . $desiredSitemap . "\n";
            }
        }

        return rtrim($content) . "\n";
    }

    private static function hasUserAgent(string $content, string $agent): bool
    {
        return preg_match('/^User-agent:\s*' . preg_quote($agent, '/') . '\s*$/mi', $content) === 1;
    }
}
