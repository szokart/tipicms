<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * Naglowek sekcji (2.8.0). Zwykly tekst, kontrolowany poziom h2-h4,
 * wyrownanie z allowlisty oraz opcjonalna kotwica HTML.
 */
final class HeadingBlock implements BlockType
{
    private const LEVELS = ['h2', 'h3', 'h4'];
    private const ALIGNS = ['left', 'center', 'right'];

    public function type(): string
    {
        return 'heading';
    }

    public function normalize(array $block): array
    {
        $anchor = strtolower(trim((string) ($block['anchor'] ?? '')));
        $anchor = trim((string) preg_replace('/[^a-z0-9_-]+/', '-', $anchor), '-');

        return [
            'type' => $this->type(),
            'text' => $this->limit((string) ($block['text'] ?? ''), 200),
            'level' => $this->option((string) ($block['level'] ?? 'h2'), self::LEVELS, 'h2'),
            'align' => $this->option((string) ($block['align'] ?? 'left'), self::ALIGNS, 'left'),
            'anchor' => $this->limit($anchor, 64),
        ];
    }

    public function render(array $block, string $profile): string
    {
        $block = $this->normalize($block);
        if ($block['text'] === '') {
            return '';
        }

        $tag = $block['level'];
        $style = $block['align'] !== 'left' ? ' style="text-align:' . $block['align'] . '"' : '';
        $id = $block['anchor'] !== ''
            ? ' id="' . htmlspecialchars($block['anchor'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
            : '';

        return '<' . $tag . $id . ' class="tipi-builder-block tipi-builder-heading tipi-heading-' . $block['align'] . '"'
            . $style . '>'
            . htmlspecialchars($block['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</' . $tag . '>';
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'Nagłówek',
            'fields' => [
                ['name' => 'text', 'type' => 'text', 'max_length' => 200],
                ['name' => 'level', 'type' => 'select', 'options' => self::LEVELS],
                ['name' => 'align', 'type' => 'select', 'options' => self::ALIGNS],
                ['name' => 'anchor', 'type' => 'text', 'max_length' => 64],
            ],
        ];
    }

    /** @param list<string> $allowed */
    private function option(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function limit(string $value, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }
}
