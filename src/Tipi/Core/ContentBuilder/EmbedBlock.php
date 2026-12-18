<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * Osadzenie wideo (2.8.0). Twarda allowlista dostawcow: YouTube i Vimeo.
 * URL nie jest wstrzykiwany bezposrednio - z adresu wyciagany jest sam
 * identyfikator wideo, a iframe budowany jest z kanonicznego hosta.
 */
final class EmbedBlock implements BlockType
{
    private const RATIOS = ['16:9', '4:3', '1:1'];

    public function type(): string
    {
        return 'embed';
    }

    public function normalize(array $block): array
    {
        $ratio = (string) ($block['ratio'] ?? '16:9');

        return [
            'type' => $this->type(),
            'url' => $this->limit((string) ($block['url'] ?? ''), 2048),
            'title' => $this->limit((string) ($block['title'] ?? ''), 150),
            'ratio' => in_array($ratio, self::RATIOS, true) ? $ratio : '16:9',
            'captions_url' => $this->limit((string) ($block['captions_url'] ?? ''), 2048),
            'transcript' => $this->limit((string) ($block['transcript'] ?? ''), 10000),
            'audio_description_url' => $this->limit((string) ($block['audio_description_url'] ?? ''), 2048),
        ];
    }

    public function render(array $block, string $profile): string
    {
        $block = $this->normalize($block);
        $embed = self::resolveEmbed($block['url']);
        if ($embed === null) {
            return '';
        }

        $title = $block['title'] !== '' ? $block['title'] : 'Osadzone wideo';
        $ratioPadding = ['16:9' => '56.25%', '4:3' => '75%', '1:1' => '100%'][$block['ratio']] ?? '56.25%';

        $html = '<div class="tipi-builder-block tipi-builder-embed tipi-embed-'
            . str_replace(':', 'x', $block['ratio']) . '"'
            . ' style="position:relative;width:100%;padding-bottom:' . $ratioPadding . ';height:0;overflow:hidden">'
            . '<iframe src="' . htmlspecialchars($embed, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
            . ' title="' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
            . ' style="position:absolute;top:0;left:0;width:100%;height:100%;border:0"'
            . ' loading="lazy" referrerpolicy="strict-origin-when-cross-origin"'
            . ' allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"'
            . ' allowfullscreen></iframe></div>';

        $accessibility = self::renderAccessibilitySupplements($block);
        if ($accessibility === '') {
            return $html;
        }

        return '<div class="tipi-builder-embed-wrap">' . $html . $accessibility . '</div>';
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'Wideo',
            'fields' => [
                ['name' => 'url', 'type' => 'url', 'max_length' => 2048],
                ['name' => 'title', 'type' => 'text', 'max_length' => 150],
                ['name' => 'ratio', 'type' => 'select', 'options' => self::RATIOS],
                ['name' => 'captions_url', 'type' => 'url', 'max_length' => 2048],
                ['name' => 'transcript', 'type' => 'textarea', 'max_length' => 10000],
                ['name' => 'audio_description_url', 'type' => 'url', 'max_length' => 2048],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $block
     */
    private static function renderAccessibilitySupplements(array $block): string
    {
        $parts = [];
        $captionsUrl = trim((string) ($block['captions_url'] ?? ''));
        if ($captionsUrl !== '' && Sanitizer::isSafeUrl($captionsUrl)) {
            $escaped = htmlspecialchars($captionsUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $parts[] = '<a href="' . $escaped . '" class="tipi-embed-captions">Napisy do wideo</a>';
        }

        $audioDescriptionUrl = trim((string) ($block['audio_description_url'] ?? ''));
        if ($audioDescriptionUrl !== '' && Sanitizer::isSafeUrl($audioDescriptionUrl)) {
            $escaped = htmlspecialchars($audioDescriptionUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $parts[] = '<a href="' . $escaped . '" class="tipi-embed-audio-description">Wersja z audiodeskrypcją</a>';
        }

        $transcript = trim((string) ($block['transcript'] ?? ''));
        if ($transcript !== '') {
            $escapedTranscript = nl2br(htmlspecialchars($transcript, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
            $parts[] = '<details class="tipi-embed-transcript"><summary>Transkrypcja wideo</summary>'
                . '<div class="tipi-embed-transcript-body">' . $escapedTranscript . '</div></details>';
        }

        if ($parts === []) {
            return '';
        }

        return '<div class="tipi-embed-accessibility">' . implode(' ', $parts) . '</div>';
    }

    public static function isEmbeddableUrl(string $url): bool
    {
        return self::resolveEmbed($url) !== null;
    }

    private static function resolveEmbed(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? $host;

        if (in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'youtu.be'], true)) {
            $id = self::youTubeId($url, $host);
            return $id !== null ? 'https://www.youtube-nocookie.com/embed/' . $id : null;
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            $id = self::vimeoId($url);
            return $id !== null ? 'https://player.vimeo.com/video/' . $id : null;
        }

        return null;
    }

    private static function youTubeId(string $url, string $host): ?string
    {
        if ($host === 'youtu.be') {
            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
            return self::validId($path);
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        if (preg_match('#^/embed/([A-Za-z0-9_-]{11})#', $path, $matches)) {
            return self::validId($matches[1]);
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $videoId = $query['v'] ?? null;

        return is_scalar($videoId) ? self::validId((string) $videoId) : null;
    }

    private static function vimeoId(string $url): ?string
    {
        if (preg_match('#/(?:video/)?(\d{5,20})#', (string) parse_url($url, PHP_URL_PATH), $matches)) {
            return $matches[1];
        }
        return null;
    }

    private static function validId(string $id): ?string
    {
        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
    }

    private function limit(string $value, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }
}
