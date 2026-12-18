<?php

declare(strict_types=1);

namespace Tipi\Core\ContentBuilder;

/**
 * Odstep pionowy (2.8.0). Rozmiar z allowlisty mapowany na wysokosc.
 */
final class SpacerBlock implements BlockType
{
    private const SIZES = ['sm', 'md', 'lg', 'xl'];
    private const HEIGHTS = ['sm' => 16, 'md' => 32, 'lg' => 64, 'xl' => 96];

    public function type(): string
    {
        return 'spacer';
    }

    public function normalize(array $block): array
    {
        $size = (string) ($block['size'] ?? 'md');

        return [
            'type' => $this->type(),
            'size' => in_array($size, self::SIZES, true) ? $size : 'md',
        ];
    }

    public function render(array $block, string $profile): string
    {
        $block = $this->normalize($block);
        $height = self::HEIGHTS[$block['size']] ?? 32;

        return '<div class="tipi-builder-block tipi-builder-spacer tipi-spacer-' . $block['size'] . '"'
            . ' style="height:' . $height . 'px" aria-hidden="true"></div>';
    }

    public function editorSchema(): array
    {
        return [
            'label' => 'Odstęp',
            'fields' => [
                ['name' => 'size', 'type' => 'select', 'options' => self::SIZES],
            ],
        ];
    }
}
