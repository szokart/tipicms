<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * Link do dokumentu do pobrania z metadanymi dostępności (WCAG 3.2.0).
 */
final class DownloadBlock implements BlockType
{
    public function type(): string
    {
        return 'download';
    }

    public function normalize(array $block): array
    {
        return [
            'type' => $this->type(),
            'label' => $this->limit((string) ($block['label'] ?? ''), 120),
            'url' => $this->limit((string) ($block['url'] ?? ''), 2048),
            'file_format' => $this->limit((string) ($block['file_format'] ?? ''), 20),
            'file_size' => $this->limit((string) ($block['file_size'] ?? ''), 30),
            'language' => $this->limit((string) ($block['language'] ?? ''), 10),
            'html_alternative_url' => $this->limit((string) ($block['html_alternative_url'] ?? ''), 2048),
        ];
    }

    public function render(array $block, string $profile): string
    {
        $block = $this->normalize($block);
        $url = $block['url'];
        if ($block['label'] === '' || $url === '' || !Sanitizer::isSafeUrl($url)) {
            return '';
        }

        $escapedUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $escapedLabel = htmlspecialchars($block['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $meta = self::metadataLabel($block);
        $metaHtml = $meta !== ''
            ? ' <span class="tipi-download-meta">(' . htmlspecialchars($meta, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ')</span>'
            : '';

        $html = '<div class="tipi-builder-block tipi-builder-download">'
            . '<a href="' . $escapedUrl . '" class="tipi-link-download" download>'
            . $escapedLabel . $metaHtml
            . '</a>';

        $alternativeUrl = $block['html_alternative_url'];
        if ($alternativeUrl !== '' && Sanitizer::isSafeUrl($alternativeUrl)) {
            $escapedAlternative = htmlspecialchars($alternativeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html .= ' <a href="' . $escapedAlternative . '" class="tipi-link-html-alternative">'
                . 'Wersja HTML dokumentu</a>';
        }

        return $html . '</div>';
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'Dokument',
            'fields' => [
                ['name' => 'label', 'type' => 'text', 'max_length' => 120],
                ['name' => 'url', 'type' => 'url', 'max_length' => 2048],
                ['name' => 'file_format', 'type' => 'text', 'max_length' => 20],
                ['name' => 'file_size', 'type' => 'text', 'max_length' => 30],
                ['name' => 'language', 'type' => 'text', 'max_length' => 10],
                ['name' => 'html_alternative_url', 'type' => 'url', 'max_length' => 2048],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $block
     */
    private static function metadataLabel(array $block): string
    {
        $parts = [];
        $format = trim((string) ($block['file_format'] ?? ''));
        $size = trim((string) ($block['file_size'] ?? ''));
        $language = trim((string) ($block['language'] ?? ''));

        if ($format !== '') {
            $parts[] = $format;
        }
        if ($size !== '') {
            $parts[] = $size;
        }
        if ($language !== '') {
            $parts[] = 'język: ' . $language;
        }

        return implode(', ', $parts);
    }

    private function limit(string $value, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }
}
