<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * Przycisk / CTA (2.8.0). Etykieta jako zwykly tekst, URL walidowany
 * przez Sanitizer, styl/rozmiar/wyrownanie z allowlisty. Otwarcie w
 * nowej karcie dodaje rel="noopener noreferrer".
 */
final class ButtonBlock implements BlockType
{
    private const STYLES = ['primary', 'secondary', 'outline', 'link'];
    private const SIZES = ['sm', 'md', 'lg'];
    private const ALIGNS = ['left', 'center', 'right'];

    public function type(): string
    {
        return 'button';
    }

    public function normalize(array $block): array
    {
        return [
            'type' => $this->type(),
            'label' => $this->limit((string) ($block['label'] ?? ''), 120),
            'url' => $this->limit((string) ($block['url'] ?? ''), 2048),
            'style' => $this->option((string) ($block['style'] ?? 'primary'), self::STYLES, 'primary'),
            'size' => $this->option((string) ($block['size'] ?? 'md'), self::SIZES, 'md'),
            'align' => $this->option((string) ($block['align'] ?? 'left'), self::ALIGNS, 'left'),
            'new_tab' => $this->bool($block['new_tab'] ?? false),
        ];
    }

    public function render(array $block, string $profile): string
    {
        $block = $this->normalize($block);
        $url = $block['url'];
        if ($block['label'] === '' || $url === '' || !Sanitizer::isSafeUrl($url)) {
            return '';
        }

        $classes = ['btn', $this->styleClass($block['style'], $profile), 'tipi-builder-button'];
        if ($block['size'] === 'sm') {
            $classes[] = 'btn-sm';
        } elseif ($block['size'] === 'lg') {
            $classes[] = 'btn-lg';
        }

        $attributes = ' class="' . implode(' ', array_filter($classes)) . '"';
        $attributes .= ' href="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
        if ($block['new_tab']) {
            $attributes .= ' target="_blank" rel="noopener noreferrer"';
        }

        $wrapperStyle = $block['align'] !== 'left' ? ' style="text-align:' . $block['align'] . '"' : '';

        return '<div class="tipi-builder-block tipi-builder-button-wrap tipi-button-' . $block['align'] . '"'
            . $wrapperStyle . '><a' . $attributes . '>'
            . htmlspecialchars($block['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</a></div>';
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'Przycisk',
            'fields' => [
                ['name' => 'label', 'type' => 'text', 'max_length' => 120],
                ['name' => 'url', 'type' => 'url', 'max_length' => 2048],
                ['name' => 'style', 'type' => 'select', 'options' => self::STYLES],
                ['name' => 'size', 'type' => 'select', 'options' => self::SIZES],
                ['name' => 'align', 'type' => 'select', 'options' => self::ALIGNS],
                ['name' => 'new_tab', 'type' => 'bool'],
            ],
        ];
    }

    private function styleClass(string $style, string $profile): string
    {
        $bootstrap5 = $profile === 'bootstrap_5';
        return match ($style) {
            'secondary' => $bootstrap5 ? 'btn-secondary' : 'btn-default',
            'outline' => $bootstrap5 ? 'btn-outline-primary' : 'btn-default',
            'link' => 'btn-link',
            default => 'btn-primary',
        };
    }

    /** @param list<string> $allowed */
    private function option(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function bool(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on'], true);
    }

    private function limit(string $value, int $length): string
    {
        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }
}
